<?php
require_once 'admin_panel/db.php';
echo "DB loaded successfully!\n";
echo "BASE_URL: " . BASE_URL . "\n";
echo "PDO object: " . ($pdo instanceof PDO ? "OK" : "FAIL") . "\n";

// Test a simple query
try {
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM users");
    $row = $stmt->fetch();
    echo "Users count: " . $row['cnt'] . "\n";
} catch (Exception $e) {
    echo "Query error: " . $e->getMessage() . "\n";
}