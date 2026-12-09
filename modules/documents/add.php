
<?php
require_once __DIR__ . '/../../includes/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = 'Add Document Template';
$pageSubtitle = 'Upload a new organizational document template.';
$activeNav = 'documents';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['template_name'] ?? '');
    $type = $_POST['doc_type'] ?? '';
    $description = trim($_POST['description'] ?? '');

    $allowedTypes = [
        'Compliance',
        'Financial',
        'Event',
        'Partnership',
        'Other'
    ];

    if ($name === '') {
        $error = 'Please enter a template name.';
    } elseif (!in_array($type, $allowedTypes, true)) {
        $error = 'Please select a valid document type.';
    } elseif (
        empty($_FILES['document']['name']) ||
        $_FILES['document']['error'] !== UPLOAD_ERR_OK
    ) {
        $error = 'Please select a document to upload.';
    } else {

        $file = $_FILES['document'];

        // Limit file size to 5 MB.
        if ($file['size'] > 5 * 1024 * 1024) {
            $error = 'The file must not exceed 5 MB.';
        } else {

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);

            $allowedFiles = [
                'application/pdf' => 'pdf',
                'application/msword' => 'doc',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx'
            ];

            if (!isset($allowedFiles[$mime])) {
                $error = 'Only PDF, DOC, and DOCX files are allowed.';
            } else {

                $uploadDir = __DIR__ . '/../../assets/uploads/documents/';

                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }

                $extension = $allowedFiles[$mime];
                $filename = bin2hex(random_bytes(16)) . '.' . $extension;
                $destination = $uploadDir . $filename;

                $relativePath = 'assets/uploads/documents/' . $filename;

                try {
                    // Temporarily use admin user ID 1 until login is connected.
                    $userId = (int) ($_SESSION['user_id'] ?? 1);

                    $pdo->beginTransaction();

                    // Check for duplicate template names.
                    $check = $pdo->prepare(
                        "SELECT template_id FROM templates WHERE template_name = ?"
                    );
                    $check->execute([$name]);

                    if ($check->fetch()) {
                        throw new Exception(
                            'A template with this name already exists.'
                        );
                    }

                    // Create template record.
                    $stmt = $pdo->prepare("
                        INSERT INTO templates
                            (template_name, doc_type, description, created_by)
                        VALUES (?, ?, ?, ?)
                    ");

                    $stmt->execute([
                        $name,
                        $type,
                        $description !== '' ? $description : null,
                        $userId
                    ]);

                    $templateId = (int) $pdo->lastInsertId();

                    // Move uploaded document.
                    if (!move_uploaded_file(
                        $file['tmp_name'],
                        $destination
                    )) {
                        throw new Exception(
                            'Unable to save the uploaded file.'
                        );
                    }

                    // Save the first version.
                    $versionStmt = $pdo->prepare("
                        INSERT INTO template_versions
                            (template_id, version_no, file_path, uploaded_by)
                        VALUES (?, 1, ?, ?)
                    ");

                    $versionStmt->execute([
                        $templateId,
                        $relativePath,
                        $userId
                    ]);

                    $pdo->commit();

                    header('Location: index.php?created=1');
                    exit;

                } catch (Throwable $e) {

                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    if (file_exists($destination)) {
                        unlink($destination);
                    }

                    $error = $e instanceof PDOException
                        ? 'Unable to save the template. Please check the database.'
                        : $e->getMessage();
                }
            }
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Add Document Template</h2>
        <p>Upload and register a new organizational template.</p>
    </div>

    <a href="index.php" class="btn btn-secondary">
        Back to Repository
    </a>
</div>

<div class="card card-pad">

    <div class="card-head">
        <h3>Template Information</h3>
    </div>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <div class="form-grid">

            <div class="field">
                <label>Template Name *</label>
                <input
                    type="text"
                    name="template_name"
                    maxlength="150"
                    value="<?= e($_POST['template_name'] ?? '') ?>"
                    required
                >
            </div>

            <div class="field">
                <label>Document Type *</label>

                <select name="doc_type" required>
                    <option value="">Select document type</option>

                    <?php
                    $types = [
                        'Compliance',
                        'Financial',
                        'Event',
                        'Partnership',
                        'Other'
                    ];
                    ?>

                    <?php foreach ($types as $option): ?>
                        <option
                            value="<?= e($option) ?>"
                            <?= ($_POST['doc_type'] ?? '') === $option
                                ? 'selected'
                                : '' ?>
                        >
                            <?= e($option) ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div class="field">
                <label>Description</label>
                <textarea
                    name="description"
                    rows="4"
                ><?= e($_POST['description'] ?? '') ?></textarea>
            </div>

            <div class="field">
                <label>Upload Document *</label>
                <input
                    type="file"
                    name="document"
                    accept=".pdf,.doc,.docx"
                    required
                >
                <small>Accepted formats: PDF, DOC, DOCX. Maximum size: 5 MB.</small>
            </div>

        </div>

        <div style="margin-top: 24px;">
            <button type="submit" class="btn">
                Upload Template
            </button>

            <a href="index.php" class="btn btn-secondary">
                Cancel
            </a>
        </div>

    </form>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
