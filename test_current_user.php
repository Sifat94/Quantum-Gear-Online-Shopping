<?php
session_start();
require_once 'C:/xampp/htdocs/Quantam_Gadget/admin_panel/db.php';

// Simulate logged in user (use ID 14)
$_SESSION['user_id'] = 14;

$loggedInUser = is_logged_in() ? current_user() : null;

if ($loggedInUser) {
    echo "User found:\n";
    echo "ID: {$loggedInUser['id']}\n";
    echo "Name: {$loggedInUser['full_name']}\n";
    echo "Email: {$loggedInUser['email']}\n";
    echo "Avatar: {$loggedInUser['avatar']}\n";
    echo "Status: {$loggedInUser['status']}\n";
    
    // Test the filter_var
    if (!empty($loggedInUser['avatar']) && filter_var($loggedInUser['avatar'], FILTER_VALIDATE_URL)) {
        echo "Avatar URL is VALID\n";
    } else {
        echo "Avatar URL is INVALID or empty\n";
        echo "Avatar value: '" . $loggedInUser['avatar'] . "'\n";
    }
} else {
    echo "No user found\n";
}