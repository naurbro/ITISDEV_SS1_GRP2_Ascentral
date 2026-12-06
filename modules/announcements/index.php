<?php
// Announcements: officers post updates here. Posts marked "Everyone" also appear on the public page (public.php),
// which members can open without logging in. "Officers only" posts stay inside the system.
require_once __DIR__ . '/../../includes/db.php';

// Until login is built, posts are saved under the admin account (user_id 1).
if (!function_exists('current_user_id')) {
    function current_user_id(): int
    {
        return (int) ($_SESSION['user_id'] ?? 1);
    }
}

// "5 minutes ago", "2 days ago", or a date for older posts
function time_ago(string $datetime): string
{
    $seconds = time() - strtotime($datetime);
    if ($seconds < 60)     return 'Just now';
    if ($seconds < 3600)   return floor($seconds / 60) . ' min ago';
    if ($seconds < 86400)  { $h = floor($seconds / 3600);  return $h . ($h == 1 ? ' hour ago' : ' hours ago'); }
    if ($seconds < 604800) { $d = floor($seconds / 86400); return $d . ($d == 1 ? ' day ago' : ' days ago'); }
    return date('M j, Y', strtotime($datetime));
}

// Shared checks for posting and editing
function validate_announcement(array $f): array
{
    $errors = [];
    if ($f['title'] === '' || mb_strlen($f['title']) > 150) {
        $errors['title'] = 'Enter a title (up to 150 characters).';
    }
    if ($f['body'] === '' || mb_strlen($f['body']) > 2000) {
        $errors['body'] = 'Write the announcement (up to 2,000 characters).';
    }
    if (!in_array($f['audience'], ['Everyone', 'Officers'], true)) {
        $errors['audience'] = 'Choose who can see this.';
    }
    return $errors;
}

// Reads the posted form fields
function announcement_input(): array
{
    return [
        'title'    => trim($_POST['title'] ?? ''),
        'body'     => trim($_POST['body'] ?? ''),
        'audience' => $_POST['audience'] ?? '',
    ];
}

$form = ['title' => '', 'body' => '', 'audience' => 'Everyone'];
$errors = [];
$editId = (int) ($_GET['edit'] ?? 0);
$editForm = null;
$editErrors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'post') {
        $form = announcement_input();
        $errors = validate_announcement($form);
        if (!$errors) {
            $stmt = $pdo->prepare('INSERT INTO announcements (title, body, audience, posted_by) VALUES (?, ?, ?, ?)');
            $stmt->execute([$form['title'], $form['body'], $form['audience'], current_user_id()]);
            header('Location: index.php?msg=posted');
            exit;
        }
    }

    if ($action === 'update') {
        $editId   = (int) ($_POST['announcement_id'] ?? 0);
        $editForm = announcement_input();
        $editErrors = validate_announcement($editForm);
        if (!$editErrors) {
            $stmt = $pdo->prepare('UPDATE announcements SET title = ?, body = ?, audience = ? WHERE announcement_id = ?');
            $stmt->execute([$editForm['title'], $editForm['body'], $editForm['audience'], $editId]);
            header('Location: index.php?msg=updated');
            exit;
        }
    }

    if ($action === 'delete') {
        $stmt = $pdo->prepare('DELETE FROM announcements WHERE announcement_id = ?');
        $stmt->execute([(int) ($_POST['announcement_id'] ?? 0)]);
        header('Location: index.php?msg=deleted');
        exit;
    }
}

// Feed, newest first, with the poster's name (from their member record) and role
$announcements = $pdo->query(
    "SELECT a.announcement_id, a.title, a.body, a.audience, a.posted_at,
            COALESCE(CONCAT(m.first_name, ' ', m.last_name), r.role_name) AS author,
            r.role_name
     FROM announcements a
     JOIN users u        ON u.user_id = a.posted_by
     JOIN roles r        ON r.role_id = u.role_id
     LEFT JOIN members m ON m.member_id = u.member_id
     ORDER BY a.posted_at DESC, a.announcement_id DESC"
)->fetchAll();

// "Who can see this" choice, used by both the post form and the edit form
function audience_picker(string $selected, string $idPrefix, ?string $error): void
{ ?>
    <div class="field <?= $error ? 'has-error' : '' ?>">
        <span class="field-label">Who can see this</span>
        <div class="audience-picker">
            <label for="<?= $idPrefix ?>-everyone">
                <input type="radio" id="<?= $idPrefix ?>-everyone" name="audience" value="Everyone" <?= $selected === 'Everyone' ? 'checked' : '' ?>>
                <span><strong>Everyone</strong><small>Members see it on the public page</small></span>
            </label>
            <label for="<?= $idPrefix ?>-officers">
                <input type="radio" id="<?= $idPrefix ?>-officers" name="audience" value="Officers" <?= $selected === 'Officers' ? 'checked' : '' ?>>
                <span><strong>Officers only</strong><small>Only visible inside Ascentral</small></span>
            </label>
        </div>
        <?php if ($error): ?><div class="field-error"><?= e($error) ?></div><?php endif; ?>
    </div>
<?php }

$initials = function (string $name): string {
    $parts = preg_split('/\s+/', trim($name));
    return strtoupper(mb_substr($parts[0], 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));
};

$messages = ['posted' => 'Announcement posted.', 'updated' => 'Announcement updated.', 'deleted' => 'Announcement deleted.'];
$flash = $messages[$_GET['msg'] ?? ''] ?? null;

$pageTitle    = 'Announcements';
$pageSubtitle = 'Updates for members and officers';
$activeNav    = 'announcements';
require_once __DIR__ . '/../../includes/header.php';
?>
<?php if ($flash): ?><div class="alert alert-success"><?= e($flash) ?></div><?php endif; ?>

<div class="two-col">
    <section>
        <div class="card public-banner">
            <span>Posts marked <strong>Everyone</strong> appear on the public page. Members can open it without logging in.</span>
            <a class="btn btn-secondary" href="public.php" target="_blank">Open public page ↗</a>
        </div>
        <?php if (!$announcements): ?>
            <div class="card empty"><strong>No announcements yet</strong>Post the first update for your officers.</div>
        <?php else: ?>
            <div class="feed">
                <?php foreach ($announcements as $i => $a): $isNew = (time() - strtotime($a['posted_at'])) < 86400; ?>
                    <?php if ((int) $a['announcement_id'] === $editId):
                        $ef = $editForm ?? ['title' => $a['title'], 'body' => $a['body'], 'audience' => $a['audience']]; ?>
                    <article class="card announcement is-editing" id="a<?= (int) $a['announcement_id'] ?>">
                        <form method="post" novalidate>
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="announcement_id" value="<?= (int) $a['announcement_id'] ?>">
                            <div class="field <?= isset($editErrors['title']) ? 'has-error' : '' ?>">
                                <label for="edit-title">Title</label>
                                <input type="text" id="edit-title" name="title" maxlength="150" value="<?= e($ef['title']) ?>" autofocus>
                                <?php if (isset($editErrors['title'])): ?><div class="field-error"><?= e($editErrors['title']) ?></div><?php endif; ?>
                            </div>
                            <div class="field <?= isset($editErrors['body']) ? 'has-error' : '' ?>">
                                <label for="edit-body">Message</label>
                                <textarea id="edit-body" name="body" maxlength="2000" rows="5"><?= e($ef['body']) ?></textarea>
                                <?php if (isset($editErrors['body'])): ?><div class="field-error"><?= e($editErrors['body']) ?></div><?php endif; ?>
                            </div>
                            <?php audience_picker($ef['audience'], 'edit', $editErrors['audience'] ?? null); ?>
                            <div class="edit-actions">
                                <button type="submit" class="btn">Save changes</button>
                                <a class="btn btn-secondary" href="index.php">Cancel</a>
                            </div>
                        </form>
                    </article>
                    <?php continue; endif; ?>
                    <article id="a<?= (int) $a['announcement_id'] ?>" class="card announcement <?= $i === 0 && ($_GET['msg'] ?? '') === 'posted' ? 'is-new' : '' ?>">
                        <div class="announcement-head">
                            <span class="avatar"><?= e($initials($a['author'])) ?></span>
                            <span>
                                <strong><?= e($a['author']) ?></strong>
                                <small><?= e($a['role_name']) ?> · <time datetime="<?= e($a['posted_at']) ?>" title="<?= e(date('M j, Y g:i A', strtotime($a['posted_at']))) ?>"><?= e(time_ago($a['posted_at'])) ?></time>
                                    <?php if ($a['audience'] === 'Officers'): ?><span class="audience-tag is-officers">Officers only</span><?php else: ?><span class="audience-tag">Everyone</span><?php endif; ?></small>
                            </span>
                            <a class="link-btn" href="index.php?edit=<?= (int) $a['announcement_id'] ?>#a<?= (int) $a['announcement_id'] ?>">Edit</a>
                            <form method="post" onsubmit="return confirm('Delete this announcement?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="announcement_id" value="<?= (int) $a['announcement_id'] ?>">
                                <button type="submit" class="link-btn danger">Delete</button>
                            </form>
                        </div>
                        <h3><?= e($a['title']) ?><?php if ($isNew): ?><span class="new-pill">NEW</span><?php endif; ?></h3>
                        <p><?= e($a['body']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <aside class="card composer">
        <div class="panel-title"><h2>Post an announcement</h2></div>
        <form method="post" novalidate>
            <input type="hidden" name="action" value="post">
            <div class="field <?= isset($errors['title']) ? 'has-error' : '' ?>">
                <label for="title">Title</label>
                <input type="text" id="title" name="title" maxlength="150" placeholder="General assembly this Friday" value="<?= e($form['title']) ?>">
                <?php if (isset($errors['title'])): ?><div class="field-error"><?= e($errors['title']) ?></div><?php endif; ?>
            </div>
            <div class="field <?= isset($errors['body']) ? 'has-error' : '' ?>">
                <label for="body">Message</label>
                <textarea id="body" name="body" maxlength="2000" rows="6" placeholder="Share the details members and officers need to know."><?= e($form['body']) ?></textarea>
                <?php if (isset($errors['body'])): ?><div class="field-error"><?= e($errors['body']) ?></div><?php endif; ?>
                <div class="char-hint">Up to 2,000 characters.</div>
            </div>
            <?php audience_picker($form['audience'], 'new', $errors['audience'] ?? null); ?>
            <button type="submit" class="btn">Post announcement</button>
        </form>
    </aside>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
