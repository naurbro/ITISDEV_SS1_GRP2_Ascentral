
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

// Require login.
if (!is_logged_in()) {
    header('Location: login.php');
    exit;
}

// Retrieve current user.
$user = auth_user($pdo);

if (!$user) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

// Require privacy consent.
if (empty($user['privacy_consent_at'])) {
    header('Location: privacy_notice.php');
    exit;
}

$pageTitle = 'Dashboard';
$pageSubtitle = 'Welcome to the Animo Ascend Management System.';
$activeNav = 'dashboard';

require_once __DIR__ . '/includes/header.php';
?>

<div class="card card-pad">
    <h2>Welcome to Ascentral!</h2>

    <p>
        You are successfully signed in as
        <strong><?= e($user['email']) ?></strong>.
    </p>

    <p>
        Your role:
        <strong><?= e($user['role_name']) ?></strong>
    </p>

    <p>
        Your privacy notice has been accepted.
    </p>

    <a href="logout.php" class="btn">
        Sign Out
    </a>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
