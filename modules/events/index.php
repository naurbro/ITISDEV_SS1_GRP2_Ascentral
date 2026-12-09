
<?php
require_once __DIR__ . '/../../includes/db.php';

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';

$allowedStatuses = [
    'Planned',
    'Ongoing',
    'Completed',
    'Cancelled'
];

if (!in_array($status, $allowedStatuses, true)) {
    $status = '';
}

// Retrieve events from the database.
$sql = "SELECT * FROM events WHERE 1=1";
$params = [];

if ($search !== '') {
    $sql .= " AND (title LIKE :search OR venue LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if ($status !== '') {
    $sql .= " AND status = :status";
    $params['status'] = $status;
}

$sql .= " ORDER BY start_datetime DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll();

// Get event statistics.
$statsStmt = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'Planned') AS planned,
        SUM(status = 'Ongoing') AS ongoing,
        SUM(status = 'Completed') AS completed,
        SUM(status = 'Cancelled') AS cancelled
    FROM events
");

$stats = $statsStmt->fetch();

$pageTitle = 'Event Management';
$pageSubtitle = 'Create, organize, and monitor organization events and projects.';
$activeNav = 'events';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Events and Projects</h2>
        <p>Manage your organization's schedules and activities.</p>
    </div>

    <a href="add.php" class="btn">+ Create Event</a>
</div>

<?php
$success = $_GET['success'] ?? '';

$successMessages = [
    'created' => 'Event successfully created!',
    'updated' => 'Event successfully updated!',
    'cancelled' => 'Event successfully cancelled!'
];
?>

<?php if (isset($successMessages[$success])): ?>
    <div class="alert alert-success">
        <?= e($successMessages[$success]) ?>
    </div>
<?php endif; ?>

<div class="stats">
    <div class="stat">
        <span>Total Events</span>
        <strong><?= (int) ($stats['total'] ?? 0) ?></strong>
    </div>

    <div class="stat">
        <span>Planned</span>
        <strong><?= (int) ($stats['planned'] ?? 0) ?></strong>
    </div>

    <div class="stat">
        <span>Ongoing</span>
        <strong><?= (int) ($stats['ongoing'] ?? 0) ?></strong>
    </div>

    <div class="stat">
        <span>Completed</span>
        <strong><?= (int) ($stats['completed'] ?? 0) ?></strong>
    </div>
</div>

<div class="card card-pad">
    <div class="card-head">
        <h2>Event Records</h2>
    </div>

    <form method="GET" class="filters">
        <input
            type="text"
            name="search"
            placeholder="Search title or venue..."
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
                    <th>Event Title</th>
                    <th>Type</th>
                    <th>Venue</th>
                    <th>Start</th>
                    <th>End</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if (empty($events)): ?>
                    <tr>
                        <td colspan="7" class="empty">
                            No events found.
                        </td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($events as $event): ?>
                        <tr>
                            <td>
                                <strong><?= e($event['title']) ?></strong>
                            </td>

                            <td><?= e($event['event_type']) ?></td>

                            <td><?= e($event['venue'] ?: 'Not specified') ?></td>

                            <td>
                                <?= date('M d, Y h:i A', strtotime($event['start_datetime'])) ?>
                            </td>

                            <td>
                                <?= $event['end_datetime']
                                    ? date('M d, Y h:i A', strtotime($event['end_datetime']))
                                    : 'Not specified' ?>
                            </td>

                            <td>
                                <span class="badge badge-plain">
                                    <?= e($event['status']) ?>
                                </span>
                            </td>

                            <td>
                                <a
                                    href="edit.php?id=<?= (int) $event['event_id'] ?>"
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
