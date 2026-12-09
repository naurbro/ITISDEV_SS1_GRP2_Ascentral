<?php
// Data Management · Data Import
// Import membership records and fee payments from Google Sheets CSV exports.
// Valid rows are imported; invalid rows are skipped and listed with the reason.
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/audit.php';
require_once __DIR__ . '/functions.php';

$specs = import_specs();

// Open to anyone who can manage members (HR) or finance; each import type
// is then limited to its own module permission.
if (!is_logged_in()) {
    header('Location: ' . app_base_url() . '/login.php');
    exit;
}
$allowedTypes = array_keys(array_filter($specs, fn($s) => has_module_permission($pdo, $s['permission'])));
if (!$allowedTypes) {
    require_module_access($pdo, 'members'); // shows Access Denied / redirects as usual
}
$currentUser = require_module_access($pdo, $specs[$allowedTypes[0]]['permission']);

if (empty($_SESSION['import_csrf'])) {
    $_SESSION['import_csrf'] = bin2hex(random_bytes(32));
}

$type = in_array($_POST['type'] ?? $_GET['type'] ?? '', $allowedTypes, true)
    ? ($_POST['type'] ?? $_GET['type'])
    : $allowedTypes[0];
$mode = ($_POST['mode'] ?? 'preview') === 'import' ? 'import' : 'preview';

$fileError = null;
$result = null; // ['valid' => [...], 'invalid' => [...], 'imported' => n, 'mode' => ...]

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $fileError = 'The file must not exceed 2 MB.';
    } elseif (!hash_equals($_SESSION['import_csrf'], $_POST['csrf_token'] ?? '')) {
        $fileError = 'Invalid request. Please refresh the page and try again.';
    } else {
        $file = $_FILES['csv'] ?? null;
        $fileError = import_validate_file($file);

        if (!$fileError) {
            $parsed = import_read_csv($file['tmp_name'], $specs[$type]);
            if (is_string($parsed)) {
                $fileError = $parsed;
            } else {
                $valid = [];
                $invalid = [];
                $seen = ['id' => [], 'email' => []];

                foreach ($parsed['rows'] as $line => $row) {
                    if ($type === 'members') {
                        [$clean, $errs] = import_check_member($pdo, $row, $seen);
                        if (!$errs) {
                            $seen['id'][$clean['id_number']] = $line;
                            $seen['email'][$clean['dlsu_email']] = $line;
                        }
                    } else {
                        [$clean, $errs] = import_check_payment($pdo, $row, $seen);
                        if (!$errs) {
                            $seen[$clean['member_id'] . '-' . $clean['term_id']] = $line;
                        }
                    }

                    if ($errs) {
                        $invalid[] = ['line' => $line, 'row' => $row, 'errors' => $errs];
                    } else {
                        $valid[] = ['line' => $line, 'row' => $row, 'clean' => $clean];
                    }
                }

                $imported = 0;
                if ($mode === 'import' && $valid) {
                    try {
                        $pdo->beginTransaction();

                        if ($type === 'members') {
                            $stmt = $pdo->prepare("
                                INSERT INTO members (id_number, first_name, last_name, dlsu_email, contact_no, date_joined, status)
                                VALUES (?, ?, ?, ?, ?, ?, ?)
                            ");
                            foreach ($valid as $v) {
                                $c = $v['clean'];
                                $stmt->execute([$c['id_number'], $c['first_name'], $c['last_name'], $c['dlsu_email'],
                                    $c['contact_no'] !== '' ? $c['contact_no'] : null, $c['date_joined'], $c['status']]);
                                $imported++;
                            }
                        } else {
                            $stmt = $pdo->prepare("
                                INSERT INTO fee_payments (member_id, term_id, amount, payment_date, reference_no, recorded_by)
                                VALUES (?, ?, ?, ?, ?, ?)
                            ");
                            foreach ($valid as $v) {
                                $c = $v['clean'];
                                $amount = number_format((float) $c['amount'], 2, '.', '');
                                $stmt->execute([$c['member_id'], $c['term_id'], $amount, $c['payment_date'],
                                    $c['reference_no'], (int) $currentUser['user_id']]);
                                $pid = (int) $pdo->lastInsertId();
                                audit_log($pdo, 'PAYMENT_IMPORT', 'fee_payments', $pid,
                                    "Payment imported from CSV: Member ID {$c['member_id']}, Term ID {$c['term_id']}, Amount {$amount}.");
                                $imported++;
                            }
                        }

                        audit_log($pdo, $type === 'members' ? 'IMPORT_MEMBERS' : 'IMPORT_PAYMENTS', null, null,
                            mb_substr("CSV import ({$file['name']}): {$imported} imported, " . count($invalid) . ' skipped', 0, 255));

                        $pdo->commit();
                    } catch (Throwable $ex) {
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        error_log('Import error: ' . $ex->getMessage());
                        $fileError = 'The import failed and nothing was saved. Please check the file and try again.';
                        $imported = 0;
                    }
                }

                if (!$fileError) {
                    $result = ['valid' => $valid, 'invalid' => $invalid, 'imported' => $imported,
                               'mode' => $mode, 'name' => $file['name'], 'header' => $parsed['header']];
                }
            }
        }
    }
}

$pageTitle = 'Data Import';
$pageSubtitle = 'Import membership and payment records from Google Sheets CSV exports.';
$activeNav = 'import';

require_once __DIR__ . '/../../includes/header.php';
$spec = $specs[$type];
?>

<?php if ($fileError): ?>
    <div class="alert alert-error"><?= e($fileError) ?></div>
<?php endif; ?>

<?php if ($result && $result['mode'] === 'import'): ?>
    <div class="alert alert-success">
        Imported <?= (int) $result['imported'] ?> row(s) from <?= e($result['name']) ?>.
        <?= count($result['invalid']) ? count($result['invalid']) . ' invalid row(s) were skipped (listed below).' : 'No rows were skipped.' ?>
    </div>
<?php endif; ?>

<div class="two-col">
    <form method="post" enctype="multipart/form-data" class="card card-pad">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['import_csrf']) ?>">
        <input type="hidden" name="MAX_FILE_SIZE" value="<?= IMPORT_MAX_BYTES ?>">

        <div class="form-section">
            <h2>Upload CSV</h2>
            <p class="muted">In Google Sheets: File → Download → Comma-separated values (.csv). Max 2 MB, <?= IMPORT_MAX_ROWS ?> rows.</p>
        </div>

        <div class="form-grid">
            <div class="field">
                <label for="type">What are you importing?</label>
                <select id="type" name="type" onchange="location='?type='+this.value">
                    <?php foreach ($allowedTypes as $t): ?>
                        <option value="<?= e($t) ?>" <?= $t === $type ? 'selected' : '' ?>><?= e($specs[$t]['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="csv">CSV file</label>
                <input type="file" id="csv" name="csv" accept=".csv,text/csv">
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" name="mode" value="preview" class="btn btn-secondary">Check file (no changes)</button>
            <button type="submit" name="mode" value="import" class="btn"
                    onclick="return confirm('Import all valid rows now? Invalid rows will be skipped.');">Import valid rows</button>
        </div>
    </form>

    <div class="card card-pad">
        <h2 style="margin-top:0;">Expected columns</h2>
        <p class="muted" style="margin-bottom:8px;">First row must be the header. Column order doesn't matter; headings are not case-sensitive.</p>
        <ul style="padding-left:18px; font-size:13px; line-height:1.9;">
            <?php foreach ($spec['required'] as $c): ?><li><span class="mono"><?= e($c) ?></span></li><?php endforeach; ?>
            <?php foreach ($spec['optional'] as $c): ?><li><span class="mono"><?= e($c) ?></span> <span class="muted">(optional)</span></li><?php endforeach; ?>
        </ul>
        <p class="muted" style="font-size:13px;">
            <?php if ($type === 'members'): ?>
                Dates may be YYYY-MM-DD or M/D/YYYY. Status defaults to Active. Rows whose ID number or email already exists are skipped.
            <?php else: ?>
                Members are matched by ID number; terms by academic year (e.g. 2026-2027) and term number. A member can only have one payment per term.
            <?php endif; ?>
        </p>
        <a class="btn btn-secondary btn-small" href="sample.php?type=<?= e($type) ?>">Download sample CSV</a>
    </div>
</div>

<?php if ($result): ?>
    <div class="stats" style="margin-top:24px;">
        <div class="stat"><div><span>Rows in file</span><strong><?= count($result['valid']) + count($result['invalid']) ?></strong></div></div>
        <div class="stat"><div><span><?= $result['mode'] === 'import' ? 'Imported' : 'Ready to import' ?></span><strong><?= $result['mode'] === 'import' ? (int) $result['imported'] : count($result['valid']) ?></strong></div></div>
        <div class="stat"><div><span>Invalid (skipped)</span><strong style="<?= $result['invalid'] ? 'color:#b42318' : '' ?>"><?= count($result['invalid']) ?></strong></div></div>
    </div>

    <?php if ($result['invalid']): ?>
        <div class="card" style="margin-bottom:20px;">
            <div class="panel-title"><h2>Invalid rows</h2><span class="muted">Fix these in the sheet and import again.</span></div>
            <div class="table-wrap"><table>
                <thead><tr><th>Row</th><th>ID Number</th><th>Problem(s)</th></tr></thead>
                <tbody>
                <?php foreach ($result['invalid'] as $bad): ?>
                    <tr>
                        <td class="mono"><?= (int) $bad['line'] ?></td>
                        <td class="mono"><?= e($bad['row']['id_number'] ?? '') ?></td>
                        <td><?= e(ucfirst(implode('; ', $bad['errors']))) ?>.</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </div>
    <?php endif; ?>

    <?php if ($result['valid']): ?>
        <div class="card">
            <div class="panel-title">
                <h2><?= $result['mode'] === 'import' ? 'Imported rows' : 'Valid rows (preview)' ?></h2>
                <?php if ($result['mode'] === 'preview'): ?><span class="muted">Nothing has been saved yet.</span><?php endif; ?>
            </div>
            <div class="table-wrap"><table>
                <thead><tr>
                    <th>Row</th>
                    <?php if ($type === 'members'): ?>
                        <th>ID Number</th><th>Name</th><th>Email</th><th>Date Joined</th><th>Status</th>
                    <?php else: ?>
                        <th>ID Number</th><th>Term</th><th>Amount</th><th>Date</th><th>Reference</th>
                    <?php endif; ?>
                </tr></thead>
                <tbody>
                <?php foreach (array_slice($result['valid'], 0, 200) as $ok): $c = $ok['clean']; $r = $ok['row']; ?>
                    <tr>
                        <td class="mono"><?= (int) $ok['line'] ?></td>
                        <?php if ($type === 'members'): ?>
                            <td class="mono"><?= e($c['id_number']) ?></td>
                            <td><?= e($c['first_name'] . ' ' . $c['last_name']) ?></td>
                            <td><?= e($c['dlsu_email']) ?></td>
                            <td><?= e($c['date_joined']) ?></td>
                            <td><?= e($c['status']) ?></td>
                        <?php else: ?>
                            <td class="mono"><?= e($c['id_number']) ?></td>
                            <td>AY <?= e($r['academic_year']) ?> · T<?= (int) $r['term_no'] ?></td>
                            <td class="mono">₱<?= number_format((float) $c['amount'], 2) ?></td>
                            <td><?= e($c['payment_date']) ?></td>
                            <td class="mono"><?= e($c['reference_no']) ?></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
            <?php if (count($result['valid']) > 200): ?>
                <div class="card-pad muted">Showing the first 200 of <?= count($result['valid']) ?> rows.</div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
