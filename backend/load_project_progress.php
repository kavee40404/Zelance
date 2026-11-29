<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db_connect.php';

$project_id = intval($_GET['project_id'] ?? 0);

try {
    // Load projects (most recent first)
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
            p.posted_date
        FROM dbo.PROJECTS p
        ORDER BY p.project_id DESC
    ");
    $projects = $projStmt->fetchAll();

    // Load all ACCEPTED proposals so freelancers see notifications immediately
    $accStmt = $conn->query("
        SELECT
            pr.proposal_id,
            pr.project_id,
            pr.freelancer_id,
            pr.bid_amount,
            pr.delivery_days,
            pr.message,
            pr.proposal_status,
            pr.submitted_date,
            p.project_title,
            p.ai_area,
            p.budget,
            p.deadline_date,
            p.project_status,
            u.full_name AS freelancer_name
        FROM dbo.PROPOSALS pr
        INNER JOIN dbo.PROJECTS p ON pr.project_id = p.project_id
        LEFT JOIN dbo.USERS u ON pr.freelancer_id = u.user_id
        WHERE pr.proposal_status = 'ACCEPTED'
        ORDER BY pr.proposal_id DESC
    ");
    $accepted_proposals = $accStmt->fetchAll();

    if ($project_id <= 0 && !empty($accepted_proposals)) {
        $project_id = intval($accepted_proposals[0]['project_id']);
    } elseif ($project_id <= 0 && !empty($projects)) {
        $project_id = intval($projects[0]['project_id']);
    }

    $active_project = null;
    foreach ($projects as $p) {
        if (intval($p['project_id']) === $project_id) {
            $active_project = $p;
            break;
        }
    }

    $accepted_for_project = null;
    foreach ($accepted_proposals as $ap) {
        if (intval($ap['project_id']) === $project_id) {
            $accepted_for_project = $ap;
            break;
        }
    }

    $storeFile = __DIR__ . '/data/project_progress.json';
    $allProgress = [];
    if (file_exists($storeFile)) {
        $decoded = json_decode(file_get_contents($storeFile), true);
        if (is_array($decoded)) {
            $allProgress = $decoded;
        }
    }

    $progress = $allProgress[(string)$project_id] ?? null;

    echo json_encode([
        'selected_project_id'  => $project_id,
        'project'              => $active_project,
        'projects'             => $projects,
        'accepted_proposal'    => $accepted_for_project,
        'accepted_proposals'   => $accepted_proposals,
        'progress'             => $progress,
        'all_progress'         => $allProgress
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}