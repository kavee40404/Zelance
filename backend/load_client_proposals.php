<?php
// 1. Start session so we can check who is logged in
session_start();

// 2. Hide PHP warnings and start output buffer so only clean JSON is returned
ini_set('display_errors', '0');
ob_start();
header('Content-Type: application/json; charset=utf-8');

// 3. Connect to ZelanceDB in SQL Server
require_once __DIR__ . '/db_connect.php';

try {
    // 4. Read logged-in user role and ID from session
    $sessionRole   = strtoupper((string)($_SESSION['role'] ?? ''));
    $sessionUserId = intval($_SESSION['user_id'] ?? 0);

    // 5. Resolve client_id without forcing client 1 when no client is active
    if (isset($_GET['client_id']) && intval($_GET['client_id']) > 0) {
        $clientId = intval($_GET['client_id']);
    } elseif ($sessionRole === 'CLIENT' && $sessionUserId > 0) {
        $clientId = $sessionUserId;
    } else {
        $clientId = 0;
    }

    // 6. Get the active client's name, company name, and industry when a client_id is active
    $clientInfo = [];
    if ($clientId > 0) {
        $clientInfoStmt = $conn->prepare("
            SELECT
                u.full_name AS client_name,
                c.company_name,
                c.industry
            FROM dbo.USERS u
            LEFT JOIN dbo.CLIENTS c ON u.user_id = c.client_id
            WHERE u.user_id = :client_id
        ");
        $clientInfoStmt->execute([':client_id' => $clientId]);
        $clientInfo = $clientInfoStmt->fetch() ?: [];
    }

    // 7. Load OPEN projects with client company and poster details for freelancer browsing
    $allProjStmt = $conn->query("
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
    c.company_name,
    c.industry,
    u.full_name AS client_name,
    acc.freelancer_id AS accepted_freelancer_id,
    afu.full_name AS accepted_freelancer_name,
    (SELECT COUNT(*) FROM dbo.PROPOSALS pr WHERE pr.project_id = p.project_id) AS proposal_count
FROM dbo.PROJECTS p
LEFT JOIN dbo.CLIENTS c ON p.client_id = c.client_id
LEFT JOIN dbo.USERS u ON p.client_id = u.user_id
OUTER APPLY (
    SELECT TOP 1 pr2.freelancer_id
    FROM dbo.PROPOSALS pr2
    WHERE pr2.project_id = p.project_id
      AND UPPER(LTRIM(RTRIM(pr2.proposal_status))) = 'ACCEPTED'
    ORDER BY pr2.proposal_id DESC
) acc
LEFT JOIN dbo.USERS afu ON acc.freelancer_id = afu.user_id
WHERE UPPER(LTRIM(RTRIM(p.project_status))) IN ('OPEN', 'IN_PROGRESS')
ORDER BY p.project_id DESC
    ");
    $all_projects = $allProjStmt->fetchAll();

    // 8. Filter strictly to projects owned by this client for client pages (11, 12, 12B, 15)
    $clientProjects = $clientId > 0
        ? array_values(array_filter(
            $all_projects,
            fn($p) => intval($p['client_id']) === $clientId
        ))
        : [];

    $latest_project = !empty($clientProjects) ? $clientProjects[0] : null;

    // 9. Pick requested project_id if given, otherwise fall back to this client's newest project
    $selected_project_id = isset($_GET['project_id']) && intval($_GET['project_id']) > 0
        ? intval($_GET['project_id'])
        : ($latest_project !== null ? intval($latest_project['project_id']) : 0);

    // 10. Verify that the selected project belongs to this client
    $selectedProjectBelongsToClient = false;
    foreach ($clientProjects as $cp) {
        if (intval($cp['project_id']) === $selected_project_id) {
            $selectedProjectBelongsToClient = true;
            break;
        }
    }

    // 11. Load proposals only for this client's selected project
    $proposals = [];
    if ($selected_project_id > 0 && $selectedProjectBelongsToClient && $clientId > 0) {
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
            INNER JOIN dbo.PROJECTS p ON pr.project_id = p.project_id
            LEFT JOIN dbo.USERS u ON pr.freelancer_id = u.user_id
            WHERE pr.project_id = :project_id
              AND p.client_id = :client_id
            ORDER BY pr.submitted_date DESC, pr.proposal_id DESC
        ");
        $propStmt->execute([
            ':project_id' => $selected_project_id,
            ':client_id'  => $clientId
        ]);
        $proposals = $propStmt->fetchAll();
    }

    // 11b. If a freelancer is active (session or ?freelancer_id=), load their proposals so cards know what they already sent
    $activeFreelancerId = ($sessionRole === 'FREELANCER' && $sessionUserId > 0)
        ? $sessionUserId
        : intval($_GET['freelancer_id'] ?? 0);

    $myProposalsMap = [];
    if ($activeFreelancerId > 0) {
        $mpStmt = $conn->prepare("
            SELECT proposal_id, project_id, freelancer_id, bid_amount, delivery_days, proposal_status
            FROM dbo.PROPOSALS
            WHERE freelancer_id = :fid
            ORDER BY proposal_id DESC
        ");
        $mpStmt->execute([':fid' => $activeFreelancerId]);
        foreach ($mpStmt->fetchAll() as $mpRow) {
            $myProposalsMap[(string)intval($mpRow['project_id'])] = $mpRow;
        }
    }

    foreach ($all_projects as &$projRow) {
        $pidKey = (string)intval($projRow['project_id']);
        if (isset($myProposalsMap[$pidKey])) {
            $projRow['my_proposal_id'] = intval($myProposalsMap[$pidKey]['proposal_id']);
            $projRow['my_proposal_status'] = strtoupper((string)$myProposalsMap[$pidKey]['proposal_status']);
        } else {
            $projRow['my_proposal_id'] = 0;
            $projRow['my_proposal_status'] = '';
        }
    }
    unset($projRow);

    // 12. Clear buffer and send clean JSON back to the browser
    ob_clean();
    echo json_encode([
        'session_role'        => $sessionRole,
        'session_user_id'     => $sessionUserId,
        'client_id'           => $clientId,
        'client_name'         => $clientInfo['client_name'] ?? 'Client Workspace',
        'company_name'        => $clientInfo['company_name'] ?? '',
        'industry'            => $clientInfo['industry'] ?? '',
        'latest_project'      => $latest_project,
        'selected_project_id' => $selectedProjectBelongsToClient ? $selected_project_id : ($latest_project ? intval($latest_project['project_id']) : 0),
        'projects'            => $clientProjects,
        'all_projects'        => $all_projects,
        'proposals'           => $proposals
    ]);
} catch (Throwable $e) {
    // 13. Return error details in JSON format if something fails
    ob_clean();
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}