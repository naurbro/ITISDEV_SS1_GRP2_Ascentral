
<?php
require_once __DIR__ . '/../../includes/db.php';

$pageTitle = 'Document Management';
$pageSubtitle = 'Manage organizational templates and document versions.';
$activeNav = 'documents';

// Retrieve all templates.
$stmt = $pdo->query("
    SELECT
        t.template_id,
        t.template_name,
        t.doc_type,
        t.description,
        t.created_at,
        COUNT(tv.version_id) AS total_versions,
        MAX(tv.version_no) AS latest_version
    FROM templates t
    LEFT JOIN template_versions tv
        ON t.template_id = tv.template_id
    GROUP BY
        t.template_id,
        t.template_name,
        t.doc_type,
        t.description,
        t.created_at
    ORDER BY t.created_at DESC
");

$templates = $stmt->fetchAll();

// Retrieve version history.
$versionsStmt = $pdo->query("
    SELECT
        version_id,
        template_id,
        version_no,
        file_path,
        uploaded_at
    FROM template_versions
    ORDER BY template_id, version_no DESC
");

$allVersions = $versionsStmt->fetchAll();

// Group versions by template.
$versionsByTemplate = [];

foreach ($allVersions as $version) {
    $versionsByTemplate[$version['template_id']][] = $version;
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Template Repository</h2>
        <p>Store, organize, and track organizational document templates.</p>
    </div>

    <a href="add.php" class="btn">
        + Add Template
    </a>
</div>

<?php if (($_GET['created'] ?? '') === '1'): ?>
    <div class="alert alert-success">
        Document template successfully uploaded!
    </div>
<?php endif; ?>

<div class="stats">
    <div class="stat">
        <span>Total Templates</span>
        <strong><?= count($templates) ?></strong>
    </div>

    <div class="stat">
        <span>Total Versions</span>
        <strong><?= count($allVersions) ?></strong>
    </div>
</div>

<div class="card card-pad">

    <div class="card-head">
        <h3>Document Templates</h3>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Template Name</th>
                    <th>Document Type</th>
                    <th>Latest Version</th>
                    <th>Total Versions</th>
                    <th>Created</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($templates)): ?>

                    <tr>
                        <td colspan="5" class="empty">
                            No document templates uploaded yet.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($templates as $template): ?>

                        <tr>
                            <td>
                                <strong>
                                    <?= e($template['template_name']) ?>
                                </strong>

                                <?php if (!empty($template['description'])): ?>
                                    <br>
                                    <small>
                                        <?= e($template['description']) ?>
                                    </small>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="badge badge-plain">
                                    <?= e($template['doc_type']) ?>
                                </span>
                            </td>

                            <td>
                                <?= $template['latest_version']
                                    ? 'Version ' . (int) $template['latest_version']
                                    : 'No version' ?>
                            </td>

                            <td>
                                <?= (int) $template['total_versions'] ?>
                            </td>

                            <td>
                                <?= e(date(
                                    'M d, Y',
                                    strtotime($template['created_at'])
                                )) ?>
                            </td>
                        </tr>

                        <tr>
                            <td colspan="5">
                                <strong>Version History</strong>

                                <?php
                                $templateVersions =
                                    $versionsByTemplate[$template['template_id']] ?? [];
                                ?>

                                <?php if (empty($templateVersions)): ?>

                                    <p>No versions available.</p>

                                <?php else: ?>

                                    <ul>
                                        <?php foreach ($templateVersions as $version): ?>

                                            <li>
                                                Version
                                                <?= (int) $version['version_no'] ?>

                                                — Uploaded
                                                <?= e(date(
                                                    'M d, Y h:i A',
                                                    strtotime($version['uploaded_at'])
                                                )) ?>

                                                — <a
                                                    href="<?= e(BASE_URL . '/' . ltrim($version['file_path'], '/')) ?>"
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    View / Download
                                                </a>

                                                <a
                                                    href="upload_version.php?id=<?= (int) $template['template_id'] ?>"
                                                    class="btn btn-small"
                                                >
                                                    Upload New Version
                                                </a>
                                            </li>

                                        <?php endforeach; ?>
                                    </ul>

                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>
        </table>
    </div>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
