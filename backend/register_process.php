<?php
session_start();
require_once 'db_connect.php';
require_once 'mailer.php';

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: ../frondend/03_Freelancer_Register.html");
    exit;
}

//getting values from html file
$full_name = $_POST['full_name'];
$email     = $_POST['email'];
$password  = $_POST['password_hash'];
$role      = $_POST['role'];

// Check confirm password when submitted (Freelancer sign up)
if (isset($_POST['confirm_password']) && $password != $_POST['confirm_password']) {
    die("Passwords do not match! <a href='javascript:history.back()'>Go back</a>");
}

// Prevent ugly database fatal error if email already exists
$check = $conn->prepare("SELECT user_id FROM USERS WHERE email = ?");
$check->execute([$email]);
if ($check->fetch()) {
    die("This email is already registered. <a href='../frondend/02_Login_Role.html'>Log in instead</a> or <a href='javascript:history.back()'>Go back</a>");
}

// 2. Scramble (hash) the password before saving
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// 3. Save into USERS table
$sql = "INSERT INTO USERS (full_name, email, password_hash, role, status) VALUES (?, ?, ?, ?, 'PENDING')";
$stmt = $conn->prepare($sql);
$stmt->execute([$full_name, $email, $hashed_password, $role]);

// 4. Get the new user_id
$stmt2 = $conn->prepare("SELECT user_id FROM USERS WHERE email = ?");
$stmt2->execute([$email]);
$user = $stmt2->fetch();
$user_id = $user['user_id'];

// 5. If this is a CLIENT, also save into CLIENTS table
if ($role == 'CLIENT') {
    $company_name = $_POST['company_name'];
    $industry     = $_POST['industry'];

    $sql3 = "INSERT INTO CLIENTS (client_id, company_name, industry, company_address) VALUES (?, ?, ?, 'Colombo, Sri Lanka')";
    $stmt3 = $conn->prepare($sql3);
    $stmt3->execute([$user_id, $company_name, $industry]);
}

// 6. Remember user in session and go to Email Verification page
$_SESSION['user_id'] = $user_id;
$_SESSION['email']   = $email;
$_SESSION['role']    = $role;

// 7. Create a random 6-digit code and email it
$code = rand(100000, 999999);
$_SESSION['verify_code'] = $code;

$emailMsg = "<h2>Welcome to Zelance!</h2><p>Your 6-digit verification code is: <b>$code</b></p>";
sendEmail($email, "Zelance Email Verification Code", $emailMsg);
header("Location: ../frondend/05_Email_Verification.html");
exit;
?>