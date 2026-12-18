<?php
require_once __DIR__ . '/admin_panel/db.php';
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'])) {
    $email = trim($_POST['email'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['ok' => false, 'error' => 'Please enter a valid email address.']);
        exit;
    }

    try {
        // ইমেইল আগে থেকে আছে কিনা চেক করা
        $stmt = $pdo->prepare("SELECT id FROM newsletter_subscribers WHERE email = :e LIMIT 1");
        $stmt->execute([':e' => $email]);
        
        if ($stmt->fetch()) {
            echo json_encode(['ok' => false, 'error' => 'This email is already subscribed!']);
            exit;
        }

        // নতুন ইমেইল সেভ করা
        $insert = $pdo->prepare("INSERT INTO newsletter_subscribers (email, created_at) VALUES (:e, NOW())");
        $insert->execute([':e' => $email]);

        echo json_encode(['ok' => true]);
    } catch (PDOException $ex) {
        echo json_encode(['ok' => false, 'error' => 'Database error. Please try again.']);
    }
} else {
    echo json_encode(['ok' => false, 'error' => 'Invalid request.']);
}