<<?php


<?php
/**
 * Zelance Platform - Accept Proposal Handler
 * Part: Part C (Client Projects)
 */

session_start();
require_once __DIR__ . '/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['proposal_id'])) {
    $proposal_id = intval($_POST['proposal_id'] ?? ($_GET['proposal_id'] ?? 1));

    try {
        // Updating proposal_status to ACCEPTED fires trg_proposal_accepted_update_project
        $stmt = $conn->prepare("
            UPDATE dbo.PROPOSALS
            SET proposal_status = 'ACCEPTED'
            WHERE proposal_id = :id
        ");
        $stmt->execute([':id' => $proposal_id]);
    } catch (PDOException $e) {
        error_log("Proposal acceptance error: " . $e->getMessage());
        die("Database error accepting proposal: " . htmlspecialchars($e->getMessage()));
    }

    header("Location: ../frondend/15_Project_Progress.html");
    exit;
}

header("Location: ../frondend/12_Client_Review_Proposals.html");
exit;