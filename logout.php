
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/audit.php';

// Record logout before clearing the session.
if (is_logged_in()) {
    audit_log(
        $pdo,
        'LOGOUT',
        'users',
        (int) $_SESSION['user_id'],
        'User successfully logged out.'
    );
}

// Clear the current session.
$_SESSION = [];

// Remove the session cookie.
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();

    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

// Return to the login page.
header('Location: login.php');
exit;
