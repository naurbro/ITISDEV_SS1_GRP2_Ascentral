<?php
// Edit a partner (US-09)
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/functions.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM partners WHERE partner_id = ?');
$stmt->execute([$id]);
$existing = $stmt->fetch();

if (!$existing) {
    http_response_code(404);
    $pageTitle = 'Partner not found';
    $activeNav = 'partners';
    require_once __DIR__ . '/../../includes/header.php';
    echo '<div class="card empty"><strong>Partner not found</strong><a href="index.php">Back to partners</a></div>';
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

$partner = partner_input(array_map(fn($v) => (string) $v, $existing));
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $partner = partner_input($_POST);
    $errors = validate_partner($pdo, $partner, $id);

    if (!$errors) {
        $stmt = $pdo->prepare(
            'UPDATE partners
             SET partner_name = ?, partner_type = ?, contact_person = ?, contact_email = ?, contact_no = ?,
                 agreement_terms = ?, start_date = ?, end_date = ?, status = ?
             WHERE partner_id = ?'
        );
        $stmt->execute([
            $partner['partner_name'], $partner['partner_type'], nullable($partner['contact_person']), nullable($partner['contact_email']),
            nullable($partner['contact_no']), nullable($partner['agreement_terms']), nullable($partner['start_date']),
            nullable($partner['end_date']), $partner['status'], $id,
        ]);
        header('Location: view.php?id=' . $id . '&msg=updated');
        exit;
    }
}

$pageTitle    = 'Edit partner';
$pageSubtitle = $existing['partner_name'];
$activeNav    = 'partners';
$submitLabel  = 'Save changes';
$cancelUrl    = 'view.php?id=' . $id;
require_once __DIR__ . '/../../includes/header.php';
?>
<?php if ($errors): ?><div class="alert alert-error">Please fix the highlighted fields.</div><?php endif; ?>
<?php require __DIR__ . '/form.php'; ?>
<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
