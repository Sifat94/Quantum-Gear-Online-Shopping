<?php
require_once __DIR__ . '/admin_panel/db.php';
require_once __DIR__ . '/admin_panel/csrf.php';

/* Base URL setup */
$base_url = defined('BASE_URL') ? BASE_URL : BASE_URL;

/* Redirect if already logged in */
if (function_exists('is_logged_in') && is_logged_in()) {
    header('Location: ' . $base_url . '/index.php');
    exit;
}

$error = '';
$form = ['full_name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Invalid request. Please refresh and try again.';
    } else {
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        $form = ['full_name' => $full_name, 'email' => $email, 'phone' => $phone];

        if ($full_name === '') {
            $error = 'Please enter your full name.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif ($phone !== '' && !preg_match('/^01[3-9]\d{8}$/', $phone)) {
            $error = 'Please enter a valid Bangladeshi phone number (e.g. 01712345678).';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } else {
            // Rate limiting
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            if (!rate_limit_check("register_{$ip}", RATE_LIMIT_LOGIN, RATE_LIMIT_WINDOW)) {
                $error = 'Too many registration attempts. Please try again later.';
            } else {
                try {
                    $stmt = $pdo->prepare("SELECT id, status FROM users WHERE email = :e LIMIT 1");
                    $stmt->execute([':e' => $email]);
                    $existingUser = $stmt->fetch();

                    if ($existingUser) {
                        if ($existingUser['status'] === 'deleted') {
                            $error = 'This account has been deleted. Please use a different email or contact support.';
                        } else {
                            $error = 'This email is already registered. Please log in instead.';
                        }
                    } else {
                        $hash = password_hash($password, PASSWORD_BCRYPT);
                        $stmt = $pdo->prepare("
                            INSERT INTO users (full_name, email, phone, password, status, created_at)
                            VALUES (:n, :e, :p, :pw, 'active', NOW())
                        ");
                        $stmt->execute([
                            ':n' => $full_name,
                            ':e' => $email,
                            ':p' => $phone ?: null,
                            ':pw' => $hash,
                        ]);

                        $userId = (int) $pdo->lastInsertId();

                        $otp = generate_otp();
                        $expiry = date('Y-m-d H:i:s', strtotime('+5 minutes'));

                        $updateStmt = $pdo->prepare("UPDATE users SET otp_code = :otp, otp_expiry = :exp WHERE id = :id");
                        $updateStmt->execute([':otp' => $otp, ':exp' => $expiry, ':id' => $userId]);

                        if (function_exists('send_otp_email')) {
                            send_otp_email($email, $otp);
                        }

                        $_SESSION['otp_user_id'] = $userId;
                        $_SESSION['otp_email'] = $email;
                        $_SESSION['otp_remember'] = false;

                        rate_limit_reset("register_{$ip}");

                        header('Location: ' . $base_url . '/verify-otp.php');
                        exit;
                    }
                } catch (PDOException $ex) {
                    error_log('[REGISTER ERROR] ' . $ex->getMessage());
                    $error = 'Could not create account. Please try again.';
                }
            }
        }
    }
}

/* Build Google OAuth URL */
$googleConfigured = defined('GOOGLE_CLIENT_ID') && defined('GOOGLE_CLIENT_SECRET') && defined('GOOGLE_REDIRECT_URI') && GOOGLE_CLIENT_ID !== '';
$googleAuthUrl = '';
if ($googleConfigured) {
    $_SESSION['google_oauth_state'] = bin2hex(random_bytes(16));
    $googleAuthUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
        'client_id' => GOOGLE_CLIENT_ID,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'response_type' => 'code',
        'scope' => 'email profile',
        'access_type' => 'offline',
        'state' => $_SESSION['google_oauth_state'],
        'prompt' => 'select_account',
    ]);
}

$page_title = 'Create Account — Quantum Gadget';
$current_page = 'register';
include __DIR__ . '/uheader.php';
?>

<main id="main" class="min-h-[85vh] py-16 lg:py-24 bg-paper relative overflow-hidden">
    <div class="absolute inset-0 opacity-[0.03] pointer-events-none"
        style="background-image: linear-gradient(#0D0F12 1px, transparent 1px), linear-gradient(90deg, #0D0F12 1px, transparent 1px); background-size: 64px 64px;">
    </div>
    <div
        class="absolute -top-40 -right-40 w-[500px] h-[500px] bg-signal/10 rounded-full blur-[120px] pointer-events-none">
    </div>

    <div class="relative max-w-md mx-auto px-4 sm:px-6">
        <div class="bg-white rounded-[32px] border border-line shadow-elevated p-8 lg:p-10">

            <div class="text-center mb-8">
                <div
                    class="w-16 h-16 rounded-2xl bg-ink text-signal flex items-center justify-center mx-auto mb-5 shadow-glow">
                    <i data-lucide="user-plus" class="w-7 h-7"></i>
                </div>
                <h1 class="font-display text-3xl font-bold tracking-tight mb-2">Create Account</h1>
                <p class="text-sm text-muted">Join Quantum Gadget and start shopping</p>
            </div>

            <?php if ($error): ?>
                <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 flex items-start gap-3">
                    <i data-lucide="alert-circle" class="w-5 h-5 text-red-600 shrink-0 mt-0.5"></i>
                    <p class="text-sm font-medium text-red-800"><?= e($error) ?></p>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-4">
                <?= csrf_field() ?>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-widest text-muted mb-2">Full Name *</label>
                    <input type="text" name="full_name" required value="<?= e($form['full_name']) ?>"
                        placeholder="Rahim Ahmed"
                        class="w-full px-4 py-3.5 rounded-xl bg-paper border border-line text-sm focus:outline-none focus:border-ink focus:ring-4 focus:ring-signal/10 transition">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-widest text-muted mb-2">Email *</label>
                    <input type="email" name="email" required value="<?= e($form['email']) ?>"
                        placeholder="you@email.com"
                        class="w-full px-4 py-3.5 rounded-xl bg-paper border border-line text-sm focus:outline-none focus:border-ink focus:ring-4 focus:ring-signal/10 transition">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-widest text-muted mb-2">Phone
                        (optional)</label>
                    <input type="tel" name="phone" value="<?= e($form['phone']) ?>" placeholder="01712345678"
                        pattern="01[3-9][0-9]{8}"
                        class="w-full px-4 py-3.5 rounded-xl bg-paper border border-line text-sm focus:outline-none focus:border-ink focus:ring-4 focus:ring-signal/10 transition">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-widest text-muted mb-2">Password *</label>
                    <input type="password" name="password" required minlength="6" placeholder="At least 6 characters"
                        class="w-full px-4 py-3.5 rounded-xl bg-paper border border-line text-sm focus:outline-none focus:border-ink focus:ring-4 focus:ring-signal/10 transition">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-widest text-muted mb-2">Confirm Password
                        *</label>
                    <input type="password" name="confirm_password" required minlength="6"
                        placeholder="Re-enter password"
                        class="w-full px-4 py-3.5 rounded-xl bg-paper border border-line text-sm focus:outline-none focus:border-ink focus:ring-4 focus:ring-signal/10 transition">
                </div>

                <button type="submit"
                    class="w-full flex items-center justify-center gap-3 py-4 rounded-2xl bg-ink text-white font-bold hover:bg-signal hover:text-ink transition-all duration-300 hover:shadow-glow mt-2">
                    Create Account <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </form>

            <?php if ($googleConfigured): ?>
                <div class="mt-6">
                    <div class="relative flex items-center justify-center mb-6">
                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-line"></div>
                        </div>
                        <div class="relative bg-white px-3 text-xs text-muted uppercase tracking-widest font-bold">Or
                            continue with</div>
                    </div>

                    <a href="<?= e($googleAuthUrl) ?>"
                        class="w-full flex items-center justify-center gap-3 py-3.5 rounded-xl border-2 border-line bg-white hover:bg-paper transition font-bold text-ink text-sm">
                        <img src="https://developers.google.com/identity/images/g-logo.png" alt="Google" class="w-5 h-5">
                        Sign up with Google
                    </a>
                </div>
            <?php endif; ?>

            <div class="mt-8 pt-6 border-t border-line text-center">
                <p class="text-sm text-muted">
                    Already have an account?
                    <a href="<?= $base_url ?>/login.php" class="font-bold text-signal hover:underline">Sign in</a>
                </p>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/ufooter.php'; ?>