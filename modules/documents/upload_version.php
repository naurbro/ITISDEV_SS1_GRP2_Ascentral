
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = 'Upload New Version';
$pageSubtitle = 'Upload an updated file while preserving previous versions.';
$activeNav = 'documents';

$templateId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$templateId) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT template_id, template_name, doc_type
    FROM templates
    WHERE template_id = ?
");
$stmt->execute([$templateId]);
$template = $stmt->fetch();

if (!$template) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $file = $_FILES['template_file'] ?? null;

    if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        $error = 'Please select a valid file to upload.';
    } elseif ($file['size'] > 5 * 1024 * 1024) {
        $error = 'The file must not exceed 5 MB.';
    } else {
        $allowedTypes = [
            'application/pdf' => 'pdf',
            'application/msword' => 'doc',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'docx'
        ];

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        if (!isset($allowedTypes[$mime])) {
            $error = 'Only PDF, DOC, and DOCX files are allowed.';
        } else {
            $uploadDir = __DIR__ . '/../../assets/uploads/documents/';

            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                $error = 'Unable to create the upload directory.';
            } else {
                $extension = $allowedTypes[$mime];
                $filename = bin2hex(random_bytes(16)) . '.' . $extension;
                $destination = $uploadDir . $filename;
                $relativePath = 'assets/uploads/documents/' . $filename;

                try {
                    $userId = doc_current_user_id();

                    $pdo->beginTransaction();

                    // Find the current highest version number.
                    $versionQuery = $pdo->prepare("
                        SELECT COALESCE(MAX(version_no), 0)
                        FROM template_versions
                        WHERE template_id = ?
                    ");
                    $versionQuery->execute([$templateId]);
                    $nextVersion = (int) $versionQuery->fetchColumn() + 1;

                    if (!move_uploaded_file($file['tmp_name'], $destination)) {
                        throw new RuntimeException('Unable to save the uploaded file.');
                    }

                    // Save the new version without deleting previous versions.
                    $insert = $pdo->prepare("
                        INSERT INTO template_versions
                            (template_id, version_no, file_path, uploaded_by)
                        VALUES (?, ?, ?, ?)
                    ");

                    $insert->execute([
                        $templateId,
                        $nextVersion,
                        $relativePath,
                        $userId
                    ]);

                    $pdo->commit();

                    header('Location: index.php?updated=1');
                    exit;

                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }

                    if (file_exists($destination)) {
                        unlink($destination);
                    }

                    error_log($e->getMessage());
                    $error = 'Unable to upload the new version. Please try again.';
                }
            }
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Upload New Version</h2>
        <p>Upload a revised file for this existing template.</p>
    </div>

    <a href="index.php" class="btn btn-secondary">Back to Repository</a>
</div>

<div class="card card-pad">
    <div class="card-head">
        <h3><?= e($template['template_name']) ?></h3>
    </div>

    <p>
        <strong>Document Type:</strong>
        <?= e($template['doc_type']) ?>
    </p>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="form-grid">
            <div class="field">
                <label>Choose Updated Document *</label>
                <input
                    type="file"
                    name="template_file"
                    accept=".pdf,.doc,.docx"
                    required
                >
                <small>Accepted formats: PDF, DOC, DOCX. Maximum size: 5 MB.</small>
            </div>
        </div>

        <div style="margin-top: 24px;">
            <button type="submit" class="btn">
                Upload New Version
            </button>

            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
