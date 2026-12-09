
<?php
// Shared Ascentral page header.
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/auth.php';

if (!defined('BASE_URL')) {
    $projectDir = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
    define('BASE_URL', rtrim(substr($projectDir, strlen($docRoot)), '/'));
}

$pageTitle = $pageTitle ?? 'Ascentral';
$pageSubtitle = $pageSubtitle ?? '';
$activeNav = $activeNav ?? '';

// Get the currently logged-in user.
$user = auth_user($pdo);

// Navigation items and their required permissions.
$navItems = [
    'dashboard' => [
        'label' => 'Dashboard',
        'path' => '/index.php',
        'permission' => 'dashboard'
    ],
    'announcements' => [
        'label' => 'Announcements',
        'path' => '/modules/announcements/index.php',
        'permission' => 'announcements'
    ],
    'events' => [
        'label' => 'Events',
        'path' => '/modules/events/index.php',
        'permission' => 'events'
    ],
    'tasks' => [
        'label' => 'Tasks',
        'path' => '/modules/tasks/index.php',
        'permission' => 'tasks'
    ],
    'teams' => [
        'label' => 'Teams',
        'path' => '/modules/teams/index.php',
        'permission' => 'teams'
    ],
    'attendance' => [
        'label' => 'Attendance',
        'path' => '/modules/attendance/index.php',
        'permission' => 'attendance'
    ],
    'documents' => [
        'label' => 'Documents',
        'path' => '/modules/documents/index.php',
        'permission' => 'documents'
    ],
    'members' => [
        'label' => 'Members',
        'path' => '/modules/members/index.php',
        'permission' => 'members'
    ],
    'officers' => [
        'label' => 'Officers',
        'path' => '/modules/members/officers.php',
        'permission' => 'members'
    ],
    'partners' => [
        'label' => 'Partners',
        'path' => '/modules/partners/index.php',
        'permission' => 'partners'
    ],
    'finance' => [
        'label' => 'Finance',
        'path' => '/modules/finance/index.php',
        'permission' => 'finance'
    ],
<<<<<<< HEAD
    'import' => [
        'label' => 'Data Import',
        'path' => '/modules/import/index.php',
        'permission' => ['members', 'finance']   // visible with either permission
=======
    'expenses' => [
        'label' => 'Expenses',
        'path' => '/modules/finance/expenses.php',
        'permission' => 'finance'
>>>>>>> 41d97c7b02f9a44df2cd26ad768b160ed9c68f2e
    ],
    'users' => [
        'label' => 'User Management',
        'path' => '/modules/users/role_management.php',
        'permission' => 'users'
    ],
];

// Default icon.
$defaultIcon = '<circle cx="12" cy="12" r="8"/>';

// SVG icons for the sidebar.
$icons = [
    'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',

    'announcements' => '<path d="M4 10v4a1 1 0 0 0 1 1h2l5 4V5L7 9H5a1 1 0 0 0-1 1z"/><path d="M16 8.5a5 5 0 0 1 0 7"/>',

    'events' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/>',

    'tasks' => '<path d="M9 6h11M9 12h11M9 18h11"/><path d="m3 6 1 1 2-2M3 12l1 1 2-2M3 18l1 1 2-2"/>',

    'teams' => '<circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M2 20c.5-3.5 3-5.5 7-5.5s6.5 2 7 5.5M16 15c3 0 5 1.7 6 4"/>',

    'attendance' => '<path d="m5 12 4 4L19 6"/>',

    'documents' => '<path d="M6 3h8l4 4v14H6z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',

    'members' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.8-3.6 3.4-5.5 6.5-5.5s5.7 1.9 6.5 5.5"/>',

    'officers' => '<circle cx="12" cy="7.5" r="3.5"/><path d="M5 20.5c.9-3.8 3.6-6 7-6s6.1 2.2 7 6"/>',

    'partners' => '<path d="M8 13l-3.5-3.5a2.1 2.1 0 0 1 0-3l1-1a2.1 2.1 0 0 1 3 0L12 8M16 11l3.5 3.5a2.1 2.1 0 0 1 0 3l-1 1a2.1 2.1 0 0 1-3 0L12 16M8.5 15.5l7-7"/>',

    'finance' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18M7 15h4"/>',

<<<<<<< HEAD
    'import' => '<path d="M12 3v12M7 10l5 5 5-5"/><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/>',

    'users' => '<circle cx="9" cy="8" r="3"/><path d="M2 20c.5-3.5 3-5 7-5s6.5 1.5 7 5M17 8h5M19.5 5.5v5"/>',
=======
    'expenses' => '<path d="M12 3v18M16.5 7.5c-.8-1.2-2.4-2-4.5-2-2.6 0-4 1.2-4 2.9 0 4 8.5 1.8 8.5 6 0 1.8-1.7 3.1-4.5 3.1-2.3 0-4-.9-4.8-2.3"/>',
>>>>>>> 41d97c7b02f9a44df2cd26ad768b160ed9c68f2e

    'users' => '<circle cx="9" cy="8" r="3"/><path d="M2 20c.5-3.5 3-5 7-5s6.5 1.5 7 5M17 8h5M19.5 5.5v5"/>',
];

// Build navigation according to the user's permissions.
$visibleNav = [];

if ($user) {
    foreach ($navItems as $key => $item) {
        foreach ((array) $item['permission'] as $perm) {
            if (has_module_permission($pdo, $perm)) {
                $visibleNav[$key] = $item;
                break;
            }
        }
    }

    // Dashboard is available to every logged-in account.
    $visibleNav = [
        'dashboard' => $navItems['dashboard']
    ] + $visibleNav;

    // User Management is Admin-only.
    if ($user['role_name'] === 'Admin') {
        $visibleNav['users'] = $navItems['users'];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= e($pageTitle) ?> · Ascentral</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link
        href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
        rel="stylesheet"
    >

    <link
        rel="icon"
        type="image/png"
        href="<?= BASE_URL ?>/assets/img/favicon.png"
    >

    <link
        rel="stylesheet"
        href="<?= BASE_URL ?>/assets/css/style.css"
    >
</head>

<body>
<div class="app">

    <aside class="sidebar">

        <a class="brand" href="<?= BASE_URL ?>/index.php">

            <span class="brand-mark">
                <img
                    src="<?= BASE_URL ?>/assets/img/logo.png"
                    alt="Ascentral logo"
                >
            </span>

            <span class="brand-text">
                <strong>Ascentral</strong>
                <small>Animo Ascend</small>
            </span>

        </a>

        <p class="nav-label">Menu</p>

        <nav class="nav">

            <?php foreach ($visibleNav as $key => $item): ?>

                <a
                    href="<?= BASE_URL . $item['path'] ?>"
                    class="<?= $key === $activeNav ? 'active' : '' ?>"
                >

                    <svg
                        viewBox="0 0 24 24"
                        width="20"
                        height="20"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="1.8"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        aria-hidden="true"
                    >
                        <?= $icons[$key] ?? $defaultIcon ?>
                    </svg>

                    <span><?= e($item['label']) ?></span>

                </a>

            <?php endforeach; ?>

        </nav>

        <div class="sidebar-user">

            <span class="avatar">
                <?= $user
                    ? strtoupper(substr($user['email'], 0, 1))
                    : 'G'
                ?>
            </span>

            <span>

                <strong>
                    <?= $user
                        ? e($user['email'])
                        : 'Guest'
                    ?>
                </strong>

                <small>
                    <?= $user
                        ? e($user['role_name'])
                        : 'Not signed in'
                    ?>
                </small>

            </span>

        </div>

        <?php if ($user): ?>

            <a class="nav" href="<?= BASE_URL ?>/logout.php">
                <span>Log out</span>
            </a>

        <?php endif; ?>

    </aside>

    <div class="main">

        <header class="topbar">

            <div>

                <h1 class="page-title">
                    <?= e($pageTitle) ?>
                </h1>

                <?php if ($pageSubtitle): ?>

                    <p class="page-subtitle">
                        <?= e($pageSubtitle) ?>
                    </p>

                <?php endif; ?>

            </div>

            <span class="topbar-date">
                <?= date('l, F j, Y') ?>
            </span>

        </header>

        <main class="content">
