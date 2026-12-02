<?php
session_start();

require_once __DIR__ . '/db_connect.php';

// Check freelancer login
if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] !== 'FREELANCER'
) {
    header("Location: ../frondend/02_Login_Role.html");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../frondend/09_Skills_And_Services.html");
    exit;
}

$freelancer_id = (int) $_SESSION['user_id'];

// Get selected skills
$skills = $_POST['skills'] ?? [];

if (!is_array($skills)) {
    exit("Invalid skills selection. <a href='javascript:history.back()'>Go back</a>");
}

// Check if at least one skill was selected
if (empty($skills)) {
    exit("Please select at least one skill. <a href='javascript:history.back()'>Go back</a>");
}

// Validate skill IDs as positive integers
$skills = array_values(array_unique(array_map('intval', $skills)));
foreach ($skills as $skill_id) {
    if ($skill_id < 1) {
        exit("Invalid skill selected. <a href='javascript:history.back()'>Go back</a>");
    }
}

try {
    // Ensure Step 1 created the FREELANCERS profile row first (avoids FK error)
    $checkStmt = $conn->prepare("SELECT freelancer_id FROM dbo.FREELANCERS WHERE freelancer_id = ?");
    $checkStmt->execute([$freelancer_id]);
    if (!$checkStmt->fetch()) {
        header("Location: ../frondend/06_Freelancer_Step1_Personal.html");
        exit;
    }

    // Verify selected IDs exist in AI_SKILLS
    $validSkillIds = $conn->query("SELECT skill_id FROM dbo.AI_SKILLS")->fetchAll(PDO::FETCH_COLUMN);
    $validSkillMap = array_flip(array_map('intval', $validSkillIds));
    foreach ($skills as $skill_id) {
        if (!isset($validSkillMap[$skill_id])) {
            exit("Invalid skill selected. <a href='javascript:history.back()'>Go back</a>");
        }
    }

    $conn->beginTransaction();

    // Remove the freelancer's previous skill selections
    $delete_sql = "DELETE FROM dbo.FREELANCER_SKILLS
                   WHERE freelancer_id = ?";
    $delete_stmt = $conn->prepare($delete_sql);
    $delete_stmt->execute([$freelancer_id]);

    // Insert the newly selected skills
    $insert_sql = "INSERT INTO dbo.FREELANCER_SKILLS
                   (freelancer_id, skill_id)
                   VALUES (?, ?)";
    $insert_stmt = $conn->prepare($insert_sql);

    foreach ($skills as $skill_id) {
        $insert_stmt->execute([$freelancer_id, $skill_id]);
    }

    $conn->commit();

    // Open freelancer dashboard
    header("Location: ../frondend/13_Freelancer_Dashboard.html");
    exit;
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log($e->getMessage());
    exit("Unable to save skills. Please check your selection and try again.");
}
?>