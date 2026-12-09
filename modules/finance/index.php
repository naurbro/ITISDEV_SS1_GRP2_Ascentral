
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/audit.php';
require_once __DIR__ . '/functions.php';

// Only authorized Finance Officers and Admins can access payments.
$currentUser = require_module_access($pdo, 'finance');

$payments = get_payment_records($pdo);

$pageTitle = 'Finance & Payments';
$pageSubtitle = 'Manage membership payment records.';
$activeNav = '';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="card card-pad">
    <div style="display:flex; justify-content:space-between;
                align-items:center; gap:16px; flex-wrap:wrap;">

        <div>
            <h2>Payment Records</h2>
            <p>View and manage member membership payments.</p>
        </div>

        <a href="add.php" class="btn">
            + Record Payment
        </a>
    </div>

    <div style="overflow-x:auto; margin-top:20px;">
        <table>
            <thead>
                <tr>
                    <th>Payment ID</th>
                    <th>Member</th>
                    <th>Academic Year</th>
                    <th>Term</th>
                    <th>Amount</th>
                    <th>Payment Date</th>
                    <th>Reference No.</th>
                    <th>Recorded By</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if (empty($payments)): ?>
                    <tr>
                        <td colspan="9" style="text-align:center;">
                            No payment records found.
                        </td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($payments as $payment): ?>
                        <tr>
                            <td>
                                <?= e($payment['payment_id']) ?>
                            </td>

                            <td>
                                <?= e($payment['first_name'] . ' ' . $payment['last_name']) ?>
                            </td>

                            <td>
                                <?= e($payment['academic_year']) ?>
                            </td>

                            <td>
                                <?= e($payment['term_no']) ?>
                            </td>

                            <td>
                                ₱<?= number_format((float)$payment['amount'], 2) ?>
                            </td>

                            <td>
                                <?= e($payment['payment_date']) ?>
                            </td>

                            <td>
                                <?= e($payment['reference_no'] ?? '—') ?>
                            </td>

                            <td>
                                <?= e($payment['recorded_by_email'] ?? 'Unknown') ?>
                            </td>

                            <td>
                                <a href="edit.php?id=<?= e($payment['payment_id']) ?>"
                                   class="btn">
                                    Edit
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
