<?php

session_start();
ini_set('display_errors', '0');
ob_start();
header('Content-Type: application/json; charset=utf-8');


require_once __DIR__ . '/db_connect.php';

$sessionRole   = strtoupper((string)($_SESSION['role'] ?? ''));
$sessionUserId = intval($_SESSION['user_id'] ?? 0);
$assignmentId  = intval($_GET['assignment_id'] ?? 0);
$projectId     = intval($_GET['project_id'] ?? 0);

try {
    
    $clientFilter = ($sessionRole === 'CLIENT' && $sessionUserId > 0)
        ? $sessionUserId
        : intval($_GET['client_id'] ?? 0);

    $sql = "
        SELECT
            a.assignment_id,
            a.project_id,
            a.freelancer_id,
            a.agreed_amount,
            a.contract_status,
            p.client_id,
            p.project_title,
            p.ai_area,
            fu.full_name AS freelancer_name,
            (
                SELECT COUNT(*)
                FROM dbo.REVIEWS r
                WHERE r.assignment_id = a.assignment_id
            ) AS review_count
        FROM dbo.ASSIGNMENTS a
        INNER JOIN dbo.PROJECTS p ON a.project_id = p.project_id
        LEFT JOIN dbo.USERS fu ON a.freelancer_id = fu.user_id
    ";

    $params = [];
    if ($clientFilter > 0) {
        $sql .= " WHERE p.client_id = :client_id";
        $params[':client_id'] = $clientFilter;
    }

    $sql .= " ORDER BY review_count ASC, a.assignment_id DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $assignments = $stmt->fetchAll();

    
    $selected = null;
    foreach ($assignments as $row) {
        if ($assignmentId > 0 && intval($row['assignment_id']) === $assignmentId) {
            $selected = $row;
            break;
        }
        if ($projectId > 0 && intval($row['project_id']) === $projectId) {
            $selected = $row;
            break;
        }
    }
    if ($selected === null && !empty($assignments)) {
        $selected = $assignments[0];
    }

    ob_clean();
    echo json_encode([
        'session_role'        => $sessionRole,
        'session_user_id'     => $sessionUserId,
        'selected_assignment' => $selected,
        'assignments'         => $assignments
    ]);
} catch (Throwable $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

