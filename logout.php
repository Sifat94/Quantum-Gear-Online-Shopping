<?php
require_once __DIR__ . '/admin_panel/db.php';
require_once __DIR__ . '/admin_panel/csrf.php';

/* CSRF verify for POST logout */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !csrf_verify()) {
    http_response_code(400);
    exit('Invalid request.');
}

/* Clear remember token from DB */
if (is_logged_in()) {
    try {
        $pdo->prepare("UPDATE users SET remember_token = NULL WHERE id = :id")
            ->execute([':id' => (int) $_SESSION['user_id']]);
    } catch (Exception $e) {
    }
}

/* Clear remember cookie */
if (isset($_COOKIE['qg_remember'])) {
    setcookie('qg_remember', '', time() - 3600, '/');
}

/* Clear user session (but NOT cart session) */
unset($_SESSION['user_id'], $_SESSION['user_name'], $_SESSION['user_email']);

/* ✅ লগআউটের সময় গেস্ট কার্ট সম্পূর্ণ ক্লিয়ার করা */
unset($_SESSION['cart']);
$_SESSION['cart'] = [];
cart_cache_invalidate();

header('Location: index.php');
exit;