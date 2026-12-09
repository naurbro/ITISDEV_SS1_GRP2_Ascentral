<?php
// Record an expense, with an optional receipt (JPG, PNG, or PDF, up to 5 MB).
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
$expense = ['category_id' => '', 'amount' => '', 'expense_date' => date('Y-m-d'), 'description' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($expense) as $field) {
        $expense[$field] = trim($_POST[$field] ?? '');
    }
    $errors = validate_expense($pdo, $expense);
    if (!$csrfOk()) {
        $errors['description'] = 'Invalid request. Please refresh the page.';
    }
    [$receiptError, $ext] = check_receipt($_FILES['receipt'] ?? []);
    if ($receiptError) {
        $errors['receipt'] = $receiptError;
    }

    if (!$errors) {
        $path = $ext ? save_receipt($_FILES['receipt'], $ext) : null;
        $stmt = $pdo->prepare(
            'INSERT INTO expenses (category_id, amount, expense_date, description, receipt_path, recorded_by)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int) $expense['category_id'], $expense['amount'], $expense['expense_date'],
            $expense['description'], $path, (int) $currentUser['user_id'],
        ]);
        audit_log($pdo, 'ADD_EXPENSE', 'expenses', (int) $pdo->lastInsertId(), 'Expense of PHP ' . $expense['amount'] . ' recorded');
        header('Location: expenses.php?msg=added');
        exit;
    }
}

$err = fn(string $f) => isset($errors[$f]) ? '<div class="field-error">' . e($errors[$f]) . '</div>' : '';
$cls = fn(string $f) => isset($errors[$f]) ? 'field has-error' : 'field';

$pageTitle    = 'Add expense';
$pageSubtitle = 'Record money spent by the organization';
$activeNav    = 'expenses';
require_once __DIR__ . '/../../includes/header.php';
?>
<?php if ($errors): ?><div class="alert alert-error">Please fix the highlighted fields.</div><?php endif; ?>

<form method="post" enctype="multipart/form-data" class="card card-pad" novalidate>
    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['expense_csrf']) ?>">
    <div class="form-grid">
        <div class="<?= $cls('category_id') ?>">
            <label for="category_id">Category</label>
            <select id="category_id" name="category_id">
                <option value="">Choose a category…</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int) $c['category_id'] ?>" <?= (string) $c['category_id'] === (string) $expense['category_id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?= $err('category_id') ?>
        </div>
        <div class="<?= $cls('amount') ?>">
            <label for="amount">Amount (₱)</label>
            <input type="number" id="amount" name="amount" step="0.01" min="0.01" value="<?= e($expense['amount']) ?>">
            <?= $err('amount') ?>
        </div>
        <div class="<?= $cls('expense_date') ?>">
            <label for="expense_date">Date</label>
            <input type="date" id="expense_date" name="expense_date" max="<?= date('Y-m-d') ?>" value="<?= e($expense['expense_date']) ?>">
            <?= $err('expense_date') ?>
        </div>
        <div class="<?= $cls('receipt') ?>">
            <label for="receipt">Receipt <span class="muted">(optional, JPG/PNG/PDF, max 5 MB)</span></label>
            <input type="file" id="receipt" name="receipt" accept=".jpg,.jpeg,.png,.pdf,image/jpeg,image/png,application/pdf">
            <?= $err('receipt') ?>
        </div>
        <div class="<?= $cls('description') ?> full">
            <label for="description">Description</label>
            <input type="text" id="description" name="description" maxlength="255" placeholder="What was this expense for?" value="<?= e($expense['description']) ?>">
            <?= $err('description') ?>
        </div>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn">Add expense</button>
        <a href="expenses.php" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
