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
    header("Location: ../frondend/07_Freelancer_Step2_Education.html");
    exit;
}

// Get logged-in freelancer's user ID
$freelancer_id = (int) $_SESSION['user_id'];

// Get form data
$institution   = trim($_POST['institution'] ?? '');
$experience    = trim($_POST['experience_years'] ?? '');
$portfolio_url = trim($_POST['portfolio_url'] ?? '');

// Validate experience as a non-negative integer (years_experience is INT in SQL Server)
if ($experience !== '') {
    $parsedExperience = filter_var($experience, FILTER_VALIDATE_INT);
    if ($parsedExperience === false || $parsedExperience < 0) {
        exit("Please enter a valid whole number for years of experience. <a href='javascript:history.back()'>Go back</a>");
    }
    $experience = $parsedExperience;
} else {
    $experience = null;
}

try {
    // Ensure Step 1 created the FREELANCERS profile row first
    $checkStmt = $conn->prepare("SELECT freelancer_id FROM dbo.FREELANCERS WHERE freelancer_id = ?");
    $checkStmt->execute([$freelancer_id]);
    if (!$checkStmt->fetch()) {
        header("Location: ../frondend/06_Freelancer_Step1_Personal.html");
        exit;
    }

    // Save data to existing FREELANCERS table
    $sql = "UPDATE dbo.FREELANCERS
            SET university = ?,
                years_experience = ?,
                github_url = ?
            WHERE freelancer_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([
        $institution !== '' ? $institution : null,
        $experience,
        $portfolio_url !== '' ? $portfolio_url : null,
        $freelancer_id
    ]);

    // Go to Step 3
    header("Location: ../frondend/08_Freelancer_Step3_Preferences.html");
    exit;
} catch (PDOException $e) {
    error_log($e->getMessage());
    exit("Education details could not be saved. Please try again.");
}
?>