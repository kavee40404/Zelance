<?php
/**
 * Zelance Platform - Update Project Progress Handler
 * Part: Part C (Client Projects)
 */

session_start();
require_once __DIR__ . '/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_id     = intval($_POST['project_id'] ?? 1);
    $project_status = trim($_POST['project_status'] ?? 'COMPLETED');

    $allowed_statuses = ['OPEN', 'IN_PROGRESS', 'COMPLETED', 'CANCELLED'];
    if (!in_array($project_status, $allowed_statuses, true)) {
        die("Invalid project status selected.");
    }

    try {
        $stmt = $conn->prepare("
            UPDATE dbo.PROJECTS
            SET project_status = :status
            WHERE project_id = :project_id
        ");
        $stmt->execute([
            ':status'     => $project_status,
            ':project_id' => $project_id
        ]);

        if ($project_status === 'COMPLETED' && $conn->query("SELECT OBJECT_ID('dbo.ASSIGNMENTS', 'U')")->fetchColumn()) {
            $aStmt = $conn->prepare("
                UPDATE dbo.ASSIGNMENTS
                SET contract_status = 'COMPLETED', end_date = CAST(GETDATE() AS DATE)
                WHERE project_id = :project_id
            ");
            $aStmt->execute([':project_id' => $project_id]);
        }
    } catch (PDOException $e) {
        error_log("Progress update error: " . $e->getMessage());
        die("Database error updating progress: " . htmlspecialchars($e->getMessage()));
    }

    header("Location: ../frondend/19_Leave_Review.html");
    exit;
}

header("Location: ../frondend/15_Project_Progress.html");
exit;