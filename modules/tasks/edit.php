
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/functions.php';

$taskId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$taskId) {
    header('Location: index.php');
    exit;
}

// Find the selected task.
$stmt = $pdo->prepare("SELECT * FROM tasks WHERE task_id = :id");
$stmt->execute(['id' => $taskId]);
$task = $stmt->fetch();

if (!$task) {
    header('Location: index.php');
    exit;
}

// Load available events and members.
$events = $pdo->query("
    SELECT event_id, title, status
    FROM events
    ORDER BY start_datetime DESC
")->fetchAll();

$members = $pdo->query("
    SELECT member_id, first_name, last_name
    FROM members
    ORDER BY first_name, last_name
")->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $task = array_merge($task, task_input($_POST));
    $errors = validate_task($task);

    $eventId = (int) $task['event_id'];

    if ($eventId <= 0) {
        $errors[] = 'Please select an event.';
    } else {
        $checkEvent = $pdo->prepare("
            SELECT event_id FROM events WHERE event_id = :id
        ");
        $checkEvent->execute(['id' => $eventId]);

        if (!$checkEvent->fetch()) {
            $errors[] = 'The selected event does not exist.';
        }
    }

    $assignedTo = $task['assigned_to'] !== ''
        ? (int) $task['assigned_to']
        : null;

    if ($assignedTo !== null) {
        $checkMember = $pdo->prepare("
            SELECT member_id FROM members WHERE member_id = :id
        ");
        $checkMember->execute(['id' => $assignedTo]);

        if (!$checkMember->fetch()) {
            $errors[] = 'The selected member does not exist.';
        }
    }

    if (empty($errors)) {
        try {
            $update = $pdo->prepare("
                UPDATE tasks
                SET
                    event_id = :event_id,
                    title = :title,
                    description = :description,
                    assigned_to = :assigned_to,
                    deadline = :deadline,
                    status = :status
                WHERE task_id = :id
            ");

            $update->execute([
                'event_id' => $eventId,
                'title' => $task['title'],
                'description' => $task['description'] ?: null,
                'assigned_to' => $assignedTo,
                'deadline' => $task['deadline'] ?: null,
                'status' => $task['status'],
                'id' => $taskId,
            ]);

            header('Location: index.php?success=updated');
            exit;

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Unable to update the task. Please try again.';
        }
    }
}

$pageTitle = 'Edit Task';
$pageSubtitle = 'Update task details, assignments, and progress.';
$activeNav = 'tasks';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="card card-pad">
    <div class="card-head">
        <h2>Edit Task Information</h2>
        <a href="index.php" class="btn btn-secondary">Back to Tasks</a>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-grid">

            <div class="field">
                <label for="title">Task Title *</label>
                <input
                    type="text"
                    id="title"
                    name="title"
                    maxlength="150"
                    value="<?= e($task['title']) ?>"
                    required
                >
            </div>

            <div class="field">
                <label for="event_id">Related Event *</label>
                <select id="event_id" name="event_id" required>
                    <option value="">Select an event</option>

                    <?php foreach ($events as $event): ?>
                        <option
                            value="<?= (int) $event['event_id'] ?>"
                            <?= (string) $task['event_id'] === (string) $event['event_id'] ? 'selected' : '' ?>
                        >
                            <?= e($event['title']) ?> (<?= e($event['status']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="assigned_to">Assign to Member</label>
                <select id="assigned_to" name="assigned_to">
                    <option value="">Unassigned</option>

                    <?php foreach ($members as $member): ?>
                        <option
                            value="<?= (int) $member['member_id'] ?>"
                            <?= (string) $task['assigned_to'] === (string) $member['member_id'] ? 'selected' : '' ?>
                        >
                            <?= e($member['first_name'] . ' ' . $member['last_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <?php if (empty($members)): ?>
                    <small>No members are registered yet. This task can remain unassigned.</small>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="deadline">Deadline</label>
                <input
                    type="date"
                    id="deadline"
                    name="deadline"
                    value="<?= e($task['deadline'] ?? '') ?>"
                >
            </div>

            <div class="field">
                <label for="status">Task Status *</label>
                <select id="status" name="status" required>
                    <?php foreach (['To Do', 'In Progress', 'Done'] as $status): ?>
                        <option
                            value="<?= e($status) ?>"
                            <?= $task['status'] === $status ? 'selected' : '' ?>
                        >
                            <?= e($status) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field" style="grid-column: 1 / -1;">
                <label for="description">Description</label>
                <textarea
                    id="description"
                    name="description"
                    rows="4"
                ><?= e($task['description'] ?? '') ?></textarea>
            </div>

        </div>

        <div style="margin-top: 20px;">
            <button type="submit" class="btn">Update Task</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
