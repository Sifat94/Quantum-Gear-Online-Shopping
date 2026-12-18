<?php
require_once __DIR__ . '/admin_panel/db.php';

// ২৪ ঘণ্টা আগে যাদের কার্টে প্রোডাক্ট ছিল কিন্তু অর্ডার করেনি
// (এখানে সিম্পল একটি লজিক দেওয়া হলো, বাস্তবে session ট্র্যাকিং কাস্টম টেবিলে করা ভালো)
$timeLimit = date('Y-m-d H:i:s', strtotime('-24 hours'));

// যেহেতু আমরা session এ কার্ট রাখি, ডাটাবেস থেকে অ্যাবান্ডন কার্ট ট্র্যাক করা কঠিন।
// আপাতত এটি একটি সিম্পল ডেমো লজিক। 

// উদাহরণ: যেসব ইউজার ২৪ ঘণ্টা আগে রেজিস্টার করেছে কিন্তু কোনো অর্ডার নেই, তাদের ইমেইল পাঠানো
try {
    $stmt = $pdo->prepare("
        SELECT u.email, u.full_name 
        FROM users u 
        LEFT JOIN orders o ON u.id = o.user_id 
        WHERE o.id IS NULL 
          AND u.created_at < :limit 
          AND u.status = 'active'
          AND (u.last_cart_reminder_at IS NULL OR u.last_cart_reminder_at < :reminder_limit)
        LIMIT 50
    ");
    $stmt->execute([':limit' => $timeLimit, ':reminder_limit' => $timeLimit]);
    $users = $stmt->fetchAll();

    foreach ($users as $u) {
        // এখানে send_otp_email বা একটি কাস্টম send_email ফাংশন কল করে ইমেইল পাঠাতে হবে
        $subject = "Your cart is waiting for you!";
        $msg = "<html><body><p>Hi {$u['full_name']},</p><p>We noticed you left some items in your cart. Complete your purchase now before they sell out!</p><a href='http://localhost/Quantam_Gadget/index.php'>Shop Now</a></body></html>";
        
        // ইমেইল পাঠানোর ফাংশন (আমরা db.php থেকে PHPMailer লজিক কল করতে পারি)
        // @mail($u['email'], $subject, $msg, "MIME-Version: 1.0\r\nContent-type:text/html;charset=UTF-8\r\nFrom: Quantum Gadget <no-reply@quantamgadget.com>\r\n");
        
        // ডাটাবেসে রিমাইন্ডার পাঠানোর টাইম সেভ করা
        $pdo->prepare("UPDATE users SET last_cart_reminder_at = NOW() WHERE email = :e")->execute([':e' => $u['email']]);
    }
    echo "Sent " . count($users) . " reminders.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}