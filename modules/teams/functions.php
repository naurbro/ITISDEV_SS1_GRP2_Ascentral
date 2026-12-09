
<?php

// Collect and clean team form inputs.
function team_input(array $source): array
{
    return [
        'event_id' => (int) ($source['event_id'] ?? 0),
        'team_name' => trim($source['team_name'] ?? ''),
    ];
}

// Validate team information.
function validate_team(PDO $pdo, array $team): array
{
    $errors = [];

    if ($team['team_name'] === '') {
        $errors[] = 'Team name is required.';
    } elseif (mb_strlen($team['team_name']) > 100) {
        $errors[] = 'Team name must not exceed 100 characters.';
    }

    if ($team['event_id'] <= 0) {
        $errors[] = 'Please select an event or project.';
    } else {
        $stmt = $pdo->prepare("
            SELECT event_id
            FROM events
            WHERE event_id = :event_id
        ");

        $stmt->execute([
            'event_id' => $team['event_id']
        ]);

        if (!$stmt->fetch()) {
            $errors[] = 'The selected event does not exist.';
        }
    }

    return $errors;
}

// Check whether a team name already exists for the selected event.
function team_name_exists(
    PDO $pdo,
    int $eventId,
    string $teamName,
    ?int $excludeId = null
): bool {
    $sql = "
        SELECT COUNT(*)
        FROM teams
        WHERE event_id = :event_id
        AND team_name = :team_name
    ";

    $params = [
        'event_id' => $eventId,
        'team_name' => $teamName,
    ];

    if ($excludeId !== null) {
        $sql .= " AND team_id != :team_id";
        $params['team_id'] = $excludeId;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return (int) $stmt->fetchColumn() > 0;
}
