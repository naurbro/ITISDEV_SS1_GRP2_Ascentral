
<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/audit.php';

if (is_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if (empty($_SESSION['register_csrf'])) {
    $_SESSION['register_csrf'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $studentId = trim($_POST['id_number'] ?? '');
    $email = strtolower(trim($_POST['dlsu_email'] ?? ''));
    $contact = trim($_POST['contact_no'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $csrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['register_csrf'], $csrf)) {
        $error = 'Invalid request. Please refresh the page.';
    } elseif (
        $firstName === '' ||
        $lastName === '' ||
        !preg_match('/^[0-9]{8}$/', $studentId) ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($email) > 100 ||
        strlen($firstName) > 50 ||
        strlen($lastName) > 50 ||
        strlen($contact) > 15
    ) {
        $error = 'Please check your information. Student ID must contain exactly 8 digits.';
    } elseif (!preg_match('/@dlsu\.edu\.ph$/i', $email)) {
        $error = 'Please use your DLSU email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must contain at least 8 characters.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $pdo->beginTransaction();

            // Check for an existing student ID or email.
            $checkMember = $pdo->prepare("
                SELECT COUNT(*)
                FROM members
                WHERE id_number = ? OR dlsu_email = ?
            ");
            $checkMember->execute([$studentId, $email]);

            $checkUser = $pdo->prepare("
                SELECT COUNT(*)
                FROM users
                WHERE email = ?
            ");
            $checkUser->execute([$email]);

            if ((int) $checkMember->fetchColumn() > 0 ||
                (int) $checkUser->fetchColumn() > 0) {
                throw new Exception('This student ID or email is already registered.');
            }

            // Create the member record.
            $memberStmt = $pdo->prepare("
                INSERT INTO members
                    (id_number, first_name, last_name, dlsu_email,
                     contact_no, date_joined, status)
                VALUES (?, ?, ?, ?, ?, CURDATE(), 'Active')
            ");

            $memberStmt->execute([
                $studentId,
                $firstName,
                $lastName,
                $email,
                $contact !== '' ? $contact : null
            ]);

            $memberId = (int) $pdo->lastInsertId();

            // Automatically assign the Member role (role_id 7).
            $roleId = 7;

            $roleCheck = $pdo->prepare("
                SELECT role_id
                FROM roles
                WHERE role_id = ? AND role_name = 'Member'
            ");
            $roleCheck->execute([$roleId]);

            if (!$roleCheck->fetch()) {
                throw new Exception('Default Member role is unavailable.');
            }

            // Create the login account with a hashed password.
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            $userStmt = $pdo->prepare("
                INSERT INTO users
                    (email, password_hash, role_id, member_id, is_active)
                VALUES (?, ?, ?, ?, 1)
            ");

            $userStmt->execute([
                $email,
                $passwordHash,
                $roleId,
                $memberId
            ]);

            $userId = (int) $pdo->lastInsertId();

            // Record account creation in the audit log.
            audit_log(
                $pdo,
                'USER_REGISTER',
                'users',
                $userId,
                "New member account registered: {$email}."
            );

            $pdo->commit();

            unset($_SESSION['register_csrf']);

            $success = 'Your account has been created! You can now sign in.';

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log('Registration error: ' . $e->getMessage());

            if ($e instanceof PDOException && $e->getCode() === '23000') {
                $error = 'This student ID or email is already registered.';
            } elseif ($e instanceof PDOException) {
                $error = 'A database error occurred. Please try again.';
            } else {
                $error = $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account · Ascentral</title>
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        body {
            min-height: 100vh;
            display: grid;
            place-items: center;
            background: #f1f5f2;
            padding: 20px;
        }

        .register-card {
            width: 100%;
            max-width: 480px;
            background: white;
            padding: 36px;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,.06);
        }

        .register-card h1 {
            margin-bottom: 8px;
        }

        .register-card p {
            color: #64748b;
            margin-bottom: 22px;
        }

        .register-card .field {
            margin-bottom: 16px;
        }

        .register-card input {
            width: 100%;
        }

        .register-card button {
            width: 100%;
            justify-content: center;
        }

        .register-message {
            padding: 12px;
            margin-bottom: 18px;
            border-radius: 8px;
        }

        .register-error {
            background: #fff0f0;
            color: #a12b2b;
        }

        .register-success {
            background: #e9f7ef;
            color: #246b43;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
            margin-bottom: 0;
            font-size: 14px;
        }

        .login-link a {
            color: #245B43;
            font-weight: 600;
            text-decoration: none;
        }
    </style>
</head>
<body>

<div class="register-card">
    <h1>Join Ascentral</h1>
    <p>Create your Animo Ascend member account.</p>

    <?php if ($error !== ''): ?>
        <div class="register-message register-error">
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
        <div class="register-message register-success">
            <?= e($success) ?>
            <br>
            <a href="login.php">Proceed to Sign In</a>
        </div>
    <?php else: ?>

    <form method="POST">
        <input type="hidden" name="csrf_token"
               value="<?= e($_SESSION['register_csrf']) ?>">

        <div class="field">
            <label for="first_name">First Name</label>
            <input type="text" id="first_name" name="first_name"
                   maxlength="50" required>
        </div>

        <div class="field">
            <label for="last_name">Last Name</label>
            <input type="text" id="last_name" name="last_name"
                   maxlength="50" required>
        </div>

        <div class="field">
            <label for="id_number">Student ID</label>
            <input type="text" id="id_number" name="id_number"
                   maxlength="8" pattern="[0-9]{8}"
                   placeholder="8-digit student ID" required>
        </div>

        <div class="field">
            <label for="dlsu_email">DLSU Email</label>
            <input type="email" id="dlsu_email" name="dlsu_email"
                   maxlength="100" placeholder="name@dlsu.edu.ph" required>
        </div>

        <div class="field">
            <label for="contact_no">Contact Number</label>
            <input type="tel" id="contact_no" name="contact_no"
                   maxlength="15">
        </div>

        <div class="field">
            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                   minlength="8" required>
        </div>

        <div class="field">
            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password"
                   name="confirm_password" minlength="8" required>
        </div>

        <button type="submit" class="btn">
            Create Account
        </button>
    </form>

    <?php endif; ?>

    <p class="login-link">
        Already have an account?
        <a href="login.php">Sign In</a>
    </p>
</div>

</body>
</html>
