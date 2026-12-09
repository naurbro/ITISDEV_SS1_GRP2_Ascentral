
<?php
// Add a member (US-03)

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/functions.php';

// Only Admins and users with Members permission can access this page.
$currentUser = require_module_access($pdo, 'members');

$member = member_input(['date_joined' => date('Y-m-d')]);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member = member_input($_POST);
    $errors = validate_member($pdo, $member);

    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO members
                (id_number, first_name, last_name, dlsu_email,
                 contact_no, date_joined, status)
                VALUES (?, ?, ?, ?, ?, ?, ?)'
            );

            $stmt->execute([
                $member['id_number'],
                $member['first_name'],
                $member['last_name'],
                $member['dlsu_email'],
                $member['contact_no'] !== ''
                    ? $member['contact_no']
                    : null,
                $member['date_joined'],
                $member['status'],
            ]);

            header('Location: index.php?msg=added');
            exit;

        } catch (PDOException $e) {
            error_log('Add member error: ' . $e->getMessage());
            $errors[] = 'Unable to add member. Please check the information and try again.';
        }
    }
}

$pageTitle = 'Add member';
$pageSubtitle = 'Register a new Animo Ascend member';
$activeNav = 'members';
$submitLabel = 'Add member';

require_once __DIR__ . '/../../includes/header.php';
?>

<?php if ($errors): ?>
    <div class="alert alert-error">
        Please fix the following errors:
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php require __DIR__ . '/form.php'; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
