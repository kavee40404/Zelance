
<?php
session_start();

require_once "db_connect.php";

header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        "success" => false,
        "error" => "Invalid request method."
    ]);
    exit;
}

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        "success" => false,
        "error" => "Please log in first."
    ]);
    exit;
}

if (strtoupper($_SESSION['role'] ?? '') !== 'FREELANCER') {
    http_response_code(403);
    echo json_encode([
        "success" => false,
        "error" => "Only freelancers can submit proposals."
    ]);
    exit;
}

$freelancerId = (int)$_SESSION['user_id'];

$projectId = filter_input(INPUT_POST, 'project_id', FILTER_VALIDATE_INT);
$bidAmount = filter_input(INPUT_POST, 'bid_amount', FILTER_VALIDATE_FLOAT);
$deliveryDays = filter_input(INPUT_POST, 'delivery_days', FILTER_VALIDATE_INT);
$message = trim($_POST['cover_letter'] ?? '');

if (!$projectId || $projectId <= 0) {
    echo json_encode([
        "success" => false,
        "error" => "Please select a valid project."
    ]);
    exit;
}

if ($bidAmount === false || $bidAmount < 10) {
    echo json_encode([
        "success" => false,
        "error" => "Your bid must be at least LKR 10."
    ]);
    exit;
}

if (!$deliveryDays || $deliveryDays < 1 || $deliveryDays > 365) {
    echo json_encode([
        "success" => false,
        "error" => "Delivery time must be between 1 and 365 days."
    ]);
    exit;
}

if ($message === '') {
    echo json_encode([
        "success" => false,
        "error" => "Please enter your proposal message."
    ]);
    exit;
}

try {
    // Confirm that the selected project exists and is still open
    $projectStmt = $conn->prepare("
        SELECT project_id
        FROM dbo.PROJECTS
        WHERE project_id = ?
          AND project_status = 'OPEN'
    ");

    $projectStmt->execute([$projectId]);

    if (!$projectStmt->fetch()) {
        echo json_encode([
            "success" => false,
            "error" => "This project is no longer open."
        ]);
        exit;
    }

    // Prevent duplicate proposals
    $duplicateStmt = $conn->prepare("
        SELECT proposal_id
        FROM dbo.PROPOSALS
        WHERE project_id = ?
          AND freelancer_id = ?
    ");

    $duplicateStmt->execute([
        $projectId,
        $freelancerId
    ]);

    if ($duplicateStmt->fetch()) {
        echo json_encode([
            "success" => false,
            "error" => "You have already submitted a proposal for this project."
        ]);
        exit;
    }

    // Save proposal using the logged-in freelancer ID
    $insertStmt = $conn->prepare("
        INSERT INTO dbo.PROPOSALS
        (
            project_id,
            freelancer_id,
            bid_amount,
            delivery_days,
            message,
            proposal_status
        )
        VALUES (?, ?, ?, ?, ?, 'PENDING')
    ");

    $insertStmt->execute([
        $projectId,
        $freelancerId,
        $bidAmount,
        $deliveryDays,
        $message
    ]);

    echo json_encode([
        "success" => true,
        "message" => "Proposal submitted successfully."
    ]);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "error" => "Database error while submitting proposal."
    ]);
}
?>
