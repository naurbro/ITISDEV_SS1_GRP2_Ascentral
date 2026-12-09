<?php
// Member Records (US-03) and Membership Status (US-04): list, search, filter by status, counts.

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

$currentUser = require_module_access($pdo, 'members');

$search = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
if (!in_array($status, ['Active', 'Inactive'], true)) {
    $status = '';
}

// Build the query with prepared-statement placeholders
$sql = 'SELECT member_id, id_number, first_name, last_name, dlsu_email, contact_no, date_joined, status
        FROM members WHERE 1 = 1';
$params = [];
if ($search !== '') {
    $sql .= ' AND (id_number LIKE ? OR first_name LIKE ? OR last_name LIKE ? OR CONCAT(first_name, " ", last_name) LIKE ?)';
    $like = '%' . $search . '%';
    array_push($params, $like, $like, $like, $like);
}
if ($status !== '') {
    $sql .= ' AND status = ?';
    $params[] = $status;
}
$sql .= ' ORDER BY last_name, first_name';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$members = $stmt->fetchAll();

// Active / inactive counts for the whole organization
$counts = ['Active' => 0, 'Inactive' => 0];
foreach ($pdo->query('SELECT status, COUNT(*) AS total FROM members GROUP BY status') as $row) {
    $counts[$row['status']] = (int) $row['total'];
}

$messages = ['added' => 'Member added.', 'updated' => 'Member updated.'];
$flash = $messages[$_GET['msg'] ?? ''] ?? null;

$total = $counts['Active'] + $counts['Inactive'];

$pageTitle    = 'Members';
$pageSubtitle = 'Manage member records and membership status';
$activeNav    = 'members';
require_once __DIR__ . '/../../includes/header.php';

// Initials for the avatar circle, e.g. "Manolo Santiago" -> "MS"
$initials = fn(array $m) => strtoupper(mb_substr($m['first_name'], 0, 1) . mb_substr($m['last_name'], 0, 1));
?>
<?php if ($flash): ?><div class="alert alert-success"><?= e($flash) ?></div><?php endif; ?>

<div class="stats">
    <div class="stat">
        <div class="stat-icon gray"><svg viewBox="0 0 24 24"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.6 3.4-5.5 6.5-5.5s5.7 1.9 6.5 5.5"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8"/></svg></div>
        <div><span>Total members</span><strong><?= $total ?></strong></div>
    </div>
    <div class="stat">
        <div class="stat-icon green"><svg viewBox="0 0 24 24"><path d="M20 6L9 17l-5-5"/></svg></div>
        <div><span>Active</span><strong><?= $counts['Active'] ?></strong></div>
    </div>
    <div class="stat">
        <div class="stat-icon red"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M8 12h8"/></svg></div>
        <div><span>Inactive</span><strong><?= $counts['Inactive'] ?></strong></div>
    </div>
</div>

<div class="card">
    <div class="card-head">
        <form method="get" class="filters">
            <div class="search">
                <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                <input type="text" name="q" placeholder="Search name or ID number" value="<?= e($search) ?>">
            </div>
            <select name="status">
                <option value="">All statuses</option>
                <option value="Active" <?= $status === 'Active' ? 'selected' : '' ?>>Active</option>
                <option value="Inactive" <?= $status === 'Inactive' ? 'selected' : '' ?>>Inactive</option>
            </select>
            <button type="submit" class="btn btn-secondary">Filter</button>
            <?php if ($search !== '' || $status !== ''): ?><a href="index.php">Clear</a><?php endif; ?>
        </form>
        <a href="add.php" class="btn"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>Add member</a>
    </div>

    <?php if (!$members): ?>
        <div class="empty"><strong>No members found</strong>Try a different search or filter.</div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Member</th><th>ID number</th><th>Contact</th><th>Date joined</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                <?php foreach ($members as $m): ?>
                    <tr>
                        <td>
                            <div class="person">
                                <span class="avatar"><?= e($initials($m)) ?></span>
                                <span>
                                    <strong><?= e($m['first_name'] . ' ' . $m['last_name']) ?></strong>
                                    <small><?= e($m['dlsu_email']) ?></small>
                                </span>
                            </div>
                        </td>
                        <td class="mono"><?= e($m['id_number']) ?></td>
                        <td class="mono"><?= e($m['contact_no'] ?? '—') ?></td>
                        <td><?= e(date('M j, Y', strtotime($m['date_joined']))) ?></td>
                        <td><span class="badge <?= $m['status'] === 'Active' ? 'badge-active' : 'badge-inactive' ?>"><?= e($m['status']) ?></span></td>
                        <td><a href="edit.php?id=<?= (int) $m['member_id'] ?>" class="btn btn-secondary btn-small">Edit</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
