<?php
// Add a member (US-03)
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/functions.php';

$member = member_input(['date_joined' => date('Y-m-d')]);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $member = member_input($_POST);
    $errors = validate_member($pdo, $member);

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO members (id_number, first_name, last_name, dlsu_email, contact_no, date_joined, status)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $member['id_number'], $member['first_name'], $member['last_name'], $member['dlsu_email'],
            $member['contact_no'] !== '' ? $member['contact_no'] : null, $member['date_joined'], $member['status'],
        ]);
        header('Location: index.php?msg=added');
        exit;
    }
}

$pageTitle = 'Add member';
$pageSubtitle = 'Register a new Animo Ascend member';
$activeNav = 'members';
$submitLabel = 'Add member';
require_once __DIR__ . '/../../includes/header.php';
?>
<?php if ($errors): ?><div class="alert alert-error">Please fix the highlighted fields.</div><?php endif; ?>
<?php require __DIR__ . '/form.php'; ?>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
