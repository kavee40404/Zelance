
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
    // Get logged-in freelancer identity
    $identityStmt = $conn->prepare("
        SELECT
            U.full_name,
            F.freelancer_id
        FROM dbo.USERS U
        INNER JOIN dbo.FREELANCERS F
            ON F.freelancer_id = U.user_id
        WHERE U.user_id = ?
    ");

    $identityStmt->execute([$freelancerId]);
    $identity = $identityStmt->fetch(PDO::FETCH_ASSOC);

    if (!$identity) {
        http_response_code(404);
        echo json_encode([
            "success" => false,
            "error" => "Freelancer profile not found."
        ]);
        exit;
    }

    // Load open projects posted by clients
    $projectsStmt = $conn->prepare("
        SELECT
            P.project_id,
            P.project_title,
            P.description,
            P.budget,
            P.project_status,
            P.client_id,
            C.company_name,
            U.full_name AS client_name,

            (
                SELECT COUNT(*)
                FROM dbo.PROPOSALS PR
                WHERE PR.project_id = P.project_id
            ) AS proposal_count

        FROM dbo.PROJECTS P

        INNER JOIN dbo.CLIENTS C
            ON C.client_id = P.client_id

        INNER JOIN dbo.USERS U
            ON U.user_id = C.client_id

        WHERE P.project_status = 'OPEN'

        ORDER BY P.posted_date DESC
    ");

    $projectsStmt->execute();
    $projects = $projectsStmt->fetchAll(PDO::FETCH_ASSOC);

    // Load this freelancer's pending proposals
    $sentStmt = $conn->prepare("
        SELECT
            PR.project_id,
            P.project_title,
            PR.bid_amount,
            PR.delivery_days,
            PR.proposal_status

        FROM dbo.PROPOSALS PR

        INNER JOIN dbo.PROJECTS P
            ON P.project_id = PR.project_id

        WHERE PR.freelancer_id = ?
          AND PR.proposal_status = 'PENDING'
    ");

    $sentStmt->execute([$freelancerId]);
    $sentProposals = $sentStmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "session_role" => "FREELANCER",
        "session_user_id" => $freelancerId,
        "freelancer_id" => (int)$identity['freelancer_id'],
        "freelancer_name" => $identity['full_name'],
        "all_projects" => $projects,
        "sent_proposals" => $sentProposals
    ]);

} catch (PDOException $e) {
    http_response_code(500);

    echo json_encode([
        "success" => false,
        "error" => "Database error while loading projects."
    ]);
}
?>
