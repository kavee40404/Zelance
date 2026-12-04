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
    header("Location: ../frondend/08_Freelancer_Step3_Preferences.html");
    exit;
}

$freelancer_id = (int) $_SESSION['user_id'];

// Get form values
$engagement_type = trim($_POST['engagement_type'] ?? '');
$availability    = trim($_POST['availability'] ?? '');
$hourly_rate     = $_POST['hourly_rate'] ?? '';
$minimum_budget  = $_POST['minimum_budget'] ?? '';

// Validate hourly rate (LKR)
if (!is_numeric($hourly_rate) || $hourly_rate < 10 || $hourly_rate > 500000) {
    exit("Please enter a valid hourly rate (LKR 10 to 500,000). <a href='javascript:history.back()'>Go back</a>");
}

// Validate minimum budget (LKR)
if (
    $minimum_budget !== '' &&
    (
        !is_numeric($minimum_budget) ||
        $minimum_budget < 50 ||
        $minimum_budget > 10000000
    )
) {
    exit("Please enter a valid minimum project budget (LKR 50 to 10,000,000). <a href='javascript:history.back()'>Go back</a>");
}

try {
// Ensure Step 1 created the FREELANCERS profile row first
    $checkStmt = $conn->prepare("SELECT freelancer_id FROM dbo.FREELANCERS WHERE freelancer_id = ?");
    $checkStmt->execute([$freelancer_id]);
    if (!$checkStmt->fetch()) {
        header("Location: ../frondend/06_Freelancer_Step1_Personal.html");
        exit;
    }


    

    // Update freelancer preferences
    $sql = "UPDATE dbo.FREELANCERS
            SET engagement_type = ?,
                availability = ?,
                hourly_rate = ?,
                minimum_budget = ?
            WHERE freelancer_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        $engagement_type,
        $availability,
        $hourly_rate,
        $minimum_budget !== '' ? $minimum_budget : null,
        $freelancer_id
    ]);

    // Continue to Skills & Services
    header("Location: ../frondend/09_Skills_And_Services.html");
    exit;
} catch (PDOException $e) {
    error_log($e->getMessage());
    exit("Preferences could not be saved. Please try again.");
}
?>