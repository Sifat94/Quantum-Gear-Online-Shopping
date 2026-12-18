<?php
/* ============================================================
   uheader.php — Shared header (SECURE + THEME PRESERVED)
   ============================================================ */

require_once __DIR__ . '/admin_panel/db.php';
require_once __DIR__ . '/admin_panel/csrf.php';

/* Defaults */
$page_title = $page_title ?? 'Quantum Gadget — Premium Gadget Store';
$page_desc = $page_desc ?? "Quantum Gadget — Bangladesh's premium gadget store.";
$current_page = $current_page ?? 'home';

/* Cart snapshot */
$__cart = cart_payload();
$cart_count = (int) $__cart['count'];

/* Auth Check */
$loggedInUser = is_logged_in() ? current_user() : null;

/* Notification Count */
$unreadNotif = 0;
if ($loggedInUser) {
    try {
        $stmtNotif = $pdo->prepare("SELECT COUNT(*) FROM user_notifications WHERE user_id = :uid AND is_read = 0");
        $stmtNotif->execute([':uid' => $loggedInUser['id']]);
        $unreadNotif = (int) $stmtNotif->fetchColumn();
    } catch (Exception $e) {
        $unreadNotif = 0;
    }
}

/* Nav categories */
$nav = [
    ['Smartwatches', 'smartwatches', 'watch'],
    ['Earbuds', 'earbuds', 'headphones'],
    ['Power Banks', 'power-banks', 'battery-charging'],
    ['Gaming Gear', 'gaming-gear', 'gamepad-2'],
    ['Chargers', 'chargers', 'plug-zap'],
];

if (!function_exists('e')) {
    function e($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }
}

$base_url = BASE_URL;

if (!isset($products) || !is_array($products)) {
    $products = [];
    try {
        $stmtF = $pdo->query("SELECT * FROM products WHERE status = 'active' ORDER BY id DESC LIMIT 50");
        $products = $stmtF->fetchAll();
    } catch (Exception $e) {
    }
}

/* ✅ Compare Count লোড করা */
$cmp_count = 0;
try {
    $cmp_uid = $_SESSION['user_id'] ?? null;
    $cmp_sid = session_id();
    $cmp_sql = $cmp_uid ? "SELECT COUNT(*) FROM compare_list WHERE user_id = :uid" : "SELECT COUNT(*) FROM compare_list WHERE session_id = :sid AND user_id IS NULL";
    $cmp_stmt = $pdo->prepare($cmp_sql);
    $cmp_stmt->execute($cmp_uid ? [':uid' => $cmp_uid] : [':sid' => $cmp_sid]);
    $cmp_count = (int) $cmp_stmt->fetchColumn();
} catch (Exception $e) {
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">

    <title><?= e($page_title) ?></title>
    <meta name="description" content="<?= e($page_desc) ?>" />
    <link rel="icon" type="image/png" href="<?= $base_url ?>/Images/QG_favicon.png">

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,400..800&family=Hind+Siliguri:wght@500;600&family=Instrument+Sans:wght@400..700&display=swap"
        rel="stylesheet">
    <script src="https://unpkg.com/lucide@0.462.0"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ink: { DEFAULT: '#0D0F12', 2: '#171A1F', 3: '#23272E' },
                        paper: '#ECEEF1', card: '#F8F9FB', line: '#CED2D8',
                        signal: '#FF4D1A', volt: '#00D4FF', muted: '#5B616B',
                    },
                    fontFamily: {
                        sans: ['"Instrument Sans"', '"Hind Siliguri"', 'sans-serif'],
                        display: ['"Bricolage Grotesque"', '"Hind Siliguri"', 'sans-serif'],
                    },
                    boxShadow: {
                        soft: '0 1px 2px rgba(13,15,18,.06), 0 4px 16px -8px rgba(13,15,18,.12)',
                        elevated: '0 20px 60px -20px rgba(13,15,18,.25)',
                        glow: '0 0 40px -8px rgba(255,77,26,.4)',
                    }
                }
            }
        }
    </script>

    <style>
        html {
            scroll-behavior: smooth;
        }

        body {
            background: #ECEEF1;
            color: #0D0F12;
        }

        :focus-visible {
            outline: 2px solid #FF4D1A;
            outline-offset: 2px;
            border-radius: 6px;
        }

        .tnum {
            font-variant-numeric: tabular-nums;
        }

        .hero-grid {
            background: radial-gradient(55% 60% at 6% 0%, rgba(255, 77, 26, .16), transparent 70%), radial-gradient(50% 55% at 96% 8%, rgba(0, 212, 255, .18), transparent 70%);
        }

        .h-scroll {
            display: flex;
            gap: 1rem;
            overflow-x: auto;
            scroll-snap-type: x mandatory;
            scrollbar-width: none;
            padding: .5rem .5rem 1.75rem;
            margin: -.5rem -.5rem -.75rem;
        }

        .h-scroll::-webkit-scrollbar {
            display: none;
        }

        .h-scroll>* {
            scroll-snap-align: start;
            flex-shrink: 0;
        }

        .slide {
            opacity: 0;
            visibility: hidden;
            transition: opacity .7s ease, visibility .7s;
        }

        .slide.is-active {
            opacity: 1;
            visibility: visible;
        }

        .slide img {
            transform: scale(1.07);
            transition: transform 7s cubic-bezier(.2, .6, .2, 1);
        }

        .slide.is-active img {
            transform: scale(1);
        }

        .dot {
            transition: width .3s, background .3s;
        }

        .dot[aria-current="true"] {
            width: 28px;
            background: #FF4D1A;
        }

        .tab-btn {
            color: #5B616B;
            transition: background .25s, color .25s;
        }

        .tab-btn[aria-pressed="true"] {
            background: #0D0F12;
            color: #fff;
        }

        .pcard[hidden] {
            display: none;
        }

        #overlay {
            transition: opacity .3s;
        }

        #cartDrawer {
            transition: transform .35s cubic-bezier(.2, .8, .2, 1);
        }

        .modal-card {
            animation: pop .3s cubic-bezier(.2, .8, .2, 1) both;
        }

        @keyframes pop {
            from {
                opacity: 0;
                transform: translateY(12px) scale(.97);
            }

            to {
                opacity: 1;
                transform: none;
            }
        }

        .toast {
            animation: pop .3s both;
        }

        .wordmark {
            font-size: clamp(3.5rem, 15vw, 15rem);
            line-height: .8;
            letter-spacing: -0.05em;
            color: rgba(255, 255, 255, .06);
        }

        .announce-track {
            display: flex;
            animation: marquee-slow 38s linear infinite;
        }

        .announce-track:hover {
            animation-play-state: paused;
        }

        @keyframes marquee-slow {
            from {
                transform: translateX(0);
            }

            to {
                transform: translateX(-50%);
            }
        }

        .announce-item {
            display: flex;
            align-items: center;
            gap: 1.25rem;
            padding: 0 1.5rem;
            white-space: nowrap;
            font-size: .75rem;
            font-weight: 600;
            letter-spacing: .04em;
            text-transform: uppercase;
        }

        @media (min-width: 640px) {
            .announce-item {
                font-size: .8125rem;
                gap: 1.5rem;
                padding: 0 2rem;
            }
        }

        .announce-item .sep {
            width: 5px;
            height: 5px;
            border-radius: 9999px;
            background: rgba(255, 255, 255, .25);
            flex-shrink: 0;
        }

        .announce-item .icon {
            opacity: .5;
            width: 14px;
            height: 14px;
        }

        #backToTop {
            transition: opacity .3s, transform .3s, visibility .3s;
        }

        #backToTop.hidden-btn {
            opacity: 0;
            visibility: hidden;
            transform: translateY(16px);
            pointer-events: none;
        }

        .user-dropdown:hover .user-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .user-menu {
            opacity: 0;
            visibility: hidden;
            transform: translateY(10px);
            transition: all 0.3s ease;
        }

        .nav-island {
            position: relative;
            box-shadow: 0 18px 50px -20px rgba(13, 15, 18, .6);
        }

        .nav-island::before {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            padding: 1px;
            background: linear-gradient(115deg, rgba(255, 77, 26, .75), rgba(255, 255, 255, .07) 30%, rgba(255, 255, 255, .07) 70%, rgba(0, 212, 255, .75));
            -webkit-mask: linear-gradient(#000 0 0) content-box, linear-gradient(#000 0 0);
            -webkit-mask-composite: xor;
            mask: linear-gradient(#000 0 0) content-box exclude, linear-gradient(#000 0 0);
            pointer-events: none;
        }

        .nav-sub {
            display: none;
        }

        @media (min-width: 1024px) {
            .nav-sub {
                display: grid;
                grid-template-rows: 1fr;
                transition: grid-template-rows .35s cubic-bezier(.2, .8, .2, 1), opacity .25s;
            }

            #siteHeader.is-scrolled .nav-sub {
                grid-template-rows: 0fr;
                opacity: 0;
            }
        }

        .nav-sub>div {
            min-height: 0;
            overflow: hidden;
        }

        .user-dropdown:focus-within .user-menu {
            opacity: 1;
            visibility: visible;
            transform: translateY(0);
        }

        .cat-pill[aria-current="page"] {
            background: #fff;
            color: #0D0F12;
        }

        .cat-pill[aria-current="page"] svg {
            color: #FF4D1A;
        }

        .qv-glow {
            background: radial-gradient(60% 60% at 20% 10%, rgba(255, 77, 26, .35), transparent 70%), radial-gradient(55% 55% at 90% 95%, rgba(0, 212, 255, .30), transparent 70%);
        }

        @media (prefers-reduced-motion: reduce) {
            .nav-sub {
                transition: none;
            }

            .modal-card,
            .toast {
                animation: none;
            }
        }
    </style>
</head>

<body class="bg-paper text-ink font-sans antialiased overflow-x-hidden">

    <!-- ✅ Compare Floating Bar -->
    <div id="compareBar"
        class="fixed bottom-24 md:bottom-6 left-1/2 -translate-x-1/2 z-[80] <?= $cmp_count > 0 ? 'flex' : 'hidden' ?> items-center gap-3 sm:gap-4 pl-2.5 pr-4 py-2.5 rounded-full bg-ink/90 text-white shadow-2xl ring-1 ring-white/15 backdrop-blur-xl">
        <span class="w-9 h-9 rounded-full bg-signal/15 text-signal flex items-center justify-center shrink-0"><i
                data-lucide="scale" class="w-4 h-4"></i></span>
        <span class="text-sm font-bold whitespace-nowrap"><span id="cmpCount"><?= $cmp_count ?></span> Products
            Selected</span>
        <div class="w-px h-6 bg-white/15"></div>
        <a href="<?= $base_url ?>/compare.php"
            class="px-4 py-1.5 rounded-full bg-signal text-ink text-sm font-bold hover:bg-white transition">Compare
            Now</a>
        <button onclick="clearCompare()" class="text-xs text-white/50 hover:text-white transition underline ml-1">Clear
            All</button>
    </div>

    <a href="#main"
        class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[100] focus:bg-white focus:px-4 focus:py-2 focus:rounded-lg">Skip
        to content</a>

    <!-- ANNOUNCEMENT BAR -->
    <div class="relative overflow-hidden bg-ink text-white py-0" role="region" aria-label="Store announcements">
        <div class="announce-track">
            <?php for ($i = 0; $i < 2; $i++): ?>
                <div class="flex items-center shrink-0" <?= $i ? 'aria-hidden="true"' : '' ?>>
                    <span class="announce-item"><i data-lucide="truck" class="icon"></i>Free delivery over ৳5000<span
                            class="sep"></span></span>
                    <span class="announce-item"><i data-lucide="badge-percent" class="icon"></i>Winter sale — up to 40%
                        off<span class="sep"></span></span>
                    <span class="announce-item"><i data-lucide="shield-check" class="icon"></i>Official warranty<span
                            class="sep"></span></span>
                    <span class="announce-item"><i data-lucide="wallet" class="icon"></i>Cash on delivery<span
                            class="sep"></span></span>
                    <span class="announce-item"><i data-lucide="sparkles" class="icon"></i>New drops every week<span
                            class="sep"></span></span>
                    <span class="announce-item"><i data-lucide="rotate-ccw" class="icon"></i>7-day easy return<span
                            class="sep"></span></span>
                </div>
            <?php endfor; ?>
        </div>
        <div class="pointer-events-none absolute inset-y-0 left-0 w-8 bg-gradient-to-r from-ink to-transparent"></div>
        <div class="pointer-events-none absolute inset-y-0 right-0 w-8 bg-gradient-to-l from-ink to-transparent"></div>
    </div>

    <!-- HEADER (floating island) -->
    <header id="siteHeader" class="sticky top-0 z-40 px-2 sm:px-4 pt-2 sm:pt-3 pointer-events-none">
        <nav class="nav-island pointer-events-auto max-w-[1400px] mx-auto rounded-[26px] lg:rounded-[30px] bg-ink/85 backdrop-blur-2xl text-white px-3 sm:px-5 lg:px-6"
            aria-label="Main">

            <div class="flex items-center gap-2 sm:gap-5 h-16 lg:h-[72px]">
                <button id="menuBtn"
                    class="lg:hidden w-10 h-10 -ml-1 rounded-full hover:bg-white/10 flex items-center justify-center shrink-0"
                    aria-label="Open menu" aria-expanded="false" aria-controls="mobileMenu"><i data-lucide="menu"
                        class="w-6 h-6"></i></button>

                <a href="<?= $base_url ?>/index.php" class="flex items-center shrink-0"
                    aria-label="Quantum Gadget home"><img src="<?= $base_url ?>/Images/QG.png" alt="Quantum Gadget"
                        onerror="this.src='https://ui-avatars.com/api/?name=Quantum+Gadget&background=00D4FF&color=000&bold=true&size=500'"
                        class="h-9 lg:h-11 max-w-[160px]"></a>

                <!-- Desktop search -->
                <div class="hidden md:block flex-1 max-w-2xl relative" data-search>
                    <form action="<?= $base_url ?>/shop.php" method="GET" role="search" class="relative">
                        <label for="q1" class="sr-only">Search gadgets</label>
                        <i data-lucide="search"
                            class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 text-white/40 pointer-events-none"></i>
                        <input id="q1" type="search" name="q" placeholder="Search watches, earbuds, power banks…"
                            autocomplete="off"
                            class="w-full pl-11 pr-24 py-3 rounded-full bg-white/[0.08] text-white text-sm placeholder-white/40 ring-1 ring-white/10 transition focus:outline-none focus:bg-white focus:text-ink focus:placeholder-muted focus:ring-2 focus:ring-signal">
                        <kbd
                            class="hidden lg:flex absolute right-14 top-1/2 -translate-y-1/2 w-6 h-6 items-center justify-center rounded-md bg-white/10 text-[11px] font-semibold text-white/50 pointer-events-none">/</kbd>
                        <button type="submit"
                            class="absolute right-1.5 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-signal text-ink flex items-center justify-center hover:bg-white transition"
                            aria-label="Search"><i data-lucide="arrow-up-right" class="w-4 h-4"></i></button>
                    </form>
                    <div
                        class="search-panel hidden absolute left-0 right-0 top-full mt-3 bg-white text-ink rounded-2xl shadow-elevated border border-line overflow-hidden z-50">
                    </div>
                </div>

                <div class="flex items-center gap-1 sm:gap-1.5 ml-auto">
                    <a href="<?= $base_url ?>/support.php"
                        class="hidden xl:flex items-center gap-2.5 px-3 py-2 rounded-full hover:bg-white/10 transition text-sm">
                        <span class="w-9 h-9 rounded-full bg-white/10 flex items-center justify-center"><i
                                data-lucide="headphones" class="w-4 h-4 text-volt"></i></span>
                        <span class="leading-tight"><span class="block text-[11px] text-white/50">Need help?</span><span
                                class="font-semibold">Support</span></span>
                    </a>

                    <?php if ($loggedInUser): ?>
                        <a href="<?= $base_url ?>/my-orders.php"
                            class="relative flex items-center justify-center w-10 h-10 rounded-full hover:bg-white/10 transition"
                            title="Notifications" aria-label="Notifications">
                            <i data-lucide="bell" class="w-5 h-5 text-white/80"></i>
                            <?php if ($unreadNotif > 0): ?><span
                                    class="absolute top-2 right-2 w-2.5 h-2.5 bg-signal rounded-full ring-2 ring-ink animate-pulse"></span><?php endif; ?>
                        </a>
                    <?php endif; ?>

                    <?php if ($loggedInUser): ?>
                        <div class="relative user-dropdown hidden sm:block">
                            <button type="button"
                                class="flex items-center gap-2 pl-1.5 pr-3 py-1.5 rounded-full bg-white/[0.07] hover:bg-white/15 ring-1 ring-white/10 transition text-sm font-semibold">

                                <?php if (!empty($loggedInUser['avatar']) && filter_var($loggedInUser['avatar'], FILTER_VALIDATE_URL)): ?>
                                    <img src="<?= e($loggedInUser['avatar']) ?>" alt="Profile"
                                        class="w-8 h-8 rounded-full object-cover shrink-0 ring-2 ring-white/20"
                                        onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?= urlencode($loggedInUser['full_name']) ?>&background=FF4D1A&color=fff&bold=true&size=64';">
                                <?php else: ?>
                                    <img src="https://ui-avatars.com/api/?name=<?= urlencode($loggedInUser['full_name']) ?>&background=FF4D1A&color=fff&bold=true&size=64"
                                        alt="Profile"
                                        class="w-8 h-8 rounded-full object-cover shrink-0 ring-2 ring-white/20">
                                <?php endif; ?>

                                <span
                                    class="hidden lg:inline max-w-[100px] truncate"><?= e(explode(' ', $loggedInUser['full_name'])[0]) ?></span>
                                <i data-lucide="chevron-down" class="w-3.5 h-3.5 text-white/50"></i>
                            </button>
                            <div class="user-menu absolute right-0 top-full pt-3 w-60 z-50">
                                <div
                                    class="bg-white text-ink rounded-2xl shadow-elevated border border-line overflow-hidden">
                                    <div class="p-4 border-b border-line bg-paper/60">
                                        <p class="text-sm font-bold truncate"><?= e($loggedInUser['full_name']) ?></p>
                                        <p class="text-[11px] text-muted truncate mt-0.5"><?= e($loggedInUser['email']) ?>
                                        </p>
                                    </div>
                                    <div class="p-2">
                                        <a href="<?= $base_url ?>/my-orders.php"
                                            class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold hover:bg-paper transition"><i
                                                data-lucide="package" class="w-4 h-4 text-muted"></i> My Orders</a>
                                        <form method="POST" action="<?= $base_url ?>/logout.php" class="block">
                                            <?= csrf_field() ?>
                                            <button type="submit"
                                                class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-bold text-red-600 hover:bg-red-50 transition text-left"><i
                                                    data-lucide="log-out" class="w-4 h-4"></i> Logout</button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="hidden sm:flex items-center gap-1.5">
                            <a href="<?= $base_url ?>/login.php"
                                class="flex items-center gap-2 px-4 py-2.5 rounded-full hover:bg-white/10 transition text-sm font-semibold">Login</a>
                            <a href="<?= $base_url ?>/register.php"
                                class="flex items-center gap-2 px-4 py-2.5 rounded-full bg-white/10 ring-1 ring-white/15 hover:bg-white hover:text-ink transition text-sm font-bold">Sign
                                Up</a>
                        </div>
                    <?php endif; ?>

                    <a href="<?= $base_url ?>/cart.php"
                        class="relative flex items-center gap-2 w-11 h-11 sm:w-auto sm:h-11 justify-center sm:pl-4 sm:pr-2 rounded-full bg-signal text-ink hover:bg-white transition ml-1 shadow-glow"
                        aria-label="Open cart">
                        <i data-lucide="shopping-cart" class="w-5 h-5"></i>
                        <span class="hidden sm:inline text-sm font-bold">Cart</span>
                        <span
                            class="cart-badge absolute -top-1 -right-1 sm:static min-w-[22px] h-[22px] px-1.5 bg-ink text-white text-[11px] font-bold rounded-full flex items-center justify-center tnum ring-2 ring-paper sm:ring-0"><?= $cart_count ?></span>
                    </a>
                </div>
            </div>

            <!-- Category rail (collapses on scroll) -->
            <div class="nav-sub">
                <div>
                    <ul class="flex items-center gap-1 h-12 text-sm font-medium border-t border-white/10">
                        <li><a href="<?= $base_url ?>/shop.php"
                                class="flex items-center gap-2 pl-3 pr-4 py-1.5 rounded-full bg-white/10 ring-1 ring-white/10 hover:bg-white hover:text-ink transition font-semibold"><i
                                    data-lucide="layout-grid" class="w-4 h-4"></i> All products</a></li>
                        <?php foreach ($nav as $n): ?>
                            <li><a href="<?= $base_url ?>/shop.php?cat=<?= $n[1] ?>" <?= (($_GET['cat'] ?? '') === $n[1]) ? 'aria-current="page"' : '' ?>
                                    class="cat-pill group flex items-center gap-2 px-3.5 py-1.5 rounded-full text-white/70 hover:text-white hover:bg-white/10 transition"><i
                                        data-lucide="<?= $n[2] ?>"
                                        class="w-4 h-4 text-volt/70 group-hover:text-volt transition"></i><?= $n[0] ?></a>
                            </li>
                        <?php endforeach; ?>
                        <li class="ml-auto"><a href="<?= $base_url ?>/shop.php?cat=all"
                                class="flex items-center gap-2 px-3.5 py-1.5 rounded-full text-signal font-bold hover:bg-signal hover:text-ink transition"><span
                                    class="relative flex w-2 h-2"><span
                                        class="absolute inset-0 rounded-full bg-signal animate-ping opacity-60"></span><span
                                        class="relative w-2 h-2 rounded-full bg-signal"></span></span>Deals</a></li>
                        <li><a href="<?= $base_url ?>/policy.php"
                                class="px-3.5 py-1.5 rounded-full text-white/70 hover:text-white hover:bg-white/10 transition">Warranty
                                policy</a></li>
                        <li><a href="<?= $base_url ?>/contact.php"
                                class="px-3.5 py-1.5 rounded-full text-white/70 hover:text-white hover:bg-white/10 transition">Contact</a>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Mobile search -->
            <div class="md:hidden pb-3 relative" data-search>
                <form action="<?= $base_url ?>/shop.php" method="GET" role="search" class="relative">
                    <label for="q2" class="sr-only">Search gadgets</label>
                    <i data-lucide="search"
                        class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 text-white/40 pointer-events-none"></i>
                    <input id="q2" type="search" name="q" placeholder="Search gadgets…" autocomplete="off"
                        class="w-full pl-11 pr-14 py-3 rounded-full bg-white/[0.08] text-white text-sm placeholder-white/40 ring-1 ring-white/10 focus:outline-none focus:bg-white focus:text-ink focus:placeholder-muted focus:ring-2 focus:ring-signal">
                    <button type="submit"
                        class="absolute right-1 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-signal text-ink flex items-center justify-center"
                        aria-label="Search"><i data-lucide="arrow-up-right" class="w-4 h-4"></i></button>
                </form>
                <div
                    class="search-panel hidden absolute left-0 right-0 top-full mt-1 bg-white text-ink rounded-2xl shadow-elevated border border-line overflow-hidden z-50">
                </div>
            </div>

            <!-- Mobile menu -->
            <div id="mobileMenu"
                class="lg:hidden hidden pb-4 border-t border-white/10 pt-3 text-sm max-h-[70vh] overflow-y-auto">
                <?php if ($loggedInUser): ?>
                    <div class="bg-white/[0.06] ring-1 ring-white/10 rounded-2xl p-3.5 mb-3 flex items-center gap-3">
                        <?php if (!empty($loggedInUser['avatar']) && filter_var($loggedInUser['avatar'], FILTER_VALIDATE_URL)): ?>
                            <img src="<?= e($loggedInUser['avatar']) ?>" alt="Profile"
                                class="w-11 h-11 rounded-full object-cover shrink-0 ring-2 ring-white/20"
                                onerror="this.onerror=null; this.src='https://ui-avatars.com/api/?name=<?= urlencode($loggedInUser['full_name']) ?>&background=FF4D1A&color=fff&bold=true&size=64';">
                        <?php else: ?>
                            <img src="https://ui-avatars.com/api/?name=<?= urlencode($loggedInUser['full_name']) ?>&background=FF4D1A&color=fff&bold=true&size=64"
                                alt="Profile"
                                class="w-11 h-11 rounded-full object-cover shrink-0 ring-2 ring-white/20">
                        <?php endif; ?>
                        <div class="min-w-0 flex-1">
                            <p class="font-bold truncate"><?= e($loggedInUser['full_name']) ?></p>
                            <p class="text-xs text-white/50 truncate"><?= e($loggedInUser['email']) ?></p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2 mb-3">
                        <a href="<?= $base_url ?>/my-orders.php"
                            class="flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-white/10 hover:bg-white/15 font-semibold"><i
                                data-lucide="package" class="w-4 h-4 text-white/60"></i> My Orders</a>
                        <form method="POST" action="<?= $base_url ?>/logout.php" class="block">
                            <?= csrf_field() ?>
                            <button type="submit"
                                class="w-full h-full flex items-center justify-center gap-2 px-4 py-3 rounded-xl bg-red-500/10 hover:bg-red-500/20 text-red-400 font-bold"><i
                                    data-lucide="log-out" class="w-4 h-4"></i> Logout</button>
                        </form>
                    </div>
                <?php else: ?>
                    <div class="flex gap-2 mb-3">
                        <a href="<?= $base_url ?>/login.php"
                            class="flex-1 text-center bg-white/10 px-4 py-3 rounded-xl font-bold hover:bg-white/20">Login</a>
                        <a href="<?= $base_url ?>/register.php"
                            class="flex-1 text-center bg-signal text-ink px-4 py-3 rounded-xl font-bold hover:bg-white">Sign
                            Up</a>
                    </div>
                <?php endif; ?>

                <div class="grid grid-cols-2 gap-2">
                    <a href="<?= $base_url ?>/shop.php"
                        class="col-span-2 flex items-center gap-3 px-4 py-3.5 rounded-xl bg-white text-ink font-bold"><i
                            data-lucide="layout-grid" class="w-4 h-4"></i> All products</a>
                    <?php foreach ($nav as $n): ?>
                        <a href="<?= $base_url ?>/shop.php?cat=<?= $n[1] ?>"
                            class="flex flex-col gap-2 px-4 py-3.5 rounded-xl bg-white/[0.06] ring-1 ring-white/10 hover:bg-white/10 font-semibold"><i
                                data-lucide="<?= $n[2] ?>" class="w-5 h-5 text-volt"></i> <?= $n[0] ?></a>
                    <?php endforeach; ?>
                    <a href="<?= $base_url ?>/shop.php?cat=all"
                        class="flex flex-col gap-2 px-4 py-3.5 rounded-xl bg-signal/15 ring-1 ring-signal/40 text-signal font-bold"><i
                            data-lucide="flame" class="w-5 h-5"></i> Deals</a>
                </div>

                <div class="mt-3 flex flex-col text-white/80">
                    <a href="<?= $base_url ?>/support.php" class="px-4 py-3 rounded-xl hover:bg-white/10">Support</a>
                    <a href="<?= $base_url ?>/policy.php" class="px-4 py-3 rounded-xl hover:bg-white/10">Warranty
                        policy</a>
                    <a href="<?= $base_url ?>/contact.php" class="px-4 py-3 rounded-xl hover:bg-white/10">Contact</a>
                </div>
            </div>
        </nav>
    </header>

    <!-- ✅ QUICK VIEW MODAL -->
    <div id="quickViewModal" class="hidden fixed inset-0 z-[100] items-center justify-center p-3 sm:p-4" role="dialog"
        aria-modal="true" aria-label="Quick view">
        <div class="absolute inset-0 bg-ink/70 backdrop-blur-md" onclick="closeQuickView()"></div>
        <div
            class="modal-card relative w-full max-w-4xl max-h-[92vh] overflow-y-auto bg-white rounded-[32px] shadow-elevated flex flex-col md:flex-row">

            <!-- Image Side -->
            <div
                class="md:w-1/2 bg-ink p-5 sm:p-8 flex items-center justify-center relative min-h-[300px] overflow-hidden">
                <div class="qv-glow absolute inset-0 pointer-events-none"></div>
                <button type="button" onclick="closeQuickView()" aria-label="Close"
                    class="absolute top-4 right-4 z-10 w-10 h-10 bg-white/10 text-white ring-1 ring-white/20 backdrop-blur rounded-full flex items-center justify-center hover:bg-signal hover:text-ink transition">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
                <div
                    class="relative w-full aspect-square max-w-[360px] rounded-[28px] bg-white p-5 flex items-center justify-center shadow-elevated">
                    <img id="qvImage" src="" alt="Product" class="max-h-full max-w-full object-contain">
                </div>
            </div>

            <!-- Content Side -->
            <div class="md:w-1/2 p-6 md:p-9 flex flex-col justify-center">
                <p id="qvCategory"
                    class="self-start px-3 py-1 rounded-full bg-signal/10 text-signal text-xs font-bold mb-3"></p>
                <h2 id="qvTitle" class="font-display text-2xl md:text-[2rem] font-bold leading-tight mb-4"></h2>

                <div class="flex items-center gap-2 mb-5">
                    <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-paper">
                        <i data-lucide="star" class="w-4 h-4 text-signal fill-current"></i>
                        <span id="qvRating" class="font-bold text-sm"></span>
                    </div>
                    <span id="qvReviews" class="text-muted text-sm"></span>
                </div>

                <div class="flex items-baseline gap-3 mb-5">
                    <span id="qvPrice" class="font-display font-bold text-4xl tnum"></span>
                    <span id="qvOldPrice" class="text-lg text-muted line-through tnum hidden"></span>
                </div>

                <p id="qvDesc" class="text-sm text-muted leading-relaxed mb-7 line-clamp-4"></p>

                <div class="flex items-center gap-3 mt-auto">
                    <button type="button" id="qvAddBtn"
                        class="flex-1 h-14 rounded-full bg-ink text-white font-bold hover:bg-signal hover:text-ink transition flex items-center justify-center gap-2">
                        <i data-lucide="shopping-cart" class="w-5 h-5"></i> Add to Cart
                    </button>
                    <a id="qvDetailsBtn" href="#"
                        class="w-14 h-14 rounded-full border border-line flex items-center justify-center hover:bg-paper transition"
                        title="View Full Details" aria-label="View full details">
                        <i data-lucide="external-link" class="w-5 h-5"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
            // Header polish: collapse category rail on scroll, "/" focuses search, Esc closes quick view
            (function () {
                var h = document.getElementById('siteHeader');
                if (h) {
                    var ticking = false;
                    var update = function () { h.classList.toggle('is-scrolled', window.scrollY > 40); ticking = false; };
                    window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
                    update();
                }
                var mb = document.getElementById('menuBtn'), mm = document.getElementById('mobileMenu');
                if (mb && mm) mb.addEventListener('click', function () {
                    setTimeout(function () { mb.setAttribute('aria-expanded', String(!mm.classList.contains('hidden'))); }, 0);
                });
                document.addEventListener('keydown', function (e) {
                    var tag = (document.activeElement && document.activeElement.tagName) || '';
                    if (e.key === '/' && !/INPUT|TEXTAREA|SELECT/.test(tag)) {
                        var i = document.getElementById('q1');
                        if (i && i.offsetParent) { e.preventDefault(); i.focus(); }
                    }
                    if (e.key === 'Escape') {
                        var m = document.getElementById('quickViewModal');
                        if (m && !m.classList.contains('hidden') && window.closeQuickView) window.closeQuickView();
                    }
                });
            })();
    </script>

    <script>
        // ============================================================
        // ✅ FIX: GLOBAL PRODUCTS DATA (For Search & Quick View)
        // ============================================================
        window.PRODUCTS = <?= json_encode(array_values($products), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        // ============================================================
        // MOBILE MENU SCRIPT
        // ============================================================
        document.addEventListener('DOMContentLoaded', function () {
            const menuBtn = document.getElementById('menuBtn');
            const mobileMenu = document.getElementById('mobileMenu');
            if (menuBtn && mobileMenu) {
                menuBtn.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    mobileMenu.classList.toggle('hidden');
                });
            }
        });

        // ============================================================
        // SMART LIVE SEARCH DROPDOWN (Server Side)
        // ============================================================
        document.addEventListener('DOMContentLoaded', function () {
            const searchBlocks = document.querySelectorAll('[data-search]');
            if (!searchBlocks.length) return;

            searchBlocks.forEach(block => {
                const input = block.querySelector('input[name="q"]');
                const panel = block.querySelector('.search-panel');
                if (!input || !panel) return;

                let debounceTimer;

                input.addEventListener('input', function () {
                    const q = this.value.trim();

                    if (q.length < 2) {
                        panel.classList.add('hidden');
                        panel.innerHTML = '';
                        return;
                    }

                    panel.innerHTML = '<div class="p-4 text-center text-sm text-muted"><i data-lucide="loader" class="w-5 h-5 animate-spin inline mb-2"></i><br>Searching...</div>';
                    panel.classList.remove('hidden');
                    if (window.lucide) lucide.createIcons();

                    clearTimeout(debounceTimer);
                    debounceTimer = setTimeout(async () => {
                        try {
                            const res = await fetch('<?= $base_url ?>/search_ajax.php?q=' + encodeURIComponent(q));
                            const data = await res.json();

                            if (data.length === 0) {
                                panel.innerHTML = `<div class="p-4 text-sm text-center text-muted">No products found for "${q}"</div>`;
                            } else {
                                panel.innerHTML = data.map(p => `
                                    <a href="<?= $base_url ?>/pdetails.php?id=${p.id}" class="flex items-center gap-3 p-3 hover:bg-paper transition border-b border-line last:border-0">
                                        <img src="${p.image}" class="w-10 h-10 rounded-lg object-cover bg-white border border-line" onerror="this.src='https://via.placeholder.com/100'">
                                        <div class="flex-1 min-w-0">
                                            <p class="font-bold text-sm truncate">${p.product_name}</p>
                                            <p class="text-xs text-muted">${p.category_name || 'Uncategorized'}</p>
                                        </div>
                                        <p class="font-bold text-sm tnum text-signal">৳${Number(p.price).toLocaleString('en-US')}</p>
                                    </a>
                                `).join('');
                            }
                        } catch (e) {
                            panel.innerHTML = `<div class="p-4 text-sm text-center text-red-500">Search failed. Try again.</div>`;
                        }
                    }, 400);
                });

                document.addEventListener('click', function (e) {
                    if (!block.contains(e.target)) {
                        panel.classList.add('hidden');
                    }
                });
                input.addEventListener('blur', function () {
                    setTimeout(() => panel.classList.add('hidden'), 200);
                });
            });
        });

        // ============================================================
        // QUICK VIEW JS LOGIC
        // ============================================================
        window.openQuickView = function (productId) {
            if (!window.PRODUCTS) return;

            const product = window.PRODUCTS.find(p => p.id == productId);
            if (!product) return;

            document.getElementById('qvImage').src = product.image || 'https://via.placeholder.com/400';
            document.getElementById('qvCategory').textContent = product.category_name || 'Uncategorized';
            document.getElementById('qvTitle').textContent = product.product_name;
            document.getElementById('qvRating').textContent = Number(product.rating || 0).toFixed(1);
            document.getElementById('qvReviews').textContent = `(${product.total_reviews || 0} reviews)`;
            document.getElementById('qvPrice').textContent = '৳' + Number(product.price).toLocaleString('en-US');
            document.getElementById('qvDesc').textContent = product.description || product.short_desc || 'No description available.';

            const oldPriceEl = document.getElementById('qvOldPrice');
            if (Number(product.old_price) > 0) {
                oldPriceEl.textContent = '৳' + Number(product.old_price).toLocaleString('en-US');
                oldPriceEl.classList.remove('hidden');
            } else {
                oldPriceEl.classList.add('hidden');
            }

            document.getElementById('qvDetailsBtn').href = '<?= $base_url ?>/pdetails.php?id=' + product.id;

            const addBtn = document.getElementById('qvAddBtn');
            addBtn.onclick = function () {
                if (window.cartAjax) {
                    window.cartAjax('add', product.id, 1).then(() => {
                        closeQuickView();
                        if (window.openCart) window.openCart();
                    });
                }
            };

            const modal = document.getElementById('quickViewModal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';

            if (window.lucide) lucide.createIcons();
        };

        window.closeQuickView = function () {
            const modal = document.getElementById('quickViewModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        };

        document.addEventListener('click', function (e) {
            const quickBtn = e.target.closest('[data-quick]');
            if (quickBtn) {
                e.preventDefault();
                const pid = quickBtn.dataset.quick;
                window.openQuickView(pid);
            }
        });

        // ============================================================
        // ✅ Compare Functions
        // ============================================================
        async function addToCompare(productId) {
            const fd = new FormData();
            fd.append('action', 'add');
            fd.append('product_id', productId);
            fd.append('_csrf', '<?= csrf_token() ?>');

            try {
                const res = await fetch('<?= $base_url ?>/product_compare_handler.php', { method: 'POST', body: fd });
                const data = await res.json();

                if (data.ok) {
                    if (typeof window.toast === 'function') {
                        window.toast('তুলনার তালিকায় যোগ করা হয়েছে!');
                    } else {
                        alert('তুলনার তালিকায় যোগ করা হয়েছে!');
                    }

                    const bar = document.getElementById('compareBar');
                    const cntEl = document.getElementById('cmpCount');
                    if (bar && cntEl) {
                        let currentCount = parseInt(cntEl.textContent) || 0;
                        cntEl.textContent = currentCount + 1;
                        bar.classList.remove('hidden');
                        bar.classList.add('flex');
                    }
                } else {
                    alert(data.error || 'Could not add to compare.');
                }
            } catch (e) {
                console.error(e);
                alert('Something went wrong.');
            }
        }

        async function clearCompare() {
            const fd = new FormData();
            fd.append('action', 'clear');
            fd.append('_csrf', '<?= csrf_token() ?>');

            try {
                const res = await fetch('<?= $base_url ?>/product_compare_handler.php', { method: 'POST', body: fd });
                const data = await res.json();
                if (data.ok) {
                    window.location.reload();
                }
            } catch (e) { }
        }
    </script>

    <!-- ✅ Cute Cat Notification Script -->
    <script src="<?= $base_url ?>/assets/js/cat-notification.js"></script>

    <!-- ✅ Cute Cat Notification Script -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const cartCount = window.cart ? window.cart.count : <?= $cart_count ?>;
            setTimeout(() => {
                if (window.showCatNotification) {
                    if (cartCount > 0) {
                        window.showCatNotification("মিউ! 🐾", "আপনার কার্টের পণ্যটি আপনার জন্য অপেক্ষা করছে!", "/Quantam_Gadget/cart.php", "Complete Order");
                    } else {
                        window.showCatNotification("মিউ! 🐾", "নতুন সব গ্যাজেট এসেছে! একবার চোখ বুলিয়ে যান।", "/Quantam_Gadget/shop.php", "Shop Now");
                    }
                }
            }, 15000);
        });
    </script>
</body>

</html>
