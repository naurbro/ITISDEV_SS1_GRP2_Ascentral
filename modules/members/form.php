<?php
// The member form, shared by add.php and edit.php.
// Expects: $member (field values), $errors (field => message), $submitLabel.
$err = fn(string $field) => isset($errors[$field]) ? '<div class="field-error">' . e($errors[$field]) . '</div>' : '';
$cls = fn(string $field) => isset($errors[$field]) ? 'field has-error' : 'field';
?>
<form method="post" class="card card-pad" novalidate>
    <div class="form-section">
        <h2>Member details</h2>
        <p class="muted">Fields marked optional can be left blank.</p>
    </div>
    <div class="form-grid">
        <div class="<?= $cls('first_name') ?>">
            <label for="first_name">First name</label>
            <input type="text" id="first_name" name="first_name" maxlength="50" placeholder="Juan" value="<?= e($member['first_name']) ?>">
            <?= $err('first_name') ?>
        </div>
        <div class="<?= $cls('last_name') ?>">
            <label for="last_name">Last name</label>
            <input type="text" id="last_name" name="last_name" maxlength="50" placeholder="Dela Cruz" value="<?= e($member['last_name']) ?>">
            <?= $err('last_name') ?>
        </div>
        <div class="<?= $cls('id_number') ?>">
            <label for="id_number">ID number</label>
            <input type="text" id="id_number" name="id_number" maxlength="8" inputmode="numeric" placeholder="12345678" value="<?= e($member['id_number']) ?>">
            <?= $err('id_number') ?>
        </div>
        <div class="<?= $cls('dlsu_email') ?>">
            <label for="dlsu_email">DLSU email</label>
            <input type="email" id="dlsu_email" name="dlsu_email" maxlength="100" placeholder="juan_delacruz@dlsu.edu.ph" value="<?= e($member['dlsu_email']) ?>">
            <?= $err('dlsu_email') ?>
        </div>
        <div class="<?= $cls('contact_no') ?>">
            <label for="contact_no">Contact number <span class="muted">(optional)</span></label>
            <input type="text" id="contact_no" name="contact_no" maxlength="15" placeholder="0917 123 4567" value="<?= e($member['contact_no']) ?>">
            <?= $err('contact_no') ?>
        </div>
        <div class="<?= $cls('date_joined') ?>">
            <label for="date_joined">Date joined</label>
            <input type="date" id="date_joined" name="date_joined" value="<?= e($member['date_joined']) ?>">
            <?= $err('date_joined') ?>
        </div>
        <div class="<?= $cls('status') ?>">
            <label for="status">Status</label>
            <select id="status" name="status">
                <?php foreach (['Active', 'Inactive'] as $option): ?>
                    <option value="<?= $option ?>" <?= $member['status'] === $option ? 'selected' : '' ?>><?= $option ?></option>
                <?php endforeach; ?>
            </select>
            <?= $err('status') ?>
        </div>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn"><?= e($submitLabel) ?></button>
        <a href="index.php" class="btn btn-secondary">Cancel</a>
    </div>
</form>
