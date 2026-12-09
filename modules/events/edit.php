
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/functions.php';

$eventId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$eventId) {
    header('Location: index.php');
    exit;
}

// Find the selected event.
$stmt = $pdo->prepare("SELECT * FROM events WHERE event_id = :id");
$stmt->execute(['id' => $eventId]);
$event = $stmt->fetch();

if (!$event) {
    header('Location: index.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $event = array_merge($event, event_input($_POST));
    $errors = validate_event($event);

    if (empty($errors)) {
        try {
            $update = $pdo->prepare("
                UPDATE events
                SET
                    title = :title,
                    event_type = :event_type,
                    description = :description,
                    venue = :venue,
                    start_datetime = :start_datetime,
                    end_datetime = :end_datetime,
                    status = :status
                WHERE event_id = :id
            ");

            $update->execute([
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
                'id' => $eventId,
            ]);

            header('Location: index.php?success=updated');
            exit;

        } catch (PDOException $e) {
            $errors[] = 'Unable to update the event. Please try again.';
        }
    }
}

$pageTitle = 'Edit Event';
$pageSubtitle = 'Update the details and schedule of this event.';
$activeNav = 'events';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="card card-pad">
    <div class="card-head">
        <h2>Edit Event Information</h2>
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
                    <option value="Event" <?= $event['event_type'] === 'Event' ? 'selected' : '' ?>>Event</option>
                    <option value="Project" <?= $event['event_type'] === 'Project' ? 'selected' : '' ?>>Project</option>
                </select>
            </div>

            <div class="field">
                <label for="start_datetime">Start Date and Time *</label>
                <input
                    type="datetime-local"
                    id="start_datetime"
                    name="start_datetime"
                    value="<?= e(date('Y-m-d\TH:i', strtotime($event['start_datetime']))) ?>"
                    required
                >
            </div>

            <div class="field">
                <label for="end_datetime">End Date and Time</label>
                <input
                    type="datetime-local"
                    id="end_datetime"
                    name="end_datetime"
                    value="<?= $event['end_datetime']
                        ? e(date('Y-m-d\TH:i', strtotime($event['end_datetime'])))
                        : '' ?>"
                >
            </div>

            <div class="field">
                <label for="venue">Venue</label>
                <input
                    type="text"
                    id="venue"
                    name="venue"
                    value="<?= e($event['venue'] ?? '') ?>"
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
                ><?= e($event['description'] ?? '') ?></textarea>
            </div>

        </div>

        <div style="margin-top: 20px;">
            <button type="submit" class="btn">Update Event</button>
            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>

    <?php if ($event['status'] !== 'Cancelled'): ?>
        <hr style="margin: 25px 0;">

        <h3>Cancel This Event</h3>
        <p>Cancellation will change the event status. The event record will remain in the database.</p>

        <form method="POST" action="cancel.php"
              onsubmit="return confirm('Are you sure you want to cancel this event?');">
            <input type="hidden" name="event_id" value="<?= (int) $eventId ?>">
            <button type="submit" class="btn btn-secondary">
                Cancel Event
            </button>
        </form>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
