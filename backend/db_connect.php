
<?php
// Connect PHP to ZelanceDB in SQL Server (kaveesa)
//$conn = new PDO('odbc:Driver={ODBC Driver 17 for SQL Server};Server=.\SQLEXPRESS;Database=ZelanceDB;Trusted_Connection=yes;');





//Sithmi
try {
    $conn = new PDO(
        "odbc:Driver={ODBC Driver 17 for SQL Server};Server=.\SQLEXPRESS;Database=ZelanceDB;Trusted_Connection=yes;",
        null,
        null,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]
    );
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}





?>

