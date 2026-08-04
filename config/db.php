<?php
$host = "localhost";
$dbname = "udhaar_db";
$username = "root";
$password = ""; // XAMPP's default MySQL user has no password

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
?>