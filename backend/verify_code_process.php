<?php
session_start();
require_once 'db_connect.php';

// 1. Join the 6 input boxes into one 6-digit code
$code = $_POST['verification_code_1']
      . $_POST['verification_code_2']
      . $_POST['verification_code_3']
      . $_POST['verification_code_4']
      . $_POST['verification_code_5']
      . $_POST['verification_code_6'];

$user_id = $_SESSION['user_id'];
$role    = $_SESSION['role'];

// 2. Check the code (824910 is our demo verification code)
if ($code == '824910') {

    // 3. If Client, mark them VERIFIED in the CLIENTS table
    if ($role == 'CLIENT') {
        $stmt = $conn->prepare("UPDATE CLIENTS SET verified_status = 'VERIFIED' WHERE client_id = ?");
        $stmt->execute([$user_id]);

        header("Location: ../frondend/10_Client_Profile.html");
        exit;
    } else {
        header("Location: ../frondend/06_Freelancer_Step1_Personal.html");
        exit;
    }

} else {
    die("Wrong code! Enter 824910. <a href='javascript:history.back()'>Go back</a>");
}
?>