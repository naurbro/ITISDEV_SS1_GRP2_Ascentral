<?php
// Edit a member, including their Active/Inactive status (US-03, US-04)

require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/functions.php';

$currentUser = require_module_access($pdo, 'members');

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM members WHERE member_id = ?');
$stmt->execute([$id]);
$existing = $stmt->fetch();

if (!$existing) {
    http_response_code(404);
    $pageTitle = 'Member not found';
    $activeNav = 'members';
    require_once __DIR__ . '/../../includes/header.php';
    echo '<div class="card empty"><strong>Member not found</strong><a href="index.php">Back to members</a></div>';
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

$member = member_input($existing);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member = member_input($_POST);
    $errors = validate_member($pdo, $member, $id);

    if (!$errors) {
        $stmt = $pdo->prepare(
            'UPDATE members
             SET id_number = ?, first_name = ?, last_name = ?, dlsu_email = ?, contact_no = ?, date_joined = ?, status = ?
             WHERE member_id = ?'
        );
        $stmt->execute([
            $member['id_number'], $member['first_name'], $member['last_name'], $member['dlsu_email'],
            $member['contact_no'] !== '' ? $member['contact_no'] : null, $member['date_joined'], $member['status'], $id,
        ]);
        header('Location: index.php?msg=updated');
        exit;
    }
}

$pageTitle = 'Edit member';
$pageSubtitle = 'Update member details and status';
$activeNav = 'members';
$submitLabel = 'Save changes';
require_once __DIR__ . '/../../includes/header.php';
?>
<?php if ($errors): ?><div class="alert alert-error">Please fix the highlighted fields.</div><?php endif; ?>
<?php require __DIR__ . '/form.php'; ?>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
