<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/audit.php';

$currentUser = require_module_access($pdo, 'users');

if ($currentUser['role_name'] !== 'Admin') {
    http_response_code(403);
    exit('Access denied. Only Admin can manage officer turnover.');
}

// Ensure officer_terms tracks active vs. archived status without requiring manual SQL edits
try {
    $pdo->exec("ALTER TABLE officer_terms ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1");
} catch (Throwable $e) {
    // Column already exists
}

if (empty($_SESSION['turnover_csrf'])) {
    $_SESSION['turnover_csrf'] = bin2hex(random_bytes(32));
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['turnover_csrf'], $csrf)) {
        $error = 'Invalid request. Please refresh the page and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        try {
            if ($action === 'assign_officer') {
                $termId = (int) ($_POST['term_id'] ?? 0);
                $memberId = (int) ($_POST['member_id'] ?? 0);
                $branchIdRaw = $_POST['branch_id'] ?? '';
                $branchId = $branchIdRaw !== '' ? (int) $branchIdRaw : null;
                $position = trim($_POST['position'] ?? '');
                $roleId = (int) ($_POST['role_id'] ?? 0);

                if ($termId <= 0 || $memberId <= 0 || $position === '' || $roleId <= 0) {
                    throw new Exception('Please fill in term, member, position, and system role.');
                }

                $pdo->beginTransaction();

                $termStmt = $pdo->prepare("SELECT academic_year, term_no FROM terms WHERE term_id = ?");
                $termStmt->execute([$termId]);
                $termRow = $termStmt->fetch();

                $memberStmt = $pdo->prepare("SELECT first_name, last_name FROM members WHERE member_id = ?");
                $memberStmt->execute([$memberId]);
                $memberRow = $memberStmt->fetch();

                $roleStmt = $pdo->prepare("SELECT role_id, role_name FROM roles WHERE role_id = ?");
                $roleStmt->execute([$roleId]);
                $roleRow = $roleStmt->fetch();

                if (!$termRow || !$memberRow || !$roleRow) {
                    throw new Exception('Selected term, member, or role was not found.');
                }

                // Check if a record for this member + term + position already exists
                $existingStmt = $pdo->prepare("
                    SELECT officer_term_id, is_active
                    FROM officer_terms
                    WHERE member_id = ? AND term_id = ? AND position = ?
                    LIMIT 1
                    FOR UPDATE
                ");
                $existingStmt->execute([$memberId, $termId, $position]);
                $existingRow = $existingStmt->fetch();

                if ($existingRow) {
                    if ((int) $existingRow['is_active'] === 1) {
                        throw new Exception('This member is already actively holding that exact position for this term.');
                    }

                    // Reactivate the previously ended record
                    $reactivateStmt = $pdo->prepare("
                        UPDATE officer_terms
                        SET is_active = 1, branch_id = ?
                        WHERE officer_term_id = ?
                    ");
                    $reactivateStmt->execute([$branchId, (int) $existingRow['officer_term_id']]);
                    $officerTermId = (int) $existingRow['officer_term_id'];
                    $actionVerb = 'Re-assigned';
                } else {
                    // Insert new active officer record
                    $insertOfficer = $pdo->prepare("
                        INSERT INTO officer_terms (member_id, term_id, branch_id, position, is_active)
                        VALUES (?, ?, ?, ?, 1)
                    ");
                    $insertOfficer->execute([$memberId, $termId, $branchId, $position]);
                    $officerTermId = (int) $pdo->lastInsertId();
                    $actionVerb = 'Assigned';
                }

                // Upgrade linked login account if they have one
                $userStmt = $pdo->prepare("
                    SELECT user_id, email
                    FROM users
                    WHERE member_id = ?
                    LIMIT 1
                    FOR UPDATE
                ");
                $userStmt->execute([$memberId]);
                $linkedUser = $userStmt->fetch();

                $syncNote = 'No linked login account.';
                if ($linkedUser && (int) $linkedUser['user_id'] !== (int) $currentUser['user_id']) {
                    $updateUser = $pdo->prepare("UPDATE users SET role_id = ? WHERE user_id = ?");
                    $updateUser->execute([$roleId, (int) $linkedUser['user_id']]);
                    $syncNote = "Updated {$linkedUser['email']} to {$roleRow['role_name']}.";
                }

                audit_log(
                    $pdo,
                    'OFFICER_ASSIGN',
                    'officer_terms',
                    $officerTermId,
                    "{$actionVerb} {$memberRow['first_name']} {$memberRow['last_name']} as {$position} (AY {$termRow['academic_year']} Term {$termRow['term_no']}). {$syncNote}"
                );

                $pdo->commit();
                $success = "{$actionVerb} {$memberRow['first_name']} {$memberRow['last_name']} as {$position}. {$syncNote}";
            } elseif ($action === 'end_officer_role') {
                $officerTermId = (int) ($_POST['officer_term_id'] ?? 0);

                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    SELECT ot.officer_term_id, ot.member_id, ot.position,
                           t.academic_year, t.term_no,
                           m.first_name, m.last_name
                    FROM officer_terms ot
                    INNER JOIN terms t ON t.term_id = ot.term_id
                    INNER JOIN members m ON m.member_id = ot.member_id
                    WHERE ot.officer_term_id = ?
                    FOR UPDATE
                ");
                $stmt->execute([$officerTermId]);
                $record = $stmt->fetch();

                if (!$record) {
                    throw new Exception('Officer record not found.');
                }

                // Mark as archived (is_active = 0) instead of deleting the row
                $archiveStmt = $pdo->prepare("UPDATE officer_terms SET is_active = 0 WHERE officer_term_id = ?");
                $archiveStmt->execute([$officerTermId]);

                // Check if this member still holds another active officer position
                $otherActiveStmt = $pdo->prepare("
                    SELECT COUNT(*) FROM officer_terms
                    WHERE member_id = ? AND is_active = 1
                ");
                $otherActiveStmt->execute([(int) $record['member_id']]);
                $stillActive = (int) $otherActiveStmt->fetchColumn() > 0;

                $roleNote = '';
                if (!$stillActive) {
                    $memberRoleId = (int) $pdo->query("SELECT role_id FROM roles WHERE role_name = 'Member' LIMIT 1")->fetchColumn();
                    $userStmt = $pdo->prepare("
                        SELECT u.user_id, u.email, r.role_name
                        FROM users u
                        INNER JOIN roles r ON r.role_id = u.role_id
                        WHERE u.member_id = ?
                        LIMIT 1
                        FOR UPDATE
                    ");
                    $userStmt->execute([(int) $record['member_id']]);
                    $linkedUser = $userStmt->fetch();

                    if ($linkedUser && $linkedUser['role_name'] !== 'Admin' && (int) $linkedUser['user_id'] !== (int) $currentUser['user_id']) {
                        $update = $pdo->prepare("UPDATE users SET role_id = ? WHERE user_id = ?");
                        $update->execute([$memberRoleId, (int) $linkedUser['user_id']]);
                        $roleNote = " Reverted {$linkedUser['email']} to Member.";
                    }
                }

                audit_log(
                    $pdo,
                    'OFFICER_TURNOVER_END',
                    'officer_terms',
                    $officerTermId,
                    "Ended {$record['first_name']} {$record['last_name']}'s role as {$record['position']} (AY {$record['academic_year']} Term {$record['term_no']}); archived in history.{$roleNote}"
                );

                $pdo->commit();
                $success = "Removed {$record['first_name']} {$record['last_name']} from active officers and saved to Officer History.{$roleNote}";
            } elseif ($action === 'create_term') {
                $academicYear = trim($_POST['academic_year'] ?? '');
                $termNo = (int) ($_POST['term_no'] ?? 0);
                $startDate = trim($_POST['start_date'] ?? '');
                $endDate = trim($_POST['end_date'] ?? '');
                $membershipFee = (float) ($_POST['membership_fee'] ?? 0);

                if (!preg_match('/^[0-9]{4}-[0-9]{4}$/', $academicYear)) {
                    throw new Exception('Academic year must follow YYYY-YYYY format (e.g., 2026-2027).');
                }
                if (!in_array($termNo, [1, 2, 3], true)) {
                    throw new Exception('Term number must be 1, 2, or 3.');
                }
                if ($startDate === '' || $endDate === '' || $endDate < $startDate) {
                    throw new Exception('End date must be on or after the start date.');
                }

                $check = $pdo->prepare("SELECT COUNT(*) FROM terms WHERE academic_year = ? AND term_no = ?");
                $check->execute([$academicYear, $termNo]);
                if ((int) $check->fetchColumn() > 0) {
                    throw new Exception("AY {$academicYear} Term {$termNo} already exists.");
                }

                $insert = $pdo->prepare("
                    INSERT INTO terms (academic_year, term_no, start_date, end_date, membership_fee)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $insert->execute([$academicYear, $termNo, $startDate, $endDate, $membershipFee]);
                $newTermId = (int) $pdo->lastInsertId();

                audit_log(
                    $pdo,
                    'TERM_CREATE',
                    'terms',
                    $newTermId,
                    "Created term AY {$academicYear} Term {$termNo}."
                );

                $success = "Created AY {$academicYear} · Term {$termNo}.";
            } else {
                throw new Exception('Invalid action.');
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Officer turnover error: ' . $e->getMessage());
            if ($e instanceof PDOException) {
                $error = 'A database error occurred. Please try again.';
            } else {
                $error = $e->getMessage();
            }
        }
    }
}

$terms = $pdo->query("
    SELECT term_id, academic_year, term_no, start_date, end_date
    FROM terms
    ORDER BY start_date DESC, term_no DESC
")->fetchAll();

$members = $pdo->query("
    SELECT m.member_id, m.id_number, m.first_name, m.last_name, u.user_id
    FROM members m
    LEFT JOIN users u ON u.member_id = m.member_id
    WHERE m.status = 'Active'
    ORDER BY m.last_name, m.first_name
")->fetchAll();

$branches = $pdo->query("SELECT branch_id, branch_name FROM branches ORDER BY branch_id")->fetchAll();
$roles = $pdo->query("SELECT role_id, role_name FROM roles WHERE role_name != 'Member' ORDER BY role_id")->fetchAll();

// 1. Currently Active Officers
$activeOfficers = $pdo->query("
    SELECT
        ot.officer_term_id,
        t.academic_year,
        t.term_no,
        b.branch_name,
        ot.position,
        m.id_number,
        m.first_name,
        m.last_name,
        r.role_name AS account_role
    FROM officer_terms ot
    INNER JOIN terms t ON t.term_id = ot.term_id
    INNER JOIN members m ON m.member_id = ot.member_id
    LEFT JOIN branches b ON b.branch_id = ot.branch_id
    LEFT JOIN users u ON u.member_id = m.member_id
    LEFT JOIN roles r ON r.role_id = u.role_id
    WHERE ot.is_active = 1
    ORDER BY t.start_date DESC, b.branch_id IS NULL DESC, b.branch_id, ot.position
")->fetchAll();

// 2. Complete Officer History
$history = $pdo->query("
    SELECT
        ot.officer_term_id,
        ot.is_active,
        t.academic_year,
        t.term_no,
        b.branch_name,
        ot.position,
        m.id_number,
        m.first_name,
        m.last_name
    FROM officer_terms ot
    INNER JOIN terms t ON t.term_id = ot.term_id
    INNER JOIN members m ON m.member_id = ot.member_id
    LEFT JOIN branches b ON b.branch_id = ot.branch_id
    ORDER BY ot.is_active DESC, t.start_date DESC, t.term_no DESC, b.branch_id IS NULL DESC, b.branch_id, ot.position
")->fetchAll();

$pageTitle = 'Officer Turnover';
$pageSubtitle = 'Manage active officers, assign incoming officers, and preserve past officer history.';
$activeNav = 'turnover';

require_once __DIR__ . '/../../includes/header.php';
?>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= e($success) ?></div>
<?php endif; ?>

<?php if ($error !== ''): ?>
    <div class="alert alert-error"><?= e($error) ?></div>
<?php endif; ?>

<div class="card card-pad">
    <h2>Current Active Officers</h2>
    <p>Officers currently serving. Click <strong>End Role</strong> to remove an outgoing officer from active duty while keeping their record in the history archive below.</p>

    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>Term</th>
                    <th>Branch</th>
                    <th>Position</th>
                    <th>Officer Name</th>
                    <th>ID Number</th>
                    <th>Account Role</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$activeOfficers): ?>
                    <tr><td colspan="7">No active officers currently assigned.</td></tr>
                <?php else: ?>
                    <?php foreach ($activeOfficers as $o): ?>
                        <tr>
                            <td>AY <?= e($o['academic_year']) ?> · Term <?= (int) $o['term_no'] ?></td>
                            <td><?= e($o['branch_name'] ?? 'Executive Board') ?></td>
                            <td><?= e($o['position']) ?></td>
                            <td><?= e($o['first_name'] . ' ' . $o['last_name']) ?></td>
                            <td><?= e($o['id_number']) ?></td>
                            <td><?= e($o['account_role'] ?? 'No login account') ?></td>
                            <td>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['turnover_csrf']) ?>">
                                    <input type="hidden" name="action" value="end_officer_role">
                                    <input type="hidden" name="officer_term_id" value="<?= e($o['officer_term_id']) ?>">
                                    <button type="submit" class="btn">End Role</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card card-pad" style="margin-top:24px;">
    <h2>Assign New / Incoming Officer</h2>
    <p>Add an incoming officer to the active roster and update their login account's system role.</p>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['turnover_csrf']) ?>">
        <input type="hidden" name="action" value="assign_officer">

        <div class="field">
            <label for="term_id">Academic Term</label>
            <select name="term_id" id="term_id" required>
                <option value="">Select term</option>
                <?php foreach ($terms as $t): ?>
                    <option value="<?= e($t['term_id']) ?>">
                        AY <?= e($t['academic_year']) ?> · Term <?= (int) $t['term_no'] ?> (<?= e($t['start_date']) ?> to <?= e($t['end_date']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="member_id">Active Member</label>
            <select name="member_id" id="member_id" required>
                <option value="">Select member</option>
                <?php foreach ($members as $m): ?>
                    <option value="<?= e($m['member_id']) ?>">
                        <?= e($m['last_name'] . ', ' . $m['first_name']) ?> (<?= e($m['id_number']) ?>)<?= $m['user_id'] ? ' · Has Login' : '' ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="branch_id">Branch (Leave blank for Executive Board)</label>
            <select name="branch_id" id="branch_id">
                <option value="">Executive Board (No specific branch)</option>
                <?php foreach ($branches as $b): ?>
                    <option value="<?= e($b['branch_id']) ?>"><?= e($b['branch_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="position">Officer Position Title</label>
            <input type="text" id="position" name="position" maxlength="60" placeholder="e.g., HR Head, Finance Officer, Vice President" required>
        </div>

        <div class="field">
            <label for="role_id">System Access Role (Syncs Linked Login Account)</label>
            <select name="role_id" id="role_id" required>
                <option value="">Select system role</option>
                <?php foreach ($roles as $r): ?>
                    <option value="<?= e($r['role_id']) ?>"><?= e($r['role_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn">Assign New Officer</button>
    </form>
</div>

<div class="card card-pad" style="margin-top:24px;">
    <h2>Add New Academic Term</h2>
    <p>Create a new term before assigning incoming officers for that term.</p>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['turnover_csrf']) ?>">
        <input type="hidden" name="action" value="create_term">

        <div class="field">
            <label for="academic_year">Academic Year</label>
            <input type="text" id="academic_year" name="academic_year" placeholder="2026-2027" pattern="[0-9]{4}-[0-9]{4}" required>
        </div>

        <div class="field">
            <label for="term_no">Term Number</label>
            <select name="term_no" id="term_no" required>
                <option value="1">Term 1</option>
                <option value="2">Term 2</option>
                <option value="3">Term 3</option>
            </select>
        </div>

        <div class="field">
            <label for="start_date">Start Date</label>
            <input type="date" id="start_date" name="start_date" required>
        </div>

        <div class="field">
            <label for="end_date">End Date</label>
            <input type="date" id="end_date" name="end_date" required>
        </div>

        <div class="field">
            <label for="membership_fee">Membership Fee (PHP)</label>
            <input type="number" step="0.01" min="0" id="membership_fee" name="membership_fee" value="150.00" required>
        </div>

        <button type="submit" class="btn">Create Term</button>
    </form>
</div>

<div class="card card-pad" style="margin-top:24px;">
    <h2>Officer Term History (Preserved Archive)</h2>
    <p>Permanent record of all current and past officers across every term—no historical records are ever deleted.</p>

    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>Term</th>
                    <th>Branch</th>
                    <th>Position</th>
                    <th>Officer Name</th>
                    <th>ID Number</th>
                    <th>Term Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$history): ?>
                    <tr><td colspan="6">No officer term records yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($history as $h): ?>
                        <tr>
                            <td>AY <?= e($h['academic_year']) ?> · Term <?= (int) $h['term_no'] ?></td>
                            <td><?= e($h['branch_name'] ?? 'Executive Board') ?></td>
                            <td><?= e($h['position']) ?></td>
                            <td><?= e($h['first_name'] . ' ' . $h['last_name']) ?></td>
                            <td><?= e($h['id_number']) ?></td>
                            <td><?= (int) $h['is_active'] === 1 ? 'Active' : 'Past / Stepped Down' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>