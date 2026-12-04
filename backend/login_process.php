<?php
session_start();
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: ../frondend/02_Login_Role.html");
    exit;
}

// 1. Get email, password, and role from the login form
$email    = $_POST['email'];
$password = $_POST['password_hash'];
$role     = $_POST['role'];

// 2. Find an ACTIVE user matching that email and role
$sql = "SELECT * FROM USERS WHERE email = ? AND role = ? AND status = 'ACTIVE'";
$stmt = $conn->prepare($sql);
$stmt->execute([$email, $role]);
$user = $stmt->fetch();

// 3. Check if user exists and password matches
if ($user && password_verify($password, $user['password_hash'])) {

    // 4. Remember logged-in user in session
    $_SESSION['user_id']   = $user['user_id'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['email']     = $user['email'];
    $_SESSION['role']      = $user['role'];

    // 5. Send them to the right page based on role
    if ($role == 'CLIENT') {
        header("Location: ../frondend/10_Client_Profile.php");
    } elseif ($role == 'ADMIN') {
        header("Location: ../frondend/18_Admin_Dashboard.html");
    } else {
        header("Location: ../frondend/13_Freelancer_Dashboard.html");
    }
    exit;

} else {
    die("Wrong email, password, or role! <a href='javascript:history.back()'>Try again</a>");
}
?>