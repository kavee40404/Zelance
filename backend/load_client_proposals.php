<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db_connect.php';

$client_id = intval($_SESSION['client_id'] ?? ($_SESSION['user_id'] ?? 1));

try {
    $projStmt = $conn->prepare("
        SELECT
            p.project_id,
            p.project_title,
            p.description,
            p.ai_area,
            p.budget,
            p.deadline_date,
            p.project_status,
            p.posted_date,
            (SELECT COUNT(*) FROM dbo.PROPOSALS pr WHERE pr.project_id = p.project_id) AS proposal_count
        FROM dbo.PROJECTS p
        WHERE p.client_id = :client_id
        ORDER BY p.project_id DESC
    ");
    $projStmt->bindValue(':client_id', $client_id, PDO::PARAM_INT);
    $projStmt->execute();
    $projects = $projStmt->fetchAll();

    $selected_project_id = isset($_GET['project_id'])
        ? intval($_GET['project_id'])
        : (!empty($projects) ? intval($projects[0]['project_id']) : 1);

    $propStmt = $conn->prepare("
        SELECT
            pr.proposal_id,
            pr.project_id,
            pr.freelancer_id,
            pr.bid_amount,
            pr.delivery_days,
            pr.cover_letter,
            pr.proposal_status,
            u.full_name AS freelancer_name
        FROM dbo.PROPOSALS pr
        LEFT JOIN dbo.USERS u ON CAST(pr.freelancer_id AS VARCHAR(50)) = CAST(u.user_id AS VARCHAR(50))
        WHERE pr.project_id = :project_id
        ORDER BY pr.proposal_id ASC
    ");
    $propStmt->bindValue(':project_id', $selected_project_id, PDO::PARAM_INT);
    $propStmt->execute();
    $proposals = $propStmt->fetchAll();

    echo json_encode([
        'selected_project_id' => $selected_project_id,
        'projects'            => $projects,
        'proposals'           => $proposals
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}