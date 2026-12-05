<?php
// 1. Start session and suppress PHP warnings/notices so JSON output stays clean
session_start();
ini_set('display_errors', '0');
ob_start();
header('Content-Type: application/json; charset=utf-8');

// 2. Connect to ZelanceDB in SQL Server
require_once __DIR__ . '/db_connect.php';

// 3. Require POST and read session identity and request fields
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_clean();
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed.']);
    exit;
}

$sessionRole   = strtoupper((string)($_SESSION['role'] ?? ''));
$sessionUserId = intval($_SESSION['user_id'] ?? 0);
$action        = strtolower(trim((string)($_POST['action'] ?? 'save_progress')));
$projectId     = intval($_POST['project_id'] ?? 0);
$proposalId    = intval($_POST['proposal_id'] ?? 0);
$freelancerId  = ($sessionRole === 'FREELANCER' && $sessionUserId > 0)
    ? $sessionUserId
    : intval($_POST['freelancer_id'] ?? ($_SESSION['freelancer_id'] ?? 0));

try {
    if ($sessionRole === 'CLIENT') {
        ob_clean();
        http_response_code(403);
        echo json_encode(['error' => 'Access denied: Clients cannot submit freelancer proposals or progress updates.']);
        exit;
    }

    if ($projectId <= 0) {
        ob_clean();
        http_response_code(400);
        echo json_encode(['error' => 'Please choose a valid project first.']);
        exit;
    }

    // 4. Handle proposal submission (action=submit_proposal)
    if ($action === 'submit_proposal') {
        $bidAmount    = floatval($_POST['bid_amount'] ?? 0);
        $deliveryDays = intval($_POST['delivery_days'] ?? 0);
        $coverLetter  = trim((string)($_POST['cover_letter'] ?? ''));

        if ($freelancerId <= 0) {
            $fStmt = $conn->query("SELECT TOP 1 freelancer_id FROM dbo.FREELANCERS ORDER BY freelancer_id ASC");
            $fRow = $fStmt ? $fStmt->fetch() : null;
            $freelancerId = intval($fRow['freelancer_id'] ?? 0);
        }

        if ($freelancerId <= 0) {
            ob_clean();
            http_response_code(400);
            echo json_encode(['error' => 'Active freelancer account not found.']);
            exit;
        }

        $flCheckStmt = $conn->prepare("SELECT freelancer_id FROM dbo.FREELANCERS WHERE freelancer_id = :fl_id");
        $flCheckStmt->execute([':fl_id' => $freelancerId]);
        if (!$flCheckStmt->fetch()) {
            ob_clean();
            http_response_code(400);
            echo json_encode(['error' => 'Please complete Step 1 of your freelancer profile first before submitting proposals.']);
            exit;
        }

             if ($bidAmount < 10) {
         ob_clean();
         http_response_code(400);
         echo json_encode(['error' => 'Proposal budget amount must be at least LKR 10.00.']);
         exit;
     }

        if ($deliveryDays < 1) {
            ob_clean();
            http_response_code(400);
            echo json_encode(['error' => 'Estimated delivery time must be at least 1 day.']);
            exit;
        }

        if ($coverLetter === '') {
            ob_clean();
            http_response_code(400);
            echo json_encode(['error' => 'Please write a proposal message / cover letter.']);
            exit;
        }

        // 5. Check project status
        $pStmt = $conn->prepare("
            SELECT project_id, project_status
            FROM dbo.PROJECTS
            WHERE project_id = :proj_id
        ");
        $pStmt->execute([':proj_id' => $projectId]);
        $projRow = $pStmt->fetch();

        if (!$projRow) {
            ob_clean();
            http_response_code(404);
            echo json_encode(['error' => 'Selected project was not found.']);
            exit;
        }

        $projStatus = strtoupper(trim((string)($projRow['project_status'] ?? '')));
        if ($projStatus !== 'OPEN') {
            ob_clean();
            http_response_code(409);
            echo json_encode(['error' => 'This project is locked and no longer accepting new proposals.']);
            exit;
        }

        // 6. Prevent duplicate proposal by the same freelancer on the same project
        $dupStmt = $conn->prepare("
            SELECT TOP 1 proposal_id, proposal_status
            FROM dbo.PROPOSALS
            WHERE project_id = :dup_pid AND freelancer_id = :dup_fid
        ");
        $dupStmt->execute([
            ':dup_pid' => $projectId,
            ':dup_fid' => $freelancerId
        ]);
        $existingProp = $dupStmt->fetch();

        if ($existingProp) {
            $existingStatus = strtoupper((string)($existingProp['proposal_status'] ?? 'PENDING'));
            ob_clean();
            http_response_code(409);
            echo json_encode([
                'error' => "You have already submitted a proposal for this project (Status: {$existingStatus}). Please wait for client approval."
            ]);
            exit;
        }

        // 7. Insert new proposal row into dbo.PROPOSALS
        $insStmt = $conn->prepare("
            INSERT INTO dbo.PROPOSALS
                (project_id, freelancer_id, bid_amount, delivery_days, message, proposal_status)
            VALUES
                (:prop_pid, :prop_fid, :prop_bid, :prop_days, :prop_msg, 'PENDING')
        ");
        $insStmt->execute([
            ':prop_pid'  => $projectId,
            ':prop_fid'  => $freelancerId,
            ':prop_bid'  => $bidAmount,
            ':prop_days' => $deliveryDays,
            ':prop_msg'  => $coverLetter
        ]);

        $idStmt = $conn->query("SELECT CAST(SCOPE_IDENTITY() AS INT) AS new_id");
        $newIdRow = $idStmt ? $idStmt->fetch() : null;
        $newProposalId = intval($newIdRow['new_id'] ?? 0);

        ob_clean();
        echo json_encode([
            'ok'            => true,
            'proposal_id'   => $newProposalId,
            'project_id'    => $projectId,
            'freelancer_id' => $freelancerId,
            'status'        => 'PENDING'
        ]);
        exit;
    }

    // 8. Handle saving/updating project progress into dbo.PROJECT_PROGRESS
    $progressPercent = intval($_POST['progress_percent'] ?? 0);
    if ($progressPercent < 0) $progressPercent = 0;
    if ($progressPercent > 100) $progressPercent = 100;

    $progressNotes  = (string)trim((string)($_POST['progress_notes'] ?? ''));
    $deliverableUrl = (string)trim((string)($_POST['deliverable_url'] ?? ''));

    if ($progressNotes === '') {
        ob_clean();
        http_response_code(400);
        echo json_encode(['error' => 'Please enter milestone & progress notes before saving.']);
        exit;
    }

    // 9. Verify accepted proposal / freelancer ownership for this project
    $accStmt = $conn->prepare("
        SELECT TOP 1 proposal_id, freelancer_id
        FROM dbo.PROPOSALS
        WHERE project_id = :acc_pid
          AND UPPER(LTRIM(RTRIM(proposal_status))) = 'ACCEPTED'
        ORDER BY proposal_id DESC
    ");
    $accStmt->execute([':acc_pid' => $projectId]);
    $accRow = $accStmt->fetch();

    if (!$accRow) {
        ob_clean();
        http_response_code(400);
        echo json_encode(['error' => 'No approved freelancer found for this project.']);
        exit;
    }

    $accFreelancerId = intval($accRow['freelancer_id'] ?? 0);
    if ($freelancerId > 0 && $freelancerId !== $accFreelancerId) {
        ob_clean();
        http_response_code(403);
        echo json_encode(['error' => 'Access denied: Only the approved freelancer for this project can update its progress.']);
        exit;
    }

    if ($proposalId <= 0) {
        $proposalId = intval($accRow['proposal_id'] ?? 0);
    }
    $freelancerId = $accFreelancerId;

    if ($freelancerId <= 0) {
        ob_clean();
        http_response_code(400);
        echo json_encode(['error' => 'No approved freelancer found for this project.']);
        exit;
    }

    $conn->beginTransaction();

    $chkStmt = $conn->prepare("
        SELECT progress_id, proposal_id
        FROM dbo.PROJECT_PROGRESS
        WHERE project_id = :chk_pid
    ");
    $chkStmt->execute([':chk_pid' => $projectId]);
    $existingProgress = $chkStmt->fetch();

    if ($existingProgress) {
        $effectiveProposalId = $proposalId > 0
            ? $proposalId
            : intval($existingProgress['proposal_id'] ?? 0);

        $updSql = "
            UPDATE dbo.PROJECT_PROGRESS
            SET
                proposal_id      = :upd_prop_id,
                freelancer_id    = :upd_fid,
                progress_percent = :upd_pct,
                progress_notes   = :upd_notes,
                deliverable_url  = :upd_url,
                updated_at       = SYSDATETIME()
            WHERE project_id = :upd_pid
        ";
        $uStmt = $conn->prepare($updSql);
        $uStmt->bindValue(
            ':upd_prop_id',
            $effectiveProposalId > 0 ? $effectiveProposalId : null,
            $effectiveProposalId > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL
        );
        $uStmt->bindValue(':upd_fid', $freelancerId, PDO::PARAM_INT);
        $uStmt->bindValue(':upd_pct', $progressPercent, PDO::PARAM_INT);
        $uStmt->bindValue(':upd_notes', $progressNotes, PDO::PARAM_STR);
        $uStmt->bindValue(':upd_url', $deliverableUrl, PDO::PARAM_STR);
        $uStmt->bindValue(':upd_pid', $projectId, PDO::PARAM_INT);
        $uStmt->execute();
    } else {
        $insSql = "
            INSERT INTO dbo.PROJECT_PROGRESS
                (project_id, proposal_id, freelancer_id, progress_percent, progress_notes, deliverable_url, updated_at)
            VALUES
                (:ins_pid, :ins_prop_id, :ins_fid, :ins_pct, :ins_notes, :ins_url, SYSDATETIME())
        ";
        $iStmt = $conn->prepare($insSql);
        $iStmt->bindValue(':ins_pid', $projectId, PDO::PARAM_INT);
        $iStmt->bindValue(
            ':ins_prop_id',
            $proposalId > 0 ? $proposalId : null,
            $proposalId > 0 ? PDO::PARAM_INT : PDO::PARAM_NULL
        );
        $iStmt->bindValue(':ins_fid', $freelancerId, PDO::PARAM_INT);
        $iStmt->bindValue(':ins_pct', $progressPercent, PDO::PARAM_INT);
        $iStmt->bindValue(':ins_notes', $progressNotes, PDO::PARAM_STR);
        $iStmt->bindValue(':ins_url', $deliverableUrl, PDO::PARAM_STR);
        $iStmt->execute();
    }

    // 10. If progress reaches 100%, mark project COMPLETED
    if ($progressPercent >= 100) {
        $doneStmt = $conn->prepare("
            UPDATE dbo.PROJECTS
            SET project_status = 'COMPLETED'
            WHERE project_id = :done_pid
        ");
        $doneStmt->execute([':done_pid' => $projectId]);
    }

    $conn->commit();

    // 11. Fetch saved progress row to return exact database values
    $readStmt = $conn->prepare("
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
        LEFT JOIN dbo.USERS u ON pp.freelancer_id = u.user_id
        WHERE pp.project_id = :read_pid
    ");
    $readStmt->execute([':read_pid' => $projectId]);
    $savedRow = $readStmt->fetch();

    ob_clean();
    echo json_encode([
        'ok'       => true,
        'progress' => $savedRow
    ]);
} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    ob_clean();
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}