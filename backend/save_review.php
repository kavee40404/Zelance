<?php

session_start();
require_once __DIR__ . '/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../frondend/19_Leave_Review.html");
    exit;
}

$sessionRole   = strtoupper((string)($_SESSION['role'] ?? ''));
$sessionUserId = intval($_SESSION['user_id'] ?? 0);

if ($sessionRole === 'FREELANCER') {
    die("Access denied: Only clients can submit project reviews. <a href='../frondend/13_Freelancer_Dashboard.html'>Go back</a>");
}

$assignment_id = intval($_POST['assignment_id'] ?? 0);
$project_id    = intval($_POST['project_id'] ?? 0);
$rating        = intval($_POST['rating'] ?? 0);
$comment       = trim((string)($_POST['comment'] ?? ($_POST['review_text'] ?? '')));

if ($assignment_id <= 0 && $project_id <= 0) {
    die("Please select a valid project contract to review. <a href='../frondend/19_Leave_Review.html'>Go back</a>");
}

if ($rating < 1 || $rating > 5) {
    die("Please choose a rating between 1 and 5 stars. <a href='javascript:history.back()'>Go back</a>");
}

if ($comment === '') {
    die("Please write your feedback before submitting. <a href='javascript:history.back()'>Go back</a>");
}

if (strlen($comment) > 500) {
    $comment = substr($comment, 0, 500);
}

try {
    
    $lookupSql = "
        SELECT TOP 1
            a.assignment_id,
            a.project_id,
            a.freelancer_id,
            p.client_id
        FROM dbo.ASSIGNMENTS a
        INNER JOIN dbo.PROJECTS p ON a.project_id = p.project_id
        WHERE " . ($assignment_id > 0 ? "a.assignment_id = :id" : "a.project_id = :id");

    $lookupStmt = $conn->prepare($lookupSql);
    $lookupStmt->execute([':id' => ($assignment_id > 0 ? $assignment_id : $project_id)]);
    $assignment = $lookupStmt->fetch();

    if (!$assignment) {
        die("Contract assignment not found for this project. <a href='../frondend/19_Leave_Review.html'>Go back</a>");
    }

    
    if ($sessionRole === 'CLIENT' && $sessionUserId > 0 && intval($assignment['client_id']) !== $sessionUserId) {
        die("Access denied: You can only review your own project contracts. <a href='../frondend/19_Leave_Review.html'>Go back</a>");
    }

    $targetAssignmentId = intval($assignment['assignment_id']);
    $targetProjectId    = intval($assignment['project_id']);
    $reviewer_id        = ($sessionRole === 'CLIENT' && $sessionUserId > 0)
        ? $sessionUserId
        : intval($assignment['client_id']);
    $reviewee_id        = intval($assignment['freelancer_id']);

    $dupRevStmt = $conn->prepare("
        SELECT TOP 1 review_id
        FROM dbo.REVIEWS
        WHERE assignment_id = :assignment_id
    ");
    $dupRevStmt->execute([':assignment_id' => $targetAssignmentId]);
    if ($dupRevStmt->fetch()) {
        $backUrl = ($sessionRole === 'ADMIN')
            ? '../frondend/18_Admin_Dashboard.html'
            : '../frondend/10_Client_Profile.php';
        die("A review has already been submitted for this project contract. <a href='" . $backUrl . "'>Continue</a>");
    }

    $conn->beginTransaction();

    $insStmt = $conn->prepare("
        INSERT INTO dbo.REVIEWS (assignment_id, reviewer_id, reviewee_id, rating, comment)
        VALUES (:assignment_id, :reviewer_id, :reviewee_id, :rating, :comment)
    ");
    $insStmt->execute([
        ':assignment_id' => $targetAssignmentId,
        ':reviewer_id'   => $reviewer_id,
        ':reviewee_id'   => $reviewee_id,
        ':rating'        => $rating,
        ':comment'       => $comment
    ]);

    $updAssign = $conn->prepare("
        UPDATE dbo.ASSIGNMENTS
        SET contract_status = 'COMPLETED',
            end_date = COALESCE(end_date, CAST(GETDATE() AS DATE))
        WHERE assignment_id = :assignment_id
    ");
    $updAssign->execute([':assignment_id' => $targetAssignmentId]);

    $updProj = $conn->prepare("
        UPDATE dbo.PROJECTS
        SET project_status = 'COMPLETED'
        WHERE project_id = :project_id
          AND project_status <> 'CANCELLED'
    ");
    $updProj->execute([':project_id' => $targetProjectId]);

    $conn->commit();

    
    if ($sessionRole === 'ADMIN') {
        header("Location: ../frondend/18_Admin_Dashboard.html");
    } else {
        header("Location: ../frondend/10_Client_Profile.php");
    }
    exit;
} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    die("Database error saving review: " . htmlspecialchars($e->getMessage()) . " <a href='../frondend/19_Leave_Review.html'>Go back</a>");
}

