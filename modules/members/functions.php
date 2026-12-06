<?php
// Shared helpers for the Members pages (add.php and edit.php both use these).

// Reads the member fields from a submitted form.
function member_input(array $source): array
{
    return [
        'id_number'   => trim($source['id_number'] ?? ''),
        'first_name'  => trim($source['first_name'] ?? ''),
        'last_name'   => trim($source['last_name'] ?? ''),
        'dlsu_email'  => strtolower(trim($source['dlsu_email'] ?? '')),
        'contact_no'  => trim($source['contact_no'] ?? ''),
        'date_joined' => trim($source['date_joined'] ?? ''),
        'status'      => $source['status'] ?? 'Active',
    ];
}

// Checks the fields. Returns a list of errors (field name => message); empty means valid.
// $excludeId is the member being edited, so their own ID number and email don't count as duplicates.
function validate_member(PDO $pdo, array $m, ?int $excludeId = null): array
{
    $errors = [];

    if (!preg_match('/^\d{8}$/', $m['id_number'])) {
        $errors['id_number'] = 'ID number must be exactly 8 digits.';
    }
    if ($m['first_name'] === '') {
        $errors['first_name'] = 'First name is required.';
    }
    if ($m['last_name'] === '') {
        $errors['last_name'] = 'Last name is required.';
    }
    if (!filter_var($m['dlsu_email'], FILTER_VALIDATE_EMAIL) || !str_ends_with($m['dlsu_email'], '@dlsu.edu.ph')) {
        $errors['dlsu_email'] = 'Enter a valid @dlsu.edu.ph email address.';
    }
    if ($m['contact_no'] !== '' && !preg_match('/^[0-9+\-\s]{7,15}$/', $m['contact_no'])) {
        $errors['contact_no'] = 'Contact number can only have digits, spaces, + or - (7 to 15 characters).';
    }
    $date = DateTime::createFromFormat('Y-m-d', $m['date_joined']);
    if (!$date || $date->format('Y-m-d') !== $m['date_joined']) {
        $errors['date_joined'] = 'Enter a valid date.';
    }
    if (!in_array($m['status'], ['Active', 'Inactive'], true)) {
        $errors['status'] = 'Choose Active or Inactive.';
    }

    // Duplicate checks
    if (!isset($errors['id_number'])) {
        $stmt = $pdo->prepare('SELECT member_id FROM members WHERE id_number = ? AND member_id <> ?');
        $stmt->execute([$m['id_number'], $excludeId ?? 0]);
        if ($stmt->fetch()) {
            $errors['id_number'] = 'This ID number is already registered.';
        }
    }
    if (!isset($errors['dlsu_email'])) {
        $stmt = $pdo->prepare('SELECT member_id FROM members WHERE dlsu_email = ? AND member_id <> ?');
        $stmt->execute([$m['dlsu_email'], $excludeId ?? 0]);
        if ($stmt->fetch()) {
            $errors['dlsu_email'] = 'This email is already registered.';
        }
    }

    return $errors;
}
