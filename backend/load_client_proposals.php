<?php
session_start();
ini_set('display_errors', '0');
ob_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db_connect.php';

try {
    $projStmt = $conn->query("
        SELECT
            p.project_id,
            p.client_id,
            p.project_title,
            p.description,
            p.ai_area,
            p.budget,
            p.deadline_date,
            p.project_status,
            p.posted_date,
            (SELECT COUNT(*) FROM dbo.PROPOSALS pr WHERE pr.project_id = p.project_id) AS proposal_count
        FROM dbo.PROJECTS p
        ORDER BY p.project_id DESC
    ");
    $projects = $projStmt->fetchAll();

    $latest_project = !empty($projects) ? $projects[0] : null;

    $selected_project_id = isset($_GET['project_id']) && intval($_GET['project_id']) > 0
        ? intval($_GET['project_id'])
        : ($latest_project !== null ? intval($latest_project['project_id']) : 0);

    $proposals = [];
    if ($selected_project_id > 0) {
        $propStmt = $conn->prepare("
            SELECT
                pr.proposal_id,
                pr.project_id,
                pr.freelancer_id,
                pr.bid_amount,
                pr.delivery_days,
                pr.message,
                pr.message AS cover_letter,
                pr.proposal_status,
                pr.submitted_date,
                u.full_name AS freelancer_name
            FROM dbo.PROPOSALS pr
            LEFT JOIN dbo.USERS u
                ON pr.freelancer_id = u.user_id
            WHERE pr.project_id = :project_id
            ORDER BY pr.submitted_date DESC, pr.proposal_id DESC
        ");
        $propStmt->bindValue(':project_id', $selected_project_id, PDO::PARAM_INT);
        $propStmt->execute();
        $proposals = $propStmt->fetchAll();
    }

    ob_clean();
    echo json_encode([
        'latest_project'      => $latest_project,
        'selected_project_id' => $selected_project_id,
        'projects'            => $projects,
        'proposals'           => $proposals
    ]);
} catch (Throwable $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}