
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/functions.php';

$errors = [];

$event = [
    'title' => '',
    'event_type' => 'Event',
    'description' => '',
    'venue' => '',
    'start_datetime' => '',
    'end_datetime' => '',
    'status' => 'Planned',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $event = event_input($_POST);
    $errors = validate_event($event);

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO events (
                    title,
                    event_type,
                    description,
                    venue,
                    start_datetime,
                    end_datetime,
                    status,
                    created_by
                ) VALUES (
                    :title,
                    :event_type,
                    :description,
                    :venue,
                    :start_datetime,
                    :end_datetime,
                    :status,
                    :created_by
                )
            ");

            $stmt->execute([
                'title' => $event['title'],
                'event_type' => $event['event_type'],
                'description' => $event['description'],
                'venue' => $event['venue'] ?: null,
                'start_datetime' => event_datetime_to_db(
                    $event['start_datetime']
                ),
                'end_datetime' => $event['end_datetime'] !== ''
                    ? event_datetime_to_db($event['end_datetime'])
                    : null,
                'status' => $event['status'],
                'created_by' => (int) ($_SESSION['user_id'] ?? 1),
            ]);

            header('Location: index.php?success=created');
            exit;

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Unable to save the event. Please try again.';
        }
    }
}

$pageTitle = 'Create Event';
$pageSubtitle = 'Add a new event or project to the organization calendar.';
$activeNav = 'events';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="card card-pad">
    <div class="card-head">
        <h2>Event Information</h2>
        <a href="index.php" class="btn btn-secondary">Back to Events</a>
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
                <label for="title">Event Title *</label>
                <input
                    type="text"
                    id="title"
                    name="title"
                    maxlength="150"
                    value="<?= e($event['title']) ?>"
                    required
                >
            </div>

            <div class="field">
                <label for="event_type">Type *</label>
                <select id="event_type" name="event_type" required>
                    <option value="Event" <?= $event['event_type'] === 'Event' ? 'selected' : '' ?>>
                        Event
                    </option>
                    <option value="Project" <?= $event['event_type'] === 'Project' ? 'selected' : '' ?>>
                        Project
                    </option>
                </select>
            </div>

            <div class="field">
                <label for="start_datetime">Start Date and Time *</label>
                <input
                    type="datetime-local"
                    id="start_datetime"
                    name="start_datetime"
                    value="<?= e($event['start_datetime']) ?>"
                    required
                >
            </div>

            <div class="field">
                <label for="end_datetime">End Date and Time</label>
                <input
                    type="datetime-local"
                    id="end_datetime"
                    name="end_datetime"
                    value="<?= e($event['end_datetime']) ?>"
                >
                <small>Optional, but cannot be earlier than the start.</small>
            </div>

            <div class="field">
                <label for="venue">Venue</label>
                <input
                    type="text"
                    id="venue"
                    name="venue"
                    value="<?= e($event['venue']) ?>"
                >
            </div>

            <div class="field">
                <label for="status">Status *</label>
                <select id="status" name="status" required>
                    <?php foreach (['Planned', 'Ongoing', 'Completed', 'Cancelled'] as $status): ?>
                        <option value="<?= e($status) ?>" <?= $event['status'] === $status ? 'selected' : '' ?>>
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
                ><?= e($event['description']) ?></textarea>
            </div>

        </div>

        <div style="margin-top: 20px;">
            <button type="submit" class="btn">Save Event</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
