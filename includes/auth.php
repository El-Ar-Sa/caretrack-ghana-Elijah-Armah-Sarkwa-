<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// NFR1: Auto-logout after 30 minutes (1800 seconds) of inactivity
$timeout = 1800;
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
    session_unset();
    session_destroy();
    header("Location: /caretrack_gh/index.php?msg=session_expired");
    exit;
}
$_SESSION['last_activity'] = time();

function requireLogin(): void {
    if (!isset($_SESSION['user_id'])) {
        header("Location: /caretrack_gh/index.php");
        exit;
    }
}

function requireRole(array $allowedRoles): void {
    requireLogin();
    if (!in_array($_SESSION['role_name'], $allowedRoles, true)) {
        http_response_code(403);
        die("Access Denied: Your role (" . htmlspecialchars($_SESSION['role_name']) . ") does not have permission for this module.");
    }
}

function logAudit(PDO $pdo, ?int $userId, string $action, string $entity, ?int $entityId = null): void {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $stmt = $pdo->prepare("INSERT INTO audit_logs (user_id, action, entity, entity_id, ip_address) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $action, $entity, $entityId, $ip]);
}