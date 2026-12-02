<?php
session_start();

// Check whether a freelancer is logged in
if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] !== 'FREELANCER'
) {
        header("Location: ../frondend/02_Login_Role.html");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../frondend/06_Freelancer_Step1_Personal.html");
    exit;
}

// Connect to database
require_once __DIR__ . '/db_connect.php';

// Get logged-in user's ID
$user_id = $_SESSION['user_id'];

// Get form data
$full_name = trim($_POST['full_name'] ?? '');
$tagline   = trim($_POST['tagline'] ?? '');
$bio       = trim($_POST['bio'] ?? '');
$location  = trim($_POST['location'] ?? '');

if ($full_name === '' || $tagline === '' || $location === '') {
    die("Full name, professional headline, and location are required. <a href='javascript:history.back()'>Go back</a>");
}

try {
    $conn->beginTransaction();

    // Update user's full name
    $sql = "UPDATE USERS
            SET full_name = ?
            WHERE user_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$full_name, $user_id]);

    // Check if freelancer profile already exists
    $sql = "SELECT freelancer_id
            FROM FREELANCERS
            WHERE freelancer_id = ?";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$user_id]);

    $profile = $stmt->fetch();

    if ($profile) {

        // Update existing freelancer profile
        $sql = "UPDATE FREELANCERS
                SET headline = ?,
                    bio_summary = ?,
                    location = ?
                WHERE freelancer_id = ?";

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $tagline,
            $bio,
            $location,
            $user_id
        ]);

    } else {

        // Create new freelancer profile
        $sql = "INSERT INTO FREELANCERS
                (freelancer_id, headline, bio_summary, location)
                VALUES (?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            $user_id,
            $tagline,
            $bio,
            $location
        ]);
    }

    // Save changes
    $conn->commit();

    // Update session name
    $_SESSION['full_name'] = $full_name;

    // Go to Step 2
    header("Location: ../frondend/07_Freelancer_Step2_Education.html");
    exit;

} catch (PDOException $e) {

    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log($e->getMessage());

    die("Profile could not be saved. Please try again.");
}
?>