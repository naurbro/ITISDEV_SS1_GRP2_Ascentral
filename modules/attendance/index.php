
<?php
require_once __DIR__ . '/../../includes/db.php';

$pageTitle = 'Event Attendance';
$pageSubtitle = 'Monitor and manage member attendance for events and projects.';
$activeNav = 'attendance';

// Search and status filters.
$search = trim($_GET['search'] ?? '');
$statusFilter = $_GET['status'] ?? '';

$allowedStatuses = ['Present', 'Absent', 'Excused'];

if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = '';
}

// Attendance statistics.
$statsStmt = $pdo->query(
    "SELECT
        COUNT(*) AS total,
        SUM(status = 'Present') AS present_count,
        SUM(status = 'Absent') AS absent_count,
        SUM(status = 'Excused') AS excused_count
     FROM attendance"
);

$stats = $statsStmt->fetch();

// Build attendance records query.
$sql = "
    SELECT
        a.attendance_id,
        a.status,
        a.recorded_at,
        e.title AS event_title,
        m.first_name,
        m.last_name,
        m.id_number
    FROM attendance a
    INNER JOIN events e ON a.event_id = e.event_id
    INNER JOIN members m ON a.member_id = m.member_id
    WHERE 1 = 1
";

$params = [];

if ($search !== '') {
    $sql .= "
        AND (
            CONCAT(m.first_name, ' ', m.last_name) LIKE ?
            OR m.id_number LIKE ?
            OR e.title LIKE ?
        )
    ";

    $term = '%' . $search . '%';

    $params[] = $term;
    $params[] = $term;
    $params[] = $term;
}

if ($statusFilter !== '') {
    $sql .= " AND a.status = ?";
    $params[] = $statusFilter;
}

$sql .= " ORDER BY a.recorded_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll();

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Event Attendance</h2>
        <p>Manage and monitor attendance records.</p>
    </div>

    <a href="add.php" class="btn">
        + Record Attendance
    </a>
</div>

<div class="stats">

    <div class="stat">
        <span>Total Records</span>
        <strong><?= (int) $stats['total'] ?></strong>
    </div>

    <div class="stat">
        <span>Present</span>
        <strong><?= (int) $stats['present_count'] ?></strong>
    </div>

    <div class="stat">
        <span>Absent</span>
        <strong><?= (int) $stats['absent_count'] ?></strong>
    </div>

    <div class="stat">
        <span>Excused</span>
        <strong><?= (int) $stats['excused_count'] ?></strong>
    </div>

</div>

<div class="card card-pad">

    <div class="card-head">
        <h3>Attendance Records</h3>
    </div>

    <form method="GET" class="filters">

        <input
            type="text"
            name="search"
            placeholder="Search member or event..."
            value="<?= e($search) ?>"
        >

        <select name="status">
            <option value="">All Statuses</option>

            <?php foreach ($allowedStatuses as $status): ?>
                <option
                    value="<?= e($status) ?>"
                    <?= $statusFilter === $status ? 'selected' : '' ?>
                >
                    <?= e($status) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <button type="submit" class="btn btn-secondary">
            Filter
        </button>

        <a href="index.php" class="btn btn-secondary">
            Reset
        </a>

    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>MEMBER</th>
                    <th>ID NUMBER</th>
                    <th>EVENT</th>
                    <th>STATUS</th>
                    <th>RECORDED AT</th>
                </tr>
            </thead>

            <tbody>

                <?php if (empty($records)): ?>

                    <tr>
                        <td colspan="5" class="empty">
                            No attendance records found.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($records as $record): ?>

                        <tr>
                            <td>
                                <strong>
                                    <?= e($record['first_name'] . ' ' . $record['last_name']) ?>
                                </strong>
                            </td>

                            <td>
                                <?= e($record['id_number']) ?>
                            </td>

                            <td>
                                <?= e($record['event_title']) ?>
                            </td>

                            <td>
                                <span class="badge badge-plain">
                                    <?= e($record['status']) ?>
                                </span>
                            </td>

                            <td>
                                <?= e(date(
                                    'M d, Y h:i A',
                                    strtotime($record['recorded_at'])
                                )) ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

            </tbody>
        </table>
    </div>

</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
