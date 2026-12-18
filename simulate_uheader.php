<?php
session_start();
require_once 'C:/xampp/htdocs/Quantam_Gadget/admin_panel/db.php';

// Simulate logged in user (use ID 14)
$_SESSION['user_id'] = 14;

// This is exactly what uheader.php does
$loggedInUser = is_logged_in() ? current_user() : null;

if ($loggedInUser) {
    echo "=== uheader.php simulation ===\n";
    echo "loggedInUser['avatar']: " . ($loggedInUser['avatar'] ?? 'NOT SET') . "\n";
    echo "empty check: " . (empty($loggedInUser['avatar']) ? 'EMPTY' : 'NOT EMPTY') . "\n";
    
    if (!empty($loggedInUser['avatar'])) {
        $isValid = filter_var($loggedInUser['avatar'], FILTER_VALIDATE_URL);
        echo "filter_var result: " . ($isValid ? 'VALID' : 'INVALID') . "\n";
        echo "filter_var returned: " . var_export($isValid, true) . "\n";
    }
    
    // The exact condition from uheader.php
    if (!empty($loggedInUser['avatar']) && filter_var($loggedInUser['avatar'], FILTER_VALIDATE_URL)) {
        echo "RESULT: Would show AVATAR IMAGE\n";
    } else {
        echo "RESULT: Would show INITIAL (first letter)\n";
    }
} else {
    echo "No logged in user\n";
}