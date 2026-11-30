<?php
// 1. Start session so we can check if a client is logged in
session_start();

// 2. Connect to ZelanceDB in SQL Server
require_once __DIR__ . '/db_connect.php';

// 3. Only allow POST submissions from the Post Project form (Page 11)
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../frondend/11_Client_Post_Project.html");
    exit;
}

// 4. Read active client_id from a logged-in client session, POST/GET fallback, or 1 for local testing
$sessionRole   = strtoupper((string)($_SESSION['role'] ?? ''));
$sessionUserId = intval($_SESSION['user_id'] ?? 0);
$client_id     = ($sessionRole === 'CLIENT' && $sessionUserId > 0)
    ? $sessionUserId
    : intval($_POST['client_id'] ?? ($_GET['client_id'] ?? 1));

// 5. Read and trim form values sent from Page 11
$project_title = trim($_POST['project_title'] ?? '');
$ai_area       = trim($_POST['ai_area'] ?? '');
$budget        = floatval($_POST['budget'] ?? 0);
$description   = trim($_POST['description'] ?? '');
$deadline_date = trim($_POST['deadline_date'] ?? '');
$skill_id      = intval($_POST['skill_id'] ?? 0);

// 6. Check that all required fields are filled and budget meets the database minimum
if ($project_title === '' || $ai_area === '' || $budget < 50 || $description === '' || $deadline_date === '' || $skill_id <= 0) {
    die("Please fill out all required project fields with a valid budget (at least 50 LKR). <a href='javascript:history.back()'>Go back</a>");
}

try {
    // 7. Save the project and requirement using stored procedure sp_register_project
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

    // 8. Redirect to My Posted Projects (Page 12) after saving
    header("Location: ../frondend/12_Client_Review_Proposals.html");
    exit;
} catch (PDOException $e) {
    // 9. Show a clear message if SQL Server returns an error
    die("Database error saving project: " . htmlspecialchars($e->getMessage()));
}