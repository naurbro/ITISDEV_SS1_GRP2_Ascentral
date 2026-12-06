<?php
// Partner form, shared by add.php and edit.php. Expects $partner, $errors, $submitLabel, $cancelUrl.
$err = fn(string $f) => isset($errors[$f]) ? '<div class="field-error">' . e($errors[$f]) . '</div>' : '';
$cls = fn(string $f, string $extra = '') => trim('field ' . (isset($errors[$f]) ? 'has-error ' : '') . $extra);
?>
<form method="post" class="card card-pad" novalidate>
    <div class="form-section">
        <h2>Partner profile</h2>
        <p class="muted">Only the partner name and type are required.</p>
    </div>
    <div class="form-grid">
        <div class="<?= $cls('partner_name') ?>">
            <label for="partner_name">Partner name</label>
            <input type="text" id="partner_name" name="partner_name" maxlength="150" placeholder="Crux Climbing Hub" value="<?= e($partner['partner_name']) ?>">
            <?= $err('partner_name') ?>
        </div>
        <div class="<?= $cls('partner_type') ?>">
            <label for="partner_type">Type</label>
            <select id="partner_type" name="partner_type">
                <?php foreach (['Organization', 'Company'] as $o): ?>
                    <option value="<?= $o ?>" <?= $partner['partner_type'] === $o ? 'selected' : '' ?>><?= $o ?></option>
                <?php endforeach; ?>
            </select>
            <?= $err('partner_type') ?>
        </div>
        <div class="<?= $cls('contact_person') ?>">
            <label for="contact_person">Contact person <span class="muted">(optional)</span></label>
            <input type="text" id="contact_person" name="contact_person" maxlength="100" placeholder="Maria Santos" value="<?= e($partner['contact_person']) ?>">
            <?= $err('contact_person') ?>
        </div>
        <div class="<?= $cls('contact_email') ?>">
            <label for="contact_email">Contact email <span class="muted">(optional)</span></label>
            <input type="email" id="contact_email" name="contact_email" maxlength="100" placeholder="partnerships@example.com" value="<?= e($partner['contact_email']) ?>">
            <?= $err('contact_email') ?>
        </div>
        <div class="<?= $cls('contact_no') ?>">
            <label for="contact_no">Contact number <span class="muted">(optional)</span></label>
            <input type="text" id="contact_no" name="contact_no" maxlength="15" placeholder="0917 123 4567" value="<?= e($partner['contact_no']) ?>">
            <?= $err('contact_no') ?>
        </div>
        <div class="<?= $cls('status') ?>">
            <label for="status">Status</label>
            <select id="status" name="status">
                <?php foreach (['Active', 'Ended'] as $o): ?>
                    <option value="<?= $o ?>" <?= $partner['status'] === $o ? 'selected' : '' ?>><?= $o ?></option>
                <?php endforeach; ?>
            </select>
            <?= $err('status') ?>
        </div>
        <div class="<?= $cls('start_date') ?>">
            <label for="start_date">Agreement start <span class="muted">(optional)</span></label>
            <input type="date" id="start_date" name="start_date" value="<?= e($partner['start_date']) ?>">
            <?= $err('start_date') ?>
        </div>
        <div class="<?= $cls('end_date') ?>">
            <label for="end_date">Agreement end <span class="muted">(optional)</span></label>
            <input type="date" id="end_date" name="end_date" value="<?= e($partner['end_date']) ?>">
            <?= $err('end_date') ?>
        </div>
        <div class="<?= $cls('agreement_terms', 'full') ?>">
            <label for="agreement_terms">Agreement details <span class="muted">(optional)</span></label>
            <textarea id="agreement_terms" name="agreement_terms" placeholder="What each side agreed to, e.g. 20% member discount in exchange for logo placement"><?= e($partner['agreement_terms']) ?></textarea>
            <?= $err('agreement_terms') ?>
        </div>
    </div>
    <div class="form-actions">
        <button type="submit" class="btn"><?= e($submitLabel) ?></button>
        <a href="<?= e($cancelUrl) ?>" class="btn btn-secondary">Cancel</a>
    </div>
</form>
