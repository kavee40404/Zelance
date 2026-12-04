<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

// Check whether a freelancer is logged in
if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] !== 'FREELANCER'
) {
    http_response_code(401);
    echo json_encode([
        'status'   => 'error',
        'message'  => 'Unauthorized. Please log in as a freelancer.',
        'redirect' => '../frondend/02_Login_Role.html'
    ]);
    exit;
}

// Connect to database
require_once __DIR__ . '/db_connect.php';

// Get logged-in user's ID
$user_id = (int) $_SESSION['user_id'];

try {
    // 1. Get freelancer's full name and total_earned
    $sql = "SELECT u.full_name, ISNULL(f.total_earned, 0.00) AS total_earned
            FROM USERS u
            LEFT JOIN FREELANCERS f ON u.user_id = f.freelancer_id
            WHERE u.user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$user_id]);
    $freelancer = $stmt->fetch();

    $full_name  = $freelancer['full_name'] ?? ($_SESSION['full_name'] ?? 'Freelancer');
    $first_name = explode(' ', trim($full_name))[0];

    // 2. Count pending and total proposals submitted by this freelancer
    $sql = "SELECT
                COUNT(CASE WHEN proposal_status = 'PENDING' THEN 1 END) AS pending_proposals,
                COUNT(*) AS total_proposals
            FROM PROPOSALS
            WHERE freelancer_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$user_id]);
    $proposal_stats = $stmt->fetch();

    // 3. Count active and completed contracts
    $sql = "SELECT
                COUNT(CASE WHEN contract_status = 'ACTIVE' THEN 1 END) AS active_contracts,
                COUNT(CASE WHEN contract_status = 'COMPLETED' THEN 1 END) AS completed_contracts
            FROM ASSIGNMENTS
            WHERE freelancer_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$user_id]);
    $assignment_stats = $stmt->fetch();

    // 4. Get average rating from Part B scalar function and total review count
    $sql = "SELECT
                ISNULL(dbo.fn_calculate_freelancer_avg_rating(?), 0.0) AS avg_rating,
                (SELECT COUNT(*) FROM REVIEWS WHERE reviewee_id = ?) AS review_count";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$user_id, $user_id]);
    $rating_stats = $stmt->fetch();

    // 5. Sum paid payments for this freelancer (falls back to FREELANCERS.total_earned if needed)
    $sql = "SELECT ISNULL(SUM(CASE WHEN pay.payment_status IN ('paid' , 'COMPLETED') THEN pay.amount ELSE 0 END), 0.00) AS paid_sum
            FROM ASSIGNMENTS a
            LEFT JOIN PAYMENTS pay ON a.assignment_id = pay.assignment_id
            WHERE a.freelancer_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$user_id]);
    $payment_stats = $stmt->fetch();

    $paid_sum       = (float) ($payment_stats['paid_sum'] ?? 0.00);
    $total_earnings = $paid_sum > 0 ? $paid_sum : (float) ($freelancer['total_earned'] ?? 0.00);

    // 6. Get top 5 OPEN projects ordered by matching skills for this freelancer
    $sql = "SELECT TOP 5
                p.project_id,
                p.project_title,
                p.budget,
                p.ai_area,
                c.company_name,
                (SELECT COUNT(*) FROM PROPOSALS pr WHERE pr.project_id = p.project_id) AS proposal_count,
                (SELECT COUNT(*)
                 FROM PROJECT_REQUIREMENTS req
                 INNER JOIN FREELANCER_SKILLS fs ON req.skill_id = fs.skill_id
                 WHERE req.project_id = p.project_id
                   AND fs.freelancer_id = ?) AS matched_skills
            FROM PROJECTS p
            INNER JOIN CLIENTS c ON p.client_id = c.client_id
            WHERE p.project_status = 'OPEN'
            ORDER BY matched_skills DESC, p.posted_date DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute([$user_id]);
    $raw_projects = $stmt->fetchAll();

    // 7. Fetch currently saved skill IDs so 09_Skills_And_Services.html can pre-check them
    $skillStmt = $conn->prepare("SELECT skill_id FROM FREELANCER_SKILLS WHERE freelancer_id = ?");
    $skillStmt->execute([$user_id]);
    $selected_skills = array_map('intval', $skillStmt->fetchAll(PDO::FETCH_COLUMN));

    $recommended_projects = [];
    foreach ($raw_projects as $row) {
        $recommended_projects[] = [
            'project_id'     => (int) $row['project_id'],
            'project_title'  => $row['project_title'],
            'budget'         => round((float) $row['budget'], 2),
            'ai_area'        => $row['ai_area'],
            'company_name'   => $row['company_name'],
            'proposal_count' => (int) $row['proposal_count'],
            'matched_skills' => (int) $row['matched_skills']
        ];
    }

    echo json_encode([
        'status' => 'success',
        'freelancer' => [
            'user_id'    => $user_id,
            'full_name'  => $full_name,
            'first_name' => $first_name
        ],
        'kpis' => [
            'pending_proposals'   => (int) ($proposal_stats['pending_proposals'] ?? 0),
            'total_proposals'     => (int) ($proposal_stats['total_proposals'] ?? 0),
            'active_contracts'    => (int) ($assignment_stats['active_contracts'] ?? 0),
            'completed_contracts' => (int) ($assignment_stats['completed_contracts'] ?? 0),
            'avg_rating'          => round((float) ($rating_stats['avg_rating'] ?? 0.0), 1),
            'review_count'        => (int) ($rating_stats['review_count'] ?? 0),
            'total_earnings'      => round($total_earnings, 2)
        ],
        'selected_skills'      => $selected_skills,
        'recommended_projects' => $recommended_projects
    ]);

} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode([
        'status'  => 'error',
        'message' => 'Could not load dashboard data.'
    ]);
}
?>