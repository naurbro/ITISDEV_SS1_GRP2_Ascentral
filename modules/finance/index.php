<?php
// Membership Fee Tracking: paid and unpaid members for each term.
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/functions.php';

$terms  = all_terms($pdo);
$term   = pick_term($terms, (int) ($_GET['term'] ?? 0));
$termId = $term ? (int) $term['term_id'] : 0;
$view   = ($_GET['view'] ?? '') === 'unpaid' ? 'unpaid' : 'paid';

// Remove a wrongly recorded payment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare('DELETE FROM fee_payments WHERE payment_id = ? AND term_id = ?');
    $stmt->execute([(int) ($_POST['payment_id'] ?? 0), $termId]);
    header('Location: index.php?term=' . $termId . '&msg=removed');
    exit;
}

$stmt = $pdo->prepare(
    'SELECT p.payment_id, p.amount, p.payment_date, p.reference_no,
            m.id_number, m.first_name, m.last_name
     FROM fee_payments p
     JOIN members m ON m.member_id = p.member_id
     WHERE p.term_id = ?
     ORDER BY m.last_name, m.first_name'
);
$stmt->execute([$termId]);
$paid = $stmt->fetchAll();

// Unpaid = active members with no payment row for this term
$stmt = $pdo->prepare(
    "SELECT m.member_id, m.id_number, m.first_name, m.last_name, m.dlsu_email
     FROM members m
     LEFT JOIN fee_payments p ON p.member_id = m.member_id AND p.term_id = ?
     WHERE m.status = 'Active' AND p.payment_id IS NULL
     ORDER BY m.last_name, m.first_name"
);
$stmt->execute([$termId]);
$unpaid = $stmt->fetchAll();

$collected = array_sum(array_column($paid, 'amount'));

$messages = ['added' => 'Payment recorded.', 'removed' => 'Payment removed.'];
$flash = $messages[$_GET['msg'] ?? ''] ?? null;

$pageTitle    = 'Membership Fees';
$pageSubtitle = 'Track who has paid for each term';
$activeNav    = 'finance';
require_once __DIR__ . '/../../includes/header.php';
?>
<?php if ($flash): ?><div class="alert alert-success"><?= e($flash) ?></div><?php endif; ?>

<?php if (!$term): ?>
    <div class="card empty"><strong>No terms set up yet</strong>Add a term in the database first.</div>
<?php else: ?>
<div class="stats">
    <div class="stat"><div><span>Paid</span><strong><?= count($paid) ?></strong></div></div>
    <div class="stat"><div><span>Unpaid (active members)</span><strong><?= count($unpaid) ?></strong></div></div>
    <div class="stat"><div><span>Total collected</span><strong>₱<?= number_format($collected, 2) ?></strong></div></div>
</div>

<div class="card">
    <div class="card-head">
        <form method="get" class="filters">
            <select name="term">
                <?php foreach ($terms as $t): ?>
                    <option value="<?= (int) $t['term_id'] ?>" <?= (int) $t['term_id'] === $termId ? 'selected' : '' ?>><?= e(term_label($t)) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="view">
                <option value="paid" <?= $view === 'paid' ? 'selected' : '' ?>>Paid members</option>
                <option value="unpaid" <?= $view === 'unpaid' ? 'selected' : '' ?>>Unpaid members</option>
            </select>
            <button type="submit" class="btn btn-secondary">Show</button>
        </form>
        <a href="add.php?term=<?= $termId ?>" class="btn">Record payment</a>
    </div>

    <?php if ($view === 'paid' && !$paid): ?>
        <div class="empty"><strong>No payments yet</strong>Record the first payment for this term.</div>
    <?php elseif ($view === 'unpaid' && !$unpaid): ?>
        <div class="empty"><strong>Everyone has paid</strong>No active members are unpaid for this term.</div>
    <?php elseif ($view === 'paid'): ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Member</th><th>ID number</th><th>Amount</th><th>Date paid</th><th>Reference no.</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($paid as $p): ?>
                    <tr>
                        <td><?= e($p['first_name'] . ' ' . $p['last_name']) ?></td>
                        <td class="mono"><?= e($p['id_number']) ?></td>
                        <td class="mono">₱<?= number_format((float) $p['amount'], 2) ?></td>
                        <td><?= e(date('M j, Y', strtotime($p['payment_date']))) ?></td>
                        <td class="mono"><?= e($p['reference_no'] ?? '—') ?></td>
                        <td>
                            <form method="post" action="index.php?term=<?= $termId ?>" onsubmit="return confirm('Remove this payment?');">
                                <input type="hidden" name="payment_id" value="<?= (int) $p['payment_id'] ?>">
                                <button type="submit" class="link-btn danger">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Member</th><th>ID number</th><th>DLSU email</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($unpaid as $m): ?>
                    <tr>
                        <td><?= e($m['first_name'] . ' ' . $m['last_name']) ?></td>
                        <td class="mono"><?= e($m['id_number']) ?></td>
                        <td><?= e($m['dlsu_email']) ?></td>
                        <td><a href="add.php?term=<?= $termId ?>&member=<?= (int) $m['member_id'] ?>" class="btn btn-secondary btn-small">Record payment</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
