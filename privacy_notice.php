
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if (!is_logged_in()) {
    header('Location: login.php');
    exit;
}

$user = auth_user($pdo);

if (!$user) {
    $_SESSION = [];
    session_destroy();
    header('Location: login.php');
    exit;
}

if (!empty($user['privacy_consent_at'])) {
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['privacy_csrf'])) {
    $_SESSION['privacy_csrf'] = bin2hex(random_bytes(32));
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['privacy_csrf'], $csrf)) {
        $error = 'Invalid request. Please refresh the page.';
    } elseif (($_POST['accept_privacy'] ?? '') !== 'yes') {
        $error = 'You must accept the privacy notice to continue.';
    } else {
        $stmt = $pdo->prepare("
            UPDATE users
            SET privacy_consent_at = NOW()
            WHERE user_id = ?
              AND privacy_consent_at IS NULL
        ");

        $stmt->execute([(int) $user['user_id']]);

        unset($_SESSION['privacy_csrf']);

        header('Location: index.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Privacy Notice · Ascentral</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body {
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: #f1f5f2;
            padding: 20px;
        }

        .privacy-card {
            width: 100%;
            max-width: 700px;
            background: white;
            padding: 36px;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,.06);
        }

        .privacy-card h1 {
            margin-bottom: 10px;
        }

        .privacy-card h3 {
            margin-top: 24px;
        }

        .privacy-card p,
        .privacy-card li {
            line-height: 1.7;
            color: #526052;
        }

        .privacy-card .accept {
            margin-top: 24px;
        }

        .privacy-error {
            padding: 12px;
            margin-bottom: 18px;
            background: #fff0f0;
            color: #a12b2b;
            border-radius: 8px;
        }
    </style>
</head>
<body>

<div class="privacy-card">
    <h1>Ascentral Privacy Notice</h1>

    <p>
        Welcome to the Animo Ascend Management System.
        Please review this notice before continuing.
    </p>

    <h3>1. Information We Collect</h3>
    <p>
        The system may contain member information such as names,
        student ID numbers, DLSU email addresses, contact numbers,
        membership status, and organization-related records.
    </p>

    <h3>2. Purpose of Data Collection</h3>
    <p>
        Information is used for organization administration,
        membership management, event coordination, communication,
        and other authorized organizational activities.
    </p>

    <h3>3. Access and Confidentiality</h3>
    <p>
        Access to personal information should be limited to
        authorized users according to their assigned organizational
        roles and responsibilities. Users must not disclose
        personal information without proper authorization.
    </p>

    <h3>4. Data Protection</h3>
    <p>
        Users are expected to keep their login credentials
        confidential and use organizational information responsibly.
    </p>

    <h3>5. Acceptance</h3>
    <p>
        By accepting this notice, you acknowledge that you have
        read and understood how personal information is intended
        to be handled within the system.
    </p>

    <p><strong>Logged in as:</strong> <?= e($user['email']) ?></p>

    <?php if ($error !== ''): ?>
        <div class="privacy-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= e($_SESSION['privacy_csrf']) ?>"
        >

        <label>
            <input
                type="checkbox"
                name="accept_privacy"
                value="yes"
                required
            >
            I have read and agree to the Privacy Notice.
        </label>

        <div class="accept">
            <button type="submit" class="btn">
                Accept and Continue
            </button>
        </div>
    </form>
</div>

</body>
</html>
