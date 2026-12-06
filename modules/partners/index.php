<?php
// Partner Records (US-09) list + Deadline Reminders.
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/functions.php';

$search = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
if (!in_array($status, ['Active', 'Ended'], true)) {
    $status = '';
}

$sql = "SELECT p.partner_id, p.partner_name, p.partner_type, p.contact_person, p.contact_email, p.status, p.end_date,
               SUM(d.status = 'Pending') AS pending,
               SUM(d.status = 'Pending' AND d.due_date < CURDATE()) AS overdue
        FROM partners p
        LEFT JOIN deliverables d ON d.partner_id = p.partner_id
        WHERE 1 = 1";
$params = [];
if ($search !== '') {
    $sql .= ' AND (p.partner_name LIKE ? OR p.contact_person LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($status !== '') {
    $sql .= ' AND p.status = ?';
    $params[] = $status;
}
$sql .= ' GROUP BY p.partner_id ORDER BY p.status, p.partner_name';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$partners = $stmt->fetchAll();

// Summary numbers
$stats = $pdo->query(
    "SELECT
        (SELECT COUNT(*) FROM partners WHERE status = 'Active') AS active_partners,
        (SELECT COUNT(*) FROM deliverables WHERE status = 'Pending') AS pending,
        (SELECT COUNT(*) FROM deliverables WHERE status = 'Pending' AND due_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)) AS due_soon,
        (SELECT COUNT(*) FROM deliverables WHERE status = 'Pending' AND due_date < CURDATE()) AS overdue"
)->fetch();

// Deadline reminders: pending deliverables that are overdue or due within 7 days
$reminders = $pdo->query(
    "SELECT d.deliverable_id, d.description, d.due_date, d.status, p.partner_id, p.partner_name
     FROM deliverables d
     JOIN partners p ON p.partner_id = d.partner_id
     WHERE d.status = 'Pending' AND d.due_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY)
     ORDER BY d.due_date"
)->fetchAll();

$messages = ['added' => 'Partner added.', 'updated' => 'Partner updated.'];
$flash = $messages[$_GET['msg'] ?? ''] ?? null;

$pageTitle    = 'Partners';
$pageSubtitle = 'Partner records, deliverables, and upcoming deadlines';
$activeNav    = 'partners';
require_once __DIR__ . '/../../includes/header.php';
?>
<?php if ($flash): ?><div class="alert alert-success"><?= e($flash) ?></div><?php endif; ?>

<div class="stats">
    <div class="stat">
        <div class="stat-icon green"><svg viewBox="0 0 24 24"><path d="M8 13l-3.5-3.5a2.1 2.1 0 0 1 0-3l1-1a2.1 2.1 0 0 1 3 0L12 8"/><path d="M16 11l3.5 3.5a2.1 2.1 0 0 1 0 3l-1 1a2.1 2.1 0 0 1-3 0L12 16"/><path d="M8.5 15.5l7-7"/></svg></div>
        <div><span>Active partners</span><strong><?= (int) $stats['active_partners'] ?></strong></div>
    </div>
    <div class="stat">
        <div class="stat-icon gray"><svg viewBox="0 0 24 24"><rect x="4" y="4" width="16" height="16" rx="3"/><path d="M8 12h8M8 8h8M8 16h5"/></svg></div>
        <div><span>Pending deliverables</span><strong><?= (int) $stats['pending'] ?></strong></div>
    </div>
    <div class="stat">
        <div class="stat-icon amber"><svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></div>
        <div><span>Due in 7 days</span><strong><?= (int) $stats['due_soon'] ?></strong></div>
    </div>
    <div class="stat">
        <div class="stat-icon red"><svg viewBox="0 0 24 24"><path d="M12 3l9.5 17h-19z"/><path d="M12 10v4M12 17.5v.01"/></svg></div>
        <div><span>Overdue</span><strong><?= (int) $stats['overdue'] ?></strong></div>
    </div>
</div>

<div class="two-col">
    <div class="card">
        <div class="card-head">
            <form method="get" class="filters">
                <div class="search">
                    <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/></svg>
                    <input type="text" name="q" placeholder="Search partner or contact" value="<?= e($search) ?>">
                </div>
                <select name="status">
                    <option value="">All statuses</option>
                    <option value="Active" <?= $status === 'Active' ? 'selected' : '' ?>>Active</option>
                    <option value="Ended" <?= $status === 'Ended' ? 'selected' : '' ?>>Ended</option>
                </select>
                <button type="submit" class="btn btn-secondary">Filter</button>
                <?php if ($search !== '' || $status !== ''): ?><a href="index.php">Clear</a><?php endif; ?>
            </form>
            <a href="add.php" class="btn"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>Add partner</a>
        </div>

        <?php if (!$partners): ?>
            <div class="empty"><strong>No partners found</strong>Add a partner or try a different search.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Partner</th><th>Type</th><th>Deliverables</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($partners as $p): ?>
                        <tr>
                            <td>
                                <strong><?= e($p['partner_name']) ?></strong><br>
                                <small class="muted"><?= e($p['contact_person'] ?: 'No contact person') ?></small>
                            </td>
                            <td><span class="badge badge-plain"><?= e($p['partner_type']) ?></span></td>
                            <td>
                                <?= (int) $p['pending'] ?> pending
                                <?php if ((int) $p['overdue'] > 0): ?><br><span class="due overdue"><?= (int) $p['overdue'] ?> overdue</span><?php endif; ?>
                            </td>
                            <td><span class="badge <?= $p['status'] === 'Active' ? 'badge-active' : 'badge-ended' ?>"><?= e($p['status']) ?></span></td>
                            <td><a href="view.php?id=<?= (int) $p['partner_id'] ?>" class="btn btn-secondary btn-small">View</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <aside class="card">
        <div class="panel-title">
            <h2>Upcoming deadlines</h2>
            <span class="badge badge-plain"><?= count($reminders) ?></span>
        </div>
        <?php if (!$reminders): ?>
            <div class="empty"><strong>All caught up</strong>Nothing due in the next 7 days.</div>
        <?php else: ?>
            <ul class="reminders">
                <?php foreach ($reminders as $r): [$state, $label] = due_state($r['due_date'], $r['status']); ?>
                    <li>
                        <span>
                            <strong><?= e($r['description']) ?></strong>
                            <small><a href="view.php?id=<?= (int) $r['partner_id'] ?>"><?= e($r['partner_name']) ?></a></small>
                        </span>
                        <span class="due <?= $state ?>"><?= e($label) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </aside>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
