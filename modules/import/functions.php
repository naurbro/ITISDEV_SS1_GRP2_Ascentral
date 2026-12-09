<?php
// Data Import helpers: read Google Sheets CSV exports and validate each row.

const IMPORT_MAX_BYTES = 2 * 1024 * 1024; // 2 MB
const IMPORT_MAX_ROWS  = 2000;

/**
 * Column layout for each import type.
 * required = must be present in the header row; others are optional.
 */
function import_specs(): array
{
    return [
        'members' => [
            'label'      => 'Membership records',
            'permission' => 'members',
            'required'   => ['id_number', 'first_name', 'last_name', 'dlsu_email', 'date_joined'],
            'optional'   => ['contact_no', 'status'],
            'sample'     => [
                ['12345678', 'Juan', 'Dela Cruz', 'juan_delacruz@dlsu.edu.ph', '0917 123 4567', '2026-09-05', 'Active'],
                ['12345679', 'Maria', 'Santos', 'maria_santos@dlsu.edu.ph', '', '9/12/2026', 'Inactive'],
            ],
        ],
        'payments' => [
            'label'      => 'Membership fee payments',
            'permission' => 'finance',
            'required'   => ['id_number', 'academic_year', 'term_no', 'amount', 'payment_date', 'reference_no'],
            'optional'   => [],
            'sample'     => [
                ['12345678', '2026-2027', '1', '150.00', '2026-09-10', 'GCASH-1029384756'],
                ['12345679', '2026-2027', '1', '150', '9/15/2026', 'CASH-0001'],
            ],
        ],
    ];
}

/**
 * Normalise a header cell: "Date Joined " -> "date_joined".
 */
function import_header_key(string $h): string
{
    $h = preg_replace('/^\xEF\xBB\xBF/', '', $h); // strip UTF-8 BOM
    $h = strtolower(trim($h));
    return preg_replace('/[^a-z0-9]+/', '_', $h);
}

/**
 * Accept the date formats Google Sheets commonly exports.
 * Returns Y-m-d or null.
 */
function import_parse_date(string $value): ?string
{
    $value = trim($value);
    foreach (['Y-m-d', 'n/j/Y', 'm/d/Y', 'Y/m/d', 'F j, Y', 'M j, Y', 'j-M-Y'] as $fmt) {
        $d = DateTime::createFromFormat('!' . $fmt, $value);
        $errs = DateTime::getLastErrors();
        if ($d && (!$errs || ($errs['warning_count'] === 0 && $errs['error_count'] === 0))) {
            return $d->format('Y-m-d');
        }
    }
    return null;
}

/**
 * Check the uploaded file itself. Returns an error message or null.
 */
function import_validate_file(?array $file): ?string
{
    if (!$file || !isset($file['error']) || is_array($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return 'Please choose a CSV file to import.';
    }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > IMPORT_MAX_BYTES) {
        return 'The file must not exceed 2 MB.';
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return 'The upload failed. Please try again.';
    }
    if (strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'csv') {
        return 'Only .csv files are accepted. In Google Sheets use File → Download → Comma-separated values (.csv).';
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = ['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel', 'text/x-csv', 'application/octet-stream'];
    if (!in_array($mime, $allowed, true)) {
        return 'The file does not look like a CSV text file.';
    }
    return null;
}

/**
 * Read a CSV into ['header' => [...], 'rows' => [lineNo => assoc]] or an error string.
 */
function import_read_csv(string $path, array $spec)
{
    $fh = fopen($path, 'r');
    if (!$fh) {
        return 'Could not read the file.';
    }

    $headerRow = fgetcsv($fh, 0, ',', '"', '\\');
    if (!$headerRow || count(array_filter($headerRow, fn($c) => trim((string) $c) !== '')) === 0) {
        fclose($fh);
        return 'The file is empty or has no header row.';
    }

    $header = array_map(fn($h) => import_header_key((string) $h), $headerRow);
    $missing = array_diff($spec['required'], $header);
    if ($missing) {
        fclose($fh);
        return 'Missing required column(s): ' . implode(', ', $missing)
            . '. Expected columns: ' . implode(', ', array_merge($spec['required'], $spec['optional'])) . '.';
    }

    $rows = [];
    $line = 1;
    while (($cells = fgetcsv($fh, 0, ',', '"', '\\')) !== false) {
        $line++;
        if (count(array_filter($cells, fn($c) => trim((string) $c) !== '')) === 0) {
            continue; // blank line
        }
        if (count($rows) >= IMPORT_MAX_ROWS) {
            fclose($fh);
            return 'The file has more than ' . IMPORT_MAX_ROWS . ' rows. Split it into smaller files.';
        }
        $assoc = [];
        foreach ($header as $i => $key) {
            $assoc[$key] = trim((string) ($cells[$i] ?? ''));
        }
        $rows[$line] = $assoc;
    }
    fclose($fh);

    if (!$rows) {
        return 'The file has a header row but no data rows.';
    }
    return ['header' => $header, 'rows' => $rows];
}

/**
 * Validate one member row. Returns [cleanRow, errors[]].
 * $seen tracks ID numbers / emails already used earlier in the same file.
 */
function import_check_member(PDO $pdo, array $row, array &$seen): array
{
    $errors = [];
    $m = [
        'id_number'   => preg_replace('/\s+/', '', $row['id_number'] ?? ''),
        'first_name'  => $row['first_name'] ?? '',
        'last_name'   => $row['last_name'] ?? '',
        'dlsu_email'  => strtolower($row['dlsu_email'] ?? ''),
        'contact_no'  => $row['contact_no'] ?? '',
        'date_joined' => '',
        'status'      => ucfirst(strtolower($row['status'] ?? '')) ?: 'Active',
    ];

    if (!preg_match('/^\d{8}$/', $m['id_number'])) {
        $errors[] = 'ID number must be exactly 8 digits';
    }
    if ($m['first_name'] === '' || mb_strlen($m['first_name']) > 50) {
        $errors[] = 'first name is required (max 50 characters)';
    }
    if ($m['last_name'] === '' || mb_strlen($m['last_name']) > 50) {
        $errors[] = 'last name is required (max 50 characters)';
    }
    if (!filter_var($m['dlsu_email'], FILTER_VALIDATE_EMAIL) || !str_ends_with($m['dlsu_email'], '@dlsu.edu.ph')) {
        $errors[] = 'email must be a valid @dlsu.edu.ph address';
    }
    if ($m['contact_no'] !== '' && !preg_match('/^[0-9+\-\s]{7,15}$/', $m['contact_no'])) {
        $errors[] = 'contact number has invalid characters';
    }
    $date = import_parse_date($row['date_joined'] ?? '');
    if (!$date) {
        $errors[] = 'date joined is not a valid date';
    } elseif ($date > date('Y-m-d')) {
        $errors[] = 'date joined is in the future';
    } else {
        $m['date_joined'] = $date;
    }
    if (!in_array($m['status'], ['Active', 'Inactive'], true)) {
        $errors[] = 'status must be Active or Inactive';
    }

    if (!$errors) {
        if (isset($seen['id'][$m['id_number']])) {
            $errors[] = 'ID number repeats row ' . $seen['id'][$m['id_number']] . ' of this file';
        }
        if (isset($seen['email'][$m['dlsu_email']])) {
            $errors[] = 'email repeats row ' . $seen['email'][$m['dlsu_email']] . ' of this file';
        }
        $stmt = $pdo->prepare('SELECT id_number, dlsu_email FROM members WHERE id_number = ? OR dlsu_email = ?');
        $stmt->execute([$m['id_number'], $m['dlsu_email']]);
        foreach ($stmt->fetchAll() as $hit) {
            $errors[] = $hit['id_number'] === $m['id_number']
                ? 'ID number is already registered'
                : 'email is already registered';
        }
    }

    return [$m, array_values(array_unique($errors))];
}

/**
 * Validate one payment row. Returns [cleanRow, errors[]].
 */
function import_check_payment(PDO $pdo, array $row, array &$seen): array
{
    $errors = [];
    $p = [
        'id_number'    => preg_replace('/\s+/', '', $row['id_number'] ?? ''),
        'member_id'    => 0,
        'term_id'      => 0,
        'amount'       => str_replace([',', '₱', 'PHP', ' '], '', $row['amount'] ?? ''),
        'payment_date' => '',
        'reference_no' => $row['reference_no'] ?? '',
    ];

    $stmt = $pdo->prepare('SELECT member_id FROM members WHERE id_number = ?');
    $stmt->execute([$p['id_number']]);
    $p['member_id'] = (int) $stmt->fetchColumn();
    if (!$p['member_id']) {
        $errors[] = 'no member with ID number "' . $p['id_number'] . '"';
    }

    $stmt = $pdo->prepare('SELECT term_id FROM terms WHERE academic_year = ? AND term_no = ?');
    $stmt->execute([trim($row['academic_year'] ?? ''), (int) ($row['term_no'] ?? 0)]);
    $p['term_id'] = (int) $stmt->fetchColumn();
    if (!$p['term_id']) {
        $errors[] = 'term AY ' . ($row['academic_year'] ?? '?') . ' Term ' . ($row['term_no'] ?? '?') . ' does not exist';
    }

    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $p['amount']) || (float) $p['amount'] <= 0) {
        $errors[] = 'amount must be a positive number';
    }

    $date = import_parse_date($row['payment_date'] ?? '');
    if (!$date) {
        $errors[] = 'payment date is not a valid date';
    } elseif ($date > date('Y-m-d')) {
        $errors[] = 'payment date is in the future';
    } else {
        $p['payment_date'] = $date;
    }

    if ($p['reference_no'] === '' || strlen($p['reference_no']) > 50) {
        $errors[] = 'reference number is required (max 50 characters)';
    }

    if ($p['member_id'] && $p['term_id']) {
        $key = $p['member_id'] . '-' . $p['term_id'];
        if (isset($seen[$key])) {
            $errors[] = 'duplicate of row ' . $seen[$key] . ' in this file (same member and term)';
        }
        $stmt = $pdo->prepare('SELECT 1 FROM fee_payments WHERE member_id = ? AND term_id = ?');
        $stmt->execute([$p['member_id'], $p['term_id']]);
        if ($stmt->fetch()) {
            $errors[] = 'member already has a payment for this term';
        }
    }

    return [$p, $errors];
}
