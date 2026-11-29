<?php
/**
 * Zelance Platform - Save Project Handler
 * Part: Part C (Client Projects)
 * 
 * Purpose:
 *   Handles new project advertisement submission from 11_Client_Post_Project.html.
 * 
 * Database Tables:
 *   - PROJECTS (inserts project_title, description, ai_area, budget, deadline_date, status = 'OPEN')
 *   - PROJECT_REQUIREMENTS (inserts required skill_id tags)
 */

session_start();
require_once __DIR__ . '/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_title = trim($_POST['project_title'] ?? '');
    $description   = trim($_POST['description'] ?? '');
    $ai_area       = trim($_POST['ai_area'] ?? 'ML');
    $budget        = floatval($_POST['budget'] ?? 100.00);
    $deadline_date = $_POST['deadline_date'] ?? date('Y-m-d', strtotime('+30 days'));
    $client_id     = $_SESSION['client_id'] ?? 1; // Default to Client 1 (Lanka Legal Tech)

    if (empty($project_title) || empty($description)) {
        die("Please fill in project title and description. <a href='javascript:history.back()'>Go back</a>");
    }

    if ($pdo !== null) {
        try {
            // Using prepared statement with bound parameters
            $stmt = $pdo->prepare("
                INSERT INTO PROJECTS (client_id, project_title, description, ai_area, budget, deadline_date, project_status, posted_date)
                VALUES (:client_id, :project_title, :description, :ai_area, :budget, :deadline_date, 'OPEN', SYSDATETIME())
            ");
            $stmt->execute([
                'client_id'     => $client_id,
                'project_title' => $project_title,
                'description'   => $description,
                'ai_area'       => $ai_area,
                'budget'        => $budget,
                'deadline_date' => $deadline_date
            ]);

            $new_project_id = $pdo->lastInsertId();

            // Insert sample requirement skill if selected
            if (!empty($_POST['skill_id'])) {
                $rStmt = $pdo->prepare("
                    INSERT INTO PROJECT_REQUIREMENTS (project_id, skill_id, requirement_note)
                    VALUES (:project_id, :skill_id, 'Primary required competency')
                ");
                $rStmt->execute([
                    'project_id' => $new_project_id,
                    'skill_id'   => intval($_POST['skill_id'])
                ]);
            }
        } catch (PDOException $e) {
            error_log("Project save error: " . $e->getMessage());
        }
    }

    // Redirect to proposals review page
    header("Location: ../pages/12_Client_Review_Proposals.html");
    exit;
} else {
    header("Location: ../pages/11_Client_Post_Project.html");
    exit;
}
