<?php
require_once __DIR__ . '/admin_panel/db.php';
require_once __DIR__ . '/admin_panel/csrf.php';

$base_url = BASE_URL;

if (!isset($_SESSION['otp_user_id'])) {
    header('Location: ' . $base_url . '/login.php');
    exit;
}

$error = '';
$info = '';

/* ✅ FIX #18: Check OTP attempt limit */
if (isset($_SESSION['otp_attempts']) && $_SESSION['otp_attempts'] >= 5) {
    $error = 'Too many failed attempts. Please request a new OTP or login again.';
}

/* ============================================================
   RESEND OTP HANDLER
   ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'resend_otp') {
    // Rate limiting for resend
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    if (!rate_limit_check("resend_otp_{$ip}", 3, 300)) { // 3 per 5 minutes
        $error = 'Too many resend attempts. Please wait before trying again.';
    } elseif (!csrf_verify()) {
        $error = 'Invalid request. Please try again.';
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id AND status = 'active' LIMIT 1");
            $stmt->execute([':id' => $_SESSION['otp_user_id']]);
            $user = $stmt->fetch();

            if (!$user) {
                $error = 'User not found.';
            } else {
                $otp = generate_otp();
                $expiry = date('Y-m-d H:i:s', strtotime('+5 minutes'));
                $pdo->prepare("UPDATE users SET otp_code = :otp, otp_expiry = :exp WHERE id = :id")
                    ->execute([':otp' => $otp, ':exp' => $expiry, ':id' => $user['id']]);

                send_otp_email($user['email'], $otp);
                $info = 'A new OTP has been sent to your email.';
                $_SESSION['last_otp_status'] = 'sent';
                $_SESSION['last_otp_dev_code'] = (getenv('APP_ENV') === 'local') ? $otp : null;

                // ✅ Reset attempt counter on resend
                $_SESSION['otp_attempts'] = 0;
            }
        } catch (PDOException $ex) {
            $error = 'Could not resend OTP. Please try again.';
        }
    }
}

/* ============================================================
   VERIFY OTP
   ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') !== 'resend_otp' && (!isset($_SESSION['otp_attempts']) || $_SESSION['otp_attempts'] < 5)) {
    if (!csrf_verify()) {
        $error = 'Invalid request. Please try again.';
    } else {
        $otp_input = trim($_POST['otp_code'] ?? '');
        $user_id = $_SESSION['otp_user_id'];

        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = :id AND status = 'active' LIMIT 1");
            $stmt->execute([':id' => $user_id]);
            $user = $stmt->fetch();

            if (!$user) {
                $error = 'User not found.';
            } elseif ($user['otp_code'] !== $otp_input) {
                // ✅ FIX #18: Increment attempt on fail
                $_SESSION['otp_attempts'] = ($_SESSION['otp_attempts'] ?? 0) + 1;
                $remaining = 5 - $_SESSION['otp_attempts'];
                $error = 'Invalid OTP code. ' . ($remaining > 0 ? "$remaining attempt(s) left." : 'Account temporarily locked.');
            } elseif (strtotime($user['otp_expiry']) < time()) {
                $error = 'OTP has expired. Please resend a new code.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int) $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];

                // Clear OTP attempts
                unset($_SESSION['otp_attempts']);

                if (!empty($_SESSION['otp_remember'])) {
                    $token = bin2hex(random_bytes(32));
                    $tokenHash = hash('sha256', $token); // ✅ FIX #19: Save hash
                    $pdo->prepare("UPDATE users SET remember_token = :t WHERE id = :id")->execute([':t' => $tokenHash, ':id' => $user['id']]);

                    setcookie('qg_remember', $token, [
                        'expires' => time() + (86400 * 30),
                        'path' => '/',
                        'httponly' => true,
                        'samesite' => 'Lax',
                    ]);
                }

                $pdo->prepare("UPDATE users SET otp_code = NULL, otp_expiry = NULL, last_login = NOW() WHERE id = :id")->execute([':id' => $user['id']]);

                unset($_SESSION['otp_user_id'], $_SESSION['otp_email'], $_SESSION['otp_remember'], $_SESSION['last_otp_status'], $_SESSION['last_otp_dev_code']);
                cart_merge_session_to_user();

                header('Location: ' . $base_url . '/index.php');
                exit;
            }
        } catch (PDOException $ex) {
            $error = 'Verification failed. Please try again.';
        }
    }
}

// ... নিচের HTML অংশ অপরিবর্তিত থাকবে ...

$devOtp = $_SESSION['last_otp_dev_code'] ?? null;
$otpStatus = $_SESSION['last_otp_status'] ?? null;

$page_title = 'Verify OTP — Quantum Gadget';
$current_page = 'login';
include __DIR__ . '/uheader.php';
?>

<main id="main" class="min-h-[85vh] py-16 lg:py-24 bg-paper flex items-center justify-center relative overflow-hidden">
    <div class="absolute inset-0 opacity-[0.03] pointer-events-none"
        style="background-image: linear-gradient(#0D0F12 1px, transparent 1px), linear-gradient(90deg, #0D0F12 1px, transparent 1px); background-size: 64px 64px;">
    </div>

    <div class="relative w-full max-w-md mx-auto px-4 sm:px-6">
        <div class="bg-white rounded-[32px] border border-line shadow-elevated p-8 lg:p-10 text-center">

            <div
                class="w-16 h-16 rounded-2xl bg-ink text-signal flex items-center justify-center mx-auto mb-5 shadow-glow">
                <i data-lucide="shield-check" class="w-7 h-7"></i>
            </div>

            <h1 class="font-display text-3xl font-bold tracking-tight mb-2">Check your email</h1>
            <p class="text-sm text-muted mb-8">We sent a 6-digit verification code to<br><strong
                    class="text-ink"><?= e($_SESSION['otp_email']) ?></strong></p>

            <?php if ($error): ?>
                <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200">
                    <p class="text-sm font-medium text-red-800"><?= e($error) ?></p>
                </div>
            <?php endif; ?>
            <?php if ($info): ?>
                <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200">
                    <p class="text-sm font-medium text-emerald-800"><?= e($info) ?></p>
                </div>
            <?php endif; ?>

            <?php if ($otpStatus === 'failed'): ?>
                <div class="mb-6 p-4 rounded-xl bg-orange-50 border border-orange-200 text-left">
                    <p class="text-xs font-bold text-orange-800 mb-1">⚠️ Email delivery may have failed</p>
                    <p class="text-xs text-orange-700">If you don't receive the email, check your spam folder or contact
                        support.</p>
                </div>
            <?php endif; ?>

            <?php if ($devOtp && APP_DEBUG): ?>
                <div class="mb-6 p-4 rounded-xl bg-yellow-50 border-2 border-dashed border-yellow-400 text-left">
                    <p class="text-[10px] font-bold uppercase tracking-widest text-yellow-800 mb-1">🔧 DEV MODE — OTP Code
                    </p>
                    <p class="font-mono text-2xl font-bold text-yellow-900 tracking-widest"><?= e($devOtp) ?></p>
                </div>
            <?php endif; ?>

            <form method="POST" class="space-y-5">
                <?= csrf_field() ?>
                <div>
                    <input type="text" name="otp_code" required maxlength="6" placeholder="123456"
                        autocomplete="one-time-code" inputmode="numeric" pattern="[0-9]{6}"
                        class="w-full text-center tracking-[0.5em] font-mono text-2xl px-4 py-4 rounded-xl bg-paper border border-line focus:outline-none focus:border-ink focus:ring-4 focus:ring-signal/10 transition">
                </div>

                <button type="submit"
                    class="w-full flex items-center justify-center gap-3 py-4 rounded-2xl bg-ink text-white font-bold hover:bg-signal hover:text-ink transition-all duration-300">
                    Verify & Login <i data-lucide="arrow-right" class="w-4 h-4"></i>
                </button>
            </form>

            <form method="POST" class="mt-4">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="resend_otp">
                <button type="submit"
                    class="text-sm font-bold text-signal hover:underline inline-flex items-center gap-1.5">
                    <i data-lucide="refresh-cw" class="w-4 h-4"></i> Resend OTP
                </button>
            </form>

            <div class="mt-8 pt-6 border-t border-line">
                <a href="<?= $base_url ?>/login.php"
                    class="inline-flex items-center gap-2 text-sm font-bold text-muted hover:text-signal transition">
                    <i data-lucide="arrow-left" class="w-4 h-4"></i> Back to Login
                </a>
            </div>
        </div>
    </div>
</main>

<?php include __DIR__ . '/ufooter.php'; ?>