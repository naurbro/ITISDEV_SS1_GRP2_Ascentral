
<?php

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
 * Validate payment form data.
 */
function validate_payment_input(array $data): array
{
    $errors = [];

    $memberId = (int) ($data['member_id'] ?? 0);
    $termId = (int) ($data['term_id'] ?? 0);
    $amount = trim($data['amount'] ?? '');
    $paymentDate = trim($data['payment_date'] ?? '');
    $referenceNo = trim($data['reference_no'] ?? '');

    if ($memberId <= 0) {
        $errors[] = 'Please select a member.';
    }

    if ($termId <= 0) {
        $errors[] = 'Please select an academic term.';
    }

    if (!is_numeric($amount) || (float) $amount <= 0) {
        $errors[] = 'Payment amount must be greater than zero.';
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $paymentDate)) {
        $errors[] = 'Please enter a valid payment date.';
    } else {
        $date = DateTime::createFromFormat('!Y-m-d', $paymentDate);

        if (!$date || $date->format('Y-m-d') !== $paymentDate) {
            $errors[] = 'Please enter a valid payment date.';
        }
    }

    if (strlen($referenceNo) > 50) {
        $errors[] = 'Reference number must not exceed 50 characters.';
    }

    return $errors;
}
