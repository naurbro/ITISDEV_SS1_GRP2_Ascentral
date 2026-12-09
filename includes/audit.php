
<?php

/**
 * Record an activity in the audit_logs table.
 */
function audit_log(
    PDO $pdo,
    string $action,
    ?string $tableName = null,
    ?int $recordId = null,
    ?string $details = null
): bool {
    try {
        $userId = isset($_SESSION['user_id'])
            ? (int) $_SESSION['user_id']
            : null;

        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;

        $stmt = $pdo->prepare("
            INSERT INTO audit_logs
                (user_id, action, table_name, record_id, details, ip_address)
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $userId,
            $action,
            $tableName,
            $recordId,
            $details,
            $ipAddress
        ]);

        return true;

    } catch (PDOException $e) {
        error_log('Audit logging failed: ' . $e->getMessage());
        return false;
    }
}
