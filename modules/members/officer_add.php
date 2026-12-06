<?php
// Add an officer: links an existing member to a position, branch, and term.
require_once __DIR__ . '/../../includes/db.php';

$members  = $pdo->query("SELECT member_id, first_name, last_name, id_number FROM members WHERE status = 'Active' ORDER BY last_name, first_name")->fetchAll();
$branches = $pdo->query('SELECT branch_id, branch_name FROM branches ORDER BY branch_id')->fetchAll();
$terms    = $pdo->query('SELECT term_id, academic_year, term_no FROM terms ORDER BY start_date DESC')->fetchAll();
$current  = $pdo->query('SELECT term_id FROM terms WHERE CURDATE() BETWEEN start_date AND end_date LIMIT 1')->fetchColumn();

$form = [
    'member_id' => '',
    'position'  => '',
    'branch_id' => '',
    'term_id'   => (string) ($current ?: ($terms[0]['term_id'] ?? '')),
];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [
        'member_id' => $_POST['member_id'] ?? '',
        'position'  => trim($_POST['position'] ?? ''),
        'branch_id' => $_POST['branch_id'] ?? '',
        'term_id'   => $_POST['term_id'] ?? '',
    ];

    if (!in_array((int) $form['member_id'], array_map('intval', array_column($members, 'member_id')), true)) {
        $errors['member_id'] = 'Choose an active member.';
    }
    if ($form['position'] === '' || mb_strlen($form['position']) > 60) {
        $errors['position'] = 'Enter a position (up to 60 characters).';
    }
    if ($form['branch_id'] !== '' && !in_array((int) $form['branch_id'], array_map('intval', array_column($branches, 'branch_id')), true)) {
        $errors['branch_id'] = 'Choose a valid branch.';
    }
    if (!in_array((int) $form['term_id'], array_map('intval', array_column($terms, 'term_id')), true)) {
        $errors['term_id'] = 'Choose a term.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT 1 FROM officer_terms WHERE member_id = ? AND term_id = ? AND position = ?');
        $stmt->execute([$form['member_id'], $form['term_id'], $form['position']]);
        if ($stmt->fetch()) {
            $errors['position'] = 'This member already holds this position for that term.';
        }
    }

    if (!$errors) {
        $stmt = $pdo->prepare('INSERT INTO officer_terms (member_id, term_id, branch_id, position) VALUES (?, ?, ?, ?)');
        $stmt->execute([$form['member_id'], $form['term_id'], $form['branch_id'] !== '' ? $form['branch_id'] : null, $form['position']]);
        header('Location: officers.php?msg=added');
        exit;
    }
}

$err = fn(string $f) => isset($errors[$f]) ? '<div class="field-error">' . e($errors[$f]) . '</div>' : '';
$cls = fn(string $f) => isset($errors[$f]) ? 'field has-error' : 'field';

$pageTitle    = 'Add officer';
$pageSubtitle = 'Assign a member to an officer position';
$activeNav    = 'officers';
require_once __DIR__ . '/../../includes/header.php';
?>
<?php if ($errors): ?><div class="alert alert-error">Please fix the highlighted fields.</div><?php endif; ?>

<form method="post" class="card card-pad" novalidate>
    <div class="form-section">
        <h2>Officer details</h2>
        <p class="muted">Only active members can be assigned. Leave Branch empty for Executive Board positions.</p>
    </div>
    <div class="form-grid">
        <div class="<?= $cls('member_id') ?>">
            <label for="member_id">Member</label>
            <select id="member_id" name="member_id">
                <option value="">Choose a member…</option>
                <?php foreach ($members as $m): ?>
                    <option value="<?= (int) $m['member_id'] ?>" <?= (string) $m['member_id'] === (string) $form['member_id'] ? 'selected' : '' ?>>
                        <?= e($m['last_name'] . ', ' . $m['first_name'] . ' (' . $m['id_number'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= $err('member_id') ?>
        </div>
        <div class="<?= $cls('position') ?>">
            <label for="position">Position</label>
            <input type="text" id="position" name="position" maxlength="60" placeholder="Vice President" value="<?= e($form['position']) ?>">
            <?= $err('position') ?>
        </div>
        <div class="<?= $cls('branch_id') ?>">
            <label for="branch_id">Branch</label>
            <select id="branch_id" name="branch_id">
                <option value="">Executive Board (no branch)</option>
                <?php foreach ($branches as $b): ?>
                    <option value="<?= (int) $b['branch_id'] ?>" <?= (string) $b['branch_id'] === (string) $form['branch_id'] ? 'selected' : '' ?>><?= e($b['branch_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?= $err('branch_id') ?>
        </div>
        <div class="<?= $cls('term_id') ?>">
            <label for="term_id">Term</label>
            <select id="term_id" name="term_id">
                <?php foreach ($terms as $t): ?>
                    <option value="<?= (int) $t['term_id'] ?>" <?= (string) $t['term_id'] === (string) $form['term_id'] ? 'selected' : '' ?>>
                        AY <?= e($t['academic_year']) ?> · Term <?= (int) $t['term_no'] ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?= $err('term_id') ?>
        </div>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn">Add officer</button>
        <a href="officers.php" class="btn btn-secondary">Cancel</a>
    </div>
</form>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
