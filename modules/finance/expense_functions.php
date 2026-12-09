<?php
// Shared helpers for the Expense pages.
require_once __DIR__ . '/functions.php';

const RECEIPT_MAX_BYTES = 5 * 1024 * 1024; // 5 MB
const RECEIPT_TYPES = [
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
    'application/pdf' => 'pdf',
];

function expense_categories(PDO $pdo): array
{
    return $pdo->query('SELECT category_id, category_name FROM expense_categories ORDER BY category_name')->fetchAll();
}

// Returns field => message; empty means valid.
function validate_expense(PDO $pdo, array $x): array
{
    $errors = [];

    $stmt = $pdo->prepare('SELECT 1 FROM expense_categories WHERE category_id = ?');
    $stmt->execute([(int) $x['category_id']]);
    if (!$stmt->fetch()) {
        $errors['category_id'] = 'Choose a category.';
    }

    if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $x['amount']) || (float) $x['amount'] <= 0) {
        $errors['amount'] = 'Enter an amount greater than 0 (up to 2 decimal places).';
    }

    $date = DateTime::createFromFormat('Y-m-d', $x['expense_date']);
    if (!$date || $date->format('Y-m-d') !== $x['expense_date']) {
        $errors['expense_date'] = 'Enter a valid date.';
    } elseif ($x['expense_date'] > date('Y-m-d')) {
        $errors['expense_date'] = 'Expense date cannot be in the future.';
    }

    if ($x['description'] === '' || mb_strlen($x['description']) > 255) {
        $errors['description'] = 'Enter a description (up to 255 characters).';
    }

    return $errors;
}

// Checks an uploaded receipt. Returns [error message or null, file extension or null].
// No file chosen is fine (receipts are optional).
function check_receipt(array $file): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE || $file['size'] > RECEIPT_MAX_BYTES) {
        return ['Receipt must be 5 MB or smaller.', null];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['The receipt could not be uploaded. Try again.', null];
    }
    // Check the real file type, not just the name the user gave it
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(RECEIPT_TYPES[$mime])) {
        return ['Receipt must be a JPG, PNG, or PDF file.', null];
    }
    return [null, RECEIPT_TYPES[$mime]];
}

// Moves a checked receipt into assets/uploads/receipts/. Returns the path to store in the database.
function save_receipt(array $file, string $ext): string
{
    $dir = __DIR__ . '/../../assets/uploads/receipts';
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('Could not save the receipt file.');
    }
    return 'assets/uploads/receipts/' . $name;
}
