<?php
// Address of the SQL Server database
$dsn = 'odbc:Driver={ODBC Driver 17 for SQL Server};Server=.\SQLEXPRESS;Database=ZelanceDB;Trusted_Connection=yes;';

try {
    // Open the connection and save it in $conn
    $conn = new PDO($dsn);
} catch (PDOException $e) {
    // Stop and show the error if something goes wrong
    die("Connection failed: " . $e->getMessage());
}
?>