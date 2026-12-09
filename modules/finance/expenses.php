<?php
// Expense Management: list expenses, filter by category and date range.
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/audit.php';
require_once __DIR__ . '/expense_functions.php';

// Only Finance Officers and Admins can manage expenses.
$currentUser = require_module_access($pdo, 'finance');

if (empty($_SESSION['expense_csrf'])) {
    $_SESSION['expense_csrf'] = bin2hex(random_bytes(32));
}
$csrfOk = fn() => hash_equals($_SESSION['expense_csrf'], $_POST['csrf_token'] ?? '');

$categories = expense_categories($pdo);
$category   = (int) ($_GET['category'] ?? 0);
$from       = trim($_GET['from'] ?? '');
$to         = trim($_GET['to'] ?? '');
$validDate  = fn(string $d) => ($dt = DateTime::createFromFormat('Y-m-d', $d)) && $dt->format('Y-m-d') === $d;
if (!$validDate($from)) { $from = ''; }
if (!$validDate($to))   { $to = ''; }

// Delete a wrongly recorded expense (and its receipt file)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $csrfOk()) {
    $id = (int) ($_POST['expense_id'] ?? 0);
    $stmt = $pdo->prepare('SELECT receipt_path FROM expenses WHERE expense_id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if ($row) {
        $pdo->prepare('DELETE FROM expenses WHERE expense_id = ?')->execute([$id]);
        audit_log($pdo, 'DELETE_EXPENSE', 'expenses', $id, 'Expense removed');
        if ($row['receipt_path'] && str_starts_with($row['receipt_path'], 'assets/uploads/receipts/')) {
            @unlink(__DIR__ . '/../../' . $row['receipt_path']);
        }
    }
    header('Location: expenses.php?msg=removed');
    exit;
}

$sql = 'SELECT x.expense_id, x.amount, x.expense_date, x.description, x.receipt_path, c.category_name
        FROM expenses x JOIN expense_categories c ON c.category_id = x.category_id
        WHERE 1 = 1';
$params = [];
if ($category > 0) { $sql .= ' AND x.category_id = ?'; $params[] = $category; }
if ($from !== '')  { $sql .= ' AND x.expense_date >= ?'; $params[] = $from; }
if ($to !== '')    { $sql .= ' AND x.expense_date <= ?'; $params[] = $to; }
$sql .= ' ORDER BY x.expense_date DESC, x.expense_id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$expenses = $stmt->fetchAll();
$total = array_sum(array_column($expenses, 'amount'));
$filtered = $category > 0 || $from !== '' || $to !== '';

$messages = ['added' => 'Expense recorded.', 'removed' => 'Expense removed.'];
$flash = $messages[$_GET['msg'] ?? ''] ?? null;

$pageTitle    = 'Expenses';
$pageSubtitle = 'Record and review organization expenses';
$activeNav    = 'expenses';
require_once __DIR__ . '/../../includes/header.php';
?>
<?php if ($flash): ?><div class="alert alert-success"><?= e($flash) ?></div><?php endif; ?>

<div class="stats">
    <div class="stat"><div><span><?= $filtered ? 'Total (filtered)' : 'Total expenses' ?></span><strong>₱<?= number_format($total, 2) ?></strong></div></div>
    <div class="stat"><div><span>Expenses shown</span><strong><?= count($expenses) ?></strong></div></div>
</div>

<div class="card">
    <div class="card-head">
        <form method="get" class="filters">
            <select name="category">
                <option value="0">All categories</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['category_id'] ?>" <?= (int) $c['category_id'] === $category ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="date" name="from" value="<?= e($from) ?>" title="From date" style="width:auto">
            <input type="date" name="to" value="<?= e($to) ?>" title="To date" style="width:auto">
            <button type="submit" class="btn btn-secondary">Filter</button>
            <?php if ($filtered): ?><a href="expenses.php">Clear</a><?php endif; ?>
        </form>
        <a href="expense_add.php" class="btn">Add expense</a>
    </div>

    <?php if (!$expenses): ?>
        <div class="empty"><strong>No expenses found</strong><?= $filtered ? 'Try a different filter.' : 'Add the first expense.' ?></div>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date</th><th>Category</th><th>Description</th><th>Amount</th><th>Receipt</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($expenses as $x): ?>
                    <tr>
                        <td><?= e(date('M j, Y', strtotime($x['expense_date']))) ?></td>
                        <td><span class="badge badge-plain"><?= e($x['category_name']) ?></span></td>
                        <td><?= e($x['description']) ?></td>
                        <td class="mono">₱<?= number_format((float) $x['amount'], 2) ?></td>
                        <td>
                            <?php if ($x['receipt_path']): ?>
                                <a href="<?= BASE_URL . '/' . e($x['receipt_path']) ?>" target="_blank" rel="noopener">View</a>
                            <?php else: ?><span class="muted">—</span><?php endif; ?>
                        </td>
                        <td>
                            <form method="post" onsubmit="return confirm('Remove this expense?');">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['expense_csrf']) ?>">
                                <input type="hidden" name="expense_id" value="<?= (int) $x['expense_id'] ?>">
                                <button type="submit" class="link-btn danger">Remove</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
