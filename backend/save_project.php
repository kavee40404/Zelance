<?php
session_start();
require_once __DIR__ . '/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../frondend/11_Client_Post_Project.html");
    exit;
}

$client_id      = intval($_SESSION['user_id'] ?? 1);
$project_title  = trim($_POST['project_title'] ?? '');
$ai_area        = trim($_POST['ai_area'] ?? '');
$budget         = floatval($_POST['budget'] ?? 0);
$description    = trim($_POST['description'] ?? '');
$deadline_date  = trim($_POST['deadline_date'] ?? '');
$skill_id       = intval($_POST['skill_id'] ?? 0);

if ($project_title === '' || $ai_area === '' || $budget < 50 || $description === '' || $deadline_date === '' || $skill_id <= 0) {
    die("Please fill out all required project fields with a valid budget (at least $50). <a href='javascript:history.back()'>Go back</a>");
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
        ':project_title'  => $project_title,
        ':description'    => $description,
        ':ai_area'        => $ai_area,
        ':budget'         => $budget,
        ':deadline_date'  => $deadline_date,
        ':skill_id'       => $skill_id,
        ':requirement_note' => 'Primary skill selected on project post'
    ]);

    header("Location: ../frondend/12_Client_Review_Proposals.html");
    exit;
} catch (PDOException $e) {
    die("Database error saving project: " . htmlspecialchars($e->getMessage()));
}