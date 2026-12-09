<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Dynamically detect the project's base URL path from DOCUMENT_ROOT
 * so redirects and links work regardless of the local folder name.
 */
function app_base_url(): string
{
    $projectDir = str_replace('\\', '/', realpath(__DIR__ . '/..'));
    $docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));

    if ($projectDir !== false && $docRoot !== false && strpos($projectDir, $docRoot) === 0) {
        return rtrim(substr($projectDir, strlen($docRoot)), '/');
    }

    return '/ITISDEV_SS1_GRP2_Ascentral';
}

/**
 * Check whether a user is logged in.
 */
function is_logged_in(): bool
{
    return isset($_SESSION['user_id'])
        && (int) $_SESSION['user_id'] > 0;
}

/**
 * Retrieve the logged-in user's information.
 */
function auth_user(PDO $pdo): ?array
{
    if (!is_logged_in()) {
        return null;
    }

    $stmt = $pdo->prepare("
        SELECT
            u.user_id,
            u.email,
            u.role_id,
            u.member_id,
            u.is_active,
            u.privacy_consent_at,
            r.role_name
        FROM users u
        INNER JOIN roles r ON r.role_id = u.role_id
        WHERE u.user_id = ?
        LIMIT 1
    ");

    $stmt->execute([(int) $_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || !(int) $user['is_active']) {
        return null;
    }

    return $user;
}

/**
 * Check whether the current user has access to a module.
 */
function has_module_permission(PDO $pdo, string $moduleKey): bool
{
    $user = auth_user($pdo);

    if (!$user) {
        return false;
    }

    if ($user['role_name'] === 'Admin') {
        return true;
    }

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM role_permissions
        WHERE role_id = ?
          AND module_key = ?
    ");

    $stmt->execute([
        (int) $user['role_id'],
        $moduleKey
    ]);

    return (int) $stmt->fetchColumn() > 0;
}

/**
 * Determine the default landing page for the current user's role.
 */
function get_role_home_page(PDO $pdo): array
{
    $baseUrl = app_base_url();

    $candidates = [
        'dashboard'     => ['path' => '/index.php',                        'label' => 'Back to Dashboard'],
        'announcements' => ['path' => '/modules/announcements/index.php', 'label' => 'Back to Announcements'],
        'members'       => ['path' => '/modules/members/index.php',       'label' => 'Back to Members'],
        'finance'       => ['path' => '/modules/finance/index.php',       'label' => 'Back to Finance'],
        'events'        => ['path' => '/modules/events/index.php',        'label' => 'Back to Events'],
        'partners'      => ['path' => '/modules/partners/index.php',      'label' => 'Back to Partners'],
        'documents'     => ['path' => '/modules/documents/index.php',     'label' => 'Back to Documents'],
        'users'         => ['path' => '/modules/users/role_management.php', 'label' => 'Back to User Management'],
    ];

    foreach ($candidates as $moduleKey => $target) {
        if (has_module_permission($pdo, $moduleKey)) {
            return [
                'url'   => $baseUrl . $target['path'],
                'label' => $target['label'],
            ];
        }
    }

    return [
        'url'   => $baseUrl . '/logout.php',
        'label' => 'Sign Out',
    ];
}

/**
 * Display a friendly access denied page with a role-appropriate return link.
 */
function show_access_denied(?PDO $pdo = null): void
{
    http_response_code(403);

    $baseUrl = app_base_url();
    $home = $pdo
        ? get_role_home_page($pdo)
        : ['url' => $baseUrl . '/index.php', 'label' => 'Back to Home'];

    echo '<!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Access Denied · Ascentral</title>
        <link rel="stylesheet" href="' . htmlspecialchars($baseUrl, ENT_QUOTES, 'UTF-8') . '/assets/css/style.css">
        <style>
            body {
                margin: 0;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                background: #f1f5f2;
                font-family: "Plus Jakarta Sans", Arial, sans-serif;
            }

            .denied-card {
                width: min(90%, 460px);
                padding: 40px 30px;
                background: white;
                border-radius: 16px;
                text-align: center;
                box-shadow: 0 4px 20px rgba(0,0,0,.07);
            }

            .denied-icon {
                font-size: 48px;
                margin-bottom: 15px;
            }

            .denied-card h1 {
                margin: 0 0 12px;
                font-size: 25px;
                color: #243b2c;
            }

            .denied-card p {
                color: #68766c;
                line-height: 1.7;
                margin-bottom: 25px;
            }

            .denied-actions {
                display: flex;
                justify-content: center;
                flex-wrap: wrap;
                gap: 12px;
            }

            .denied-actions a,
            .denied-actions button {
                padding: 12px 20px;
                border: 0;
                border-radius: 9px;
                background: #496c4e;
                color: white;
                text-decoration: none;
                font: inherit;
                font-weight: 600;
                cursor: pointer;
            }

            .denied-actions button {
                background: #e8eee9;
                color: #294b32;
            }
        </style>
    </head>
    <body>
        <div class="denied-card">
            <div class="denied-icon">🔒</div>

            <h1>Access Denied</h1>

            <p>
                Sorry! Your account does not have permission
                to access this page. Please return to an allowed
                page or go back to your previous page.
            </p>

            <div class="denied-actions">
                <a href="' . htmlspecialchars($home['url'], ENT_QUOTES, 'UTF-8') . '">
                    ' . htmlspecialchars($home['label'], ENT_QUOTES, 'UTF-8') . '
                </a>

                <button type="button"
                    onclick="if (history.length > 1) {
                        history.back();
                    } else {
                        window.location.href = \'' . htmlspecialchars($home['url'], ENT_QUOTES, 'UTF-8') . '\';
                    }">
                    Go Back
                </button>
            </div>
        </div>
    </body>
    </html>';

    exit;
}

/**
 * Require login, privacy consent, and module permission.
 */
function require_module_access(PDO $pdo, string $moduleKey): array
{
    $baseUrl = app_base_url();

    if (!is_logged_in()) {
        header("Location: {$baseUrl}/login.php");
        exit;
    }

    $user = auth_user($pdo);

    if (!$user) {
        $_SESSION = [];
        session_destroy();

        header("Location: {$baseUrl}/login.php");
        exit;
    }

    if (empty($user['privacy_consent_at'])) {
        header("Location: {$baseUrl}/privacy_notice.php");
        exit;
    }

    if (!has_module_permission($pdo, $moduleKey)) {
        show_access_denied($pdo);
    }

    return $user;
}