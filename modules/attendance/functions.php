
<?php

// Attendance module helper functions.

function attendance_status_options(): array
{
    return ['Present', 'Absent', 'Excused'];
}

function attendance_current_user_id(): int
{
    return (int) ($_SESSION['user_id'] ?? 1);
}

function attendance_validate(PDO $pdo, array $input): array
{
    $errors = [];

    $eventId = (int) ($input['event_id'] ?? 0);
    $memberId = (int) ($input['member_id'] ?? 0);
    $status = trim($input['status'] ?? '');

    // Check whether an event was selected.
    if ($eventId <= 0) {
        $errors[] = 'Please select an event.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT event_id FROM events WHERE event_id = ?'
        );
        $stmt->execute([$eventId]);

        if (!$stmt->fetch()) {
            $errors[] = 'The selected event does not exist.';
        }
    }

    // Check whether a member was selected.
    if ($memberId <= 0) {
        $errors[] = 'Please select a member.';
    } else {
        $stmt = $pdo->prepare(
            'SELECT member_id FROM members WHERE member_id = ?'
        );
        $stmt->execute([$memberId]);

        if (!$stmt->fetch()) {
            $errors[] = 'The selected member does not exist.';
        }
    }

    // Check whether the attendance status is valid.
    if (!in_array($status, attendance_status_options(), true)) {
        $errors[] = 'Please select a valid attendance status.';
    }

    // Prevent duplicate attendance for the same event and member.
    if ($eventId > 0 && $memberId > 0) {
        $stmt = $pdo->prepare(
            'SELECT attendance_id
             FROM attendance
             WHERE event_id = ? AND member_id = ?'
        );
        $stmt->execute([$eventId, $memberId]);

        if ($stmt->fetch()) {
            $errors[] = 'Attendance for this member and event has already been recorded.';
        }
    }

    return [
        'errors' => $errors,
        'data' => [
            'event_id' => $eventId,
            'member_id' => $memberId,
            'status' => $status,
        ],
    ];
}
