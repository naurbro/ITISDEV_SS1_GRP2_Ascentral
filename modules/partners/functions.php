<?php
// Shared helpers for the Partners pages.

// Until login is built, records are saved under the admin account (user_id 1).
// Once login exists, this should return the logged-in user's ID from the session.
function current_user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 1);
}

function partner_input(array $source): array
{
    return [
        'partner_name'    => trim($source['partner_name'] ?? ''),
        'partner_type'    => $source['partner_type'] ?? 'Organization',
        'contact_person'  => trim($source['contact_person'] ?? ''),
        'contact_email'   => strtolower(trim($source['contact_email'] ?? '')),
        'contact_no'      => trim($source['contact_no'] ?? ''),
        'agreement_terms' => trim($source['agreement_terms'] ?? ''),
        'start_date'      => trim($source['start_date'] ?? ''),
        'end_date'        => trim($source['end_date'] ?? ''),
        'status'          => $source['status'] ?? 'Active',
    ];
}

function valid_date(string $value): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return $d && $d->format('Y-m-d') === $value;
}

// Returns field => message; empty means valid.
function validate_partner(PDO $pdo, array $p, ?int $excludeId = null): array
{
    $errors = [];

    if ($p['partner_name'] === '' || mb_strlen($p['partner_name']) > 150) {
        $errors['partner_name'] = 'Enter the partner name (up to 150 characters).';
    }
    if (!in_array($p['partner_type'], ['Organization', 'Company'], true)) {
        $errors['partner_type'] = 'Choose Organization or Company.';
    }
    if (mb_strlen($p['contact_person']) > 100) {
        $errors['contact_person'] = 'Contact person can be up to 100 characters.';
    }
    if ($p['contact_email'] !== '' && !filter_var($p['contact_email'], FILTER_VALIDATE_EMAIL)) {
        $errors['contact_email'] = 'Enter a valid email address.';
    }
    if ($p['contact_no'] !== '' && !preg_match('/^[0-9+\-\s()]{7,15}$/', $p['contact_no'])) {
        $errors['contact_no'] = 'Contact number can only have digits, spaces, +, - or brackets (7 to 15 characters).';
    }
    if ($p['start_date'] !== '' && !valid_date($p['start_date'])) {
        $errors['start_date'] = 'Enter a valid date.';
    }
    if ($p['end_date'] !== '' && !valid_date($p['end_date'])) {
        $errors['end_date'] = 'Enter a valid date.';
    }
    if (!isset($errors['start_date'], $errors['end_date']) && $p['start_date'] !== '' && $p['end_date'] !== '' && $p['end_date'] < $p['start_date']) {
        $errors['end_date'] = 'End date cannot be earlier than the start date.';
    }
    if (!in_array($p['status'], ['Active', 'Ended'], true)) {
        $errors['status'] = 'Choose Active or Ended.';
    }

    if (!isset($errors['partner_name'])) {
        $stmt = $pdo->prepare('SELECT partner_id FROM partners WHERE partner_name = ? AND partner_id <> ?');
        $stmt->execute([$p['partner_name'], $excludeId ?? 0]);
        if ($stmt->fetch()) {
            $errors['partner_name'] = 'A partner with this name already exists.';
        }
    }

    return $errors;
}

// Converts empty strings to NULL for optional columns.
function nullable(string $value): ?string
{
    return $value === '' ? null : $value;
}

// Describes how close a deadline is: ['overdue'|'soon'|'later', label]
function due_state(string $dueDate, string $status): array
{
    if ($status === 'Done') {
        return ['done', 'Completed'];
    }
    $today = new DateTime('today');
    $due   = new DateTime($dueDate);
    $days  = (int) $today->diff($due)->format('%r%a');

    if ($days < 0) {
        return ['overdue', abs($days) === 1 ? 'Overdue by 1 day' : 'Overdue by ' . abs($days) . ' days'];
    }
    if ($days === 0) {
        return ['soon', 'Due today'];
    }
    if ($days <= 7) {
        return ['soon', $days === 1 ? 'Due tomorrow' : "Due in $days days"];
    }
    return ['later', 'Due ' . $due->format('M j, Y')];
}
