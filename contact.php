<?php

require_once __DIR__ . '/admin_panel/db.php';
require_once __DIR__ . '/admin_panel/csrf.php'; // ✅ Added CSRF Helper

if (!function_exists('e')) {
    function e($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }
}

/* ============================================================
   LOAD PRODUCTS
   ============================================================ */
$stmt = $pdo->query("SELECT * FROM products WHERE status = 'active' ORDER BY id DESC");
$dbProducts = $stmt->fetchAll();

$byId = [];
foreach ($dbProducts as $p) {
    $byId[(int) $p['id']] = $p;
}
$products = $dbProducts;

/* ============================================================
   CART SESSION
   ============================================================ */
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

/* ============================================================
   CART AJAX HANDLER (Centralized)
   ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && in_array($_POST['action'], ['add', 'set', 'remove'], true)) {
    if (handle_cart_ajax())
        exit;
}

$cart_count = cart_payload()['count'];

/* ============================================================
   CONTACT FORM SUBMIT → INSERT INTO massegers
   ============================================================ */
$sent = false;
$form_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
    if (!csrf_verify()) { // ✅ CSRF Verification
        $form_error = 'Invalid request. Please refresh and try again.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if ($name === '' || $email === '' || $message === '') {
            $form_error = 'Please fill in name, email and message.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $form_error = 'Please enter a valid email address.';
        } else {
            try {
                $sql = "INSERT INTO massegers
                        (sender_name, sender_email, sender_phone, subject, message, read_status, replied, created_at)
                        VALUES
                        (:name, :email, :phone, :subject, :message, 0, 0, NOW())";
                $pdo->prepare($sql)->execute([
                    ':name' => $name,
                    ':email' => $email,
                    ':phone' => $phone,
                    ':subject' => $subject ?: 'General Inquiry',
                    ':message' => $message,
                ]);
                $sent = true;
            } catch (PDOException $ex) {
                $form_error = 'Could not send your message. Please try again.';
            }
        }
    }
}

/* ============================================================
   Variables for uheader.php
   ============================================================ */
$page_title = 'Contact — Quantum Gadget';
$page_desc = 'Get in touch with Quantum Gadget. Call, email, or drop us a message.';
$current_page = 'contact';

include __DIR__ . '/uheader.php';
?>

<style>
    .page-grid {
        background-image:
            linear-gradient(to right, rgba(13, 15, 18, .05) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(13, 15, 18, .05) 1px, transparent 1px);
        background-size: 64px 64px;
    }

    .form-input {
        width: 100%;
        padding: 1rem 1.25rem;
        background: #FFFFFF;
        border: 1.5px solid #CED2D8;
        border-radius: 14px;
        font-size: 0.9375rem;
        color: #0D0F12;
        transition: border-color .25s, box-shadow .25s, background .25s;
    }

    .form-input::placeholder {
        color: #5B616B;
        opacity: 0.7;
    }

    .form-input:hover {
        border-color: #8A8F98;
    }

    .form-input:focus {
        outline: none;
        border-color: #0D0F12;
        box-shadow: 0 0 0 4px rgba(255, 77, 26, .1);
    }

    .info-card {
        transition: transform .35s cubic-bezier(.2, .8, .2, 1), box-shadow .35s, border-color .3s, background .3s;
    }

    .info-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 20px 40px -20px rgba(13, 15, 18, .25);
        border-color: #0D0F12;
    }

    @keyframes spin {
        to {
            transform: rotate(360deg);
        }
    }

    .spin {
        animation: spin 22s linear infinite;
    }
</style>

<main id="main">

    <!-- ============ HERO ============ -->
    <section class="relative overflow-hidden border-b border-line">
        <div class="absolute inset-0 page-grid opacity-70 pointer-events-none"></div>
        <div
            class="absolute -top-40 -left-40 w-[560px] h-[560px] bg-signal/20 rounded-full blur-[130px] pointer-events-none">
        </div>
        <div
            class="absolute -top-40 -right-40 w-[560px] h-[560px] bg-volt/20 rounded-full blur-[130px] pointer-events-none">
        </div>

        <div class="relative max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24">
            <nav aria-label="Breadcrumb" class="mb-10">
                <ol
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/80 backdrop-blur border border-line shadow-soft text-sm">
                    <li><a href="index.php" class="text-muted hover:text-signal transition font-medium">Home</a></li>
                    <li><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-muted"></i></li>
                    <li class="font-semibold text-ink" aria-current="page">Contact</li>
                </ol>
            </nav>

            <div class="grid lg:grid-cols-12 gap-12 lg:gap-16 items-center">
                <div class="lg:col-span-6">
                    <span
                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-ink text-white text-xs font-bold tracking-widest uppercase mb-6 shadow-elevated">
                        <span class="w-1.5 h-1.5 rounded-full bg-signal animate-pulse"></span>
                        Get in Touch
                    </span>

                    <h1
                        class="font-display text-6xl sm:text-7xl lg:text-8xl xl:text-9xl font-bold tracking-tighter leading-[.86] text-ink">
                        Let's<br>
                        <span class="relative inline-block">
                            talk.
                            <svg class="absolute -bottom-2 lg:-bottom-4 left-0 w-full" viewBox="0 0 300 20"
                                preserveAspectRatio="none" aria-hidden="true">
                                <path d="M2,15 Q150,-5 298,12" stroke="#FF4D1A" stroke-width="4" fill="none"
                                    stroke-linecap="round" />
                            </svg>
                        </span>
                    </h1>

                    <p class="text-muted text-lg lg:text-xl mt-10 max-w-xl leading-relaxed">
                        Questions, feedback, bulk orders — whatever it is, we reply fast. Pick a channel below or drop
                        us a message.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 mt-8">
                        <a href="#contact-form"
                            class="group inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-ink text-white font-bold text-sm hover:bg-signal hover:text-ink transition-all duration-300">
                            <i data-lucide="send" class="w-4 h-4"></i>
                            Send a message
                            <i data-lucide="arrow-right" class="w-4 h-4 group-hover:translate-x-1 transition"></i>
                        </a>
                        <button type="button" onclick="openChat()"
                            class="inline-flex items-center gap-2 px-6 py-3.5 rounded-full bg-white border border-line text-ink font-bold text-sm hover:border-ink transition-all duration-300">
                            <i data-lucide="sparkles" class="w-4 h-4 text-signal"></i>
                            Chat with AI
                        </button>
                    </div>

                    <div class="mt-10 flex flex-wrap items-center gap-6">
                        <div class="flex items-center gap-4">
                            <div class="flex -space-x-3">
                                <div
                                    class="w-11 h-11 rounded-full bg-signal text-ink flex items-center justify-center font-bold text-sm border-2 border-white shadow-md">
                                    RA</div>
                                <div
                                    class="w-11 h-11 rounded-full bg-ink text-signal flex items-center justify-center font-bold text-sm border-2 border-white shadow-md">
                                    NJ</div>
                                <div
                                    class="w-11 h-11 rounded-full bg-volt text-ink flex items-center justify-center font-bold text-sm border-2 border-white shadow-md">
                                    SH</div>
                            </div>
                            <div>
                                <p class="text-sm font-bold leading-tight">Trusted by 10K+</p>
                                <p class="text-xs text-muted">happy customers</p>
                            </div>
                        </div>
                        <div class="hidden sm:block w-px h-10 bg-line"></div>
                        <div class="hidden sm:flex items-center gap-2">
                            <div class="flex gap-0.5">
                                <?php for ($i = 0; $i < 5; $i++): ?><i data-lucide="star"
                                        class="w-4 h-4 fill-signal text-signal"></i><?php endfor; ?>
                            </div>
                            <span class="text-sm font-bold">4.9</span>
                            <span class="text-xs text-muted">avg rating</span>
                        </div>
                    </div>
                </div>

                <!-- Info Panel -->
                <div class="lg:col-span-6 relative">
                    <div class="relative">
                        <div
                            class="absolute -inset-8 bg-gradient-to-br from-signal/20 via-volt/15 to-transparent rounded-[48px] blur-3xl pointer-events-none">
                        </div>

                        <div class="relative rounded-[32px] bg-white border border-line p-6 lg:p-8 shadow-elevated">
                            <div class="flex items-center justify-between pb-6 mb-6 border-b border-line">
                                <div class="flex items-center gap-3">
                                    <div class="relative">
                                        <div
                                            class="w-11 h-11 rounded-2xl bg-signal text-ink flex items-center justify-center">
                                            <i data-lucide="headphones" class="w-5 h-5"></i>
                                        </div>
                                        <span
                                            class="absolute -bottom-0.5 -right-0.5 w-3.5 h-3.5 bg-emerald-500 rounded-full border-2 border-white"></span>
                                    </div>
                                    <div>
                                        <p class="font-bold text-base leading-tight">Support team online</p>
                                        <p class="text-xs text-muted flex items-center gap-1.5"><span
                                                class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>Ready
                                            to reply now</p>
                                    </div>
                                </div>
                                <span
                                    class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-[10px] font-bold uppercase tracking-wider text-emerald-700">Live</span>
                            </div>

                            <div class="grid grid-cols-2 gap-4 mb-6">
                                <div class="rounded-2xl bg-paper border border-line p-5">
                                    <i data-lucide="zap" class="w-4 h-4 text-signal mb-3"></i>
                                    <p class="font-display text-3xl font-bold tnum leading-none mb-1.5">&lt;2h</p>
                                    <p class="text-[10px] text-muted font-bold tracking-widest uppercase">Reply time</p>
                                </div>
                                <div class="rounded-2xl bg-paper border border-line p-5">
                                    <i data-lucide="clock" class="w-4 h-4 text-signal mb-3"></i>
                                    <p class="font-display text-3xl font-bold tnum leading-none mb-1.5">24/7</p>
                                    <p class="text-[10px] text-muted font-bold tracking-widest uppercase">Support</p>
                                </div>
                            </div>

                            <div class="space-y-2">
                                <a href="tel:+8801887836268"
                                    class="group flex items-center gap-3 p-3 rounded-xl hover:bg-paper transition">
                                    <div
                                        class="w-9 h-9 rounded-lg bg-ink text-white flex items-center justify-center shrink-0 group-hover:bg-signal group-hover:text-ink transition">
                                        <i data-lucide="phone" class="w-4 h-4"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-[10px] font-bold uppercase tracking-widest text-muted">Call us
                                        </p>
                                        <p class="font-semibold text-sm truncate">+880 1887-836268</p>
                                    </div>
                                    <i data-lucide="arrow-up-right"
                                        class="w-4 h-4 text-muted group-hover:text-signal transition shrink-0"></i>
                                </a>
                                <a href="mailto:abdullahallsifat94@gmail.com"
                                    class="group flex items-center gap-3 p-3 rounded-xl hover:bg-paper transition">
                                    <div
                                        class="w-9 h-9 rounded-lg bg-ink text-white flex items-center justify-center shrink-0 group-hover:bg-signal group-hover:text-ink transition">
                                        <i data-lucide="mail" class="w-4 h-4"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-[10px] font-bold uppercase tracking-widest text-muted">Email</p>
                                        <p class="font-semibold text-sm truncate">abdullahallsifat94@gmail.com</p>
                                    </div>
                                    <i data-lucide="arrow-up-right"
                                        class="w-4 h-4 text-muted group-hover:text-signal transition shrink-0"></i>
                                </a>
                                <a href="#"
                                    class="group flex items-center gap-3 p-3 rounded-xl hover:bg-paper transition">
                                    <div
                                        class="w-9 h-9 rounded-lg bg-ink text-white flex items-center justify-center shrink-0 group-hover:bg-signal group-hover:text-ink transition">
                                        <i data-lucide="map-pin" class="w-4 h-4"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-[10px] font-bold uppercase tracking-widest text-muted">Visit us
                                        </p>
                                        <p class="font-semibold text-sm truncate">Rajshahi, Bangladesh</p>
                                    </div>
                                    <i data-lucide="arrow-up-right"
                                        class="w-4 h-4 text-muted group-hover:text-signal transition shrink-0"></i>
                                </a>
                            </div>

                            <div class="pt-6 mt-6 border-t border-line flex items-center justify-between">
                                <p class="text-xs text-muted">Average response in under 2 hours</p>

                            </div>
                        </div>

                        <div
                            class="absolute -bottom-4 -left-4 hidden sm:flex items-center gap-2 px-4 py-2.5 rounded-full bg-signal text-ink font-bold text-xs shadow-glow">
                            <span class="w-1.5 h-1.5 rounded-full bg-ink animate-pulse"></span>
                            Reply in ~45 min
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ============ CONTACT GRID ============ -->
    <section class="py-20 lg:py-28">
        <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-12 gap-10 lg:gap-14">

                <!-- LEFT — info cards -->
                <div class="lg:col-span-5 lg:sticky lg:top-32 lg:self-start">
                    <div class="mb-10">
                        <span
                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-signal text-ink text-xs font-bold tracking-widest uppercase mb-5 shadow-soft">
                            <i data-lucide="map-pin" class="w-3.5 h-3.5"></i>
                            Contact Info
                        </span>
                        <h2
                            class="font-display text-5xl lg:text-6xl font-bold tracking-tighter leading-[.9] mb-5 text-ink">
                            Reach us<br>anywhere.</h2>
                        <p class="text-muted text-base leading-relaxed max-w-md">Prefer to talk directly? Use one of
                            these channels — we're always reachable.</p>
                    </div>

                    <div class="space-y-3">
                        <?php
                        $infos = [
                            ['icon' => 'phone', 'label' => 'Call us', 'value' => '01887836268', 'href' => 'tel:+8801887836268', 'tag' => 'Fastest'],
                            ['icon' => 'mail', 'label' => 'Email', 'value' => 'abdullahallsifat94@gmail.com', 'href' => 'mailto:abdullahallsifat94@gmail.com', 'tag' => null],
                            ['icon' => 'message-square', 'label' => 'WhatsApp', 'value' => '01887836268', 'href' => 'https://wa.me/8801887836268', 'tag' => null],
                            ['icon' => 'map-pin', 'label' => 'Visit us', 'value' => 'Rajshahi, Bangladesh', 'href' => '#', 'tag' => null],
                            ['icon' => 'clock', 'label' => 'Hours', 'value' => 'Sat–Thu · 9 AM – 12 AM', 'href' => null, 'tag' => null],
                        ];
                        foreach ($infos as $info):
                            if (!empty($info['href'])):
                                ?>
                                <a href="<?= e($info['href']) ?>"
                                    class="info-card group flex items-center gap-5 p-5 rounded-2xl bg-white border border-line">
                                    <div
                                        class="w-12 h-12 rounded-2xl bg-ink text-white flex items-center justify-center shrink-0 group-hover:bg-signal group-hover:text-ink transition-all duration-300 shadow-md">
                                        <i data-lucide="<?= e($info['icon']) ?>" class="w-5 h-5"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 mb-1">
                                            <p class="text-[10px] text-muted font-bold uppercase tracking-widest">
                                                <?= e($info['label']) ?>
                                            </p>
                                            <?php if ($info['tag']): ?>
                                                <span
                                                    class="text-[9px] px-2 py-0.5 rounded-full bg-signal text-ink font-bold uppercase tracking-widest"><?= e($info['tag']) ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <p class="font-bold text-base truncate"><?= e($info['value']) ?></p>
                                    </div>
                                    <div
                                        class="w-9 h-9 rounded-full bg-paper flex items-center justify-center shrink-0 group-hover:bg-ink group-hover:text-white transition-all duration-300">
                                        <i data-lucide="arrow-up-right"
                                            class="w-4 h-4 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5"></i>
                                    </div>
                                </a>
                            <?php else: ?>
                                <div
                                    class="info-card group flex items-center gap-5 p-5 rounded-2xl bg-white border border-line">
                                    <div
                                        class="w-12 h-12 rounded-2xl bg-ink text-white flex items-center justify-center shrink-0 shadow-md">
                                        <i data-lucide="<?= e($info['icon']) ?>" class="w-5 h-5"></i>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 mb-1">
                                            <p class="text-[10px] text-muted font-bold uppercase tracking-widest">
                                                <?= e($info['label']) ?>
                                            </p>
                                        </div>
                                        <p class="font-bold text-base truncate"><?= e($info['value']) ?></p>
                                    </div>
                                </div>
                            <?php endif;
                        endforeach; ?>
                    </div>

                    <div class="mt-10 pt-8 border-t border-line">
                        <p class="text-[10px] font-bold tracking-widest uppercase text-muted mb-4">Follow us</p>
                        <div class="flex items-center gap-3">
                            <a href="#" aria-label="Facebook"
                                class="w-11 h-11 rounded-2xl bg-white border border-line flex items-center justify-center hover:bg-ink hover:text-white hover:border-ink hover:-translate-y-1 transition-all duration-300">
                                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z" />
                                </svg>
                            </a>
                            <a href="#" aria-label="Instagram"
                                class="w-11 h-11 rounded-2xl bg-white border border-line flex items-center justify-center hover:bg-ink hover:text-white hover:border-ink hover:-translate-y-1 transition-all duration-300">
                                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect width="20" height="20" x="2" y="2" rx="5" ry="5" />
                                    <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" />
                                    <line x1="17.5" x2="17.51" y1="6.5" y2="6.5" />
                                </svg>
                            </a>
                            <a href="#" aria-label="YouTube"
                                class="w-11 h-11 rounded-2xl bg-white border border-line flex items-center justify-center hover:bg-ink hover:text-white hover:border-ink hover:-translate-y-1 transition-all duration-300">
                                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path
                                        d="M2.5 17a24.12 24.12 0 0 1 0-10 2 2 0 0 1 1.4-1.4 49.56 49.56 0 0 1 16.2 0A2 2 0 0 1 21.5 7a24.12 24.12 0 0 1 0 10 2 2 0 0 1-1.4 1.4 49.55 49.55 0 0 1-16.2 0A2 2 0 0 1 2.5 17" />
                                    <path d="m10 15 5-3-5-3z" />
                                </svg>
                            </a>
                            <a href="#" aria-label="TikTok"
                                class="w-11 h-11 rounded-2xl bg-white border border-line flex items-center justify-center hover:bg-ink hover:text-white hover:border-ink hover:-translate-y-1 transition-all duration-300">
                                <svg viewBox="0 0 24 24" class="w-4 h-4" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M9 12a4 4 0 1 0 4 4V4a5 5 0 0 0 5 5" />
                                </svg>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- RIGHT — form -->
                <div class="lg:col-span-7">
                    <div class="relative">
                        <div
                            class="absolute -inset-6 bg-gradient-to-br from-signal/20 via-volt/15 to-transparent rounded-[44px] blur-3xl pointer-events-none">
                        </div>

                        <div id="contact-form"
                            class="relative rounded-[32px] bg-white border border-line p-8 lg:p-10 shadow-elevated">
                            <div class="flex items-start gap-4 mb-10 pb-8 border-b border-line">
                                <div
                                    class="w-14 h-14 rounded-2xl bg-signal text-ink flex items-center justify-center shrink-0 shadow-glow">
                                    <i data-lucide="send" class="w-6 h-6"></i>
                                </div>
                                <div class="flex-1">
                                    <h3 class="font-display font-bold text-3xl tracking-tight leading-tight mb-1">Send
                                        us a message</h3>
                                    <p class="text-sm text-muted">We'll get back within 2 hours — usually faster.</p>
                                </div>
                                <div
                                    class="hidden sm:flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-50 border border-emerald-200">
                                    <span class="relative flex w-1.5 h-1.5">
                                        <span class="absolute inset-0 rounded-full bg-emerald-500 animate-ping"></span>
                                        <span class="relative w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    </span>
                                    <span
                                        class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Online</span>
                                </div>
                            </div>

                            <?php if ($sent): ?>
                                <div
                                    class="flex items-start gap-4 p-5 rounded-2xl bg-emerald-50 border border-emerald-200 mb-6">
                                    <div
                                        class="w-10 h-10 rounded-full bg-emerald-500 text-white flex items-center justify-center shrink-0">
                                        <i data-lucide="check" class="w-5 h-5"></i>
                                    </div>
                                    <div>
                                        <p class="font-bold text-emerald-800">Message sent successfully!</p>
                                        <p class="text-sm text-emerald-700/80 mt-0.5">We'll reply to your email within 2
                                            hours. Thanks for reaching out!</p>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($form_error): ?>
                                <div class="flex items-start gap-4 p-5 rounded-2xl bg-red-50 border border-red-200 mb-6">
                                    <i data-lucide="alert-circle" class="w-5 h-5 text-red-600 shrink-0 mt-0.5"></i>
                                    <p class="text-sm text-red-800 font-medium"><?= e($form_error) ?></p>
                                </div>
                            <?php endif; ?>

                            <form method="POST" class="space-y-5">
                                <?= csrf_field() ?> <!-- ✅ Added CSRF Token -->

                                <div class="grid sm:grid-cols-2 gap-5">
                                    <div>
                                        <label for="name"
                                            class="block text-xs font-bold uppercase tracking-widest text-muted mb-2">Full
                                            Name</label>
                                        <input id="name" name="name" type="text" placeholder="Rahim Ahmed" required
                                            class="form-input">
                                    </div>
                                    <div>
                                        <label for="email"
                                            class="block text-xs font-bold uppercase tracking-widest text-muted mb-2">Email
                                            Address</label>
                                        <input id="email" name="email" type="email" placeholder="you@email.com" required
                                            class="form-input">
                                    </div>
                                </div>

                                <div class="grid sm:grid-cols-2 gap-5">
                                    <div>
                                        <label for="phone"
                                            class="block text-xs font-bold uppercase tracking-widest text-muted mb-2">Phone
                                            <span
                                                class="opacity-60 normal-case tracking-normal font-medium">(optional)</span></label>
                                        <input id="phone" name="phone" type="tel" placeholder="+880 1XXX-XXXXXX"
                                            class="form-input">
                                    </div>
                                    <div>
                                        <label for="subject"
                                            class="block text-xs font-bold uppercase tracking-widest text-muted mb-2">Subject</label>
                                        <select id="subject" name="subject" required
                                            class="form-input cursor-pointer appearance-none bg-white">
                                            <option value="">Choose a topic</option>
                                            <option>General Inquiry</option>
                                            <option>Order Support</option>
                                            <option>Warranty Claim</option>
                                            <option>Bulk / Corporate Order</option>
                                            <option>Reseller Partnership</option>
                                            <option>Feedback</option>
                                        </select>
                                    </div>
                                </div>

                                <div>
                                    <label for="message"
                                        class="block text-xs font-bold uppercase tracking-widest text-muted mb-2">Message</label>
                                    <textarea id="message" name="message" rows="6"
                                        placeholder="Tell us how we can help..." required
                                        class="form-input resize-none"></textarea>
                                </div>

                                <button type="submit"
                                    class="group w-full flex items-center justify-center gap-3 px-6 py-4 rounded-2xl bg-ink text-white font-bold hover:bg-signal hover:text-ink transition-all duration-300 hover:shadow-glow">
                                    <span class="flex items-center gap-3">
                                        <i data-lucide="send" class="w-5 h-5"></i>
                                        Send Message
                                    </span>
                                    <i data-lucide="arrow-right"
                                        class="w-4 h-4 group-hover:translate-x-1 transition"></i>
                                </button>

                                <p class="text-xs text-muted text-center">
                                    By submitting, you agree to our <a href="#"
                                        class="text-ink font-semibold hover:text-signal underline underline-offset-2">Privacy
                                        Policy</a>.
                                </p>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ============ MAP + QUICK ACTIONS ============ -->
    <section class="pb-20 lg:pb-28">
        <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-12 gap-6">

                <!-- Map -->
                <div class="lg:col-span-8">
                    <div class="relative overflow-hidden rounded-[28px] border border-line bg-ink shadow-elevated">
                        <div
                            class="absolute top-0 left-0 right-0 z-20 flex items-center justify-between p-4 lg:p-5 pointer-events-none">
                            <div
                                class="pointer-events-auto flex items-center gap-2 px-4 py-2.5 rounded-full bg-signal text-ink font-bold text-xs shadow-glow">
                                <i data-lucide="map-pin" class="w-3.5 h-3.5"></i>
                                Our Location
                            </div>
                            <div class="pointer-events-auto flex items-center gap-2">
                                <a href="https://maps.google.com" target="_blank" rel="noopener"
                                    class="w-10 h-10 rounded-full bg-white/95 backdrop-blur border border-line flex items-center justify-center hover:bg-white transition shadow-md">
                                    <i data-lucide="external-link" class="w-4 h-4"></i>
                                </a>
                                <a href="https://maps.google.com" target="_blank" rel="noopener"
                                    class="w-10 h-10 rounded-full bg-white/95 backdrop-blur border border-line flex items-center justify-center hover:bg-white transition shadow-md">
                                    <i data-lucide="maximize-2" class="w-4 h-4"></i>
                                </a>
                            </div>
                        </div>

                        <!-- Map Embed: Rajshahi -->
                        <iframe
                            src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d116833.83232301292!2d88.53943885!3d24.3745395!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x39fbefa96a38d031%3A0x10f93a950ed6da0a!2sRajshahi!5e0!3m2!1sen!2sbd!4v1710000000000!5m2!1sen!2sbd"
                            class="w-full block"
                            style="border:0; filter: grayscale(100%) invert(92%) contrast(85%); height: 480px;"
                            allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade">
                        </iframe>

                        <div class="relative bg-white border-t border-line p-6 lg:p-7">
                            <div class="flex flex-col sm:flex-row sm:items-center gap-6">
                                <div class="flex items-start gap-4 flex-1 min-w-0">
                                    <div
                                        class="w-14 h-14 rounded-2xl bg-ink text-signal flex items-center justify-center shrink-0">
                                        <i data-lucide="building-2" class="w-6 h-6"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-display font-bold text-lg lg:text-xl leading-tight mb-1">Quantum
                                            Gadget HQ</p>
                                        <p class="text-xs text-muted mb-3">Our flagship store &amp; office</p>
                                        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm text-muted">
                                            <span class="inline-flex items-center gap-1.5"><i data-lucide="map-pin"
                                                    class="w-3.5 h-3.5 text-signal"></i>Rajshahi, Bangladesh</span>
                                            <span class="inline-flex items-center gap-1.5"><i data-lucide="clock"
                                                    class="w-3.5 h-3.5 text-signal"></i>Sat–Thu · 9 AM – 12 AM</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center gap-3 shrink-0">
                                    <a href="tel:+8801887836268"
                                        class="group inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-paper border border-line hover:border-ink transition font-bold text-sm">
                                        <i data-lucide="phone" class="w-4 h-4"></i>
                                        <span class="hidden sm:inline">Call</span>
                                    </a>
                                    <a href="https://maps.google.com/?q=Rajshahi,Bangladesh" target="_blank"
                                        rel="noopener"
                                        class="group inline-flex items-center gap-2 px-5 py-3 rounded-xl bg-ink text-white hover:bg-signal hover:text-ink transition font-bold text-sm">
                                        Get directions
                                        <i data-lucide="arrow-right"
                                            class="w-4 h-4 group-hover:translate-x-1 transition"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick actions -->
                <div class="lg:col-span-4 flex">
                    <div class="w-full flex flex-col gap-6">
                        <button type="button" onclick="openChat()"
                            class="group relative overflow-hidden rounded-[28px] bg-signal text-ink p-7 text-left hover:shadow-glow transition-all duration-300 flex-1">
                            <div class="absolute -top-16 -right-16 w-48 h-48 bg-white/30 rounded-full blur-3xl"></div>
                            <div class="absolute inset-0 opacity-10"
                                style="background-image: radial-gradient(circle, #0D0F12 1.5px, transparent 1.5px); background-size: 24px 24px;">
                            </div>

                            <div class="relative flex flex-col h-full justify-between min-h-[180px]">
                                <div class="flex items-start justify-between mb-6">
                                    <div
                                        class="w-12 h-12 rounded-2xl bg-ink text-signal flex items-center justify-center group-hover:rotate-[-8deg] transition-all duration-500 shadow-lg">
                                        <i data-lucide="sparkles" class="w-5 h-5"></i>
                                    </div>
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-ink/15 text-[10px] font-bold uppercase tracking-wider">
                                        <span class="w-1.5 h-1.5 rounded-full bg-ink animate-pulse"></span>Live
                                    </span>
                                </div>
                                <div>
                                    <h3 class="font-display font-bold text-2xl lg:text-3xl tracking-tight mb-2">Chat
                                        with AI</h3>
                                    <p class="text-sm text-ink/70 mb-4">Instant answers — 24/7. No waiting.</p>
                                    <div class="flex items-center gap-2 font-bold text-sm">
                                        Start now <i data-lucide="arrow-right"
                                            class="w-4 h-4 group-hover:translate-x-1 transition"></i>
                                    </div>
                                </div>
                            </div>
                        </button>

                        <a href="support.php"
                            class="group relative overflow-hidden rounded-[28px] bg-white border border-line p-7 hover:shadow-elevated hover:border-ink transition-all duration-300 flex-1">
                            <div class="relative flex flex-col h-full justify-between min-h-[180px]">
                                <div class="flex items-start justify-between mb-6">
                                    <div
                                        class="w-12 h-12 rounded-2xl bg-ink text-white flex items-center justify-center group-hover:bg-signal group-hover:text-ink transition-all duration-500 group-hover:rotate-[-8deg] shadow-md">
                                        <i data-lucide="help-circle" class="w-5 h-5"></i>
                                    </div>
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-paper text-[10px] font-bold uppercase tracking-wider text-muted">Self-serve</span>
                                </div>
                                <div>
                                    <h3 class="font-display font-bold text-2xl lg:text-3xl tracking-tight mb-2">Help
                                        Center</h3>
                                    <p class="text-sm text-muted mb-4">Browse FAQs &amp; guides.</p>
                                    <div class="flex items-center gap-2 font-bold text-sm text-signal">
                                        Explore <i data-lucide="arrow-right"
                                            class="w-4 h-4 group-hover:translate-x-1 transition"></i>
                                    </div>
                                </div>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
    window.CART_ENDPOINT = 'contact.php';
    window.FREE_SHIP = <?= FREE_SHIP ?>;
    window.PRODUCTS = <?= json_encode(array_values($dbProducts), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

    window.openChat = function () {
        const panel = document.getElementById('chatPanel');
        const fab = document.getElementById('chatLauncher');
        if (!panel || !fab) return;
        if (panel.hasAttribute('hidden')) {
            panel.removeAttribute('hidden');
            fab.setAttribute('aria-expanded', 'true');
            document.getElementById('chatInput')?.focus();
        }
    };
</script>

<?php include __DIR__ . '/ufooter.php'; ?>