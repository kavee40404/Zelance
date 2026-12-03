<?php
session_start();
ini_set('display_errors', '0');
ob_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_clean();
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

// Block clients and freelancers from moderating user accounts
$sessionRole = strtoupper((string)($_SESSION['role'] ?? ''));
if ($sessionRole === 'FREELANCER' || $sessionRole === 'CLIENT') {
    ob_clean();
    http_response_code(403);
    echo json_encode(['error' => 'Access denied: Only administrators can manage user accounts.']);
    exit;
}

$userId    = intval($_POST['user_id'] ?? 0);
$newStatus = strtoupper(trim((string)($_POST['status'] ?? '')));

if ($userId <= 0 || !in_array($newStatus, ['ACTIVE', 'BLOCKED'], true)) {
    ob_clean();
    http_response_code(400);
    echo json_encode(['error' => 'Invalid user ID or status.']);
    exit;
}

try {
    $checkStmt = $conn->prepare("SELECT user_id, role FROM dbo.USERS WHERE user_id = ?");
    $checkStmt->execute([$userId]);
    $targetUser = $checkStmt->fetch();

    if (!$targetUser) {
        ob_clean();
        http_response_code(404);
        echo json_encode(['error' => 'User account not found.']);
        exit;
    }

    if (strtoupper((string)$targetUser['role']) === 'ADMIN' && $newStatus === 'BLOCKED') {
        ob_clean();
        http_response_code(400);
        echo json_encode(['error' => 'Admin accounts cannot be blocked.']);
        exit;
    }

    $updStmt = $conn->prepare("UPDATE dbo.USERS SET status = ? WHERE user_id = ?");
    $updStmt->execute([$newStatus, $userId]);

    ob_clean();
    echo json_encode([
        'ok'      => true,
        'user_id' => $userId,
        'status'  => $newStatus
    ]);
} catch (Throwable $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
?>