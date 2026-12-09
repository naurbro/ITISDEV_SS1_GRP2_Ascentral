
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/functions.php';

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';

$allowedStatuses = ['To Do', 'In Progress', 'Done'];

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

// Retrieve tasks with their related event and assigned member.
$sql = "
    SELECT
        t.*,
        e.title AS event_title,
        m.first_name,
        m.last_name
    FROM tasks t
    LEFT JOIN events e ON t.event_id = e.event_id
    LEFT JOIN members m ON t.assigned_to = m.member_id
    WHERE 1=1
";

$params = [];

if ($search !== '') {
    $sql .= " AND (t.title LIKE :search OR e.title LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if ($status !== '') {
    $sql .= " AND t.status = :status";
    $params['status'] = $status;
}

$sql .= "
    ORDER BY
        CASE WHEN t.deadline IS NOT NULL
             THEN t.deadline END ASC,
        t.created_at DESC
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tasks = $stmt->fetchAll();

// Get task statistics.
$statsStmt = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'To Do') AS todo,
        SUM(status = 'In Progress') AS in_progress,
        SUM(status = 'Done') AS done
    FROM tasks
");

$stats = $statsStmt->fetch();

// Count overdue incomplete tasks.
$overdueStmt = $pdo->query("
    SELECT COUNT(*)
    FROM tasks
    WHERE deadline < CURDATE()
      AND deadline IS NOT NULL
      AND status != 'Done'
");

$overdueCount = (int) $overdueStmt->fetchColumn();

$pageTitle = 'Task Assignment';
$pageSubtitle = 'Assign responsibilities, monitor progress, and track deadlines.';
$activeNav = 'tasks';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Tasks and Responsibilities</h2>
        <p>Monitor your organization's assigned tasks and deadlines.</p>
    </div>

    <a href="add.php" class="btn">+ Create Task</a>
</div>

<?php
$success = $_GET['success'] ?? '';

$successMessages = [
    'created' => 'Task successfully created!',
    'updated' => 'Task successfully updated!'
];
?>

<?php if (isset($successMessages[$success])): ?>
    <div class="alert alert-success">
        <?= e($successMessages[$success]) ?>
    </div>
<?php endif; ?>

<div class="stats">
    <div class="stat">
        <span>Total Tasks</span>
        <strong><?= (int) ($stats['total'] ?? 0) ?></strong>
    </div>

    <div class="stat">
        <span>To Do</span>
        <strong><?= (int) ($stats['todo'] ?? 0) ?></strong>
    </div>

    <div class="stat">
        <span>In Progress</span>
        <strong><?= (int) ($stats['in_progress'] ?? 0) ?></strong>
    </div>

    <div class="stat">
        <span>Done</span>
        <strong><?= (int) ($stats['done'] ?? 0) ?></strong>
    </div>
</div>

<div class="card card-pad">
    <div class="card-head">
        <h2>Task Records</h2>
    </div>

    <?php if ($overdueCount > 0): ?>
        <div class="alert alert-error">
            <?= $overdueCount ?> overdue task(s) need attention.
        </div>
    <?php endif; ?>

    <form method="GET" class="filters">
        <input
            type="text"
            name="search"
            placeholder="Search task or event..."
            value="<?= e($search) ?>"
        >

        <select name="status">
            <option value="">All Statuses</option>

            <?php foreach ($allowedStatuses as $item): ?>
                <option
                    value="<?= e($item) ?>"
                    <?= $status === $item ? 'selected' : '' ?>
                >
                    <?= e($item) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-secondary">Filter</button>
        <a href="index.php" class="btn btn-secondary">Reset</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Task</th>
                    <th>Related Event</th>
                    <th>Assigned To</th>
                    <th>Deadline</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if (empty($tasks)): ?>
                    <tr>
                        <td colspan="6" class="empty">
                            No tasks found.
                        </td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($tasks as $task): ?>
                        <?php
                        $isOverdue = task_is_overdue(
                            $task['deadline'],
                            $task['status']
                        );
                        ?>

                        <tr>
                            <td>
                                <strong><?= e($task['title']) ?></strong>

                                <?php if ($isOverdue): ?>
                                    <br>
                                    <span class="badge badge-overdue">
                                        Overdue
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?= e($task['event_title'] ?? 'Unknown Event') ?>
                            </td>

                            <td>
                                <?php if ($task['first_name']): ?>
                                    <?= e($task['first_name'] . ' ' . $task['last_name']) ?>
                                <?php else: ?>
                                    Unassigned
                                <?php endif; ?>
                            </td>

                            <td>
                                <?= $task['deadline']
                                    ? date('M d, Y', strtotime($task['deadline']))
                                    : 'No deadline' ?>
                            </td>

                            <td>
                                <span class="badge badge-plain">
                                    <?= e($task['status']) ?>
                                </span>
                            </td>

                            <td>
                                <a
                                    href="edit.php?id=<?= (int) $task['task_id'] ?>"
                                    class="btn btn-small btn-secondary"
                                >
                                    View / Edit
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
