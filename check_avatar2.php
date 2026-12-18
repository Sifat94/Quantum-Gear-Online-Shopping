<?php
require_once 'C:/xampp/htdocs/Quantam_Gadget/admin_panel/db.php';
$stmt = $pdo->query('SELECT id, full_name, email, avatar, status FROM users WHERE google_id IS NOT NULL');
foreach ($stmt->fetchAll() as $row) {
    echo "ID: {$row['id']}, Name: {$row['full_name']}, Email: {$row['email']}, Avatar: {$row['avatar']}, Status: {$row['status']}\n";
}