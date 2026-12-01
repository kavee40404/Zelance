<?php
// 1. Start session and keep output clean so only JSON is sent
session_start();
ini_set('display_errors', '0');
ob_start();
header('Content-Type: application/json; charset=utf-8');

// 2. Connect to ZelanceDB in SQL Server
require_once __DIR__ . '/db_connect.php';

// 3. Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    ob_clean();
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

// 4. Resolve freelancer_id from session or POST without hardcoding 1
$sessionRole   = strtoupper((string)($_SESSION['role'] ?? ''));
$sessionUserId = intval($_SESSION['user_id'] ?? 0);

$freelancer_id = ($sessionRole === 'FREELANCER' && $sessionUserId > 0)
    ? $sessionUserId
    : intval($_POST['freelancer_id'] ?? 0);

// 5. If no freelancer_id was passed, pick the first existing freelancer in dbo.FREELANCERS
if ($freelancer_id <= 0) {
    $fStmt = $conn->query("SELECT TOP 1 freelancer_id FROM dbo.FREELANCERS ORDER BY freelancer_id ASC");
    $fRow = $fStmt ? $fStmt->fetch(PDO::FETCH_ASSOC) : null;
    $freelancer_id = intval($fRow['freelancer_id'] ?? 0);
}

// 6. Handle proposal submission when action=submit_proposal is sent from Page 14
if (($_POST['action'] ?? '') === 'submit_proposal') {
    $project_id    = intval($_POST['project_id'] ?? 0);
    $bid_amount    = floatval($_POST['bid_amount'] ?? 0);
    $delivery_days = intval($_POST['delivery_days'] ?? 0);
    $message       = trim($_POST['cover_letter'] ?? ($_POST['message'] ?? ''));

    if ($project_id <= 0 || $freelancer_id <= 0 || $bid_amount <= 0 || $delivery_days <= 0 || $message === '') {
        ob_clean();
        http_response_code(400);
        echo json_encode(['error' => 'Please fill out all proposal fields with valid values.']);
        exit;
    }

    try {
        // 7. Confirm the selected project exists and is OPEN
        $projCheck = $conn->prepare("
            SELECT project_id, project_status
            FROM dbo.PROJECTS
            WHERE project_id = :project_id
        ");
        $projCheck->execute([':project_id' => $project_id]);
        $project = $projCheck->fetch();

        if (!$project) {
            ob_clean();
            http_response_code(404);
            echo json_encode(['error' => 'Selected project was not found.']);
            exit;
        }

        if (strtoupper((string)$project['project_status']) !== 'OPEN') {
            ob_clean();
            http_response_code(400);
            echo json_encode(['error' => 'This project is no longer open for proposals.']);
            exit;
        }
// 7b. Check if this freelancer already submitted a proposal for this project (UQ_PROPOSALS_PROJECT_FREELANCER)
        $dupCheck = $conn->prepare("
            SELECT TOP 1 proposal_id, proposal_status
            FROM dbo.PROPOSALS
            WHERE project_id = :project_id
              AND freelancer_id = :freelancer_id
        ");
        $dupCheck->execute([
            ':project_id'    => $project_id,
            ':freelancer_id' => $freelancer_id
        ]);
        $existingProp = $dupCheck->fetch();

        if ($existingProp) {
            ob_clean();
            http_response_code(400);
            echo json_encode([
                'error'       => 'You have already submitted a proposal for this project (Status: ' . $existingProp['proposal_status'] . '). Please wait for client approval.',
                'proposal_id' => intval($existingProp['proposal_id'])
            ]);
            exit;
        }
        // 8. Insert the proposal as PENDING into dbo.PROPOSALS using the resolved freelancer_id
        $insStmt = $conn->prepare("
            INSERT INTO dbo.PROPOSALS (
                project_id,
                freelancer_id,
                bid_amount,
                delivery_days,
                message,
                proposal_status
            )
            OUTPUT INSERTED.proposal_id
            VALUES (
                :project_id,
                :freelancer_id,
                :bid_amount,
                :delivery_days,
                :message,
                'PENDING'
            )
        ");

        $insStmt->execute([
            ':project_id'    => $project_id,
            ':freelancer_id' => $freelancer_id,
            ':bid_amount'    => $bid_amount,
            ':delivery_days' => $delivery_days,
            ':message'       => $message
        ]);

        $inserted = $insStmt->fetch();

        ob_clean();
        echo json_encode([
            'success'       => true,
            'proposal_id'   => intval($inserted['proposal_id'] ?? 0),
            'freelancer_id' => $freelancer_id,
            'message'       => 'Proposal submitted successfully.'
        ]);
        exit;
    } catch (Throwable $e) {
        ob_clean();
        http_response_code(500);
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }
}

// 9. Read and validate progress inputs sent from the progress form
$project_id       = intval($_POST['project_id'] ?? 0);
$proposal_id      = intval($_POST['proposal_id'] ?? 0);
$progress_percent = max(0, min(100, intval($_POST['progress_percent'] ?? 0)));
$progress_notes   = trim($_POST['progress_notes'] ?? '');
$deliverable_url  = trim($_POST['deliverable_url'] ?? '');

if ($project_id <= 0 || $progress_notes === '') {
    ob_clean();
    http_response_code(400);
    echo json_encode(['error' => 'Project ID and progress notes are required.']);
    exit;
}

try {
    // 10. Confirm an ACCEPTED proposal exists for this project in PROPOSALS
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
        ob_clean();
        http_response_code(403);
        echo json_encode(['error' => 'Progress can only be submitted after the proposal is ACCEPTED.']);
        exit;
    }

    // 11. Create the local data folder if it does not exist yet
    $dataDir = __DIR__ . '/data';
    if (!is_dir($dataDir)) {
        mkdir($dataDir, 0777, true);
    }

    // 12. Load existing progress entries from the JSON file
    $storeFile = $dataDir . '/project_progress.json';
    $allProgress = [];
    if (file_exists($storeFile)) {
        $decoded = json_decode(file_get_contents($storeFile), true);
        if (is_array($decoded)) {
            $allProgress = $decoded;
        }
    }

    // 13. Build the updated progress record for this project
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

    // 14. Save the updated JSON file and return a success response
    $allProgress[(string)$project_id] = $record;
    file_put_contents($storeFile, json_encode($allProgress, JSON_PRETTY_PRINT));

    ob_clean();
    echo json_encode([
        'success'  => true,
        'message'  => 'Project progress submitted successfully.',
        'progress' => $record
    ]);
} catch (Throwable $e) {
    // 15. Return a JSON error response if something fails
    ob_clean();
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}