<?php
// 1. Start session and suppress PHP warnings
session_start();
ini_set('display_errors', '0');
ob_start();
header('Content-Type: application/json; charset=utf-8');

// 2. Connect to ZelanceDB in SQL Server
require_once __DIR__ . '/db_connect.php';

// 3. Read session identity and query parameters
$sessionRole   = strtoupper((string)($_SESSION['role'] ?? ''));
$sessionUserId = intval($_SESSION['user_id'] ?? 0);
$projectId     = intval($_GET['project_id'] ?? 0);
$freelancerIdFilter = ($sessionRole === 'FREELANCER' && $sessionUserId > 0)
    ? $sessionUserId
    : intval($_GET['freelancer_id'] ?? 0);

try {
    // 4. Load freelancer display name when available
    $freelancerName = '';
    if ($freelancerIdFilter > 0) {
        $fnStmt = $conn->prepare("SELECT full_name FROM dbo.USERS WHERE user_id = :uid");
        $fnStmt->execute([':uid' => $freelancerIdFilter]);
        $fnRow = $fnStmt->fetch();
        $freelancerName = trim((string)($fnRow['full_name'] ?? ''));
    }

    // 5. Load progress rows from dbo.PROJECT_PROGRESS scoped to active user when CLIENT or FREELANCER
    $allProgress = [];
    $progSql = "
        SELECT
            pp.progress_id,
            pp.project_id,
            pp.proposal_id,
            pp.freelancer_id,
            pp.progress_percent,
            pp.progress_notes,
            pp.deliverable_url,
            CONVERT(VARCHAR(19), pp.updated_at, 120) AS updated_at,
            u.full_name AS freelancer_name
        FROM dbo.PROJECT_PROGRESS pp
        INNER JOIN dbo.PROJECTS p ON pp.project_id = p.project_id
        LEFT JOIN dbo.USERS u ON pp.freelancer_id = u.user_id
    ";
    $progParams = [];
    if ($sessionRole === 'CLIENT' && $sessionUserId > 0) {
        $progSql .= " WHERE p.client_id = :prog_cid";
        $progParams[':prog_cid'] = $sessionUserId;
    } elseif ($freelancerIdFilter > 0) {
        $progSql .= " WHERE pp.freelancer_id = :prog_fid";
        $progParams[':prog_fid'] = $freelancerIdFilter;
    }
    $progStmt = $conn->prepare($progSql);
    $progStmt->execute($progParams);
    foreach ($progStmt->fetchAll() as $pRow) {
        $pidKey = (string)intval($pRow['project_id']);
        $allProgress[$pidKey] = [
            'progress_id'      => intval($pRow['progress_id']),
            'project_id'       => intval($pRow['project_id']),
            'proposal_id'      => intval($pRow['proposal_id'] ?? 0),
            'freelancer_id'    => intval($pRow['freelancer_id']),
            'progress_percent' => intval($pRow['progress_percent'] ?? 0),
            'progress_notes'   => (string)($pRow['progress_notes'] ?? ''),
            'deliverable_url'  => (string)($pRow['deliverable_url'] ?? ''),
            'updated_at'       => (string)($pRow['updated_at'] ?? ''),
            'freelancer_name'  => (string)($pRow['freelancer_name'] ?? '')
        ];
    }

    // 6. Load all ACCEPTED proposals (for freelancer multi-project progress list)
    $accSql = "
        SELECT
            pr.proposal_id,
            pr.project_id,
            pr.freelancer_id,
            pr.bid_amount,
            pr.delivery_days,
            pr.proposal_status,
            p.project_title,
            p.description,
            p.ai_area,
            p.budget,
            p.project_status,
            fu.full_name AS freelancer_name,
            cu.full_name AS client_name,
            c.company_name AS client_company
        FROM dbo.PROPOSALS pr
        INNER JOIN dbo.PROJECTS p ON pr.project_id = p.project_id
        LEFT JOIN dbo.USERS fu ON pr.freelancer_id = fu.user_id
        LEFT JOIN dbo.CLIENTS c ON p.client_id = c.client_id
        LEFT JOIN dbo.USERS cu ON p.client_id = cu.user_id
        WHERE UPPER(LTRIM(RTRIM(pr.proposal_status))) = 'ACCEPTED'
    ";
    $accParams = [];
    if ($freelancerIdFilter > 0) {
        $accSql .= " AND pr.freelancer_id = :fid";
        $accParams[':fid'] = $freelancerIdFilter;
    }
    $accSql .= " ORDER BY pr.project_id DESC, pr.proposal_id DESC";

    $accStmt = $conn->prepare($accSql);
    $accStmt->execute($accParams);
    $acceptedProposals = $accStmt->fetchAll();

    // 7. Load freelancer's own proposals (for Page 14 persistence until 100% completion)
    $myProposals = [];
    if ($freelancerIdFilter > 0) {
        $mpStmt = $conn->prepare("
            SELECT
                pr.proposal_id,
                pr.project_id,
                pr.freelancer_id,
                pr.bid_amount,
                pr.delivery_days,
                pr.proposal_status,
                p.project_title,
                p.project_status,
                p.budget
            FROM dbo.PROPOSALS pr
            INNER JOIN dbo.PROJECTS p ON pr.project_id = p.project_id
            WHERE pr.freelancer_id = :fid
            ORDER BY pr.proposal_id DESC
        ");
        $mpStmt->execute([':fid' => $freelancerIdFilter]);
        $myProposals = $mpStmt->fetchAll();
    }

    // 8. Load single project + accepted proposal + progress record when project_id is provided
    $project = null;
    $acceptedProposal = null;
    $progress = null;

    if ($projectId > 0) {
        $projSql = "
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
                c.company_name AS client_company,
                u.full_name AS client_name
            FROM dbo.PROJECTS p
            LEFT JOIN dbo.CLIENTS c ON p.client_id = c.client_id
            LEFT JOIN dbo.USERS u ON p.client_id = u.user_id
            WHERE p.project_id = :project_id
        ";
        $projParams = [':project_id' => $projectId];
        if ($sessionRole === 'CLIENT' && $sessionUserId > 0) {
            $projSql .= " AND p.client_id = :proj_cid";
            $projParams[':proj_cid'] = $sessionUserId;
        }
        $projStmt = $conn->prepare($projSql);
        $projStmt->execute($projParams);
        $project = $projStmt->fetch() ?: null;

        if ($project !== null) {
            $oneAccStmt = $conn->prepare("
                SELECT TOP 1
                    pr.proposal_id,
                    pr.project_id,
                    pr.freelancer_id,
                    pr.bid_amount,
                    pr.delivery_days,
                    pr.proposal_status,
                    u.full_name AS freelancer_name
                FROM dbo.PROPOSALS pr
                LEFT JOIN dbo.USERS u ON pr.freelancer_id = u.user_id
                WHERE pr.project_id = :project_id
                  AND UPPER(LTRIM(RTRIM(pr.proposal_status))) = 'ACCEPTED'
                ORDER BY pr.proposal_id DESC
            ");
            $oneAccStmt->execute([':project_id' => $projectId]);
            $acceptedProposal = $oneAccStmt->fetch() ?: null;

            $progress = $allProgress[(string)$projectId] ?? null;
        }
    }

    ob_clean();
    echo json_encode([
        'session_role'       => $sessionRole,
        'session_user_id'    => $sessionUserId,
        'freelancer_id'      => $freelancerIdFilter,
        'freelancer_name'    => $freelancerName,
        'project'            => $project,
        'accepted_proposal'  => $acceptedProposal,
        'accepted_proposals' => $acceptedProposals,
        'my_proposals'       => $myProposals,
        'progress'           => $progress,
        'all_progress'       => $allProgress
    ]);
} catch (Throwable $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}