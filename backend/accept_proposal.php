<?php
// 1. Start session so we can check who is logged in
session_start();

$sessionRole   = strtoupper((string)($_SESSION['role'] ?? ''));
$sessionUserId = intval($_SESSION['user_id'] ?? 0);

// 2. Block freelancers from accepting proposals
if ($sessionRole === 'FREELANCER') {
    die("Access denied: Freelancers cannot accept proposals. <a href='../frondend/14_Freelancer_Browse_Projects.html'>Go back</a>");
}

// 3. Connect to ZelanceDB in SQL Server
require_once __DIR__ . '/db_connect.php';

// 4. Handle proposal acceptance from POST form or direct proposal_id link
if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['proposal_id'])) {
    $proposal_id = intval($_POST['proposal_id'] ?? ($_GET['proposal_id'] ?? 0));
    $project_id  = intval($_POST['project_id'] ?? ($_GET['project_id'] ?? 0));

    // 5. Read active client ID if a client session is active
    $clientId      = ($sessionRole === 'CLIENT' && $sessionUserId > 0) ? $sessionUserId : 0;

    if ($proposal_id <= 0) {
        header("Location: ../frondend/12_Client_Review_Proposals.html");
        exit;
    }

    try {
        // 5. Check that the proposal exists and (when logged in as a client) belongs to this client's project
        $sql = "
            SELECT pr.proposal_id, pr.project_id, p.client_id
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

        $alreadyAccStmt = $conn->prepare("
            SELECT TOP 1 proposal_id
            FROM dbo.PROPOSALS
            WHERE project_id = :acc_pid
              AND UPPER(LTRIM(RTRIM(proposal_status))) = 'ACCEPTED'
            ORDER BY proposal_id DESC
        ");
        $alreadyAccStmt->execute([':acc_pid' => $targetProjectId]);
        $alreadyAccepted = $alreadyAccStmt->fetch();

        if ($alreadyAccepted && intval($alreadyAccepted['proposal_id'] ?? 0) !== $proposal_id) {
            die("Another proposal has already been accepted for this project. <a href='../frondend/15_Project_Progress.html?project_id=" . $targetProjectId . "'>View Project Progress</a>");
        }

        // 6. Mark the proposal as ACCEPTED so the SQL trigger updates the project and creates an assignment
        $stmt = $conn->prepare("
            UPDATE dbo.PROPOSALS
            SET proposal_status = 'ACCEPTED'
            WHERE proposal_id = :id
        ");
        $stmt->execute([':id' => $proposal_id]);

        // 7. Redirect to Project Progress (Page 15) for this project
        header("Location: ../frondend/15_Project_Progress.html?project_id=" . $targetProjectId);
        exit;
    } catch (PDOException $e) {
        // 8. Show a clear database error message if something goes wrong
        die("Database error accepting proposal: " . htmlspecialchars($e->getMessage()));
    }
}

// 9. Send user back to My Posted Projects if opened directly without parameters
header("Location: ../frondend/12_Client_Review_Proposals.html");
exit;