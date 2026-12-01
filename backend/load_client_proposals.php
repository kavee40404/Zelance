<?php
// 1. Start session and suppress PHP warnings/notices so JSON output stays clean
session_start();
ini_set('display_errors', '0');
ob_start();
header('Content-Type: application/json; charset=utf-8');

// 2. Connect to ZelanceDB in SQL Server
require_once __DIR__ . '/db_connect.php';

// 3. Read session role/user and optional query filters
$sessionRole   = strtoupper((string)($_SESSION['role'] ?? ''));
$sessionUserId = intval($_SESSION['user_id'] ?? 0);
$project_id    = intval($_GET['project_id'] ?? 0);
$freelancerIdFilter = ($sessionRole === 'FREELANCER' && $sessionUserId > 0)
    ? $sessionUserId
    : intval($_GET['freelancer_id'] ?? 0);

try {
    // 4. Resolve client_id for client-owned queries
    $client_id = ($sessionRole === 'CLIENT' && $sessionUserId > 0)
        ? $sessionUserId
        : intval($_GET['client_id'] ?? ($_SESSION['client_id'] ?? 0));

    if ($client_id <= 0 && $sessionRole !== 'FREELANCER') {
        $cStmt = $conn->query("SELECT TOP 1 client_id FROM dbo.CLIENTS ORDER BY client_id ASC");
        $cRow = $cStmt ? $cStmt->fetch() : null;
        $client_id = intval($cRow['client_id'] ?? 0);
    }

    // 5. Load client info (contact person name and company name)
    $clientName = '';
    $companyName = '';
    if ($client_id > 0) {
        $infoStmt = $conn->prepare("
            SELECT
                u.full_name AS client_name,
                c.company_name
            FROM dbo.CLIENTS c
            LEFT JOIN dbo.USERS u ON c.client_id = u.user_id
            WHERE c.client_id = :client_id
        ");
        $infoStmt->execute([':client_id' => $client_id]);
        $infoRow = $infoStmt->fetch();
        if ($infoRow) {
            $clientName  = trim((string)($infoRow['client_name'] ?? ''));
            $companyName = trim((string)($infoRow['company_name'] ?? ''));
        }
    }

    // 6. Load projects belonging only to this client (for Client Workspace pages 11, 12, 12B)
    $projects = [];
    if ($client_id > 0) {
        $projStmt = $conn->prepare("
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
            WHERE p.client_id = :client_id
            ORDER BY p.project_id DESC
        ");
        $projStmt->execute([':client_id' => $client_id]);
        $projects = $projStmt->fetchAll();
    }

    // 7. Load OPEN and active/locked projects across clients (for Freelancer Browse page 14)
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
        WHERE UPPER(LTRIM(RTRIM(p.project_status))) IN ('OPEN', 'IN_PROGRESS', 'COMPLETED')
        ORDER BY p.project_id DESC
    ");
    $all_projects = $allProjStmt->fetchAll();

    // 8. Load active freelancer's proposals so Page 14 shows Pending/Approved/Locked state consistently
    $myProposalsMap = [];
    if ($freelancerIdFilter > 0) {
        $mpStmt = $conn->prepare("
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
                p.project_status,
                p.budget
            FROM dbo.PROPOSALS pr
            INNER JOIN dbo.PROJECTS p ON pr.project_id = p.project_id
            WHERE pr.freelancer_id = :fid
            ORDER BY pr.proposal_id DESC
        ");
        $mpStmt->execute([':fid' => $freelancerIdFilter]);
        foreach ($mpStmt->fetchAll() as $mpRow) {
            $myProposalsMap[(string)intval($mpRow['project_id'])] = $mpRow;
        }
    }

    foreach ($all_projects as &$projRow) {
        $pidKey = (string)intval($projRow['project_id']);
        if (isset($myProposalsMap[$pidKey])) {
            $projRow['my_proposal_id']     = intval($myProposalsMap[$pidKey]['proposal_id']);
            $projRow['my_proposal_status'] = strtoupper((string)$myProposalsMap[$pidKey]['proposal_status']);
        } else {
            $projRow['my_proposal_id']     = 0;
            $projRow['my_proposal_status'] = '';
        }
    }
    unset($projRow);

    // 9. Pick selected project only from this client's own projects
    $selectedProject = null;
    if ($project_id > 0) {
        foreach ($projects as $p) {
            if (intval($p['project_id']) === $project_id) {
                $selectedProject = $p;
                break;
            }
        }
    }
    if ($selectedProject === null && !empty($projects)) {
        $selectedProject = $projects[0];
        $project_id = intval($selectedProject['project_id']);
    }

    // 10. Load proposals only for the selected project owned by this client
    $proposals = [];
    if ($selectedProject !== null && intval($selectedProject['client_id']) === $client_id) {
        $propStmt = $conn->prepare("
            SELECT
                pr.proposal_id,
                pr.project_id,
                pr.freelancer_id,
                pr.bid_amount,
                pr.delivery_days,
                pr.message,
                pr.proposal_status,
                pr.submitted_date,
                u.full_name AS freelancer_name
            FROM dbo.PROPOSALS pr
            LEFT JOIN dbo.USERS u ON pr.freelancer_id = u.user_id
            WHERE pr.project_id = :project_id
            ORDER BY pr.proposal_id DESC
        ");
        $propStmt->execute([':project_id' => $project_id]);
        $proposals = $propStmt->fetchAll();
    }

    // 11. Clear buffer and emit clean JSON payload
    ob_clean();
    echo json_encode([
        'session_role'        => $sessionRole,
        'session_user_id'     => $sessionUserId,
        'freelancer_id'       => $freelancerIdFilter,
        'client_id'           => $client_id,
        'client_name'         => $clientName,
        'company_name'        => $companyName,
        'selected_project_id' => $project_id,
        'selected_project'    => $selectedProject,
        'projects'            => $projects,
        'all_projects'        => $all_projects,
        'my_proposals'        => array_values($myProposalsMap),
        'proposals'           => $proposals
    ]);
} catch (Throwable $e) {
    // 12. Return JSON error response on failure
    ob_clean();
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}