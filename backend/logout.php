<?php
session_start();
$_SESSION = [];
session_destroy();
header('Location: ../frondend/02_Login_Role.html');
exit;
?>