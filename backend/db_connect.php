<?php
// Connect PHP to ZelanceDB in SQL Server using PDO ODBC
$conn = new PDO(
    'odbc:Driver={ODBC Driver 17 for SQL Server};Server=.\SQLEXPRESS;Database=ZelanceDB;Trusted_Connection=yes;MARS_Connection=Yes;',
    null,
    null,
    [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]
);

//<?php
// Connect PHP to ZelanceDB in SQL Server (kaveesa)
//$conn = new PDO('odbc:Driver={ODBC Driver 17 for SQL Server};Server=.\SQLEXPRESS;Database=ZelanceDB;Trusted_Connection=yes;');

