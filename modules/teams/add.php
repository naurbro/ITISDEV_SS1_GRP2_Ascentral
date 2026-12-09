
<?php
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/functions.php';

// Load available events and projects.
$eventsStmt = $pdo->query("
    SELECT event_id, title, event_type, status
    FROM events
    WHERE status != 'Cancelled'
    ORDER BY start_datetime DESC
");
$events = $eventsStmt->fetchAll();

$errors = [];

$team = [
    'event_id' => '',
    'team_name' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $team = team_input($_POST);
    $errors = validate_team($pdo, $team);

    if (empty($errors) && team_name_exists(
        $pdo,
        $team['event_id'],
        $team['team_name']
    )) {
        $errors[] = 'A team with this name already exists for the selected event.';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO teams (event_id, team_name)
                VALUES (:event_id, :team_name)
            ");

            $stmt->execute([
                'event_id' => $team['event_id'],
                'team_name' => $team['team_name'],
            ]);

            header('Location: index.php?success=created');
            exit;

        } catch (PDOException $e) {
            error_log($e->getMessage());
            $errors[] = 'Unable to create the team. Please try again.';
        }
    }
}

$pageTitle = 'Create Team';
$pageSubtitle = 'Organize members into teams for events and projects.';
$activeNav = 'teams';

require_once __DIR__ . '/../../includes/header.php';
?>

<div class="card card-pad">
    <div class="card-head">
        <h2>Team Information</h2>
        <a href="index.php" class="btn btn-secondary">Back to Teams</a>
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
                <label for="team_name">Team Name *</label>
                <input
                    type="text"
                    id="team_name"
                    name="team_name"
                    maxlength="100"
                    value="<?= e($team['team_name']) ?>"
                    placeholder="e.g. Logistics Team"
                    required
                >
            </div>

            <div class="field">
                <label for="event_id">Assign to Event or Project *</label>
                <select id="event_id" name="event_id" required>
                    <option value="">Select an event or project</option>

                    <?php foreach ($events as $event): ?>
                        <option
                            value="<?= (int) $event['event_id'] ?>"
                            <?= (string) $team['event_id'] === (string) $event['event_id'] ? 'selected' : '' ?>
                        >
                            <?= e($event['title']) ?>
                            (<?= e($event['event_type']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>

                <?php if (empty($events)): ?>
                    <small>No available events or projects. Create an event first.</small>
                <?php endif; ?>
            </div>

        </div>

        <div style="margin-top: 20px;">
            <button
                type="submit"
                class="btn"
                <?= empty($events) ? 'disabled' : '' ?>
            >
                Save Team
            </button>

            <a href="index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
