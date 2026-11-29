<?php
require_once 'db_connect.php';

$row = $conn->query("SELECT COUNT(*) AS total FROM USERS")->fetch(PDO::FETCH_ASSOC);
echo "Connected! Total users in ZelanceDB: " . $row['total'];
?>