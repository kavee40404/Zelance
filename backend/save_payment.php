<?php

session_start();
require_once __DIR__ . '/db_connect.php';


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../frondend/16_payment.html");
    exit;
}


$sessionRole   = strtoupper((string)($_SESSION['role'] ?? ''));
$sessionUserId = intval($_SESSION['user_id'] ?? 0);

if ($sessionRole === 'FREELANCER') {
    die("Access denied: Freelancers cannot authorize client payments. <a href='../frondend/13_Freelancer_Dashboard.html'>Go back</a>");
}


$assignment_id  = intval($_POST['assignment_id'] ?? 0);
$project_id     = intval($_POST['project_id'] ?? 0);
$posted_amount  = floatval($_POST['amount'] ?? 0);
$payment_method = strtoupper(trim((string)($_POST['payment_method'] ?? 'BANK_TRANSFER')));

if ($payment_method === '') {
    $payment_method = 'BANK_TRANSFER';
}
if (strlen($payment_method) > 30) {
    $payment_method = substr($payment_method, 0, 30);
}

if ($assignment_id <= 0 && $project_id <= 0) {
    die("Please select a valid contract assignment to pay. <a href='../frondend/16_payment.html'>Go back</a>");
}

try {
   
    $lookupSql = "
        SELECT TOP 1
            a.assignment_id,
            a.project_id,
            a.freelancer_id,
            a.agreed_amount,
            p.client_id
        FROM dbo.ASSIGNMENTS a
        INNER JOIN dbo.PROJECTS p ON a.project_id = p.project_id
        WHERE " . ($assignment_id > 0 ? "a.assignment_id = :id" : "a.project_id = :id");

    $lookupStmt = $conn->prepare($lookupSql);
    $lookupStmt->execute([':id' => ($assignment_id > 0 ? $assignment_id : $project_id)]);
    $assignment = $lookupStmt->fetch();

    if (!$assignment) {
        die("Contract assignment not found. Accept a proposal first before making a payment. <a href='../frondend/16_payment.html'>Go back</a>");
    }

    
    if ($sessionRole === 'CLIENT' && $sessionUserId > 0 && intval($assignment['client_id']) !== $sessionUserId) {
        die("Access denied: This contract does not belong to your client account. <a href='../frondend/16_payment.html'>Go back</a>");
    }

    $targetAssignmentId = intval($assignment['assignment_id']);

    $dupPayStmt = $conn->prepare("
        SELECT TOP 1 payment_id
        FROM dbo.PAYMENTS
        WHERE assignment_id = :assignment_id
          AND UPPER(LTRIM(RTRIM(payment_status))) = 'COMPLETED'
        ORDER BY payment_id DESC
    ");
    $dupPayStmt->execute([':assignment_id' => $targetAssignmentId]);
    $existingPay = $dupPayStmt->fetch();

    if ($existingPay && intval($existingPay['payment_id'] ?? 0) > 0) {
        header("Location: ../frondend/17_Payment_Done.html?payment_id=" . intval($existingPay['payment_id']));
        exit;
    }

    $amount = $posted_amount > 0 ? $posted_amount : floatval($assignment['agreed_amount']);

    if ($amount <= 0) {
        die("Payment amount must be greater than zero. <a href='../frondend/16_payment.html'>Go back</a>");
    }

    
    $feeStmt = $conn->prepare("SELECT dbo.fn_calculate_platform_fee(:amount) AS platform_fee");
    $feeStmt->execute([':amount' => $amount]);
    $feeRow = $feeStmt->fetch();
    $platform_fee = floatval($feeRow['platform_fee'] ?? ($amount * 0.05));

    
    $conn->beginTransaction();

    $insStmt = $conn->prepare("
        INSERT INTO dbo.PAYMENTS (assignment_id, amount, platform_fee, payment_method, payment_status)
        OUTPUT INSERTED.payment_id
        VALUES (:assignment_id, :amount, :platform_fee, :payment_method, 'PENDING')
    ");
    $insStmt->execute([
        ':assignment_id'  => $targetAssignmentId,
        ':amount'         => $amount,
        ':platform_fee'   => $platform_fee,
        ':payment_method' => $payment_method
    ]);
    $inserted = $insStmt->fetch();
    $payment_id = intval($inserted['payment_id'] ?? 0);

    if ($payment_id <= 0) {
        throw new Exception("Failed to retrieve the created payment ID.");
    }

    $updStmt = $conn->prepare("
        UPDATE dbo.PAYMENTS
        SET payment_status = 'COMPLETED'
        WHERE payment_id = :payment_id
    ");
    $updStmt->execute([':payment_id' => $payment_id]);

    $conn->commit();

    
    header("Location: ../frondend/17_Payment_Done.html?payment_id=" . $payment_id);
    exit;
} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    die("Database error processing payment: " . htmlspecialchars($e->getMessage()) . " <a href='../frondend/16_payment.html'>Go back</a>");
}

