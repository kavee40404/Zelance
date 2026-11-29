<?php
/**
 * Zelance Platform - Save Project Handler
 * Part: Part C (Client Projects)
 */

session_start();
require_once __DIR__ . '/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $project_title    = trim($_POST['project_title'] ?? '');
    $description      = trim($_POST['description'] ?? '');
    $ai_area          = trim($_POST['ai_area'] ?? 'ML');
    $budget           = floatval($_POST['budget'] ?? 100.00);
    $deadline_date    = $_POST['deadline_date'] ?? date('Y-m-d', strtotime('+30 days'));
    $skill_id         = intval($_POST['skill_id'] ?? 1);
    $requirement_note = trim($_POST['requirement_note'] ?? 'Primary required competency');
    $client_id        = intval($_SESSION['client_id'] ?? ($_SESSION['user_id'] ?? 1));

    if ($project_title === '' || $description === '') {
        die("Please fill in project title and description. <a href='javascript:history.back()'>Go back</a>");
    }

    try {
        $stmt = $conn->prepare("
            EXEC dbo.sp_register_project
                @client_id = :client_id,
                @project_title = :project_title,
                @description = :description,
                @ai_area = :ai_area,
                @budget = :budget,
                @deadline_date = :deadline_date,
                @skill_id = :skill_id,
                @requirement_note = :requirement_note
        ");
        $stmt->execute([
            ':client_id'        => $client_id,
            ':project_title'    => $project_title,
            ':description'      => $description,
            ':ai_area'          => $ai_area,
            ':budget'           => $budget,
            ':deadline_date'    => $deadline_date,
            ':skill_id'         => $skill_id,
            ':requirement_note' => $requirement_note
        ]);
    } catch (PDOException $e) {
        error_log("Project save error: " . $e->getMessage());
        die("Database error saving project: " . htmlspecialchars($e->getMessage()));
    }

    header("Location: ../frondend/12_Client_Review_Proposals.html");
    exit;
}

header("Location: ../frondend/11_Client_Post_Project.html");
exit;