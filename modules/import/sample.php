<?php
// Download a sample CSV showing the expected columns for an import type.
require_once __DIR__ . '/../../includes/db.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/functions.php';

$specs = import_specs();
$type = $_GET['type'] ?? '';
if (!isset($specs[$type])) {
    http_response_code(404);
    exit('Unknown import type.');
}
require_module_access($pdo, $specs[$type]['permission']);

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="ascentral_' . $type . '_template.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, array_merge($specs[$type]['required'], $specs[$type]['optional']));

// Reorder sample values to match the header order above.
$order = $type === 'members'
    ? [0, 1, 2, 3, 5, 4, 6]   // id, first, last, email, date_joined, contact, status
    : [0, 1, 2, 3, 4, 5];
foreach ($specs[$type]['sample'] as $s) {
    fputcsv($out, array_map(fn($i) => $s[$i], $order));
}
fclose($out);
