
<?php
session_start();

require_once __DIR__ . '/db_connect.php';

// Check freelancer login
if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] !== 'FREELANCER'
) {
    header("Location: ../frondend/01_Login.html");
    exit;
}

// Get logged-in freelancer's user ID
$freelancer_id = $_SESSION['user_id'];

// Get form data
$institution = trim($_POST['institution'] ?? '');
$experience = trim($_POST['experience_years'] ?? '');
$portfolio_url = trim($_POST['portfolio_url'] ?? '');

// Validate experience
if ($experience !== '' && (!is_numeric($experience) || $experience < 0)) {
    exit("Please enter a valid experience value.");
}

// Convert blank experience to NULL
$experience = ($experience === '') ? null : $experience;

// Save data to existing FREELANCERS table
$sql = "UPDATE FREELANCERS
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
?>
