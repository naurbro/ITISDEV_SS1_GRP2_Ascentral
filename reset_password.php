<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/audit.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['reset_csrf'])) {
    $_SESSION['reset_csrf'] = bin2hex(random_bytes(32));
}

$rawToken = trim($_GET['token'] ?? $_POST['token'] ?? '');
$tokenHash = preg_match('/^[a-f0-9]{64}$/', $rawToken) ? hash('sha256', $rawToken) : '';

$validUser = null;
if ($tokenHash !== '') {
    $stmt = $pdo->prepare("
        SELECT user_id, email
        FROM users
        WHERE reset_token_hash = ?
          AND reset_expires_at > NOW()
          AND is_active = 1
        LIMIT 1
    ");
    $stmt->execute([$tokenHash]);
    $validUser = $stmt->fetch();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['reset_csrf'], $csrf)) {
        $error = 'Invalid request. Please refresh and try again.';
    } elseif (!$validUser) {
        $error = 'This password reset link is invalid or has expired.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must contain at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        $newHash = password_hash($password, PASSWORD_DEFAULT);

        $update = $pdo->prepare("
            UPDATE users
            SET password_hash = ?,
                reset_token_hash = NULL,
                reset_expires_at = NULL
            WHERE user_id = ?
        ");
        $update->execute([$newHash, (int) $validUser['user_id']]);

        audit_log(
            $pdo,
            'PASSWORD_RESET_COMPLETE',
            'users',
            (int) $validUser['user_id'],
            "Password reset completed for {$validUser['email']}."
        );

        unset($_SESSION['reset_csrf']);
        $success = 'Your password has been updated. You can now sign in.';
        $validUser = null;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Set New Password · Ascentral</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { min-height: 100vh; display: grid; place-items: center; background: #f1f5f2; padding: 20px; }
        .reset-card { width: 100%; max-width: 440px; background: white; padding: 36px; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,.06); }
        .reset-card .field { margin-bottom: 18px; }
        .reset-card input { width: 100%; }
        .reset-card button { width: 100%; justify-content: center; }
        .msg-box { padding: 12px; margin-bottom: 18px; border-radius: 8px; font-size: 14px; }
        .msg-error { background: #fff0f0; color: #a12b2b; }
        .msg-success { background: #e9f7ef; color: #246b43; }
    </style>
</head>
<body>
<div class="reset-card">
    <h1>Set New Password</h1>

    <?php if ($success !== ''): ?>
        <div class="msg-box msg-success">
            <?= e($success) ?><br><br>
            <a href="login.php" style="color:#245B43; font-weight:600;">Proceed to Sign In</a>
        </div>
    <?php elseif (!$validUser): ?>
        <div class="msg-box msg-error">
            This password reset link is invalid or has expired. Please request a new one.
        </div>
        <p style="text-align:center; font-size:14px;">
            <a href="forgot_password.php" style="color:#245B43; font-weight:600;">Request New Reset Link</a>
        </p>
    <?php else: ?>
        <p style="color:#64748b; margin-bottom:20px;">Choose a new password for <strong><?= e($validUser['email']) ?></strong>.</p>

        <?php if ($error !== ''): ?>
            <div class="msg-box msg-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['reset_csrf']) ?>">
            <input type="hidden" name="token" value="<?= e($rawToken) ?>">

            <div class="field">
                <label for="password">New Password</label>
                <input type="password" id="password" name="password" minlength="8" required>
            </div>

            <div class="field">
                <label for="confirm_password">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" minlength="8" required>
            </div>

            <button type="submit" class="btn">Update Password</button>
        </form>
    <?php endif; ?>
</div>
</body>
</html>