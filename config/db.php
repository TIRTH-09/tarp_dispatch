<?php
// config/db.php

$host = 'localhost';
$dbname = 'if0_42205323_xyz';
$username = 'if0_42205323'; // Default XAMPP username
$password = 'Tirth2916k';     // Default XAMPP password is empty

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    // Set PDO to throw exceptions on errors
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage());
}
?>