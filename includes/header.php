<?php
// Shared page header. Every page sets $pageTitle (and optionally $activeNav, $pageSubtitle) before including this file.
// Example (from a page inside modules/members/):
//     $pageTitle = 'Members';
//     $activeNav = 'members';
//     require_once __DIR__ . '/../../includes/header.php';

if (!defined('BASE_URL')) {
    // Works out the project's web address (e.g. /ITISDEV_SS1_GRP2_Ascentral) on both XAMPP and MAMP.
    $projectDir = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $docRoot    = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
    define('BASE_URL', rtrim(substr($projectDir, strlen($docRoot)), '/'));
}

$pageTitle    = $pageTitle ?? 'Ascentral';
$pageSubtitle = $pageSubtitle ?? '';
$activeNav    = $activeNav ?? '';

// Simple line icons (SVG paths) for the sidebar
$icons = [
    'dashboard'     => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
    'members'       => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.6 3.4-5.5 6.5-5.5s5.7 1.9 6.5 5.5"/><path d="M16 4.6a3.5 3.5 0 0 1 0 6.8M18 14.8c1.9.7 3.1 2.4 3.5 5.2"/>',
    'officers'      => '<circle cx="12" cy="7.5" r="3.5"/><path d="M5 20.5c.9-3.8 3.6-6 7-6s6.1 2.2 7 6"/><path d="M12 14.5l1.4 2.6L12 20l-1.4-2.9z"/>',
    'partners'      => '<path d="M8 13l-3.5-3.5a2.1 2.1 0 0 1 0-3l1-1a2.1 2.1 0 0 1 3 0L12 8"/><path d="M16 11l3.5 3.5a2.1 2.1 0 0 1 0 3l-1 1a2.1 2.1 0 0 1-3 0L12 16"/><path d="M8.5 15.5l7-7"/>',
    'finance'       => '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18M7 15h4"/>',
    'announcements' => '<path d="M4 10v4a1 1 0 0 0 1 1h2l5 4V5L7 9H5a1 1 0 0 0-1 1z"/><path d="M16 8.5a5 5 0 0 1 0 7M18.5 6a8.5 8.5 0 0 1 0 12"/>',
];

$navItems = [
    'dashboard'     => ['Dashboard',     '/index.php'],
    'members'       => ['Members',       '/modules/members/index.php'],
    'officers'      => ['Officers',      '/modules/members/officers.php'],
    'finance'       => ['Membership Fees', '/modules/finance/index.php'],
    'partners'      => ['Partners',      '/modules/partners/index.php'],
    'announcements' => ['Announcements', '/modules/announcements/index.php'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?> · Ascentral</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="icon" type="image/png" href="<?= BASE_URL ?>/assets/img/favicon.png">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <a class="brand" href="<?= BASE_URL ?>/index.php">
            <span class="brand-mark"><img src="<?= BASE_URL ?>/assets/img/logo.png" alt="Ascentral logo"></span>
            <span class="brand-text">
                <strong>Ascentral</strong>
                <small>Animo Ascend</small>
            </span>
        </a>

        <p class="nav-label">Menu</p>
        <nav class="nav">
            <?php foreach ($navItems as $key => [$label, $path]): ?>
                <a href="<?= BASE_URL . $path ?>" class="<?= $key === $activeNav ? 'active' : '' ?>">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><?= $icons[$key] ?></svg>
                    <span><?= $label ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-user">
            <!-- Replace with the logged-in user's name and role once login is built -->
            <span class="avatar">AA</span>
            <span>
                <strong>Officer</strong>
                <small>Not signed in</small>
            </span>
        </div>
    </aside>

    <div class="main">
        <header class="topbar">
            <div>
                <h1 class="page-title"><?= htmlspecialchars($pageTitle) ?></h1>
                <?php if ($pageSubtitle): ?><p class="page-subtitle"><?= htmlspecialchars($pageSubtitle) ?></p><?php endif; ?>
            </div>
            <span class="topbar-date"><?= date('l, F j, Y') ?></span>
        </header>
        <main class="content">
