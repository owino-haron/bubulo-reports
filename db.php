<?php
$host = 'localhost'; $dbname = 'bubulo_reports'; $dbuser = 'root'; $dbpass = '';
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $dbuser, $dbpass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("<p style='color:red;font-family:Arial;padding:20px'>DB Error: " . $e->getMessage() . " — <a href='../setup.php'>Run Setup</a></p>");
}
