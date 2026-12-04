<?php
session_start();
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] != 'POST' || !isset($_SESSION['user_id'])) {
    header("Location: ../frondend/02_Login_Role.html");
    exit;
}

if (isset($_SESSION['role']) && $_SESSION['role'] != 'CLIENT') {
    header("Location: ../frondend/02_Login_Role.html");
    exit;
}

// 1. Get the logged-in user's ID from session
$user_id = $_SESSION['user_id'];

// 2. Get the updated details from the form
$company_name    = $_POST['company_name'];
$industry        = $_POST['industry'];
$company_address = $_POST['headquarters'];
$contact_person  = $_POST['contact_person'];

// 3. Update CLIENTS table
$sql1 = "UPDATE CLIENTS SET company_name = ?, industry = ?, company_address = ? WHERE client_id = ?";
$stmt1 = $conn->prepare($sql1);
$stmt1->execute([$company_name, $industry, $company_address, $user_id]);

// 4. Update contact person's name in USERS table
$sql2 = "UPDATE USERS SET full_name = ? WHERE user_id = ?";
$stmt2 = $conn->prepare($sql2);
$stmt2->execute([$contact_person, $user_id]);

// 5. Update session name and reload profile page
$_SESSION['full_name'] = $contact_person;
header("Location: ../frondend/10_Client_Profile.php");
exit;
?>