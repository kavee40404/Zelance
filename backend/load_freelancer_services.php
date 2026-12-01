
<?php
session_start();

require_once "db_connect.php";

header("Content-Type: application/json; charset=UTF-8");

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
        "error" => "Freelancer access only."
    ]);
    exit;
}

$freelancerId = (int)$_SESSION['user_id'];

try {
    // Get all available AI services
    $servicesStmt = $conn->query("
        SELECT
            service_id,
            service_title,
            ai_area,
            description,
            base_price
        FROM dbo.AI_SERVICES
        ORDER BY service_title
    ");

    $services = $servicesStmt->fetchAll(PDO::FETCH_ASSOC);

    // Get services already selected by this freelancer
    $selectedStmt = $conn->prepare("
        SELECT service_id, my_price
        FROM dbo.FREELANCER_SERVICES
        WHERE freelancer_id = ?
    ");

    $selectedStmt->execute([$freelancerId]);
    $selectedServices = $selectedStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "services" => $services,
        "selected_services" => $selectedServices
    ]);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "error" => "Unable to load services."
    ]);
}
?>
