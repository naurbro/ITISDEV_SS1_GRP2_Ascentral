<?php
// Officer Directory: lists the current term's active officers, grouped by branch, plus full historical archive.
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';

$currentUser = require_module_access($pdo, 'members');

// Ensure officer_terms has is_active column in case this page loads before Officer Turnover
try {
    $pdo->exec("ALTER TABLE officer_terms ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1");
} catch (Throwable $e) {
    // Column already exists
}

// Current term = the term that includes today; if none, the most recent term
$term = $pdo->query('SELECT * FROM terms WHERE CURDATE() BETWEEN start_date AND end_date ORDER BY start_date DESC LIMIT 1')->fetch()
     ?: $pdo->query('SELECT * FROM terms ORDER BY start_date DESC LIMIT 1')->fetch();

$officers = [];
if ($term) {
    $stmt = $pdo->prepare(
        'SELECT o.position, b.branch_name, m.first_name, m.last_name, m.dlsu_email, m.contact_no
         FROM officer_terms o
         JOIN members m       ON m.member_id = o.member_id
         LEFT JOIN branches b ON b.branch_id = o.branch_id
         WHERE o.term_id = ?
           AND o.is_active = 1
         ORDER BY b.branch_id IS NOT NULL, b.branch_id, o.position, m.last_name'
    );
    $stmt->execute([$term['term_id']]);
    $officers = $stmt->fetchAll();
}

// Group by branch; officers without a branch belong to the Executive Board
$groups = [];
foreach ($officers as $o) {
    $groups[$o['branch_name'] ?? 'Executive Board'][] = $o;
}

// Full history of past / stepped-down officers and previous terms
$pastOfficers = $pdo->query(
    'SELECT
        ot.officer_term_id,
        ot.is_active,
        t.academic_year,
        t.term_no,
        b.branch_name,
        ot.position,
        m.id_number,
        m.first_name,
        m.last_name,
        m.dlsu_email
     FROM officer_terms ot
     INNER JOIN terms t   ON t.term_id = ot.term_id
     INNER JOIN members m ON m.member_id = ot.member_id
     LEFT JOIN branches b ON b.branch_id = ot.branch_id
     WHERE ot.is_active = 0' . ($term ? ' OR ot.term_id != ' . (int) $term['term_id'] : '') . '
     ORDER BY t.start_date DESC, t.term_no DESC, b.branch_id IS NULL DESC, b.branch_id, ot.position, m.last_name'
)->fetchAll();

$initials = fn(array $m) => strtoupper(mb_substr($m['first_name'], 0, 1) . mb_substr($m['last_name'], 0, 1));
$flash = ($_GET['msg'] ?? '') === 'added' ? 'Officer added.' : null;

$pageTitle    = 'Officer Directory';
$pageSubtitle = 'Current officers by branch and historical officer records';
$activeNav    = 'officers';
require_once __DIR__ . '/../../includes/header.php';
?>
<?php if ($flash): ?><div class="alert alert-success"><?= e($flash) ?></div><?php endif; ?>

<div class="page-head">
    <?php if ($term): ?>
        <span class="term-chip">AY <?= e($term['academic_year']) ?> · Term <?= (int) $term['term_no'] ?></span>
    <?php else: ?>
        <span class="muted">No terms set up yet.</span>
    <?php endif; ?>
    <a href="officer_add.php" class="btn"><svg viewBox="0 0 24 24"><path d="M12 5v14M5 12h14"/></svg>Add officer</a>
</div>

<?php if (!$officers): ?>
    <div class="card empty"><strong>No active officers listed for this term</strong>Add officers to build the directory.</div>
<?php else: ?>
    <div class="branch-grid">
    <?php foreach ($groups as $branch => $list): ?>
        <section class="branch-block">
            <h2 class="branch-title"><?= e($branch) ?> <span class="count"><?= count($list) ?></span></h2>
            <div class="officer-grid">
                <?php foreach ($list as $o): ?>
                    <div class="officer-card <?= $branch === 'Executive Board' ? 'exec' : '' ?>">
                        <span class="avatar"><?= e($initials($o)) ?></span>
                        <span>
                            <strong><?= e($o['first_name'] . ' ' . $o['last_name']) ?></strong>
                            <span class="role"><?= e($o['position']) ?></span>
                            <small><?= e($o['dlsu_email']) ?></small>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="card card-pad" style="margin-top: 28px;">
    <h2>Officer History</h2>
    <p>Archive of previous officers and completed terms.</p>

    <div style="overflow-x: auto;">
        <table>
            <thead>
                <tr>
                    <th>Term</th>
                    <th>Branch</th>
                    <th>Position</th>
                    <th>Officer Name</th>
                    <th>ID Number</th>
                    <th>Email</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$pastOfficers): ?>
                    <tr><td colspan="7">No previous officer records yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($pastOfficers as $past): ?>
                        <tr>
                            <td>AY <?= e($past['academic_year']) ?> · Term <?= (int) $past['term_no'] ?></td>
                            <td><?= e($past['branch_name'] ?? 'Executive Board') ?></td>
                            <td><?= e($past['position']) ?></td>
                            <td><?= e($past['first_name'] . ' ' . $past['last_name']) ?></td>
                            <td><?= e($past['id_number']) ?></td>
                            <td><?= e($past['dlsu_email']) ?></td>
                            <td><?= (int) $past['is_active'] === 1 ? 'Completed Term' : 'Stepped Down' ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>