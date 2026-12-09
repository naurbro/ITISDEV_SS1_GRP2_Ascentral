
<?php

/**
 * Get the currently logged-in user's ID.
 */
if (!function_exists('current_user_id')) {
    function current_user_id(): int
    {
        return (int) ($_SESSION['user_id'] ?? 1);
    }
}

/**
 * Retrieve all payment records with member and term information.
 */
function get_payment_records(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT
            fp.payment_id,
            fp.member_id,
            fp.term_id,
            fp.amount,
            fp.payment_date,
            fp.reference_no,
            fp.recorded_by,
            fp.recorded_at,
            m.first_name,
            m.last_name,
            t.academic_year,
            t.term_no,
            u.email AS recorded_by_email
        FROM fee_payments fp
        INNER JOIN members m ON m.member_id = fp.member_id
        INNER JOIN terms t ON t.term_id = fp.term_id
        LEFT JOIN users u ON u.user_id = fp.recorded_by
        ORDER BY fp.payment_date DESC, fp.payment_id DESC
    ");

    return $stmt->fetchAll();
}

/**
 * Retrieve active members for the payment form.
 */
function get_payment_members(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT member_id, id_number, first_name, last_name
        FROM members
        WHERE status = 'Active'
        ORDER BY last_name, first_name
    ");

    return $stmt->fetchAll();
}

/**
 * Retrieve academic terms.
 */
function get_payment_terms(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT term_id, academic_year, term_no, membership_fee
        FROM terms
        ORDER BY academic_year DESC, term_no DESC
    ");

    return $stmt->fetchAll();
}

/**
 * Retrieve all academic terms, newest first.
 */
function all_terms(PDO $pdo): array
{
    return $pdo->query("
        SELECT *
        FROM terms
        ORDER BY start_date DESC
    ")->fetchAll();
}

/**
 * Select the requested term, the current term,
 * or the newest available term.
 */
function pick_term(array $terms, int $requested): ?array
{
    foreach ($terms as $term) {
        if ((int) $term['term_id'] === $requested) {
            return $term;
        }
    }

    $today = date('Y-m-d');

    foreach ($terms as $term) {
        if (
            isset($term['start_date'], $term['end_date']) &&
            $today >= $term['start_date'] &&
            $today <= $term['end_date']
        ) {
            return $term;
        }
    }

    return $terms[0] ?? null;
}

/**
 * Format an academic term label.
 */
function term_label(array $term): string
{
    return 'AY ' . $term['academic_year']
        . ' · Term ' . (int) $term['term_no'];
}

/**
 * Validate payment form data.
 *
 * Returns a list of validation error messages.
 */
function validate_payment_input(array $data): array
{
    $errors = [];

    $memberId = (int) ($data['member_id'] ?? 0);
    $termId = (int) ($data['term_id'] ?? 0);
    $amount = trim((string) ($data['amount'] ?? ''));
    $paymentDate = trim((string) ($data['payment_date'] ?? ''));
    $referenceNo = trim((string) ($data['reference_no'] ?? ''));

    if ($memberId <= 0) {
        $errors[] = 'Please select a member.';
    }

    if ($termId <= 0) {
        $errors[] = 'Please select an academic term.';
    }

    if (
        !preg_match('/^\d{1,8}(\.\d{1,2})?$/', $amount) ||
        (float) $amount <= 0
    ) {
        $errors[] = 'Payment amount must be greater than zero and have up to two decimal places.';
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $paymentDate)) {
        $errors[] = 'Please enter a valid payment date.';
    } else {
        $date = DateTime::createFromFormat('!Y-m-d', $paymentDate);

        if (!$date || $date->format('Y-m-d') !== $paymentDate) {
            $errors[] = 'Please enter a valid payment date.';
        } elseif ($paymentDate > date('Y-m-d')) {
            $errors[] = 'Payment date cannot be in the future.';
        }
    }

    if ($referenceNo === '' || strlen($referenceNo) > 50) {
        $errors[] = 'Please enter a reference number of up to 50 characters.';
    }

    return $errors;
}

/**
 * Validate payment data and check for duplicate payments.
 *
 * This helper is available for payment creation workflows
 * that need to prevent a member from paying twice for the same term.
 *
 * Returns field => message.
 */
function validate_payment(PDO $pdo, array $payment, int $termId): array
{
    $errors = [];

    $memberId = (int) ($payment['member_id'] ?? 0);
    $amount = trim((string) ($payment['amount'] ?? ''));
    $paymentDate = trim((string) ($payment['payment_date'] ?? ''));
    $referenceNo = trim((string) ($payment['reference_no'] ?? ''));

    $stmt = $pdo->prepare("
        SELECT 1
        FROM members
        WHERE member_id = ?
    ");
    $stmt->execute([$memberId]);

    if (!$stmt->fetch()) {
        $errors['member_id'] = 'Choose a valid member.';
    } else {
        $stmt = $pdo->prepare("
            SELECT 1
            FROM fee_payments
            WHERE member_id = ?
              AND term_id = ?
        ");
        $stmt->execute([$memberId, $termId]);

        if ($stmt->fetch()) {
            $errors['member_id'] =
                'This member already has a payment for this term.';
        }
    }

    if (
        !preg_match('/^\d{1,8}(\.\d{1,2})?$/', $amount) ||
        (float) $amount <= 0
    ) {
        $errors['amount'] =
            'Enter an amount greater than zero with up to two decimal places.';
    }

    $date = DateTime::createFromFormat('!Y-m-d', $paymentDate);

    if (!$date || $date->format('Y-m-d') !== $paymentDate) {
        $errors['payment_date'] = 'Enter a valid payment date.';
    } elseif ($paymentDate > date('Y-m-d')) {
        $errors['payment_date'] = 'Payment date cannot be in the future.';
    }

    if ($referenceNo === '' || strlen($referenceNo) > 50) {
        $errors['reference_no'] =
            'Enter a reference number of up to 50 characters.';
    }

    return $errors;
}
