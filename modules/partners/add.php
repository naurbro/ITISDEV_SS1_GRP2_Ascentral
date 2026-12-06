<?php
// Add a partner (US-09)
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/functions.php';

$partner = partner_input([]);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $partner = partner_input($_POST);
    $errors = validate_partner($pdo, $partner);

    if (!$errors) {
        $stmt = $pdo->prepare(
            'INSERT INTO partners (partner_name, partner_type, contact_person, contact_email, contact_no, agreement_terms, start_date, end_date, status, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $partner['partner_name'], $partner['partner_type'], nullable($partner['contact_person']), nullable($partner['contact_email']),
            nullable($partner['contact_no']), nullable($partner['agreement_terms']), nullable($partner['start_date']),
            nullable($partner['end_date']), $partner['status'], current_user_id(),
        ]);
        header('Location: index.php?msg=added');
        exit;
    }
}

$pageTitle    = 'Add partner';
$pageSubtitle = 'Record a new partner organization or company';
$activeNav    = 'partners';
$submitLabel  = 'Add partner';
$cancelUrl    = 'index.php';
require_once __DIR__ . '/../../includes/header.php';
?>
<?php if ($errors): ?><div class="alert alert-error">Please fix the highlighted fields.</div><?php endif; ?>
<?php require __DIR__ . '/form.php'; ?>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
