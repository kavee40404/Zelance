<?php
session_start();
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] != 'POST' || !isset($_SESSION['user_id']) || !isset($_SESSION['role'])) {
    header("Location: ../frondend/02_Login_Role.html");
    exit;
}

// 1. Join the 6 input boxes into one 6-digit code
$code = $_POST['verification_code_1']
      . $_POST['verification_code_2']
      . $_POST['verification_code_3']
      . $_POST['verification_code_4']
      . $_POST['verification_code_5']
      . $_POST['verification_code_6'];

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['role'];

// 2. Check the 6-digit code sent to email
if (isset($_SESSION['verify_code']) && $code == $_SESSION['verify_code']) {

    // 3. Activate account in USERS table so login works
    $activate = $conn->prepare("UPDATE USERS SET status = 'ACTIVE' WHERE user_id = ?");
    $activate->execute([$user_id]);

    // 4. If Client, mark them VERIFIED in CLIENTS table
    if ($role == 'CLIENT') {
        $stmt = $conn->prepare("UPDATE CLIENTS SET verified_status = 'VERIFIED' WHERE client_id = ?");
        $stmt->execute([$user_id]);

        header("Location: ../frondend/10_Client_Profile.php");
        exit;
    } else {
        header("Location: ../frondend/06_Freelancer_Step1_Personal.html");
        exit;
    }

} else {
    die("Wrong verification code! <a href='javascript:history.back()'>Go back</a>");
}