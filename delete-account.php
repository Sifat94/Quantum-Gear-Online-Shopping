<?php
require_once __DIR__ . '/admin_panel/db.php';
require_once __DIR__ . '/admin_panel/csrf.php';

$base_url = BASE_URL;

if (!is_logged_in()) {
    header('Location: ' . $base_url . '/login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        die('Invalid request.');
    }

    $confirm = trim($_POST['confirm_delete'] ?? '');
    $user = current_user();

    if ($confirm !== 'DELETE') {
        $_SESSION['acc_delete_err'] = 'You must type DELETE exactly to confirm.';
        header('Location: ' . $base_url . '/my-orders.php');
        exit;
    }

    try {
        $pdo->beginTransaction();

        // ✅ FIX #22: Mask PII in orders table before soft-deleting
        $pdo->prepare("
            UPDATE orders 
            SET customer_name = 'Deleted User', 
                customer_phone = '00000000000', 
                customer_email = NULL,
                full_address = 'Address removed for privacy'
            WHERE user_id = :uid OR customer_email = :email
        ")->execute([':uid' => $user['id'], ':email' => $user['email']]);

        // Soft Delete: Change status to 'deleted' and clear sensitive info
        $stmt = $pdo->prepare("
            UPDATE users 
            SET status = 'deleted', 
                remember_token = NULL, 
                otp_code = NULL, 
                otp_expiry = NULL,
                full_name = 'Deleted User',
                phone = NULL,
                password = NULL
            WHERE id = :id
        ");
        $stmt->execute([':id' => $user['id']]);

        $pdo->commit();

        session_unset();
        session_destroy();
        if (isset($_COOKIE['qg_remember'])) {
            setcookie('qg_remember', '', time() - 3600, '/');
        }

        header('Location: ' . $base_url . '/index.php?deleted=1');
        exit;

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        die('Could not delete account. Please try again.');
    }
} else {
    header('Location: ' . $base_url . '/my-orders.php');
    exit;
}