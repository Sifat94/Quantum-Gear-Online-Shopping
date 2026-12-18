<?php
require_once __DIR__ . '/admin_panel/db.php';

$base_url = BASE_URL;

/* ============================================================
   ✅ NEW FIX: Already logged in check
   ============================================================ */
if (is_logged_in()) {
    $_SESSION['flash_msg'] = 'You are already logged in.';
    header('Location: ' . $base_url . '/index.php');
    exit;
}

/* Config check */
if (empty(GOOGLE_CLIENT_ID) || empty(GOOGLE_CLIENT_SECRET) || empty(GOOGLE_REDIRECT_URI)) {
    error_log('[GOOGLE] Missing credentials — check admin_panel/.env');
    header('Location: ' . $base_url . '/login.php?error=google_config');
    exit;
}

/* User cancelled on Google screen */
if (isset($_GET['error'])) {
    header('Location: ' . $base_url . '/login.php?error=access_denied');
    exit;
}

/* No code returned */
if (!isset($_GET['code']) || trim($_GET['code']) === '') {
    header('Location: ' . $base_url . '/login.php?error=google_login_failed');
    exit;
}

/* Verify state if provided (CSRF mitigation) */
if (!empty($_GET['state']) && !empty($_SESSION['google_oauth_state'])) {
    if (!hash_equals($_SESSION['google_oauth_state'], $_GET['state'])) {
        header('Location: ' . $base_url . '/login.php?error=google_login_failed');
        exit;
    }
    unset($_SESSION['google_oauth_state']);
}

/* ============================================================
   SSL VERIFICATION CONFIG
   ============================================================ */
$isLocal = (getenv('APP_ENV') === 'local');
$sslVerify = !$isLocal;

/* ============================================================
   1. Exchange authorization code for access token
   ============================================================ */
$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, [
    CURLOPT_POST => true,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_SSL_VERIFYPEER => $sslVerify,
    CURLOPT_SSL_VERIFYHOST => $sslVerify ? 2 : 0,
    CURLOPT_POSTFIELDS => http_build_query([
        'code' => $_GET['code'],
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'grant_type' => 'authorization_code',
    ]),
]);
$response = curl_exec($ch);
$curlErr = curl_error($ch);
curl_close($ch);

if ($curlErr) {
    error_log('[GOOGLE CURL] ' . $curlErr);
    header('Location: ' . $base_url . '/login.php?error=google_login_failed');
    exit;
}

$token_data = json_decode($response, true);
if (empty($token_data['access_token'])) {
    error_log('[GOOGLE TOKEN] ' . $response);
    header('Location: ' . $base_url . '/login.php?error=google_login_failed');
    exit;
}

/* ============================================================
   2. Fetch user info
   ============================================================ */
$ch = curl_init('https://www.googleapis.com/oauth2/v2/userinfo');
curl_setopt_array($ch, [
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $token_data['access_token']],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_SSL_VERIFYPEER => $sslVerify,
    CURLOPT_SSL_VERIFYHOST => $sslVerify ? 2 : 0,
]);
$user_info_response = curl_exec($ch);
curl_close($ch);

$user_data = json_decode($user_info_response, true);
if (empty($user_data['email']) || empty($user_data['id'])) {
    error_log('[GOOGLE USER] ' . $user_info_response);
    header('Location: ' . $base_url . '/login.php?error=google_login_failed');
    exit;
}

$email = $user_data['email'];
$name = $user_data['name'] ?? $email;
$google_id = $user_data['id'];

// ✅ গুগলের প্রোফাইল ছবি নেওয়া
$google_avatar = $user_data['picture'] ?? null;

try {
    // ১. প্রথমে ইমেইল দিয়ে খোঁজা
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :e LIMIT 1");
    $stmt->execute([':e' => $email]);
    $user = $stmt->fetch();

    if ($user) {
        // ইমেইল থাকলে গুগল আইডি এবং প্রোফাইল ছবি আপডেট করা
        $updateSql = "UPDATE users SET google_id = :gid";
        $updateParams = [':gid' => $google_id, ':id' => $user['id']];

        if ($google_avatar) {
            $updateSql .= ", avatar = :avatar";
            $updateParams[':avatar'] = $google_avatar;
        }

        $updateSql .= " WHERE id = :id";
        $pdo->prepare($updateSql)->execute($updateParams);

        // Reactivate deleted user via Google Login
        if ($user['status'] === 'deleted') {
            $pdo->prepare("UPDATE users SET status = 'active', full_name = :name WHERE id = :id")
                ->execute([':name' => $name, ':id' => $user['id']]);

            $user['full_name'] = $name;
            $user['status'] = 'active';
        }

        $userId = (int) $user['id'];
        $userName = $user['full_name'];

        if ($google_avatar)
            $user['avatar'] = $google_avatar;

    } else {
        // নতুন ইউজার তৈরি
        $stmt = $pdo->prepare(
            "INSERT INTO users (google_id, full_name, email, avatar, status, created_at)
             VALUES (:gid, :name, :email, :avatar, 'active', NOW())"
        );
        $stmt->execute([
            ':gid' => $google_id,
            ':name' => $name,
            ':email' => $email,
            ':avatar' => $google_avatar
        ]);
        $userId = (int) $pdo->lastInsertId();
        $userName = $name;
    }

    /* Login */
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_name'] = $userName;
    $_SESSION['user_email'] = $email;

    $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = :id")
        ->execute([':id' => $userId]);

    if (function_exists('cart_merge_session_to_user')) {
        cart_merge_session_to_user();
    }

    header('Location: ' . $base_url . '/index.php');
    exit;
} catch (PDOException $ex) {
    error_log('[GOOGLE USER ERROR] ' . $ex->getMessage());
    header('Location: ' . $base_url . '/login.php?error=google_login_failed');
    exit;
}