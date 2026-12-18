<?php
require_once __DIR__ . '/admin_panel/db.php';
header('Content-Type: application/json; charset=utf-8');

$q = trim($_GET['q'] ?? '');

if (strlen($q) < 2) {
    echo json_encode([]);
    exit;
}

/* ============================================================
   ✅ SMART LOCAL DICTIONARY (Banglish to English Translator)
   ============================================================ */
$searchKeyword = $q;
$lowerQ = strtolower($q);

// বাংলিশ শব্দের ডিকশনারি
$dictionary = [
    'ghori' => 'watch',
    'ghori' => 'watch',
    'ghory' => 'watch',
    'ghori' => 'watch',
    'hatghori' => 'watch',
    'watch' => 'watch',
    'watches' => 'watch',
    'smartwatch' => 'smartwatch',
    'earphone' => 'earbuds',
    'earphones' => 'earbuds',
    'headphone' => 'headphones',
    'hedphone' => 'headphones',
    'charger' => 'charger',
    'chrgr' => 'charger',
    'powebank' => 'power bank',
    'powerbank' => 'power bank',
    'power-bank' => 'power bank',
    'batti' => 'light',
    'light' => 'light',
    'led' => 'light',
    'game' => 'gaming',
    'gaming' => 'gaming',
    'cable' => 'cable',
    'airbuds' => 'earbuds',
    'airpod' => 'earbuds',
    'airpods' => 'earbuds'
];

// যদি ডিকশনারিতে শব্দটি থাকে, তবে সেটি দিয়ে সার্চ করবো
if (isset($dictionary[$lowerQ])) {
    $searchKeyword = $dictionary[$lowerQ];
} else {
    foreach ($dictionary as $bn => $en) {
        if (strpos($lowerQ, $bn) !== false || strpos($bn, $lowerQ) !== false) {
            $searchKeyword = $en;
            break;
        }
    }
}

/* ============================================================
   SEARCH DATABASE WITH KEYWORD
   ============================================================ */
$searchTerm = '%' . $searchKeyword . '%';
$originalTerm = '%' . $q . '%';

try {
    $stmt = $pdo->prepare("
        SELECT id, product_name, image, price, category_name 
        FROM products 
        WHERE status = 'active' 
        AND (
            product_name LIKE :q1 
            OR category_name LIKE :q2 
            OR brand LIKE :q3 
            OR description LIKE :q4
            OR product_name LIKE :orig1
        )
        ORDER BY 
            CASE WHEN product_name LIKE :q_start THEN 1 ELSE 2 END,
            id DESC
        LIMIT 6
    ");

    $stmt->execute([
        ':q1' => $searchTerm,
        ':q2' => $searchTerm,
        ':q3' => $searchTerm,
        ':q4' => $searchTerm,
        ':orig1' => $originalTerm,
        ':q_start' => $searchKeyword . '%'
    ]);

    $results = $stmt->fetchAll();
    echo json_encode($results);
} catch (Exception $e) {
    echo json_encode([]);
}