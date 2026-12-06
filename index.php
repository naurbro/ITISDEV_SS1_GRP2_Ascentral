<?php
// Temporary home page: checks that the app can reach the database.
// Will be replaced by the login page / dashboard.
require_once __DIR__ . '/includes/db.php';
$tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Ascentral – Setup Check</title>
    <style>body{font-family:system-ui,Arial,sans-serif;max-width:640px;margin:40px auto;padding:0 16px}</style>
</head>
<body>
    <h1>Ascentral</h1>
    <p style="color:green"><strong>Connected to the database.</strong></p>
    <p><?= count($tables) ?> tables found in <code><?= e(DB_NAME) ?></code>.</p>
</body>
</html>
