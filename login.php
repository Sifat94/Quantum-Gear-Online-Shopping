<?php
require_once __DIR__ . '/admin_panel/db.php';
require_once __DIR__ . '/admin_panel/csrf.php';

/* Base URL setup */
$base_url = BASE_URL;

/* Redirect if already logged in */
if (is_logged_in()) {
    header('Location: ' . $base_url . '/index.php?already=1');
    exit;
}

$error = '';
$email = '';

/* Remember Me Auto Login */
if (isset($_COOKIE['qg_remember']) && !is_logged_in()) {
    try {
        $token = $_COOKIE['qg_remember'];
        $tokenHash = hash('sha256', $token);

        $stmt = $pdo->prepare("SELECT id, full_name, email FROM users WHERE remember_token = :t AND status = 'active' LIMIT 1");
        $stmt->execute([':t' => $tokenHash]);
        $u = $stmt->fetch();

        if ($u) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $u['id'];
            $_SESSION['user_name'] = $u['full_name'];
            $_SESSION['user_email'] = $u['email'];

            $newToken = bin2hex(random_bytes(32));
            $newTokenHash = hash('sha256', $newToken);
            $pdo->prepare("UPDATE users SET remember_token = :t, last_login = NOW() WHERE id = :id")->execute([':t' => $newTokenHash, ':id' => $u['id']]);

            setcookie('qg_remember', $newToken, [
                'expires' => time() + (86400 * 30),
                'path' => '/',
                'httponly' => true,
                'samesite' => 'Lax'
            ]);

            cart_merge_session_to_user();
            header('Location: ' . $base_url . '/index.php');
            exit;
        }
    } catch (Exception $e) {
        // Fail silently
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify()) {
        $error = 'Invalid request. Please refresh and try again.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $remember = !empty($_POST['remember']);

        if ($email === '' || $password === '') {
            $error = 'Please enter email and password.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            // Rate limiting
            $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
            if (!rate_limit_check("login_{$ip}", RATE_LIMIT_LOGIN, RATE_LIMIT_WINDOW)) {
                $error = 'Too many login attempts. Please try again later.';
            } else {
                try {
                    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :e AND status = 'active' LIMIT 1");
                    $stmt->execute([':e' => $email]);
                    $user = $stmt->fetch();

                    if ($user && password_verify($password, $user['password'])) {
                        $otp = generate_otp();
                        $expiry = date('Y-m-d H:i:s', strtotime('+5 minutes'));

                        $updateStmt = $pdo->prepare("UPDATE users SET otp_code = :otp, otp_expiry = :exp WHERE id = :id");
                        $updateStmt->execute([':otp' => $otp, ':exp' => $expiry, ':id' => $user['id']]);

                        send_otp_email($email, $otp);

                        $_SESSION['otp_user_id'] = $user['id'];
                        $_SESSION['otp_email'] = $email;
                        $_SESSION['otp_remember'] = $remember;
                        $_SESSION['otp_attempts'] = 0;

                        rate_limit_reset("login_{$ip}");

                        header('Location: ' . $base_url . '/verify-otp.php');
                        exit;
                    } else {
                        $error = 'Invalid email or password.';
                    }
                } catch (PDOException $ex) {
                    error_log('[LOGIN ERROR] ' . $ex->getMessage());
                    $error = 'Login failed. Please try again.';
                }
            }
        }
    }
}

$page_title = 'Sign In — Quantum Gadget';
$current_page = 'login';

$_SESSION['google_oauth_state'] = bin2hex(random_bytes(16));
$googleAuthUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
    'client_id' => GOOGLE_CLIENT_ID,
    'redirect_uri' => GOOGLE_REDIRECT_URI,
    'response_type' => 'code',
    'scope' => 'email profile',
    'access_type' => 'offline',
    'state' => $_SESSION['google_oauth_state'],
    'prompt' => 'select_account'
]);

include __DIR__ . '/uheader.php';
?>

<main id="main" class="min-h-[85vh] py-16 lg:py-24 bg-paper relative overflow-hidden">
    <div class="absolute inset-0 opacity-[0.03] pointer-events-none"
        style="background-image: linear-gradient(#0D0F12 1px, transparent 1px), linear-gradient(90deg, #0D0F12 1px, transparent 1px); background-size: 64px 64px;">
    </div>
    <div class="absolute -top-40 -left-40 w-[500px] h-[500px] bg-volt/10 rounded-full blur-[120px] pointer-events-none">
    </div>

    <div class="relative max-w-md mx-auto px-4 sm:px-6">
        <div class="bg-white rounded-[32px] border border-line shadow-elevated p-8 lg:p-10">

            <div class="text-center mb-8">
                <div
                    class="w-16 h-16 rounded-2xl bg-ink text-volt flex items-center justify-center mx-auto mb-5 shadow-glow">
                    <i data-lucide="log-in" class="w-7 h-7"></i>
                </div>
                <h1 class="font-display text-3xl font-bold tracking-tight mb-2">Welcome back</h1>
                <p class="text-sm text-muted">Sign in to your account</p>
            </div>

            <?php if ($error): ?>
                <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 flex items-start gap-3">
                    <i data-lucide="alert-circle" class="w-5 h-5 text-red-600 shrink-0 mt-0.5"></i>
                    <p class="text-sm font-medium text-red-800"><?= e($error) ?></p>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-5">
                <?= csrf_field() ?>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-widest text-muted mb-2">Email</label>
                    <input type="email" name="email" required value="<?= e($email) ?>" placeholder="you@email.com"
                        class="w-full px-4 py-3.5 rounded-xl bg-paper border border-line text-sm focus:outline-none focus:border-ink focus:ring-4 focus:ring-signal/10 transition">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-widest text-muted mb-2">Password</label>
                    <input type="password" name="password" required placeholder="••••••••"
                        class="w-full px-4 py-3.5 rounded-xl bg-paper border border-line text-sm focus:outline-none focus:border-ink focus:ring-4 focus:ring-signal/10 transition">
                </div>

                <label class="flex items-center gap-2.5 text-sm cursor-pointer group">
                    <input type="checkbox" name="remember" value="1"
                        class="w-4 h-4 rounded border-line text-signal focus:ring-signal">
                    <span class="text-muted group-hover:text-ink transition">Keep me logged in for 30 days</span>
                </label>

                <button type="submit"
                    class="w-full flex items-center justify-center gap-3 py-4 rounded-2xl bg-ink text-white font-bold hover:bg-signal hover:text-ink transition-all duration-300 hover:shadow-glow pt-4">
                    Sign In <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </form>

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
                    Sign in with Google
                </a>
            </div>

            <div class="mt-8 pt-6 border-t border-line text-center">
                <p class="text-sm text-muted">
                    Don't have an account?
                    <a href="<?= $base_url ?>/register.php" class="font-bold text-signal hover:underline">Create one</a>
                </p>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/ufooter.php'; ?>