
<?php
session_start();

require_once "db_connect.php";

header("Content-Type: application/json");

// Check login
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Please log in first."
    ]);

    exit;
}

$userId = $_SESSION['user_id'];

try {

    $sql = "
        SELECT
            U.full_name,
            F.avg_rating,
            F.total_earned,

            (
                SELECT COUNT(*)
                FROM dbo.PROPOSALS P
                WHERE P.freelancer_id = F.freelancer_id
                  AND P.proposal_status = 'PENDING'
            ) AS pending_proposals,

            (
                SELECT COUNT(*)
                FROM dbo.ASSIGNMENTS A
                WHERE A.freelancer_id = F.freelancer_id
                  AND A.contract_status = 'ACTIVE'
            ) AS active_contracts

        FROM dbo.USERS U

        INNER JOIN dbo.FREELANCERS F
            ON U.user_id = F.freelancer_id

        WHERE U.user_id = ?
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$userId]);

    $freelancer = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$freelancer) {
        http_response_code(404);

        echo json_encode([
            "success" => false,
            "message" => "Freelancer profile not found."
        ]);

        exit;
    }

    echo json_encode([
        "success" => true,
        "full_name" => $freelancer['full_name'],
        "avg_rating" => $freelancer['avg_rating'],
        "total_earned" => $freelancer['total_earned'],
        "pending_proposals" => (int)$freelancer['pending_proposals'],
        "active_contracts" => (int)$freelancer['active_contracts']
    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Database error."
    ]);
}
?>
