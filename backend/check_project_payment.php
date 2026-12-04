<?php

// //1 Return JSON indicating whether a COMPLETED payment exists for the requested project_id
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db_connect.php';

// //2 Read and validate project_id from query string
$projectId = intval($_GET['project_id'] ?? 0);
if ($projectId <= 0) {
    echo json_encode([
        'completed'  => false,
        'payment_id' => 0
    ]);
    exit;
}

try {
    // //3 Query dbo.PAYMENTS joined with dbo.ASSIGNMENTS using existing $conn PDO handle
    $sql = "
        SELECT TOP 1
            pay.payment_id,
            pay.payment_status
        FROM dbo.PAYMENTS pay
        INNER JOIN dbo.ASSIGNMENTS a ON pay.assignment_id = a.assignment_id
        WHERE a.project_id = :project_id
          AND UPPER(LTRIM(RTRIM(pay.payment_status))) = 'COMPLETED'
        ORDER BY pay.payment_id DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([':project_id' => $projectId]);
    $row = $stmt->fetch();

    // //4 Return completed=true and the latest payment_id so UI buttons link directly to Page 17
    if ($row) {
        echo json_encode([
            'completed'  => true,
            'payment_id' => intval($row['payment_id'] ?? 0)
        ]);
    } else {
        echo json_encode([
            'completed'  => false,
            'payment_id' => 0
        ]);
    }
} catch (Throwable $e) {
    // //5 Return safe fallback JSON on any query error
    echo json_encode([
        'completed'  => false,
        'payment_id' => 0,
        'error'      => $e->getMessage()
    ]);
}