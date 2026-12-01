<?php

session_start();
ini_set('display_errors', '0');
ob_start();
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/db_connect.php';

$sessionRole   = strtoupper((string)($_SESSION['role'] ?? ''));
$sessionUserId = intval($_SESSION['user_id'] ?? 0);
$paymentId     = intval($_GET['payment_id'] ?? 0);
$assignmentId  = intval($_GET['assignment_id'] ?? 0);
$projectId     = intval($_GET['project_id'] ?? 0);

try {
    
    if ($paymentId > 0) {
        $stmt = $conn->prepare("
            SELECT
                pay.payment_id,
                pay.assignment_id,
                pay.amount,
                pay.platform_fee,
                (pay.amount + pay.platform_fee) AS total_amount,
                pay.payment_method,
                pay.payment_status,
                pay.payment_date,
                a.project_id,
                a.contract_status,
                p.project_title,
                p.ai_area,
                fu.full_name AS freelancer_name,
                cu.full_name AS client_name,
                c.company_name
            FROM dbo.PAYMENTS pay
            INNER JOIN dbo.ASSIGNMENTS a ON pay.assignment_id = a.assignment_id
            INNER JOIN dbo.PROJECTS p ON a.project_id = p.project_id
            LEFT JOIN dbo.USERS fu ON a.freelancer_id = fu.user_id
            LEFT JOIN dbo.USERS cu ON p.client_id = cu.user_id
            LEFT JOIN dbo.CLIENTS c ON p.client_id = c.client_id
            WHERE pay.payment_id = :payment_id
        ");
        $stmt->execute([':payment_id' => $paymentId]);
        $receipt = $stmt->fetch();

        ob_clean();
        echo json_encode([
            'session_role'    => $sessionRole,
            'session_user_id' => $sessionUserId,
            'receipt'         => $receipt ?: null
        ]);
        exit;
    }

    
    $clientFilter = ($sessionRole === 'CLIENT' && $sessionUserId > 0)
        ? $sessionUserId
        : intval($_GET['client_id'] ?? 0);

    $sql = "
        SELECT
            a.assignment_id,
            a.project_id,
            a.freelancer_id,
            a.agreed_amount,
            a.contract_status,
            p.client_id,
            p.project_title,
            p.ai_area,
            p.project_status,
            fu.full_name AS freelancer_name,
            cu.full_name AS client_name,
            c.company_name,
            dbo.fn_calculate_platform_fee(a.agreed_amount) AS calculated_fee,
            dbo.fn_calculate_freelancer_avg_rating(a.freelancer_id) AS avg_rating,
            (
                SELECT COUNT(*)
                FROM dbo.PAYMENTS pay
                WHERE pay.assignment_id = a.assignment_id
                  AND pay.payment_status = 'COMPLETED'
            ) AS completed_payments
        FROM dbo.ASSIGNMENTS a
        INNER JOIN dbo.PROJECTS p ON a.project_id = p.project_id
        LEFT JOIN dbo.USERS fu ON a.freelancer_id = fu.user_id
        LEFT JOIN dbo.USERS cu ON p.client_id = cu.user_id
        LEFT JOIN dbo.CLIENTS c ON p.client_id = c.client_id
    ";

    $params = [];
    if ($clientFilter > 0) {
        $sql .= " WHERE p.client_id = :client_id";
        $params[':client_id'] = $clientFilter;
    }

    $sql .= " ORDER BY completed_payments ASC, a.assignment_id DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $assignments = $stmt->fetchAll();

    
    $selected = null;
    foreach ($assignments as $row) {
        if ($assignmentId > 0 && intval($row['assignment_id']) === $assignmentId) {
            $selected = $row;
            break;
        }
        if ($projectId > 0 && intval($row['project_id']) === $projectId) {
            $selected = $row;
            break;
        }
    }
    if ($selected === null && !empty($assignments)) {
        $selected = $assignments[0];
    }

    
    $clientName  = $_SESSION['full_name'] ?? '';
    $companyName = '';
    if ($selected !== null) {
        $clientName  = $selected['client_name'] ?: $clientName;
        $companyName = $selected['company_name'] ?: '';
    }

    ob_clean();
    echo json_encode([
        'session_role'        => $sessionRole,
        'session_user_id'     => $sessionUserId,
        'client_name'         => $clientName,
        'company_name'        => $companyName,
        'selected_assignment' => $selected,
        'assignments'         => $assignments
    ]);
} catch (Throwable $e) {
    ob_clean();
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

