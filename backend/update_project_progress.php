<?php
// 1. Start session so we can check who is logged in
session_start();

// 2. Connect to ZelanceDB in SQL Server
require_once __DIR__ . '/db_connect.php';

// 3. Handle proposal acceptance from POST form or direct proposal_id link
if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['proposal_id'])) {
    $proposal_id = intval($_POST['proposal_id'] ?? ($_GET['proposal_id'] ?? 0));
    $project_id  = intval($_POST['project_id'] ?? ($_GET['project_id'] ?? 0));

    $sessionRole   = strtoupper((string)($_SESSION['role'] ?? ''));
    $sessionUserId = intval($_SESSION['user_id'] ?? 0);

    // 4. Block freelancers from accepting proposals
    if ($sessionRole === 'FREELANCER') {
        die("Access denied: Freelancers cannot accept proposals. <a href='../frondend/14_Freelancer_Browse_Projects.html'>Go back</a>");
    }

    $clientId = ($sessionRole === 'CLIENT' && $sessionUserId > 0) ? $sessionUserId : 0;

    if ($proposal_id <= 0) {
        header("Location: ../frondend/12_Client_Review_Proposals.html");
        exit;
    }

    try {
        // 5. Verify proposal exists and belongs to the logged-in client when applicable
        $sql = "
            SELECT pr.proposal_id, pr.project_id, pr.freelancer_id, p.client_id
            FROM dbo.PROPOSALS pr
            INNER JOIN dbo.PROJECTS p ON pr.project_id = p.project_id
            WHERE pr.proposal_id = :proposal_id
        ";
        $params = [':proposal_id' => $proposal_id];

        if ($clientId > 0) {
            $sql .= " AND p.client_id = :client_id";
            $params[':client_id'] = $clientId;
        }

        $checkStmt = $conn->prepare($sql);
        $checkStmt->execute($params);
        $row = $checkStmt->fetch();

        if (!$row) {
            die("Proposal not found or does not belong to your client account. <a href='../frondend/12_Client_Review_Proposals.html'>Go back</a>");
        }

        $targetProjectId = $project_id > 0 ? $project_id : intval($row['project_id']);

        $conn->beginTransaction();

        // 6. Accept the chosen proposal
        $stmt = $conn->prepare("
            UPDATE dbo.PROPOSALS
            SET proposal_status = 'ACCEPTED'
            WHERE proposal_id = :id
        ");
        $stmt->execute([':id' => $proposal_id]);

        // 7. Mark other pending proposals on this project as NOT_SELECTED so all freelancers see a choice was made
        $otherStmt = $conn->prepare("
            UPDATE dbo.PROPOSALS
            SET proposal_status = 'NOT_SELECTED'
            WHERE project_id = :pid
              AND proposal_id <> :id
              AND UPPER(LTRIM(RTRIM(proposal_status))) = 'PENDING'
        ");
        $otherStmt->execute([
            ':pid' => $targetProjectId,
            ':id'  => $proposal_id
        ]);

        // 8. Lock/move project to IN_PROGRESS so new freelancers know it is taken
        $projStmt = $conn->prepare("
            UPDATE dbo.PROJECTS
            SET project_status = 'IN_PROGRESS'
            WHERE project_id = :pid
              AND UPPER(LTRIM(RTRIM(project_status))) = 'OPEN'
        ");
        $projStmt->execute([':pid' => $targetProjectId]);

        $conn->commit();

        // 9. Redirect to Project Progress (Page 15) for this project
        header("Location: ../frondend/15_Project_Progress.html?project_id=" . $targetProjectId);
        exit;
    } catch (PDOException $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        die("Database error accepting proposal: " . htmlspecialchars($e->getMessage()));
    }
}

header("Location: ../frondend/12_Client_Review_Proposals.html");
exit;