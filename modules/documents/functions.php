
<?php

// Shared helper functions for Document Management.

function doc_type_options(): array
{
    return [
        'Compliance',
        'Financial',
        'Event',
        'Partnership',
        'Other'
    ];
}

// Validate template details.
function doc_validate_template(array $input): array
{
    $errors = [];

    $name = trim($input['template_name'] ?? '');
    $type = trim($input['doc_type'] ?? '');
    $description = trim($input['description'] ?? '');

    if ($name === '') {
        $errors[] = 'Template name is required.';
    } elseif (mb_strlen($name) > 150) {
        $errors[] = 'Template name must not exceed 150 characters.';
    }

    if (!in_array($type, doc_type_options(), true)) {
        $errors[] = 'Please select a valid document type.';
    }

    return [
        'errors' => $errors,
        'data' => [
            'template_name' => $name,
            'doc_type' => $type,
            'description' => $description,
        ],
    ];
}

// Validate uploaded document files.
function doc_validate_upload(array $file): array
{
    $errors = [];

    $allowedTypes = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword'],
        'docx' => [
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
        ],
        'xls' => ['application/vnd.ms-excel'],
        'xlsx' => [
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        ],
    ];

    if (!isset($file['error']) || is_array($file['error'])) {
        return ['Invalid file upload.'];
    }

    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['Please select a document to upload.'];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['The file upload failed. Please try again.'];
    }

    if ($file['size'] > 10 * 1024 * 1024) {
        $errors[] = 'File size must not exceed 10 MB.';
    }

    $extension = strtolower(
        pathinfo($file['name'], PATHINFO_EXTENSION)
    );

    if (!array_key_exists($extension, $allowedTypes)) {
        $errors[] = 'Only PDF, DOC, DOCX, XLS, and XLSX files are allowed.';
    } else {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        if (!in_array($mimeType, $allowedTypes[$extension], true)) {
            $errors[] = 'The uploaded file type does not match its extension.';
        }
    }

    return $errors;
}

// Get the current user ID.
// User ID 1 is the temporary demo admin account.
function doc_current_user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 1);
}
