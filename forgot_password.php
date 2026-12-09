<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/audit.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['forgot_csrf'])) {
    $_SESSION['forgot_csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$demoResetUrl = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim($_POST['email'] ?? ''));
    $csrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['forgot_csrf'], $csrf)) {
        $error = 'Invalid request. Please refresh and try again.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $stmt = $pdo->prepare("SELECT user_id, email, is_active FROM users WHERE email = ? LIMIT 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        $message = 'If an active account matches that email, a password reset link valid for 30 minutes has been generated.';

        if ($user && (int) $user['is_active'] === 1) {
            $rawToken = bin2hex(random_bytes(32));
            $tokenHash = hash('sha256', $rawToken);

            $update = $pdo->prepare("
                UPDATE users
                SET reset_token_hash = ?,
                    reset_expires_at = DATE_ADD(NOW(), INTERVAL 30 MINUTE)
                WHERE user_id = ?
            ");
            $update->execute([$tokenHash, (int) $user['user_id']]);

            audit_log(
                $pdo,
                'PASSWORD_RESET_REQUEST',
                'users',
                (int) $user['user_id'],
                "Password reset link generated for {$user['email']}."
            );

            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $dir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
            $demoResetUrl = "{$scheme}://{$_SERVER['HTTP_HOST']}{$dir}/reset_password.php?token={$rawToken}";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password · Ascentral</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { min-height: 100vh; display: grid; place-items: center; background: #f1f5f2; padding: 20px; }
        .reset-card { width: 100%; max-width: 440px; background: white; padding: 36px; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,.06); }
        .reset-card .field { margin-bottom: 18px; }
        .reset-card input { width: 100%; }
        .reset-card button { width: 100%; justify-content: center; }
        .msg-box { padding: 12px; margin-bottom: 18px; border-radius: 8px; font-size: 14px; word-break: break-all; }
        .msg-error { background: #fff0f0; color: #a12b2b; }
        .msg-info { background: #e9f7ef; color: #246b43; }
    </style>
</head>
<body>
<div class="reset-card">
    <h1>Reset Password</h1>
    <p style="color:#64748b; margin-bottom:20px;">Enter your account email to generate a time-limited reset link.</p>

    <?php if ($error !== ''): ?>
        <div class="msg-box msg-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if ($message !== ''): ?>
        <div class="msg-box msg-info">
            <?= e($message) ?>
            <?php if ($demoResetUrl !== ''): ?>
                <hr style="margin:10px 0; border:0; border-top:1px solid #b7e4c7;">
                <strong>Demo Reset Link (expires in 30 mins):</strong><br>
                <a href="<?= e($demoResetUrl) ?>"><?= e($demoResetUrl) ?></a>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['forgot_csrf']) ?>">
        <div class="field">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" required>
        </div>
        <button type="submit" class="btn">Generate Reset Link</button>
    </form>

    <p style="text-align:center; margin-top:20px; font-size:14px;">
        <a href="login.php" style="color:#245B43; font-weight:600; text-decoration:none;">Back to Sign In</a>
    </p>
</div>
</body>
</html>