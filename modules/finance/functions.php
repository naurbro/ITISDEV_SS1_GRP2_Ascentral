<?php
// Shared helpers for the Membership Fee pages.

// Until login is built, records are saved under the admin account (user_id 1).
if (!function_exists('current_user_id')) {
    function current_user_id(): int
    {
        return (int) ($_SESSION['user_id'] ?? 1);
    }
}

// All terms, newest first.
function all_terms(PDO $pdo): array
{
    return $pdo->query('SELECT * FROM terms ORDER BY start_date DESC')->fetchAll();
}

// The requested term; otherwise the term that includes today; otherwise the newest.
function pick_term(array $terms, int $requested): ?array
{
    foreach ($terms as $t) {
        if ((int) $t['term_id'] === $requested) {
            return $t;
        }
    }
    $today = date('Y-m-d');
    foreach ($terms as $t) {
        if ($today >= $t['start_date'] && $today <= $t['end_date']) {
            return $t;
        }
    }
    return $terms[0] ?? null;
}

function term_label(array $t): string
{
    return 'AY ' . $t['academic_year'] . ' · Term ' . (int) $t['term_no'];
}

// Returns field => message; empty means valid.
function validate_payment(PDO $pdo, array $p, int $termId): array
{
    $errors = [];

    $stmt = $pdo->prepare('SELECT 1 FROM members WHERE member_id = ?');
    $stmt->execute([(int) $p['member_id']]);
    if (!$stmt->fetch()) {
        $errors['member_id'] = 'Choose a member.';
    } else {
        $stmt = $pdo->prepare('SELECT 1 FROM fee_payments WHERE member_id = ? AND term_id = ?');
        $stmt->execute([(int) $p['member_id'], $termId]);
        if ($stmt->fetch()) {
            $errors['member_id'] = 'This member already has a payment for this term.';
        }
    }

    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $p['amount']) || (float) $p['amount'] <= 0) {
        $errors['amount'] = 'Enter an amount greater than 0 (up to 2 decimal places).';
    }

    $date = DateTime::createFromFormat('Y-m-d', $p['payment_date']);
    if (!$date || $date->format('Y-m-d') !== $p['payment_date']) {
        $errors['payment_date'] = 'Enter a valid date.';
    } elseif ($p['payment_date'] > date('Y-m-d')) {
        $errors['payment_date'] = 'Payment date cannot be in the future.';
    }

    if ($p['reference_no'] === '' || mb_strlen($p['reference_no']) > 50) {
        $errors['reference_no'] = 'Enter a reference number (up to 50 characters).';
    }

    return $errors;
}
