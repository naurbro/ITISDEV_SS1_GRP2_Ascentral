<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/audit.php';

$currentUser = require_module_access($pdo, 'users');

if ($currentUser['role_name'] !== 'Admin') {
    http_response_code(403);
    exit('Access denied. Only Admin can manage users.');
}

if (empty($_SESSION['user_management_csrf'])) {
    $_SESSION['user_management_csrf'] = bin2hex(random_bytes(32));
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['user_management_csrf'], $csrf)) {
        $error = 'Invalid request. Please refresh the page.';
    } else {
        $action = $_POST['action'] ?? '';

        try {
            if ($action === 'create_user') {
                $email = strtolower(trim($_POST['email'] ?? ''));
                $password = $_POST['password'] ?? '';
                $roleId = (int) ($_POST['role_id'] ?? 0);

                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception('Please enter a valid email address.');
                }
                if (strlen($password) < 8) {
                    throw new Exception('Password must contain at least 8 characters.');
                }

                $roleStmt = $pdo->prepare("SELECT role_id, role_name FROM roles WHERE role_id = ?");
                $roleStmt->execute([$roleId]);
                $role = $roleStmt->fetch();

                if (!$role) {
                    throw new Exception('Please select a valid role.');
                }

                $check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
                $check->execute([$email]);
                if ((int) $check->fetchColumn() > 0) {
                    throw new Exception('An account with this email already exists.');
                }

                $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                $insert = $pdo->prepare("
                    INSERT INTO users (email, password_hash, role_id, is_active)
                    VALUES (?, ?, ?, 1)
                ");
                $insert->execute([$email, $passwordHash, $roleId]);
                $newUserId = (int) $pdo->lastInsertId();

                audit_log(
                    $pdo,
                    'USER_CREATE',
                    'users',
                    $newUserId,
                    "Created account {$email} with role {$role['role_name']}."
                );

                $success = 'New user account created successfully.';
            } elseif ($action === 'update_role') {
                $targetUserId = (int) ($_POST['user_id'] ?? 0);
                $newRoleId = (int) ($_POST['role_id'] ?? 0);

                if ($targetUserId === (int) $currentUser['user_id']) {
                    throw new Exception('You cannot change your own role.');
                }

                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    SELECT u.user_id, u.email, u.role_id, r.role_name
                    FROM users u
                    INNER JOIN roles r ON r.role_id = u.role_id
                    WHERE u.user_id = ?
                    FOR UPDATE
                ");
                $stmt->execute([$targetUserId]);
                $target = $stmt->fetch();

                $roleStmt = $pdo->prepare("SELECT role_id, role_name FROM roles WHERE role_id = ?");
                $roleStmt->execute([$newRoleId]);
                $newRole = $roleStmt->fetch();

                if (!$target || !$newRole) {
                    throw new Exception('User or selected role was not found.');
                }

                $oldRoleId = (int) $target['role_id'];
                $oldRoleName = $target['role_name'];

                if ($oldRoleId !== $newRoleId) {
                    $update = $pdo->prepare("UPDATE users SET role_id = ? WHERE user_id = ?");
                    $update->execute([$newRoleId, $targetUserId]);

                    audit_log(
                        $pdo,
                        'ROLE_CHANGE',
                        'users',
                        $targetUserId,
                        "Role changed from {$oldRoleName} (ID {$oldRoleId}) to {$newRole['role_name']} (ID {$newRoleId})."
                    );
                }

                $pdo->commit();
                $success = 'User role updated successfully.';
            } elseif ($action === 'toggle_status') {
                $targetUserId = (int) ($_POST['user_id'] ?? 0);

                if ($targetUserId === (int) $currentUser['user_id']) {
                    throw new Exception('You cannot deactivate your own account.');
                }

                $pdo->beginTransaction();

                $stmt = $pdo->prepare("
                    SELECT user_id, email, is_active
                    FROM users
                    WHERE user_id = ?
                    FOR UPDATE
                ");
                $stmt->execute([$targetUserId]);
                $target = $stmt->fetch();

                if (!$target) {
                    throw new Exception('User account not found.');
                }

                $newStatus = (int) $target['is_active'] === 1 ? 0 : 1;
                $label = $newStatus === 1 ? 'Activated' : 'Deactivated';

                $update = $pdo->prepare("UPDATE users SET is_active = ? WHERE user_id = ?");
                $update->execute([$newStatus, $targetUserId]);

                audit_log(
                    $pdo,
                    'USER_STATUS_CHANGE',
                    'users',
                    $targetUserId,
                    "{$label} account {$target['email']}."
                );

                $pdo->commit();
                $success = "Account {$label} successfully.";
            } else {
                throw new Exception('Invalid action.');
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('User management error: ' . $e->getMessage());
            $error = ($e instanceof PDOException)
                ? 'A database error occurred. Please try again.'
                : $e->getMessage();
        }
    }
}

$users = $pdo->query("
    SELECT u.user_id, u.email, u.role_id, u.is_active, r.role_name
    FROM users u
    LEFT JOIN roles r ON r.role_id = u.role_id
    ORDER BY u.user_id
")->fetchAll();

$roles = $pdo->query("SELECT role_id, role_name FROM roles ORDER BY role_id")->fetchAll();

$pageTitle = 'User Management';
$pageSubtitle = 'Create accounts, assign roles, and activate or deactivate users.';
$activeNav = 'users';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="card card-pad">
    <h2>Create New Account</h2>
    <p>Register a user and assign their system role.</p>

    <?php if ($success !== ''): ?>
        <div class="alert alert-success"><?= e($success) ?></div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['user_management_csrf']) ?>">
        <input type="hidden" name="action" value="create_user">

        <div class="field">
            <label for="email">Email Address</label>
            <input type="email" id="email" name="email" placeholder="Enter user's email" required>
        </div>

        <div class="field">
            <label for="password">Temporary Password</label>
            <input type="password" id="password" name="password" minlength="8" required>
            <small>Minimum of 8 characters.</small>
        </div>

        <div class="field">
            <label for="new_role">Assign Role</label>
            <select name="role_id" id="new_role" required>
                <option value="">Select a role</option>
                <?php foreach ($roles as $role): ?>
                    <option value="<?= e($role['role_id']) ?>"><?= e($role['role_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn">Create Account</button>
    </form>
</div>

<div class="card card-pad" style="margin-top:24px;">
    <h2>Registered Users</h2>
    <p>View accounts, update assigned roles, and manage active status.</p>

    <div style="overflow-x:auto;">
        <table>
            <thead>
                <tr>
                    <th>User ID</th>
                    <th>Email</th>
                    <th>Current Role</th>
                    <th>Status</th>
                    <th>Change Role</th>
                    <th>Account Access</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td><?= e($user['user_id']) ?></td>
                        <td><?= e($user['email']) ?></td>
                        <td><?= e($user['role_name'] ?? 'Unassigned') ?></td>
                        <td><?= (int) $user['is_active'] ? 'Active' : 'Inactive' ?></td>
                        <td>
                            <?php if ((int) $user['user_id'] === (int) $currentUser['user_id']): ?>
                                Current account
                            <?php else: ?>
                                <form method="POST" style="display:flex; gap:8px; align-items:center;">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['user_management_csrf']) ?>">
                                    <input type="hidden" name="action" value="update_role">
                                    <input type="hidden" name="user_id" value="<?= e($user['user_id']) ?>">

                                    <select name="role_id" required>
                                        <?php foreach ($roles as $role): ?>
                                            <option
                                                value="<?= e($role['role_id']) ?>"
                                                <?= (int) $role['role_id'] === (int) $user['role_id'] ? 'selected' : '' ?>>
                                                <?= e($role['role_name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>

                                    <button type="submit" class="btn">Update Role</button>
                                </form>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ((int) $user['user_id'] === (int) $currentUser['user_id']): ?>
                                —
                            <?php else: ?>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['user_management_csrf']) ?>">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="user_id" value="<?= e($user['user_id']) ?>">
                                    <button type="submit" class="btn">
                                        <?= (int) $user['is_active'] ? 'Deactivate' : 'Activate' ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>