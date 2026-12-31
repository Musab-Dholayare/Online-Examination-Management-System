<?php
/**
 * db.php - Database connection page (PDO).
 * Edit the four variables below to match your MySQL server.
 */
$dbHost = 'localhost';
$dbName = 'exam_system';
$dbUser = 'root';
$dbPass = '';

try {
    $pdo = new PDO(
        "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $ex) {
    // Never show raw DB errors to visitors
    die('Database connection failed. Check config/db.php');
}
