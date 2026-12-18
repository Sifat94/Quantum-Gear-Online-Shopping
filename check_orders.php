<?php
require_once 'C:/xampp/htdocs/Quantam_Gadget/admin_panel/db.php';
$stmt = $pdo->query('DESCRIBE orders');
foreach ($stmt->fetchAll() as $row) {
    echo "{$row['Field']} - {$row['Type']}\n";
}