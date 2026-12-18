<?php
require_once 'C:/xampp/htdocs/Quantam_Gadget/admin_panel/db.php';
$stmt = $pdo->query('SELECT id, order_code, customer_name, total, status FROM orders ORDER BY id DESC LIMIT 5');
foreach ($stmt->fetchAll() as $row) {
    echo "ID: {$row['id']}, Code: {$row['order_code']}, Customer: {$row['customer_name']}, Total: {$row['total']}, Status: {$row['status']}\n";
}