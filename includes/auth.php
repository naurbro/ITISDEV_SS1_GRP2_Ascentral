
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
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
 * Display a friendly access denied page.
 */
function show_access_denied(): void
{
    http_response_code(403);

    $baseUrl = '/ITISDEV_SS1_GRP2_Ascentral';

    echo '<!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Access Denied · Ascentral</title>
        <link rel="stylesheet" href="' . $baseUrl . '/assets/css/style.css">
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
                to access this page. Please return to your
                dashboard or go back to your previous page.
            </p>

            <div class="denied-actions">
                <a href="' . $baseUrl . '/index.php">
                    Back to Dashboard
                </a>

                <button type="button"
                    onclick="if (history.length > 1) {
                        history.back();
                    } else {
                        window.location.href = \'' . $baseUrl . '/index.php\';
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
    $baseUrl = '/ITISDEV_SS1_GRP2_Ascentral';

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
        show_access_denied();
    }

    return $user;
}
