
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/audit.php';
require_once __DIR__ . '/functions.php';

$currentUser = require_module_access($pdo, 'finance');

$paymentId = (int) ($_GET['id'] ?? 0);

if ($paymentId <= 0) {
    http_response_code(400);
    exit('Invalid payment ID.');
}

if (empty($_SESSION['payment_csrf'])) {
    $_SESSION['payment_csrf'] = bin2hex(random_bytes(32));
}

// Retrieve the existing payment.
$stmt = $pdo->prepare("
    SELECT *
    FROM fee_payments
    WHERE payment_id = ?
");
$stmt->execute([$paymentId]);
$payment = $stmt->fetch();

if (!$payment) {
    http_response_code(404);
    exit('Payment record not found.');
}

$members = get_payment_members($pdo);
$terms = get_payment_terms($pdo);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['payment_csrf'], $csrf)) {
        $errors[] = 'Invalid request. Please refresh the page.';
    } else {
        $errors = validate_payment_input($_POST);

        if (empty($errors)) {
            try {
                $memberId = (int) $_POST['member_id'];
                $termId = (int) $_POST['term_id'];
                $amount = number_format((float) $_POST['amount'], 2, '.', '');
                $paymentDate = $_POST['payment_date'];
                $referenceNo = trim($_POST['reference_no'] ?? '');

                $check = $pdo->prepare("
                    SELECT
                        (SELECT COUNT(*) FROM members
                         WHERE member_id = ? AND status = 'Active')
                        AS member_exists,
                        (SELECT COUNT(*) FROM terms
                         WHERE term_id = ?) AS term_exists
                ");
                $check->execute([$memberId, $termId]);
                $valid = $check->fetch();

                if (!$valid['member_exists'] || !$valid['term_exists']) {
                    throw new Exception('Selected member or academic term is invalid.');
                }

                $pdo->beginTransaction();

                // Lock the payment record while updating it.
                $lock = $pdo->prepare("
                    SELECT *
                    FROM fee_payments
                    WHERE payment_id = ?
                    FOR UPDATE
                ");
                $lock->execute([$paymentId]);
                $oldPayment = $lock->fetch();

                if (!$oldPayment) {
                    throw new Exception('Payment record no longer exists.');
                }

                $oldDetails = [
                    'member_id' => (int) $oldPayment['member_id'],
                    'term_id' => (int) $oldPayment['term_id'],
                    'amount' => $oldPayment['amount'],
                    'payment_date' => $oldPayment['payment_date'],
                    'reference_no' => $oldPayment['reference_no']
                ];

                $newDetails = [
                    'member_id' => $memberId,
                    'term_id' => $termId,
                    'amount' => $amount,
                    'payment_date' => $paymentDate,
                    'reference_no' => $referenceNo !== '' ? $referenceNo : null
                ];

                $update = $pdo->prepare("
                    UPDATE fee_payments
                    SET member_id = ?,
                        term_id = ?,
                        amount = ?,
                        payment_date = ?,
                        reference_no = ?
                    WHERE payment_id = ?
                ");

                $update->execute([
                    $memberId,
                    $termId,
                    $amount,
                    $paymentDate,
                    $referenceNo !== '' ? $referenceNo : null,
                    $paymentId
                ]);

                $details = json_encode([
                    'previous' => $oldDetails,
                    'new' => $newDetails
                ]);

                // Require a successful audit entry before committing.
                $logged = audit_log(
                    $pdo,
                    'PAYMENT_UPDATE',
                    'fee_payments',
                    $paymentId,
                    $details
                );

                if (!$logged) {
                    throw new Exception('Audit logging failed. The payment update was cancelled.');
                }

                $pdo->commit();

                header('Location: index.php?updated=1');
                exit;

            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }

                error_log('Payment update error: ' . $e->getMessage());

                $errors[] = $e instanceof PDOException
                    ? 'A database error occurred. Please try again.'
                    : $e->getMessage();
            }
        }
    }
}

$pageTitle = 'Edit Payment';
$pageSubtitle = 'Update an existing membership payment.';
$activeNav = '';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="card card-pad">
    <h2>Edit Payment #<?= e($paymentId) ?></h2>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="csrf_token"
               value="<?= e($_SESSION['payment_csrf']) ?>">

        <div class="field">
            <label for="member_id">Member</label>
            <select name="member_id" id="member_id" required>
                <?php foreach ($members as $member): ?>
                    <option value="<?= e($member['member_id']) ?>"
                        <?= (string)($_POST['member_id'] ?? $payment['member_id']) === (string)$member['member_id'] ? 'selected' : '' ?>>
                        <?= e($member['id_number'] . ' - ' .
                            $member['first_name'] . ' ' . $member['last_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="term_id">Academic Term</label>
            <select name="term_id" id="term_id" required>
                <?php foreach ($terms as $term): ?>
                    <option value="<?= e($term['term_id']) ?>"
                        <?= (string)($_POST['term_id'] ?? $payment['term_id']) === (string)$term['term_id'] ? 'selected' : '' ?>>
                        <?= e($term['academic_year'] . ' - Term ' . $term['term_no']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="field">
            <label for="amount">Payment Amount (₱)</label>
            <input type="number" name="amount" id="amount"
                   min="0.01" step="0.01"
                   value="<?= e($_POST['amount'] ?? $payment['amount']) ?>"
                   required>
        </div>

        <div class="field">
            <label for="payment_date">Payment Date</label>
            <input type="date" name="payment_date" id="payment_date"
                   value="<?= e($_POST['payment_date'] ?? $payment['payment_date']) ?>"
                   required>
        </div>

        <div class="field">
            <label for="reference_no">Reference Number (Optional)</label>
            <input type="text" name="reference_no" id="reference_no"
                   maxlength="50"
                   value="<?= e($_POST['reference_no'] ?? $payment['reference_no'] ?? '') ?>">
        </div>

        <button type="submit" class="btn">Update Payment</button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
