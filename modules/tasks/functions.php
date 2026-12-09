
<?php

// Collect and clean task form inputs.
function task_input(array $source): array
{
    return [
        'event_id' => (int) ($source['event_id'] ?? 0),
        'title' => trim($source['title'] ?? ''),
        'description' => trim($source['description'] ?? ''),
        'assigned_to' => trim($source['assigned_to'] ?? ''),
        'deadline' => trim($source['deadline'] ?? ''),
        'status' => $source['status'] ?? 'To Do',
    ];
}

// Validate task information.
function validate_task(array $task): array
{
    $errors = [];

    $allowedStatuses = ['To Do', 'In Progress', 'Done'];

    if ($task['title'] === '') {
        $errors[] = 'Task title is required.';
    } elseif (mb_strlen($task['title']) > 150) {
        $errors[] = 'Task title must not exceed 150 characters.';
    }

    if (!in_array($task['status'], $allowedStatuses, true)) {
        $errors[] = 'Please select a valid task status.';
    }

    if ($task['deadline'] !== '') {
        $date = DateTime::createFromFormat('!Y-m-d', $task['deadline']);

        if (!$date || $date->format('Y-m-d') !== $task['deadline']) {
            $errors[] = 'Please enter a valid deadline.';
        }
    }

    return $errors;
}

// Determine whether a task is overdue.
function task_is_overdue(?string $deadline, string $status): bool
{
    return $deadline !== null
        && $deadline !== ''
        && $deadline < date('Y-m-d')
        && $status !== 'Done';
}
