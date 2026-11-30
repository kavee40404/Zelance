
<?php
session_start();

require_once __DIR__ . '/db_connect.php';

// Check freelancer login
if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] !== 'FREELANCER'
) {
    exit("Please log in as a freelancer.");
}

$freelancer_id = (int) $_SESSION['user_id'];

// Get selected skills
$skills = $_POST['skills'] ?? [];

if (!is_array($skills)) {
    exit("Invalid skills selection.");
}

// Check if at least one skill was selected
if (empty($skills)) {
    exit("Please select at least one skill.");
}

// Validate skill IDs
$skills = array_unique(array_map('intval', $skills));

foreach ($skills as $skill_id) {
    if ($skill_id < 1 || $skill_id > 10) {
        exit("Invalid skill selected.");
    }
}

try {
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
        $insert_stmt->execute([
            $freelancer_id,
            $skill_id
        ]);
    }

    $conn->commit();

    // Open freelancer dashboard
    header("Location: ../frondend/13_Freelancer_Dashboard.html");
    exit;

} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    exit("Unable to save skills. Please check your selection and try again.");
}
?>
