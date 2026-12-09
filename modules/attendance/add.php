
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/functions.php';

$pageTitle = 'Record Attendance';
$pageSubtitle = 'Record member attendance for events and projects.';
$activeNav = 'attendance';

$errors = [];
$successMessage = '';

$input = [
    'event_id' => '',
    'member_id' => '',
    'status' => 'Present',
];

// Load available events, excluding cancelled events.
$eventStmt = $pdo->query(
    "SELECT event_id, title, start_datetime
     FROM events
     WHERE status != 'Cancelled'
     ORDER BY start_datetime DESC"
);
$events = $eventStmt->fetchAll();

// Load active members.
$memberStmt = $pdo->query(
    "SELECT member_id, first_name, last_name, id_number
     FROM members
     WHERE status = 'Active'
     ORDER BY first_name, last_name"
);
$members = $memberStmt->fetchAll();

// Process attendance form.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = [
        'event_id' => $_POST['event_id'] ?? '',
        'member_id' => $_POST['member_id'] ?? '',
        'status' => $_POST['status'] ?? '',
    ];

    $validation = attendance_validate($pdo, $input);
    $errors = $validation['errors'];
    $data = $validation['data'];

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO attendance
                    (event_id, member_id, status, recorded_by)
                 VALUES (?, ?, ?, ?)'
            );

            $stmt->execute([
                $data['event_id'],
                $data['member_id'],
                $data['status'],
                attendance_current_user_id(),
            ]);

            $successMessage = 'Attendance successfully recorded!';

            // Clear the form after saving.
            $input = [
                'event_id' => '',
                'member_id' => '',
                'status' => 'Present',
            ];

        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                $errors[] = 'Attendance for this member and event has already been recorded, or a related database record is invalid.';
            } else {
                $errors[] = 'Unable to save attendance. Please check the database and try again.';
            }
        }
    }
}

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="page-head">
    <div>
        <h2>Record Member Attendance</h2>
        <p>Select an event, a member, and their attendance status.</p>
    </div>

    <a href="index.php" class="btn btn-secondary">
        Back to Attendance
    </a>
</div>

<div class="card card-pad">
    <div class="card-head">
        <h3>Attendance Information</h3>
    </div>

    <?php if ($successMessage): ?>
        <div class="alert alert-success">
            <?= e($successMessage) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <?php if (empty($events)): ?>
        <div class="alert">
            No available events found. Please create an event first.
        </div>
    <?php elseif (empty($members)): ?>
        <div class="alert">
            No active members found. Please add an active member first.
        </div>
    <?php else: ?>

        <form method="POST" action="add.php">

            <div class="form-grid">

                <div class="field">
                    <label for="event_id">Event *</label>
                    <select name="event_id" id="event_id" required>
                        <option value="">Select an event</option>

                        <?php foreach ($events as $event): ?>
                            <option
                                value="<?= (int) $event['event_id'] ?>"
                                <?= (string) $input['event_id'] === (string) $event['event_id'] ? 'selected' : '' ?>
                            >
                                <?= e($event['title']) ?>
                                (<?= e(date('M d, Y', strtotime($event['start_datetime']))) ?>)
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="field">
                    <label for="member_id">Member *</label>
                    <select name="member_id" id="member_id" required>
                        <option value="">Select a member</option>

                        <?php foreach ($members as $member): ?>
                            <option
                                value="<?= (int) $member['member_id'] ?>"
                                <?= (string) $input['member_id'] === (string) $member['member_id'] ? 'selected' : '' ?>
                            >
                                <?= e($member['first_name'] . ' ' . $member['last_name']) ?>
                                - <?= e($member['id_number']) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="field">
                    <label for="status">Attendance Status *</label>
                    <select name="status" id="status" required>
                        <?php foreach (attendance_status_options() as $status): ?>
                            <option
                                value="<?= e($status) ?>"
                                <?= $input['status'] === $status ? 'selected' : '' ?>
                            >
                                <?= e($status) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

            </div>

            <div style="margin-top: 24px;">
                <button type="submit" class="btn">
                    Save Attendance
                </button>

                <a href="index.php" class="btn btn-secondary">
                    Cancel
                </a>
            </div>

        </form>

    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
