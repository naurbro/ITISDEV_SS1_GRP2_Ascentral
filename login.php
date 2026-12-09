<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/audit.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';

if (empty($_SESSION['login_csrf'])) {
    $_SESSION['login_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['login_csrf'], $csrf)) {
        $error = 'Invalid request. Please refresh the page and try again.';
    } else {
        $stmt = $pdo->prepare("
            SELECT user_id, email, password_hash, role_id,
                   member_id, is_active, privacy_consent_at
            FROM users
            WHERE email = ?
            LIMIT 1
        ");

        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if (
            !$user ||
            !password_verify($password, $user['password_hash']) ||
            !(int) $user['is_active']
        ) {
            $error = 'Invalid email or password, or your account is inactive.';
        } else {
            session_regenerate_id(true);

            $_SESSION['user_id'] = (int) $user['user_id'];

            $update = $pdo->prepare("
                UPDATE users
                SET last_login_at = NOW()
                WHERE user_id = ?
            ");
            $update->execute([(int) $user['user_id']]);

            audit_log(
                $pdo,
                'LOGIN',
                'users',
                (int) $user['user_id'],
                'User successfully logged in.'
            );

            unset($_SESSION['login_csrf']);

            if (empty($user['privacy_consent_at'])) {
                header('Location: privacy_notice.php');
            } else {
                header('Location: index.php');
            }

            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login · Ascentral</title>
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        body {
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: #f1f5f2;
            padding: 20px;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            background: white;
            padding: 36px;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,.06);
        }

        .login-card h1 {
            margin-bottom: 8px;
        }

        .login-card p {
            color: #64748b;
            margin-bottom: 24px;
        }

        .login-card .field {
            margin-bottom: 18px;
        }

        .login-card input {
            width: 100%;
        }

        .login-card button {
            width: 100%;
            justify-content: center;
        }

        .login-error {
            padding: 12px;
            margin-bottom: 18px;
            border-radius: 8px;
            background: #fff0f0;
            color: #a12b2b;
        }

        /* Create Account & Forgot Password Links */
        .register-link {
            text-align: center;
            margin-top: 14px;
            margin-bottom: 0 !important;
            font-size: 14px;
        }

        .register-link a {
            color: #245B43;
            font-weight: 600;
            text-decoration: none;
        }

        .register-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>

<div class="login-card">
    <h1>Ascentral</h1>
    <p>Animo Ascend Management System</p>

    <?php if ($error !== ''): ?>
        <div class="login-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= e($_SESSION['login_csrf']) ?>"
        >

        <div class="field">
            <label for="email">Email Address</label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?= e($_POST['email'] ?? '') ?>"
                required
                autocomplete="username"
            >
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input
                type="password"
                id="password"
                name="password"
                required
                autocomplete="current-password"
            >
        </div>

        <button type="submit" class="btn">
            Sign In
        </button>
    </form>

    <p class="register-link" style="margin-top: 20px;">
        <a href="forgot_password.php">Forgot your password?</a>
    </p>

    <p class="register-link">
        Don't have an account?
        <a href="register.php">Create New Account</a>
    </p>

</div>

</body>
</html>