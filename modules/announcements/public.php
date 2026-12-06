<?php
// Public announcements page: anyone can open this without logging in (e.g. from the org's Instagram bio).
// Shows only posts marked "Everyone". Read-only: posting, editing, and deleting happen in index.php.
require_once __DIR__ . '/../../includes/db.php';

if (!defined('BASE_URL')) {
    $projectDir = str_replace('\\', '/', realpath(__DIR__ . '/../..'));
    $docRoot    = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
    define('BASE_URL', rtrim(substr($projectDir, strlen($docRoot)), '/'));
}

$posts = $pdo->query(
    "SELECT title, body, posted_at
     FROM announcements
     WHERE audience = 'Everyone'
     ORDER BY posted_at DESC, announcement_id DESC"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements · Animo Ascend</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/favicon.png">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body class="public-body">
    <header class="public-hero">
        <img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Ascentral logo">
        <div>
            <h1>Animo Ascend Announcements</h1>
            <p>Updates from your officers. Check back for meetings, climbs, and deadlines.</p>
        </div>
    </header>

    <main class="public-feed">
        <?php if (!$posts): ?>
            <div class="card empty"><strong>No announcements yet</strong>Check back soon.</div>
        <?php else: ?>
            <?php foreach ($posts as $p): $isNew = (time() - strtotime($p['posted_at'])) < 86400; ?>
                <article class="card announcement">
                    <small class="public-date"><?= e(date('l, F j, Y · g:i A', strtotime($p['posted_at']))) ?></small>
                    <h3><?= e($p['title']) ?><?php if ($isNew): ?><span class="new-pill">NEW</span><?php endif; ?></h3>
                    <p><?= e($p['body']) ?></p>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>

    <footer class="public-footer">Animo Ascend · De La Salle University · Powered by Ascentral</footer>
</body>
</html>
