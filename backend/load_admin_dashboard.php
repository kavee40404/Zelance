<?php
// 1. Start session and keep output clean so only JSON is returned
session_start();
ini_set('display_errors', '0');
ob_start();
header('Content-Type: application/json; charset=utf-8');

// 2. Connect to ZelanceDB in SQL Server
require_once __DIR__ . '/db_connect.php';

$sessionRole = strtoupper((string)($_SESSION['role'] ?? ''));
if ($sessionRole === 'FREELANCER' || $sessionRole === 'CLIENT') {
    ob_clean();
    http_response_code(403);
    echo json_encode(['error' => 'Access denied: Only administrators can view the Admin Dashboard.']);
    exit;
}

// 3. Read optional date filters for sp_generate_revenue_report
$startDate = trim((string)($_GET['start_date'] ?? '2020-01-01'));
$endDate   = trim((string)($_GET['end_date'] ?? date('Y-m-d', strtotime('+1 day'))));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate)) {
    $startDate = '2020-01-01';
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
    $endDate = date('Y-m-d', strtotime('+1 day'));
}

try {
    // 4. Read KPI counts from dbo.USERS
    $usersKpi = $conn->query("
        SELECT
            COUNT(*) AS total_users,
            SUM(CASE WHEN role = 'FREELANCER' THEN 1 ELSE 0 END) AS total_freelancers,
            SUM(CASE WHEN role = 'CLIENT' THEN 1 ELSE 0 END) AS total_clients,
            SUM(CASE WHEN role = 'ADMIN' THEN 1 ELSE 0 END) AS total_admins
        FROM dbo.USERS
    ")->fetch();

    // 5. Read KPI counts from dbo.PROJECTS
    $projectsKpi = $conn->query("
        SELECT
            COUNT(*) AS total_projects,
            SUM(CASE WHEN project_status = 'OPEN' THEN 1 ELSE 0 END) AS open_projects,
            SUM(CASE WHEN project_status = 'IN_PROGRESS' THEN 1 ELSE 0 END) AS in_progress_projects,
            SUM(CASE WHEN project_status = 'COMPLETED' THEN 1 ELSE 0 END) AS completed_projects
        FROM dbo.PROJECTS
    ")->fetch();

    // 6. Read payment totals from dbo.PAYMENTS
    $paymentsKpi = $conn->query("
        SELECT
            COUNT(*) AS total_transactions,
            SUM(CASE WHEN payment_status = 'COMPLETED' THEN 1 ELSE 0 END) AS completed_transactions,
            SUM(CASE WHEN payment_status = 'PENDING' THEN 1 ELSE 0 END) AS pending_transactions,
            COALESCE(SUM(CASE WHEN payment_status = 'COMPLETED' THEN amount ELSE 0 END), 0) AS total_volume,
            COALESCE(SUM(CASE WHEN payment_status = 'COMPLETED' THEN platform_fee ELSE 0 END), 0) AS total_fee_yield,
            COALESCE(SUM(CASE WHEN payment_status = 'COMPLETED' THEN (amount + platform_fee) ELSE 0 END), 0) AS total_collected
        FROM dbo.PAYMENTS
    ")->fetch();

    // 7. Read review KPIs from dbo.REVIEWS
    $reviewsKpi = $conn->query("
        SELECT
            COUNT(*) AS total_reviews,
            CAST(COALESCE(AVG(CAST(rating AS DECIMAL(4,2))), 0) AS DECIMAL(4,2)) AS avg_platform_rating
        FROM dbo.REVIEWS
    ")->fetch();

    // 8. Load recent payment transactions joined with assignments and projects
    $recentPayments = $conn->query("
        SELECT TOP 10
            pay.payment_id,
            pay.assignment_id,
            p.project_id,
            p.project_title,
            pay.amount,
            pay.platform_fee,
            (pay.amount + pay.platform_fee) AS total_amount,
            pay.payment_method,
            pay.payment_status,
            CONVERT(VARCHAR(19), pay.payment_date, 120) AS payment_date
        FROM dbo.PAYMENTS pay
        INNER JOIN dbo.ASSIGNMENTS a ON pay.assignment_id = a.assignment_id
        INNER JOIN dbo.PROJECTS p ON a.project_id = p.project_id
        ORDER BY pay.payment_id DESC
    ")->fetchAll();

    // 9. Load recent user accounts from dbo.USERS
    $recentUsers = $conn->query("
                SELECT TOP 50
            user_id,
            full_name,
            email,
            role,
            status,
            CONVERT(VARCHAR(19), created_at, 120) AS created_at
        FROM dbo.USERS
        ORDER BY user_id DESC
    ")->fetchAll();

    // 10. Call stored procedure dbo.sp_generate_revenue_report
    $revStmt = $conn->prepare("
        EXEC dbo.sp_generate_revenue_report
            @start_date = :start_date,
            @end_date   = :end_date
    ");
    $revStmt->execute([
        ':start_date' => $startDate,
        ':end_date'   => $endDate
    ]);
    $revenueReport = $revStmt->fetchAll();

    // 11. Query view dbo.vw_freelancer_project_summary
    $freelancerSummary = $conn->query("
        SELECT
            freelancer_id,
            freelancer_name,
            headline,
            active_projects,
            completed_projects,
            avg_rating,
            total_earned
        FROM dbo.vw_freelancer_project_summary
        ORDER BY total_earned DESC, completed_projects DESC, freelancer_id ASC
    ")->fetchAll();

    ob_clean();
    echo json_encode([
        'admin_name'         => $_SESSION['full_name'] ?? 'Administrator',
        'start_date'         => $startDate,
        'end_date'           => $endDate,
        'kpis'               => [
            'users'    => $usersKpi,
            'projects' => $projectsKpi,
            'payments' => $paymentsKpi,
            'reviews'  => $reviewsKpi
        ],
        'recent_payments'    => $recentPayments,
        'recent_users'       => $recentUsers,
        'revenue_report'     => $revenueReport,
        'freelancer_summary' => $freelancerSummary
    ]);
} catch (Throwable $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

