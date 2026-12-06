<?php
// Partner details + Deliverable Tracking (US-10): add deliverables, mark done or reopen.
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/functions.php';

$id = (int) ($_GET['id'] ?? 0);
$stmt = $pdo->prepare('SELECT * FROM partners WHERE partner_id = ?');
$stmt->execute([$id]);
$partner = $stmt->fetch();

if (!$partner) {
    http_response_code(404);
    $pageTitle = 'Partner not found';
    $activeNav = 'partners';
    require_once __DIR__ . '/../../includes/header.php';
    echo '<div class="card empty"><strong>Partner not found</strong><a href="index.php">Back to partners</a></div>';
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

$newDeliverable = ['description' => '', 'due_date' => ''];
$errors = [];

// Which deliverable is being edited (from the Edit link, or after a failed save)
$editId = (int) ($_GET['edit'] ?? 0);
$editValues = null;
$editErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $newDeliverable = [
            'description' => trim($_POST['description'] ?? ''),
            'due_date'    => trim($_POST['due_date'] ?? ''),
        ];
        if ($newDeliverable['description'] === '' || mb_strlen($newDeliverable['description']) > 255) {
            $errors['description'] = 'Describe the deliverable (up to 255 characters).';
        }
        if (!valid_date($newDeliverable['due_date'])) {
            $errors['due_date'] = 'Choose a due date.';
        }
        if (!$errors) {
            $stmt = $pdo->prepare('INSERT INTO deliverables (partner_id, description, due_date) VALUES (?, ?, ?)');
            $stmt->execute([$id, $newDeliverable['description'], $newDeliverable['due_date']]);
            header('Location: view.php?id=' . $id . '&msg=deliverable_added');
            exit;
        }
    }

    if ($action === 'update') {
        $editId = (int) ($_POST['deliverable_id'] ?? 0);
        $editValues = [
            'description' => trim($_POST['description'] ?? ''),
            'due_date'    => trim($_POST['due_date'] ?? ''),
        ];
        if ($editValues['description'] === '' || mb_strlen($editValues['description']) > 255) {
            $editErrors['description'] = 'Describe the deliverable (up to 255 characters).';
        }
        if (!valid_date($editValues['due_date'])) {
            $editErrors['due_date'] = 'Choose a due date.';
        }
        if (!$editErrors) {
            $stmt = $pdo->prepare('UPDATE deliverables SET description = ?, due_date = ? WHERE deliverable_id = ? AND partner_id = ?');
            $stmt->execute([$editValues['description'], $editValues['due_date'], $editId, $id]);
            header('Location: view.php?id=' . $id . '&msg=deliverable_updated');
            exit;
        }
    }

    if ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM deliverables WHERE deliverable_id = ? AND partner_id = ?');
        $stmt->execute([(int) ($_POST['deliverable_id'] ?? 0), $id]);
        header('Location: view.php?id=' . $id . '&msg=deliverable_deleted');
        exit;
    }

    if ($action === 'done' || $action === 'reopen') {
        $deliverableId = (int) ($_POST['deliverable_id'] ?? 0);
        $stmt = $action === 'done'
            ? $pdo->prepare("UPDATE deliverables SET status = 'Done', completed_at = NOW() WHERE deliverable_id = ? AND partner_id = ?")
            : $pdo->prepare("UPDATE deliverables SET status = 'Pending', completed_at = NULL WHERE deliverable_id = ? AND partner_id = ?");
        $stmt->execute([$deliverableId, $id]);
        header('Location: view.php?id=' . $id . '&msg=' . ($action === 'done' ? 'marked_done' : 'reopened'));
        exit;
    }
}

// Pending first (earliest due first), then completed
$stmt = $pdo->prepare("SELECT * FROM deliverables WHERE partner_id = ? ORDER BY status = 'Done', due_date");
$stmt->execute([$id]);
$deliverables = $stmt->fetchAll();

$messages = [
    'updated'           => 'Partner updated.',
    'deliverable_added' => 'Deliverable added.',
    'marked_done'       => 'Deliverable marked as done.',
    'reopened'          => 'Deliverable moved back to pending.',
    'deliverable_updated' => 'Deliverable updated.',
    'deliverable_deleted' => 'Deliverable deleted.',
];
$flash = $messages[$_GET['msg'] ?? ''] ?? null;
$fmt = fn(?string $d) => $d ? date('M j, Y', strtotime($d)) : '—';

$pageTitle    = $partner['partner_name'];
$pageSubtitle = $partner['partner_type'] . ' partner';
$activeNav    = 'partners';
require_once __DIR__ . '/../../includes/header.php';
?>
<?php if ($flash): ?><div class="alert alert-success"><?= e($flash) ?></div><?php endif; ?>
<?php if ($errors || $editErrors): ?><div class="alert alert-error">Please fix the deliverable details below.</div><?php endif; ?>

<div class="page-head">
    <a href="index.php">← All partners</a>
    <a href="edit.php?id=<?= $id ?>" class="btn btn-secondary">Edit partner</a>
</div>

<div class="two-col">
    <div class="card">
        <div class="panel-title">
            <h2>Deliverables</h2>
            <span class="badge badge-plain"><?= count($deliverables) ?></span>
        </div>

        <?php if (!$deliverables): ?>
            <div class="empty"><strong>No deliverables yet</strong>Add what this partner or Animo Ascend needs to deliver.</div>
        <?php else: ?>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Deliverable</th><th>Due date</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($deliverables as $d): [$state, $label] = due_state($d['due_date'], $d['status']); ?>
                        <?php if ((int) $d['deliverable_id'] === $editId):
                            $values = $editValues ?? ['description' => $d['description'], 'due_date' => $d['due_date']]; ?>
                            <tr class="is-editing">
                                <td colspan="4">
                                    <form method="post" class="row-edit" novalidate>
                                        <input type="hidden" name="action" value="update">
                                        <input type="hidden" name="deliverable_id" value="<?= (int) $d['deliverable_id'] ?>">
                                        <div class="field <?= isset($editErrors['description']) ? 'has-error' : '' ?>">
                                            <input type="text" name="description" maxlength="255" value="<?= e($values['description']) ?>" aria-label="Deliverable" autofocus>
                                            <?php if (isset($editErrors['description'])): ?><div class="field-error"><?= e($editErrors['description']) ?></div><?php endif; ?>
                                        </div>
                                        <div class="field <?= isset($editErrors['due_date']) ? 'has-error' : '' ?>">
                                            <input type="date" name="due_date" value="<?= e($values['due_date']) ?>" aria-label="Due date">
                                            <?php if (isset($editErrors['due_date'])): ?><div class="field-error"><?= e($editErrors['due_date']) ?></div><?php endif; ?>
                                        </div>
                                        <button type="submit" class="btn btn-small">Save</button>
                                        <a href="view.php?id=<?= $id ?>" class="btn btn-secondary btn-small">Cancel</a>
                                    </form>
                                </td>
                            </tr>
                            <?php continue; endif; ?>
                        <tr class="<?= $d['status'] === 'Done' ? 'is-done' : ($state === 'overdue' ? 'is-overdue' : '') ?>">
                            <td><?= e($d['description']) ?></td>
                            <td>
                                <?= e($fmt($d['due_date'])) ?><br>
                                <?php if ($d['status'] === 'Done'): ?>
                                    <small class="muted">Completed <?= e($fmt($d['completed_at'])) ?></small>
                                <?php elseif ($state !== 'later'): ?>
                                    <span class="due <?= $state ?>"><?= e($label) ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($d['status'] === 'Done'): ?>
                                    <span class="badge badge-done">Done</span>
                                <?php elseif ($state === 'overdue'): ?>
                                    <span class="badge badge-overdue">Overdue</span>
                                <?php else: ?>
                                    <span class="badge badge-pending">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <form method="post">
                                        <input type="hidden" name="deliverable_id" value="<?= (int) $d['deliverable_id'] ?>">
                                        <?php if ($d['status'] === 'Done'): ?>
                                            <button type="submit" name="action" value="reopen" class="link-btn">Reopen</button>
                                        <?php else: ?>
                                            <button type="submit" name="action" value="done" class="btn btn-secondary btn-small">Mark done</button>
                                        <?php endif; ?>
                                    </form>
                                    <a href="view.php?id=<?= $id ?>&amp;edit=<?= (int) $d['deliverable_id'] ?>" class="link-btn">Edit</a>
                                    <form method="post" onsubmit="return confirm('Delete this deliverable?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="deliverable_id" value="<?= (int) $d['deliverable_id'] ?>">
                                        <button type="submit" class="link-btn danger">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <form method="post" class="inline-form" novalidate>
            <input type="hidden" name="action" value="add">
            <div class="field <?= isset($errors['description']) ? 'has-error' : '' ?>">
                <input type="text" name="description" maxlength="255" placeholder="New deliverable, e.g. Post sponsor logo on IG" value="<?= e($newDeliverable['description']) ?>">
                <?php if (isset($errors['description'])): ?><div class="field-error"><?= e($errors['description']) ?></div><?php endif; ?>
            </div>
            <div class="field <?= isset($errors['due_date']) ? 'has-error' : '' ?>">
                <input type="date" name="due_date" value="<?= e($newDeliverable['due_date']) ?>" aria-label="Due date">
                <?php if (isset($errors['due_date'])): ?><div class="field-error"><?= e($errors['due_date']) ?></div><?php endif; ?>
            </div>
            <button type="submit" class="btn">Add</button>
        </form>
    </div>

    <aside class="card">
        <div class="panel-title">
            <h2>Partner details</h2>
            <span class="badge <?= $partner['status'] === 'Active' ? 'badge-active' : 'badge-ended' ?>"><?= e($partner['status']) ?></span>
        </div>
        <dl class="detail-list">
            <dt>Contact</dt><dd><?= e($partner['contact_person'] ?: '—') ?></dd>
            <dt>Email</dt><dd><?= $partner['contact_email'] ? '<a href="mailto:' . e($partner['contact_email']) . '">' . e($partner['contact_email']) . '</a>' : '—' ?></dd>
            <dt>Phone</dt><dd><?= e($partner['contact_no'] ?: '—') ?></dd>
            <dt>Agreement</dt><dd><?= e($fmt($partner['start_date'])) ?> – <?= e($fmt($partner['end_date'])) ?></dd>
            <dt>Terms</dt><dd><?= e($partner['agreement_terms'] ?: '—') ?></dd>
        </dl>
    </aside>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
