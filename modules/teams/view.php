
<?php
require_once __DIR__ . '/../../includes/db.php';

$teamId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$teamId) {
    header('Location: index.php');
    exit;
}

// Retrieve team information.
$stmt = $pdo->prepare("
    SELECT
        t.team_id,
        t.team_name,
        t.event_id,
        e.title AS event_title,
        e.event_type
    FROM teams t
    LEFT JOIN events e ON t.event_id = e.event_id
    WHERE t.team_id = :id
");

$stmt->execute(['id' => $teamId]);
$team = $stmt->fetch();

if (!$team) {
    header('Location: index.php');
    exit;
}

$errors = [];
$success = '';

// Add a member to the team.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_member') {
        $memberId = filter_var(
            $_POST['member_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $teamRole = trim($_POST['team_role'] ?? '');

        if (!$memberId || $memberId <= 0) {
            $errors[] = 'Please select a valid member.';
        }

        if ($teamRole === '') {
            $errors[] = 'Team role is required.';
        } elseif (mb_strlen($teamRole) > 50) {
            $errors[] = 'Team role must not exceed 50 characters.';
        }

        if (empty($errors)) {
            $checkMember = $pdo->prepare("
                SELECT member_id
                FROM members
                WHERE member_id = :id
            ");

            $checkMember->execute(['id' => $memberId]);

            if (!$checkMember->fetch()) {
                $errors[] = 'The selected member does not exist.';
            }
        }

        if (empty($errors)) {
            $checkExisting = $pdo->prepare("
                SELECT COUNT(*)
                FROM team_members
                WHERE team_id = :team_id
                  AND member_id = :member_id
            ");

            $checkExisting->execute([
                'team_id' => $teamId,
                'member_id' => $memberId
            ]);

            if ((int) $checkExisting->fetchColumn() > 0) {
                $errors[] = 'This member is already assigned to the team.';
            }
        }

        if (empty($errors)) {
            try {
                $insert = $pdo->prepare("
                    INSERT INTO team_members (
                        team_id,
                        member_id,
                        team_role
                    ) VALUES (
                        :team_id,
                        :member_id,
                        :team_role
                    )
                ");

                $insert->execute([
                    'team_id' => $teamId,
                    'member_id' => $memberId,
                    'team_role' => $teamRole
                ]);

                header('Location: view.php?id=' . $teamId . '&success=added');
                exit;

            } catch (PDOException $e) {
                error_log($e->getMessage());
                $errors[] = 'Unable to add the member. Please try again.';
            }
        }
    }

    // Remove a member from the team.
    if ($action === 'remove_member') {
        $memberId = filter_var(
            $_POST['member_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        if ($memberId && $memberId > 0) {
            $delete = $pdo->prepare("
                DELETE FROM team_members
                WHERE team_id = :team_id
                  AND member_id = :member_id
            ");

            $delete->execute([
                'team_id' => $teamId,
                'member_id' => $memberId
            ]);

            header('Location: view.php?id=' . $teamId . '&success=removed');
            exit;
        }

        $errors[] = 'Invalid member selection.';
    }
}

// Retrieve available members.
$membersStmt = $pdo->query("
    SELECT member_id, first_name, last_name
    FROM members
    ORDER BY first_name, last_name
");

$members = $membersStmt->fetchAll();

// Retrieve current team members.
$teamMembersStmt = $pdo->prepare("
    SELECT
        tm.member_id,
        tm.team_role,
        m.first_name,
        m.last_name,
        m.dlsu_email
    FROM team_members tm
    INNER JOIN members m ON tm.member_id = m.member_id
    WHERE tm.team_id = :team_id
    ORDER BY m.first_name, m.last_name
");

$teamMembersStmt->execute(['team_id' => $teamId]);
$teamMembers = $teamMembersStmt->fetchAll();

$pageTitle = 'Team Details';
$pageSubtitle = 'Manage team membership and responsibilities.';
$activeNav = 'teams';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="card card-pad">
    <div class="card-head">
        <h2><?= e($team['team_name']) ?></h2>
        <a href="index.php" class="btn btn-secondary">Back to Teams</a>
    </div>

    <div class="form-grid">
        <div class="field">
            <label>Team Name</label>
            <strong><?= e($team['team_name']) ?></strong>
        </div>

        <div class="field">
            <label>Related Event or Project</label>
            <strong><?= e($team['event_title'] ?? 'Unknown Event') ?></strong>
        </div>

        <div class="field">
            <label>Activity Type</label>
            <strong><?= e($team['event_type'] ?? 'Not specified') ?></strong>
        </div>

        <div class="field">
            <label>Number of Members</label>
            <strong><?= count($teamMembers) ?></strong>
        </div>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-error">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (($_GET['success'] ?? '') === 'added'): ?>
    <div class="alert alert-success">
        Member successfully added to the team!
    </div>
<?php elseif (($_GET['success'] ?? '') === 'removed'): ?>
    <div class="alert alert-success">
        Member successfully removed from the team.
    </div>
<?php endif; ?>

<div class="card card-pad">
    <div class="card-head">
        <h2>Add Team Member</h2>
    </div>

    <?php if (empty($members)): ?>
        <div class="empty">
            No registered members are available yet.
            Add member records before assigning people to this team.
        </div>
    <?php else: ?>
        <form method="POST">
            <input type="hidden" name="action" value="add_member">

            <div class="form-grid">
                <div class="field">
                    <label for="member_id">Select Member *</label>
                    <select name="member_id" id="member_id" required>
                        <option value="">Choose a member</option>

                        <?php foreach ($members as $member): ?>
                            <option value="<?= (int) $member['member_id'] ?>">
                                <?= e($member['first_name'] . ' ' . $member['last_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="team_role">Team Role *</label>
                    <input
                        type="text"
                        name="team_role"
                        id="team_role"
                        maxlength="50"
                        placeholder="e.g. Team Leader"
                        required
                    >
                </div>
            </div>

            <div style="margin-top: 20px;">
                <button type="submit" class="btn">Add Member</button>
            </div>
        </form>
    <?php endif; ?>
</div>

<div class="card card-pad">
    <div class="card-head">
        <h2>Team Members</h2>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Member Name</th>
                    <th>Email</th>
                    <th>Team Role</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if (empty($teamMembers)): ?>
                    <tr>
                        <td colspan="4" class="empty">
                            No members assigned to this team yet.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($teamMembers as $member): ?>
                        <tr>
                            <td>
                                <?= e($member['first_name'] . ' ' . $member['last_name']) ?>
                            </td>

                            <td><?= e($member['dlsu_email'] ?? '') ?></td>

                            <td><?= e($member['team_role']) ?></td>

                            <td>
                                <form method="POST"
                                    onsubmit="return confirm('Remove this member from the team?');">

                                    <input
                                        type="hidden"
                                        name="action"
                                        value="remove_member"
                                    >

                                    <input
                                        type="hidden"
                                        name="member_id"
                                        value="<?= (int) $member['member_id'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        class="btn btn-small btn-secondary"
                                    >
                                        Remove
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
