<?php
$host = '127.0.0.1';
$db = 'quantum_geardb';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
    echo "Connection successful!\n";
    $stmt = $pdo->query('SHOW TABLES');
    echo "Tables: " . $stmt->rowCount() . "\n";
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $table) {
        echo "  - $table\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}