
<?php
require_once __DIR__ . '/../../includes/db.php';

// Only accept POST requests.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$eventId = filter_input(
    INPUT_POST,
    'event_id',
    FILTER_VALIDATE_INT
);

if (!$eventId) {
    header('Location: index.php');
    exit;
}

// Check whether the event exists.
$stmt = $pdo->prepare("
    SELECT event_id
    FROM events
    WHERE event_id = :id
");

$stmt->execute(['id' => $eventId]);

if (!$stmt->fetch()) {
    header('Location: index.php');
    exit;
}

// Mark the event as cancelled instead of deleting it.
$update = $pdo->prepare("
    UPDATE events
    SET status = 'Cancelled'
    WHERE event_id = :id
");

$update->execute(['id' => $eventId]);

header('Location: index.php?success=cancelled');
exit;
