<?php
// 1. Start session and hide PHP warnings so JSON stays clean
session_start();
ini_set('display_errors', '0');
ob_start();
header('Content-Type: application/json; charset=utf-8');

// 2. Connect to ZelanceDB in SQL Server
require_once __DIR__ . '/db_connect.php';

// 3. Read active session identity and optional query filters
$sessionRole   = strtoupper((string)($_SESSION['role'] ?? ''));
$sessionUserId = intval($_SESSION['user_id'] ?? 0);
$project_id    = intval($_GET['project_id'] ?? 0);

try {
    // 4. Load all projects ordered most recent first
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
    $allProjects = $projStmt->fetchAll();

    // 5. Load all ACCEPTED proposals so only approved freelancers and owning clients see active progress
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
            p.client_id,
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
    $allAcceptedProposals = $accStmt->fetchAll();

    // 6. Scope accepted proposals strictly to the active freelancer or client when logged in
    if ($sessionRole === 'FREELANCER' && $sessionUserId > 0) {
        $accepted_proposals = array_values(array_filter(
            $allAcceptedProposals,
            fn($ap) => intval($ap['freelancer_id']) === $sessionUserId
        ));
    } elseif ($sessionRole === 'CLIENT' && $sessionUserId > 0) {
        $accepted_proposals = array_values(array_filter(
            $allAcceptedProposals,
            fn($ap) => intval($ap['client_id']) === $sessionUserId
        ));
    } else {
        $accepted_proposals = $allAcceptedProposals;
    }

    // 7. Scope visible projects by role when logged in
    if ($sessionRole === 'FREELANCER' && $sessionUserId > 0) {
        $approvedProjectIds = array_map(fn($ap) => intval($ap['project_id']), $accepted_proposals);
        $projects = array_values(array_filter(
            $allProjects,
            fn($p) => in_array(intval($p['project_id']), $approvedProjectIds, true)
        ));
    } elseif ($sessionRole === 'CLIENT' && $sessionUserId > 0) {
        $projects = array_values(array_filter(
            $allProjects,
            fn($p) => intval($p['client_id']) === $sessionUserId
        ));
    } else {
        $projects = $allProjects;
    }

    // 8. Pick default project_id from accepted proposals or visible projects if none was passed
    if ($project_id <= 0 && !empty($accepted_proposals)) {
        $project_id = intval($accepted_proposals[0]['project_id']);
    } elseif ($project_id <= 0 && !empty($projects)) {
        $project_id = intval($projects[0]['project_id']);
    }

    // 9. Find the matching project record if the user is allowed to view it
    $active_project = null;
    foreach ($projects as $p) {
        if (intval($p['project_id']) === $project_id) {
            $active_project = $p;
            break;
        }
    }

    // 10. Find the ACCEPTED proposal for this active project, if any
    $accepted_for_project = null;
    foreach ($accepted_proposals as $ap) {
        if (intval($ap['project_id']) === $project_id) {
            $accepted_for_project = $ap;
            break;
        }
    }

    // 11. Read saved progress records from the local JSON store
    $storeFile = __DIR__ . '/data/project_progress.json';
    $allProgress = [];
    if (file_exists($storeFile)) {
        $decoded = json_decode(file_get_contents($storeFile), true);
        if (is_array($decoded)) {
            $allProgress = $decoded;
        }
    }

    // 12. Filter progress map to only projects visible to the current role
    $allowedProjectIds = array_map(fn($p) => intval($p['project_id']), $projects);
    $scopedProgress = [];
    foreach ($allProgress as $pidKey => $rec) {
        if (in_array(intval($pidKey), $allowedProjectIds, true)) {
            $scopedProgress[(string)$pidKey] = $rec;
        }
    }

    $progress = ($active_project !== null && $accepted_for_project !== null)
        ? ($scopedProgress[(string)$project_id] ?? null)
        : null;

    // 13. Clear buffer and return clean JSON response
    ob_clean();
    echo json_encode([
        'session_role'        => $sessionRole,
        'session_user_id'     => $sessionUserId,
        'selected_project_id' => $project_id,
        'project'             => $active_project,
        'projects'            => $projects,
        'accepted_proposal'   => $accepted_for_project,
        'accepted_proposals'  => $accepted_proposals,
        'progress'            => $progress,
        'all_progress'        => $scopedProgress
    ]);
} catch (Throwable $e) {
    // 14. Return JSON error details if a database or file error happens
    ob_clean();
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}