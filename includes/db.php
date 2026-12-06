<?php
// Shared database connection. Every page that needs the database adds:
//     require_once __DIR__ . '/../../includes/db.php';   (from a page inside modules/<name>/)
// and then uses $pdo with prepared statements, e.g.
//     $stmt = $pdo->prepare('SELECT * FROM members WHERE member_id = ?');
//     $stmt->execute([$id]);

require_once __DIR__ . '/../config/database.php';

// Use Philippine time for dates (e.g. today's date in forms)
date_default_timezone_set('Asia/Manila');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection failed. Check config/database.php. (' . htmlspecialchars($e->getMessage()) . ')');
}

// Safe output helper: use e($value) whenever you print user-entered text.
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
