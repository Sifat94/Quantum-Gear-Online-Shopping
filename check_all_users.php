<?php
require_once 'C:/xampp/htdocs/Quantam_Gadget/admin_panel/db.php';
$stmt = $pdo->query('SELECT id, full_name, email, avatar, google_id, status FROM users');
foreach ($stmt->fetchAll() as $row) {
    echo "ID: {$row['id']}, Name: {$row['full_name']}, Email: {$row['email']}, Avatar: " . ($row['avatar'] ?? 'NULL') . ", GoogleID: " . ($row['google_id'] ?? 'NULL') . ", Status: {$row['status']}\n";
}