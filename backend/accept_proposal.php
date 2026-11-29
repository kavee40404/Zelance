<?php
/**
 * Zelance Platform - Accept Proposal Handler
 * Part: Part C (Client Projects)
 * 
 * Purpose:
 *   Handles accepting a freelancer's proposal bid from 12_Client_Review_Proposals.html.
 * 
 * Database Trigger Fired:
 *   - trg_proposal_accepted_update_project:
 *     Automatically updates PROJECTS.project_status = 'IN_PROGRESS'
 *     and inserts a new active contract into ASSIGNMENTS.
 */

session_start();
require_once __DIR__ . '/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['proposal_id'])) {
    $proposal_id = intval($_POST['proposal_id'] ?? ($_GET['proposal_id'] ?? 101));

    if ($pdo !== null) {
        try {
            // Updating proposal status to ACCEPTED triggers trg_proposal_accepted_update_project
            $stmt = $pdo->prepare("
                UPDATE PROPOSALS 
                SET proposal_status = 'ACCEPTED' 
                WHERE proposal_id = :id
            ");
            $stmt->execute(['id' => $proposal_id]);
        } catch (PDOException $e) {
            error_log("Proposal acceptance error: " . $e->getMessage());
        }
    }

    // Redirect to Project Progress page
    header("Location: ../pages/15_Project_Progress.html");
    exit;
} else {
    header("Location: ../pages/12_Client_Review_Proposals.html");
    exit;
}
