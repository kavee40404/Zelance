<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$project_id       = intval($_POST['project_id'] ?? 0);
$proposal_id      = intval($_POST['proposal_id'] ?? 0);
$progress_percent = max(0, min(100, intval($_POST['progress_percent'] ?? 0)));
$progress_notes   = trim($_POST['progress_notes'] ?? '');
$deliverable_url  = trim($_POST['deliverable_url'] ?? '');

if ($project_id <= 0 || $progress_notes === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Project ID and progress notes are required.']);
    exit;
}

try {
    // Verify an ACCEPTED proposal exists for this project in dbo.PROPOSALS
    $stmt = $conn->prepare("
        SELECT TOP 1
            pr.proposal_id,
            pr.project_id,
            pr.freelancer_id,
            u.full_name AS freelancer_name
        FROM dbo.PROPOSALS pr
        LEFT JOIN dbo.USERS u ON pr.freelancer_id = u.user_id
        WHERE pr.project_id = :project_id
          AND pr.proposal_status = 'ACCEPTED'
        ORDER BY pr.proposal_id DESC
    ");
    $stmt->bindValue(':project_id', $project_id, PDO::PARAM_INT);
    $stmt->execute();
    $accepted = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$accepted) {
        http_response_code(403);
        echo json_encode(['error' => 'Progress can only be submitted after the proposal is ACCEPTED.']);
        exit;
    }

    $dataDir = __DIR__ . '/data';
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0777, true);
    }

    $storeFile = $dataDir . '/project_progress.json';
    $allProgress = [];
    if (file_exists($storeFile)) {
        $decoded = json_decode(file_get_contents($storeFile), true);
        if (is_array($decoded)) {
            $allProgress = $decoded;
        }
    }

    $record = [
        'project_id'       => $project_id,
        'proposal_id'      => $proposal_id > 0 ? $proposal_id : intval($accepted['proposal_id']),
        'freelancer_id'    => intval($accepted['freelancer_id']),
        'freelancer_name'  => $accepted['freelancer_name'] ?? ('Freelancer #' . $accepted['freelancer_id']),
        'progress_status'  => 'SUBMITTED',
        'progress_percent' => $progress_percent,
        'progress_notes'   => $progress_notes,
        'deliverable_url'  => $deliverable_url,
        'updated_at'       => date('Y-m-d H:i:s')
    ];

    $allProgress[(string)$project_id] = $record;
    file_put_contents($storeFile, json_encode($allProgress, JSON_PRETTY_PRINT));

    echo json_encode([
        'success'  => true,
        'message'  => 'Project progress submitted successfully.',
        'progress' => $record
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}