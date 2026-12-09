
<?php

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/audit.php';
require_once __DIR__ . '/functions.php';

// Only authorized Finance Officers and Admins can access payments.
$currentUser = require_module_access($pdo, 'finance');

// Retrieve academic terms.
$terms = all_terms($pdo);
$term = pick_term($terms, (int) ($_GET['term'] ?? 0));

$termId = $term ? (int) $term['term_id'] : 0;
$view = ($_GET['view'] ?? '') === 'unpaid' ? 'unpaid' : 'paid';

// Initialize records.
$paid = [];
$unpaid = [];
$collected = 0;

// Retrieve payment and unpaid member information.
if ($term) {

    // Paid members for the selected term.
    $stmt = $pdo->prepare("
        SELECT
            p.payment_id,
            p.member_id,
            p.amount,
            p.payment_date,
            p.reference_no,
            p.recorded_by,
            m.id_number,
            m.first_name,
            m.last_name,
            u.email AS recorded_by_email
        FROM fee_payments p
        INNER JOIN members m
            ON m.member_id = p.member_id
        LEFT JOIN users u
            ON u.user_id = p.recorded_by
        WHERE p.term_id = ?
        ORDER BY m.last_name, m.first_name
    ");

    $stmt->execute([$termId]);
    $paid = $stmt->fetchAll();

    // Unpaid active members for the selected term.
    $stmt = $pdo->prepare("
        SELECT
            m.member_id,
            m.id_number,
            m.first_name,
            m.last_name,
            m.dlsu_email
        FROM members m
        LEFT JOIN fee_payments p
            ON p.member_id = m.member_id
            AND p.term_id = ?
        WHERE m.status = 'Active'
            AND p.payment_id IS NULL
        ORDER BY m.last_name, m.first_name
    ");

    $stmt->execute([$termId]);
    $unpaid = $stmt->fetchAll();

    // Calculate total collected.
    $collected = array_sum(array_column($paid, 'amount'));
}

// Flash messages.
$messages = [
    'added' => 'Payment successfully recorded.',
    'updated' => 'Payment successfully updated.'
];

$flash = $messages[$_GET['msg'] ?? ''] ?? null;

// Page settings.
$pageTitle = 'Finance & Payments';
$pageSubtitle = 'Track membership payments and outstanding balances.';
$activeNav = 'finance';

require_once __DIR__ . '/../../includes/header.php';
?>

<?php if ($flash): ?>
    <div class="alert alert-success">
        <?= e($flash) ?>
    </div>
<?php endif; ?>

<?php if (!$term): ?>

    <div class="card empty">
        <strong>No academic terms available.</strong>
        Add an academic term before recording membership payments.
    </div>

<?php else: ?>

    <!-- Payment Statistics -->
    <div class="stats">

        <div class="stat">
            <div>
                <span>Paid Members</span>
                <strong><?= count($paid) ?></strong>
            </div>
        </div>

        <div class="stat">
            <div>
                <span>Unpaid Members</span>
                <strong><?= count($unpaid) ?></strong>
            </div>
        </div>

        <div class="stat">
            <div>
                <span>Total Collected</span>
                <strong>
                    ₱<?= number_format((float) $collected, 2) ?>
                </strong>
            </div>
        </div>

    </div>

    <!-- Payment Records -->
    <div class="card">

        <div class="card-head">

            <form method="get" class="filters">

                <select name="term">

                    <?php foreach ($terms as $t): ?>

                        <option
                            value="<?= (int) $t['term_id'] ?>"
                            <?= (int) $t['term_id'] === $termId ? 'selected' : '' ?>
                        >
                            <?= e(term_label($t)) ?>
                        </option>

                    <?php endforeach; ?>

                </select>

                <select name="view">

                    <option
                        value="paid"
                        <?= $view === 'paid' ? 'selected' : '' ?>
                    >
                        Paid Members
                    </option>

                    <option
                        value="unpaid"
                        <?= $view === 'unpaid' ? 'selected' : '' ?>
                    >
                        Unpaid Members
                    </option>

                </select>

                <button type="submit" class="btn btn-secondary">
                    Show
                </button>

            </form>

            <a
                href="add.php?term=<?= $termId ?>"
                class="btn"
            >
                + Record Payment
            </a>

        </div>

        <?php if ($view === 'paid'): ?>

            <?php if (empty($paid)): ?>

                <div class="empty">
                    <strong>No payment records found.</strong>
                    Record the first membership payment for this term.
                </div>

            <?php else: ?>

                <div class="table-wrap">

                    <table>

                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>ID Number</th>
                                <th>Amount</th>
                                <th>Payment Date</th>
                                <th>Reference No.</th>
                                <th>Recorded By</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($paid as $payment): ?>

                                <tr>

                                    <td>
                                        <?= e(
                                            $payment['first_name'] . ' ' .
                                            $payment['last_name']
                                        ) ?>
                                    </td>

                                    <td class="mono">
                                        <?= e($payment['id_number']) ?>
                                    </td>

                                    <td class="mono">
                                        ₱<?= number_format(
                                            (float) $payment['amount'],
                                            2
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= e(
                                            date(
                                                'M j, Y',
                                                strtotime($payment['payment_date'])
                                            )
                                        ) ?>
                                    </td>

                                    <td class="mono">
                                        <?= e(
                                            $payment['reference_no'] ?? '—'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= e(
                                            $payment['recorded_by_email'] ?? 'Unknown'
                                        ) ?>
                                    </td>

                                    <td>
                                        <a
                                            href="edit.php?id=<?= (int) $payment['payment_id'] ?>"
                                            class="btn btn-secondary btn-small"
                                        >
                                            Edit
                                        </a>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        <?php else: ?>

            <?php if (empty($unpaid)): ?>

                <div class="empty">
                    <strong>Everyone has paid!</strong>
                    No active members are unpaid for this term.
                </div>

            <?php else: ?>

                <div class="table-wrap">

                    <table>

                        <thead>
                            <tr>
                                <th>Member</th>
                                <th>ID Number</th>
                                <th>DLSU Email</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($unpaid as $member): ?>

                                <tr>

                                    <td>
                                        <?= e(
                                            $member['first_name'] . ' ' .
                                            $member['last_name']
                                        ) ?>
                                    </td>

                                    <td class="mono">
                                        <?= e($member['id_number']) ?>
                                    </td>

                                    <td>
                                        <?= e($member['dlsu_email']) ?>
                                    </td>

                                    <td>
                                        <a
                                            href="add.php?term=<?= $termId ?>&member=<?= (int) $member['member_id'] ?>"
                                            class="btn btn-secondary btn-small"
                                        >
                                            Record Payment
                                        </a>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        <?php endif; ?>

    </div>

<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
