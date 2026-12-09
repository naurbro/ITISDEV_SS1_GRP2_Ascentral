
<?php

// Get and clean event form inputs.
function event_input(array $source): array
{
    return [
        'title' => trim($source['title'] ?? ''),
        'event_type' => $source['event_type'] ?? 'Event',
        'description' => trim($source['description'] ?? ''),
        'venue' => trim($source['venue'] ?? ''),
        'start_datetime' => trim($source['start_datetime'] ?? ''),
        'end_datetime' => trim($source['end_datetime'] ?? ''),
        'status' => $source['status'] ?? 'Planned',
    ];
}

// Check whether a datetime-local value is valid.
function event_valid_datetime(string $value): bool
{
    if ($value === '') {
        return false;
    }

    $date = DateTime::createFromFormat('!Y-m-d\TH:i', $value);

    return $date !== false
        && $date->format('Y-m-d\TH:i') === $value;
}

// Convert HTML datetime-local format into MySQL datetime format.
function event_datetime_to_db(string $value): string
{
    $date = DateTime::createFromFormat('!Y-m-d\TH:i', $value);

    return $date->format('Y-m-d H:i:s');
}

// Validate event details before saving.
function validate_event(array $event): array
{
    $errors = [];

    $allowedTypes = ['Event', 'Project'];
    $allowedStatuses = [
        'Planned',
        'Ongoing',
        'Completed',
        'Cancelled'
    ];

    if ($event['title'] === '') {
        $errors[] = 'Event title is required.';
    } elseif (mb_strlen($event['title']) > 150) {
        $errors[] = 'Event title must not exceed 150 characters.';
    }

    if (!in_array($event['event_type'], $allowedTypes, true)) {
        $errors[] = 'Please select a valid event type.';
    }

    if (!in_array($event['status'], $allowedStatuses, true)) {
        $errors[] = 'Please select a valid event status.';
    }

    if (!event_valid_datetime($event['start_datetime'])) {
        $errors[] = 'Please enter a valid start date and time.';
    }

    if ($event['end_datetime'] !== '') {
        if (!event_valid_datetime($event['end_datetime'])) {
            $errors[] = 'Please enter a valid end date and time.';
        } elseif (
            event_valid_datetime($event['start_datetime'])
            && strtotime($event['end_datetime'])
                < strtotime($event['start_datetime'])
        ) {
            $errors[] = 'End date and time cannot be earlier than the start date and time.';
        }
    }

    return $errors;
}
