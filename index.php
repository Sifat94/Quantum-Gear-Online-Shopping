<?php
/* ============================================================
   index.php — Homepage (SECURE + DYNAMIC STOCK + THEME PRESERVED)
   ============================================================ */

date_default_timezone_set('Asia/Dhaka');

require_once __DIR__ . '/admin_panel/db.php';
require_once __DIR__ . '/admin_panel/csrf.php';

/* Base URL */
$base_url = BASE_URL;

/* ============================================================
   LOAD PRODUCTS
   ============================================================ */
$stmt = $pdo->query("
    SELECT p.*, 
           (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS real_review_count,
           (SELECT COALESCE(AVG(r.rating), 0) FROM reviews r WHERE r.product_id = p.id) AS real_rating
    FROM products p 
    WHERE p.status = 'active' 
    ORDER BY p.id DESC
");
$dbProducts = $stmt->fetchAll();

$byId = [];
foreach ($dbProducts as $p) {
    $p['total_reviews'] = (int) $p['real_review_count'];
    $p['rating'] = (float) $p['real_rating'];
    $byId[(int) $p['id']] = $p;
}

/* For ufooter.php — search suggestions */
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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (handle_cart_ajax())
        exit;
}

$cart_count = cart_payload()['count'];

/* ============================================================
   Recently Viewed Products Logic
   ============================================================ */
$recentlyViewed = [];
try {
    $user_id = $_SESSION['user_id'] ?? null;
    $session_id = session_id();

    if ($user_id) {
        $rvStmt = $pdo->prepare("SELECT p.* FROM recently_viewed rv JOIN products p ON p.id = rv.product_id WHERE rv.user_id = :uid AND p.status = 'active' ORDER BY rv.viewed_at DESC LIMIT 4");
        $rvStmt->execute([':uid' => $user_id]);
    } else {
        $rvStmt = $pdo->prepare("SELECT p.* FROM recently_viewed rv JOIN products p ON p.id = rv.product_id WHERE rv.session_id = :sid AND p.status = 'active' ORDER BY rv.viewed_at DESC LIMIT 4");
        $rvStmt->execute([':sid' => $session_id]);
    }
    $recentlyViewed = $rvStmt->fetchAll();
} catch (Exception $e) {
}

/* ============================================================
   HELPER — Category Matching
   ============================================================ */
if (!function_exists('catMatch')) {
    function catMatch($productCat, $filter)
    {
        if ($filter === '' || strtolower($filter) === 'all')
            return true;
        $p = strtolower(str_replace([' ', '-', '_'], '', (string) $productCat));
        $f = strtolower(str_replace([' ', '-', '_'], '', (string) $filter));
        return $p === $f || strpos($p, $f) !== false || strpos($f, $p) !== false;
    }
}

/* ============================================================
   PRODUCT CARD
   ============================================================ */
function pcard($p, $rank = null)
{
    global $base_url;
    if (empty($base_url))
        $base_url = BASE_URL;

    $old = (float) $p['old_price'];
    $new = (float) $p['price'];
    $disc = $old > 0 ? round((($old - $new) / $old) * 100) : 0;

    // ✅ ডাইনামিক স্টক চেক
    $stockQty = (int) ($p['stock'] ?? 0);

    $badgeColor = [
        'HOT' => 'bg-signal text-ink',
        'NEW' => 'bg-volt text-ink',
        'SALE' => 'bg-ink text-white'
    ][$p['products_tag'] ?? ''] ?? '';

    ob_start(); ?>
    <article
        class="pcard group relative bg-white rounded-[26px] border border-line/70 shadow-soft overflow-hidden flex flex-col hover:shadow-elevated hover:-translate-y-1 transition-all duration-300"
        data-tab="<?= e($p['category_name']) ?>" data-category="<?= e(strtolower(trim($p['category_name']))) ?>"
        data-price="<?= (float) $p['price'] ?>" data-rating="<?= (float) ($p['rating'] ?? 0) ?>"
        data-id="<?= (int) $p['id'] ?>">
        <div class="relative m-2 rounded-[20px] overflow-hidden aspect-square bg-paper">
            <a href="<?= $base_url ?>/pdetails.php?id=<?= $p['id'] ?>" class="block w-full h-full"
                aria-label="<?= e($p['product_name']) ?>">
                <img src="<?= e($p['image']) ?>" alt="<?= e($p['product_name']) ?>" loading="lazy"
                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
            </a>
            <div class="absolute top-2.5 left-2.5 flex flex-col gap-1 items-start pointer-events-none">
                <?php if ($disc > 0): ?>
                    <span class="px-2.5 py-1 rounded-full bg-signal text-ink text-[11px] font-bold">-<?= $disc ?>%</span>
                <?php endif; ?>
                <?php if (!empty($p['products_tag']) && $p['products_tag'] !== 'SALE'): ?>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold <?= $badgeColor ?>">
                        <?= e($p['products_tag']) ?>
                    </span>
                <?php endif; ?>
            </div>
            <?php if ($rank): ?>
                <span
                    class="absolute bottom-2.5 left-2.5 w-9 h-9 rounded-xl bg-ink text-white font-display font-bold text-sm flex items-center justify-center pointer-events-none">#<?= $rank ?></span>
            <?php endif; ?>
            <button type="button" data-quick="<?= $p['id'] ?>"
                class="hidden md:flex absolute left-2.5 right-2.5 bottom-2.5 py-2.5 rounded-full bg-white/80 backdrop-blur-md text-ink text-xs font-bold items-center justify-center gap-1.5 opacity-0 translate-y-2 group-hover:opacity-100 group-hover:translate-y-0 focus:opacity-100 focus:translate-y-0 transition">
                <i data-lucide="eye" class="w-3.5 h-3.5"></i> Quick view
            </button>
        </div>
        <div class="px-4 pt-1 pb-4 flex-1 flex flex-col">
            <p class="text-[11px] text-muted"><?= e($p['category_name']) ?></p>
            <h3 class="font-display font-semibold text-[15px] leading-snug line-clamp-2 min-h-[2.6em] mt-0.5">
                <a href="<?= $base_url ?>/pdetails.php?id=<?= $p['id'] ?>" class="hover:text-signal transition">
                    <?= e($p['product_name']) ?>
                </a>
            </h3>
            <div class="flex items-center gap-1 mt-1.5 text-xs">
                <i data-lucide="star" class="w-3.5 h-3.5 fill-signal text-signal"></i>
                <span class="font-semibold tnum"><?= number_format((float) $p['rating'], 1) ?></span>
                <span class="text-muted tnum">(<?= (int) $p['total_reviews'] ?>)</span>
            </div>
            <div class="flex items-baseline gap-2 mt-2.5">
                <span
                    class="font-display font-bold text-xl tracking-tight tnum">৳<?= number_format((float) $p['price']) ?></span>
                <?php if ($old > 0): ?>
                    <span class="text-xs text-muted line-through tnum">৳<?= number_format($old) ?></span>
                <?php endif; ?>
            </div>

            <!-- ✅ ডাইনামিক স্টক টেক্সট -->
            <p class="text-[11px] mt-1 h-4 font-semibold <?= $stockQty > 0 ? 'text-emerald-600' : 'text-red-500' ?>">
                <?= $stockQty > 0 ? 'In stock' : 'Out of stock' ?>
            </p>

            <!-- ✅ ডাইনামিক বাটন -->
            <?php if ($stockQty > 0): ?>
                <button type="button" data-add="<?= $p['id'] ?>"
                    class="mt-3 w-full inline-flex items-center justify-center gap-2 py-3 rounded-full bg-ink text-white text-sm font-bold hover:bg-signal hover:text-ink transition">
                    <i data-lucide="shopping-cart" class="w-4 h-4"></i> Add to cart
                </button>
            <?php else: ?>
                <button type="button" disabled
                    class="mt-3 w-full inline-flex items-center justify-center gap-2 py-3 rounded-full bg-gray-200 text-gray-500 text-sm font-bold cursor-not-allowed border border-gray-300">
                    Out of Stock
                </button>
            <?php endif; ?>
        </div>
    </article>
    <?php return ob_get_clean();
}

/* ============================================================
   HOMEPAGE DATA
   ============================================================ */
$nav = [
    ['Smartwatches', 'smartwatch', 'watch'],
    ['Earbuds', 'earbuds', 'headphones'],
    ['Power Banks', 'powerbank', 'battery-charging'],
    ['Gaming Gear', 'gaming', 'gamepad-2'],
    ['Chargers', 'charger', 'plug-zap'],
];

/* Category counts */
$countRows = $pdo->query("
    SELECT LOWER(category_name) AS cat, COUNT(*) AS c
    FROM products
    WHERE status = 'active'
    GROUP BY LOWER(category_name)
")->fetchAll();

$countsRaw = [];
foreach ($countRows as $row) {
    $countsRaw[$row['cat']] = (int) $row['c'];
}

$counts = [];
foreach ($nav as $n)
    $counts[$n[1]] = $countsRaw[strtolower($n[0])] ?? 0;

/* ============================================================
   HERO SLIDES
   ============================================================ */
$heroSlides = [];
try {
    $stmt = $pdo->query("
        SELECT h.*, p.product_name, p.price AS product_price, p.image AS product_image
        FROM hero_slides h
        LEFT JOIN products p ON p.id = h.product_id
        WHERE h.status = 'active'
        ORDER BY h.sort_order ASC, h.id ASC
        LIMIT 6
    ");
    $heroSlides = $stmt->fetchAll();
} catch (PDOException $e) {
    $heroSlides = [];
}

if (empty($heroSlides)) {
    foreach (array_slice($dbProducts, 0, 3) as $i => $p) {
        $heroSlides[] = [
            'id' => 0,
            'product_id' => $p['id'],
            'tag' => $i === 0 ? 'Limited time offer' : ($i === 1 ? 'Just dropped' : 'Free delivery'),
            'title' => $p['product_name'],
            'text' => !empty($p['short_desc']) ? $p['short_desc'] : mb_substr($p['description'] ?? '', 0, 100),
            'cta_text' => 'Buy now',
            'cta_link' => $base_url . '/pdetails.php?id=' . $p['id'],
            'image' => $p['image'],
            'product_name' => $p['product_name'],
            'product_price' => $p['price'],
            'product_image' => $p['image'],
        ];
    }
}

$slideCount = count($heroSlides);

/* ============================================================
   SIDE PROMOS
   ============================================================ */
$sidePromos = [];
try {
    $stmt = $pdo->query("
        SELECT * FROM side_promos
        WHERE status = 'active'
        ORDER BY position ASC, sort_order ASC, id ASC
        LIMIT 5
    ");
    $sidePromos = $stmt->fetchAll();
} catch (PDOException $e) {
    $sidePromos = [];
}

if (empty($sidePromos)) {
    $gamingBannerProduct = null;
    foreach ($dbProducts as $p) {
        if (catMatch($p['category_name'], 'gaming')) {
            $gamingBannerProduct = $p;
            break;
        }
    }
    if (!$gamingBannerProduct && !empty($dbProducts)) {
        $gamingBannerProduct = $dbProducts[0];
    }

    $sidePromos = [
        [
            'id' => 0,
            'position' => 1,
            'badge' => null,
            'title' => 'Level up from ৳1,299',
            'subtitle' => 'Gaming gear',
            'button_text' => 'Shop gaming',
            'link' => $base_url . '/shop.php?cat=gaming',
            'image' => $gamingBannerProduct['image'] ?? null,
            'bg_style' => 'dark',
            'text_color' => 'light',
        ],
        [
            'id' => 0,
            'position' => 2,
            'badge' => 'Accessories',
            'title' => 'Buy 2, get 1 free',
            'subtitle' => 'Chargers, cables, cases & adapters',
            'button_text' => 'See offer',
            'link' => $base_url . '/shop.php?cat=all',
            'image' => null,
            'bg_style' => 'orange',
            'text_color' => 'dark',
        ],
    ];
}

/* ============================================================
   FLASH SALE
   ============================================================ */
$flashSaleItems = [];
try {
    $stmt = $pdo->query("
        SELECT f.id AS flash_id, f.product_id, f.discount, f.claimed, f.end_time, f.sale,
               p.product_name, p.image, p.price, p.old_price, p.category_name, p.products_tag
        FROM flash_sale f
        INNER JOIN products p ON p.id = f.product_id
        WHERE f.sale = 1
          AND f.end_time > NOW()
          AND p.status = 'active'
          AND f.product_id IS NOT NULL
        ORDER BY f.end_time ASC
        LIMIT 8
    ");
    $flashSaleItems = $stmt->fetchAll();
} catch (PDOException $e) {
    $flashSaleItems = [];
}

$flashEndTime = null;
foreach ($flashSaleItems as $fs) {
    $t = strtotime($fs['end_time']);
    if ($flashEndTime === null || $t < $flashEndTime) {
        $flashEndTime = $t;
    }
}

$flashEndTimeJs = $flashEndTime ? ($flashEndTime * 1000) : null;

/* Featured / Best / New */
$featured = array_slice($dbProducts, 0, 8);
$best = $dbProducts;
usort($best, fn($a, $b) => ($b['rating'] ?? 0) <=> ($a['rating'] ?? 0));
$best = array_slice($best, 0, 6);
$newArrivals = array_slice($dbProducts, 0, 4);

/* ============================================================
   PAGE VARIABLES
   ============================================================ */
$page_title = 'Quantum Gadget — Premium Gadget Store';
$page_desc = "Quantum Gadget — Bangladesh's premium gadget store. Shop smartwatches, earbuds, power banks & gaming gear.";
$current_page = 'home';

include __DIR__ . '/uheader.php';
?>

<main id="main">

    <?php if (isset($_GET['already']) && $_GET['already'] == '1'): ?>
        <div class="max-w-[1400px] mx-auto px-4 mt-6">
            <div
                class="p-4 rounded-2xl bg-blue-50 border border-blue-200 text-blue-800 text-sm font-bold flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i data-lucide="info" class="w-5 h-5"></i>
                    আপনি ইতিমধ্যেই লগইন করা আছেন!
                </div>
                <a href="<?= $base_url ?>/my-orders.php"
                    class="text-xs bg-blue-600 text-white px-3 py-1.5 rounded-full hover:bg-blue-700 transition">ড্যাশবোর্ডে
                    যান</a>
            </div>
        </div>
    <?php endif; ?>

    <!-- ============ HERO ============ -->
    <section class="hero-grid">
        <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 pt-5 pb-8 lg:pt-8 lg:pb-12">
            <div class="grid lg:grid-cols-12 gap-4 lg:gap-5">
                <!-- Slider -->
                <div id="hero"
                    class="lg:col-span-8 relative rounded-[32px] overflow-hidden bg-ink min-h-[420px] sm:min-h-[470px] lg:min-h-[560px] shadow-elevated"
                    aria-roledescription="carousel" aria-label="Featured offers">
                    <?php if (!empty($heroSlides)): ?>
                        <?php foreach ($heroSlides as $i => $s):
                            $sp = $byId[(int) ($s['product_id'] ?? 0)] ?? $dbProducts[0] ?? null;
                            $heroImage = !empty($s['image']) ? $s['image'] : ($s['product_image'] ?? ($sp['image'] ?? ''));
                            ?>
                            <div class="slide absolute inset-0 <?= $i === 0 ? 'is-active' : '' ?>" role="group">
                                <?php if ($heroImage): ?>
                                    <img src="<?= e($heroImage) ?>" alt="" class="absolute inset-0 w-full h-full object-cover">
                                <?php endif; ?>
                                <div class="absolute inset-0 bg-gradient-to-r from-ink/95 via-ink/55 to-ink/5"></div>
                                <div class="absolute inset-0 bg-gradient-to-t from-ink/60 via-transparent to-transparent"></div>

                                <div
                                    class="relative h-full flex flex-col justify-center p-6 sm:p-10 lg:p-14 max-w-2xl text-white">
                                    <?php if (!empty($s['tag'])): ?>
                                        <span
                                            class="inline-flex w-fit items-center gap-2 pl-2.5 pr-3.5 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-xs font-semibold mb-6">
                                            <span class="w-2 h-2 rounded-full bg-signal"></span><?= e($s['tag']) ?>
                                        </span>
                                    <?php endif; ?>
                                    <h2
                                        class="font-display font-extrabold tracking-[-0.04em] leading-[.92] text-[2.8rem] sm:text-6xl lg:text-7xl">
                                        <?= e($s['title'] ?? '') ?>
                                    </h2>
                                    <?php if (!empty($s['text'])): ?>
                                        <p class="mt-5 text-base sm:text-lg text-white/75 max-w-md leading-relaxed">
                                            <?= e($s['text']) ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if (!empty($s['cta_text'])): ?>
                                        <div class="mt-8 flex flex-wrap gap-3">
                                            <a href="<?= e($s['cta_link'] ?: $base_url . '/shop.php') ?>"
                                                class="inline-flex items-center gap-2 pl-7 pr-2 py-2 rounded-full bg-signal text-ink font-bold hover:bg-white transition group">
                                                <?= e($s['cta_text']) ?>
                                                <span
                                                    class="w-10 h-10 rounded-full bg-ink text-white flex items-center justify-center group-hover:translate-x-0.5 transition"><i
                                                        data-lucide="arrow-right" class="w-4 h-4"></i></span>
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <?php if (!empty($s['product_id']) && isset($byId[(int) $s['product_id']])): ?>
                                    <a href="<?= $base_url ?>/pdetails.php?id=<?= (int) $s['product_id'] ?>"
                                        class="hidden sm:flex absolute top-6 right-6 items-center gap-3 p-2.5 pr-5 rounded-2xl bg-white/10 backdrop-blur-xl border border-white/20 text-white hover:bg-white/20 transition">
                                        <img src="<?= e($sp['image']) ?>" alt="" class="w-14 h-14 rounded-xl object-cover">
                                        <span class="leading-tight">
                                            <span class="block text-sm font-semibold"><?= e($sp['product_name']) ?></span>
                                            <span
                                                class="block font-display font-bold text-lg tnum">৳<?= number_format((float) $sp['price']) ?></span>
                                        </span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>

                        <div class="absolute bottom-6 left-6 sm:left-10 lg:left-14 flex items-center gap-2 z-10">
                            <?php for ($i = 0; $i < $slideCount; $i++): ?>
                                <button class="dot h-2 w-2 rounded-full bg-white/50" data-dot="<?= $i ?>"
                                    aria-label="Slide <?= $i + 1 ?>" aria-current="<?= $i === 0 ? 'true' : 'false' ?>"></button>
                            <?php endfor; ?>
                        </div>
                        <?php if ($slideCount > 1): ?>
                            <div class="absolute bottom-4 right-4 flex gap-2 z-10">
                                <button id="heroPrev"
                                    class="w-11 h-11 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-white hover:bg-white hover:text-ink flex items-center justify-center transition"
                                    aria-label="Previous slide"><i data-lucide="chevron-left" class="w-5 h-5"></i></button>
                                <button id="heroNext"
                                    class="w-11 h-11 rounded-full bg-signal text-ink hover:bg-white flex items-center justify-center transition"
                                    aria-label="Next slide"><i data-lucide="chevron-right" class="w-5 h-5"></i></button>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="relative h-full flex items-center justify-center text-white/50 text-sm">No hero slides
                            configured.</div>
                    <?php endif; ?>
                </div>

                <!-- Side promos -->
                <div class="lg:col-span-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-4 lg:gap-5">
                    <?php foreach ($sidePromos as $promo):
                        $bgStyle = $promo['bg_style'] ?? 'dark';
                        $textColor = $promo['text_color'] ?? 'light';

                        $bgClass = [
                            'dark' => 'bg-ink text-white',
                            'orange' => 'bg-signal text-ink',
                            'blue' => 'bg-volt text-ink',
                            'light' => 'bg-paper text-ink',
                        ][$bgStyle] ?? 'bg-ink text-white';

                        if ($textColor === 'dark' && strpos($bgClass, 'text-white') !== false) {
                            $bgClass = str_replace('text-white', 'text-ink', $bgClass);
                        }

                        $promoLink = $promo['link'] ?? '#';
                        if (strpos($promoLink, 'http') !== 0 && strpos($promoLink, '/') !== 0) {
                            $promoLink = $base_url . '/' . ltrim($promoLink, '/');
                        }
                        ?>
                        <a href="<?= e($promoLink) ?>"
                            class="group relative rounded-[32px] overflow-hidden <?= $bgClass ?> min-h-[200px] lg:min-h-0 shadow-soft flex flex-col justify-between p-5 sm:p-6">
                            <?php if (!empty($promo['image'])): ?>
                                <img src="<?= e($promo['image']) ?>" alt="" loading="lazy"
                                    class="absolute inset-0 w-full h-full object-cover opacity-70 group-hover:scale-105 transition-transform duration-700"
                                    onerror="this.style.display='none'">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/80 via-black/30 to-transparent"></div>
                            <?php else: ?>
                                <div
                                    class="pointer-events-none absolute -right-10 -top-10 w-44 h-44 rounded-full bg-white/25 blur-2xl">
                                </div>
                            <?php endif; ?>

                            <div class="relative">
                                <?php if (!empty($promo['badge'])): ?>
                                    <span
                                        class="inline-flex w-fit px-3 py-1 rounded-full bg-ink text-white text-xs font-semibold"><?= e($promo['badge']) ?></span>
                                <?php else: ?>
                                    <span></span>
                                <?php endif; ?>
                            </div>

                            <div class="relative">
                                <?php if (!empty($promo['subtitle']) && empty($promo['badge'])): ?>
                                    <p class="text-xs opacity-70 mb-1"><?= e($promo['subtitle']) ?></p>
                                <?php endif; ?>
                                <p class="font-display font-bold text-xl sm:text-2xl leading-tight tracking-tight">
                                    <?= e($promo['title']) ?>
                                </p>
                                <?php if (!empty($promo['subtitle']) && !empty($promo['badge'])): ?>
                                    <p class="text-sm mt-2 font-medium opacity-80"><?= e($promo['subtitle']) ?></p>
                                <?php endif; ?>
                                <?php if (!empty($promo['button_text'])): ?>
                                    <span class="mt-3 inline-flex items-center gap-2 text-sm font-bold">
                                        <?= e($promo['button_text']) ?>
                                        <i data-lucide="arrow-right" class="w-4 h-4 group-hover:translate-x-1 transition"></i>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Service strip -->
            <div class="mt-4 lg:mt-5 grid grid-cols-2 lg:grid-cols-4 gap-3">
                <?php foreach ([['truck', 'Free delivery', 'On orders ৳5,000+'], ['shield-check', '1-year warranty', 'Official & genuine'], ['refresh-cw', '7-day return', 'Easy & hassle free'], ['wallet', 'Cash on delivery', 'Pay when you receive']] as $s): ?>
                    <div
                        class="flex items-center gap-3 p-4 rounded-2xl bg-white/80 backdrop-blur border border-white shadow-soft">
                        <span class="w-11 h-11 rounded-xl bg-ink text-white flex items-center justify-center shrink-0"><i
                                data-lucide="<?= $s[0] ?>" class="w-5 h-5"></i></span>
                        <span>
                            <span class="block text-sm font-bold"><?= $s[1] ?></span>
                            <span class="block text-xs text-muted"><?= $s[2] ?></span>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ============ CATEGORIES ============ -->
    <section class="py-12 lg:py-16">
        <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between mb-7">
                <h2 class="font-display text-3xl lg:text-5xl font-bold tracking-[-0.03em]">Shop by category</h2>
                <a href="<?= $base_url ?>/shop.php"
                    class="inline-flex items-center gap-2 text-sm font-bold hover:text-signal transition">All products
                    <i data-lucide="arrow-right" class="w-4 h-4"></i></a>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3 lg:gap-4">
                <?php foreach ($nav as $n): ?>
                    <a href="<?= $base_url ?>/shop.php?cat=<?= $n[1] ?>"
                        class="group relative overflow-hidden flex flex-col justify-between min-h-[180px] lg:min-h-[210px] p-5 rounded-[28px] bg-white border border-line/70 shadow-soft hover:shadow-elevated hover:-translate-y-1 transition-all duration-300">
                        <i data-lucide="<?= $n[2] ?>"
                            class="absolute -right-5 -bottom-5 w-32 h-32 text-ink/[0.05] group-hover:text-signal/15 group-hover:rotate-[-8deg] transition duration-500"
                            aria-hidden="true"></i>
                        <span
                            class="w-12 h-12 rounded-2xl bg-ink text-white flex items-center justify-center group-hover:bg-signal group-hover:text-ink transition"><i
                                data-lucide="<?= $n[2] ?>" class="w-6 h-6"></i></span>
                        <span class="relative">
                            <span
                                class="block font-display font-semibold text-xl leading-tight tracking-tight"><?= $n[0] ?></span>
                            <span class="block text-xs text-muted mt-1"><?= $counts[$n[1]] ?? 0 ?> products</span>
                        </span>
                        <span
                            class="absolute top-4 right-4 w-9 h-9 rounded-full bg-paper flex items-center justify-center group-hover:bg-ink group-hover:text-white transition"><i
                                data-lucide="arrow-up-right" class="w-4 h-4"></i></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ============ FLASH SALE ============ -->
    <section class="pb-12 lg:pb-16">
        <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="relative overflow-hidden rounded-[32px] bg-ink text-white p-5 sm:p-8 lg:p-10">
                <div
                    class="pointer-events-none absolute -top-32 -right-24 w-[420px] h-[420px] rounded-full bg-signal/30 blur-[120px]">
                </div>
                <div
                    class="pointer-events-none absolute -bottom-40 -left-24 w-[420px] h-[420px] rounded-full bg-volt/20 blur-[120px]">
                </div>
                <div class="relative flex flex-col md:flex-row md:items-center justify-between gap-5 mb-7">
                    <div class="flex items-center gap-4">
                        <span class="w-12 h-12 rounded-2xl bg-signal text-ink flex items-center justify-center"><i
                                data-lucide="zap" class="w-6 h-6"></i></span>
                        <div>
                            <h2 class="font-display text-3xl lg:text-4xl font-bold tracking-tight leading-none">Flash
                                sale</h2>
                            <p class="text-sm text-white/60 mt-1">Prices reset at midnight</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-4">
                        <div class="flex items-center gap-1.5">
                            <?php foreach (['fh' => 'Hrs', 'fm' => 'Min', 'fs' => 'Sec'] as $id => $lbl): ?>
                                <div
                                    class="w-16 h-16 rounded-xl <?= $id === 'fs' ? 'bg-signal text-ink' : 'bg-white/10' ?> flex flex-col items-center justify-center">
                                    <span id="<?= $id ?>" class="font-display text-2xl font-bold tnum">00</span>
                                    <span
                                        class="text-[10px] <?= $id === 'fs' ? 'text-ink/60' : 'text-white/50' ?>"><?= $lbl ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <a href="<?= $base_url ?>/shop.php?cat=all"
                            class="hidden sm:inline-flex px-5 py-3 rounded-full border border-white/30 text-sm font-semibold hover:bg-white hover:text-ink transition">See
                            all deals</a>
                    </div>
                </div>

                <?php if (empty($flashSaleItems)): ?>
                    <div class="relative text-center py-10">
                        <i data-lucide="zap" class="w-10 h-10 mx-auto mb-3 text-white/30"></i>
                        <p class="text-white/60 text-sm">No flash sale products right now. Check back soon!</p>
                    </div>
                <?php else: ?>
                    <div class="h-scroll relative">
                        <?php foreach ($flashSaleItems as $fs):
                            $p = $byId[(int) $fs['product_id']] ?? null;
                            if (!$p)
                                continue;
                            $old = (float) $p['old_price'];
                            $new = (float) $p['price'];
                            $disc = (int) $fs['discount'] > 0 ? (int) $fs['discount'] : ($old > 0 ? round((($old - $new) / $old) * 100) : 0);
                            $claimed = max(0, min(100, (int) $fs['claimed']));
                            ?>
                            <article
                                class="w-[160px] sm:w-[250px] bg-white text-ink rounded-[20px] sm:rounded-3xl overflow-hidden flex flex-col shrink-0">
                                <a href="<?= $base_url ?>/pdetails.php?id=<?= $p['id'] ?>"
                                    class="relative block aspect-[4/3] bg-ink-2 overflow-hidden group">
                                    <img src="<?= e($p['image']) ?>" alt="<?= e($p['product_name']) ?>" loading="lazy"
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                                    <?php if ($disc): ?><span
                                            class="absolute top-2 left-2 px-2 py-1 rounded-md bg-signal text-ink text-[10px] sm:text-[11px] font-bold">-<?= $disc ?>%</span><?php endif; ?>
                                </a>
                                <div class="p-2.5 sm:p-3.5 flex-1 flex flex-col">
                                    <h3 class="font-display font-semibold text-[13px] sm:text-[15px] line-clamp-1">
                                        <a href="<?= $base_url ?>/pdetails.php?id=<?= $p['id'] ?>"
                                            class="hover:text-signal"><?= e($p['product_name']) ?></a>
                                    </h3>
                                    <div class="flex items-baseline gap-1.5 mt-1">
                                        <span
                                            class="font-display font-bold text-[15px] sm:text-lg tnum">৳<?= number_format($new) ?></span>
                                        <?php if ($old > 0): ?><span
                                                class="text-[10px] sm:text-xs text-muted line-through tnum">৳<?= number_format($old) ?></span><?php endif; ?>
                                    </div>
                                    <div class="mt-2.5 sm:mt-3">
                                        <div class="h-1.5 sm:h-2 rounded-full bg-line overflow-hidden">
                                            <div class="h-full bg-signal rounded-full" style="width: <?= $claimed ?>%"></div>
                                        </div>
                                        <p class="text-[10px] sm:text-[11px] text-muted mt-1"><?= $claimed ?>% claimed</p>
                                    </div>
                                    <button type="button" data-add="<?= $p['id'] ?>"
                                        class="mt-2.5 sm:mt-3 w-full py-2 sm:py-2.5 rounded-lg bg-ink text-white text-[11px] sm:text-sm font-bold hover:bg-signal hover:text-ink transition flex items-center justify-center gap-1.5 sm:gap-2"><i
                                            data-lucide="shopping-cart" class="w-3.5 h-3.5 sm:w-4 sm:h-4"></i> Add</button>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ============ FEATURED ============ -->
    <section class="pb-12 lg:pb-16">
        <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 mb-6">
                <h2 class="font-display text-3xl lg:text-4xl font-bold tracking-tight">Featured gadgets</h2>
                <div class="flex gap-1 p-1 rounded-full bg-card border border-line self-start overflow-x-auto max-w-full"
                    role="group" id="featuredTabs">
                    <?php
                    $featuredCats = [];
                    foreach ($dbProducts as $fp) {
                        $cat = trim($fp['category_name'] ?? '');
                        if ($cat !== '' && !in_array($cat, $featuredCats, true)) {
                            $featuredCats[] = $cat;
                        }
                    }
                    ?>
                    <button class="tab-btn px-4 py-2 rounded-full text-sm font-semibold whitespace-nowrap"
                        data-filter="all" aria-pressed="true">All</button>
                    <?php foreach ($featuredCats as $fc): ?>
                        <button class="tab-btn px-4 py-2 rounded-full text-sm font-semibold whitespace-nowrap"
                            data-filter="<?= e($fc) ?>" aria-pressed="false"><?= e($fc) ?></button>
                    <?php endforeach; ?>
                </div>
            </div>
            <div id="featuredGrid" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-3 lg:gap-4">
                <?php foreach ($featured as $p)
                    echo pcard($p); ?>
            </div>
            <p id="featuredEmpty" class="hidden text-center text-muted py-10">No products in this category yet.</p>
            <div class="mt-8 text-center">
                <a href="<?= $base_url ?>/shop.php"
                    class="inline-flex items-center gap-2 px-7 py-3.5 rounded-full border border-ink font-bold hover:bg-ink hover:text-white transition">View
                    all products <i data-lucide="arrow-right" class="w-4 h-4"></i></a>
            </div>
        </div>
    </section>

    <!-- ============ BEST SELLERS ============ -->
    <section class="py-12 lg:py-16 bg-card border-y border-line">
        <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between mb-6 gap-4">
                <div>
                    <h2 class="font-display text-3xl lg:text-4xl font-bold tracking-tight">Best sellers</h2>
                    <p class="text-muted mt-1">Top rated by our customers.</p>
                </div>
                <div class="hidden sm:flex gap-2">
                    <button id="bsPrev"
                        class="w-11 h-11 rounded-full border border-ink flex items-center justify-center hover:bg-ink hover:text-white transition"
                        aria-label="Scroll left"><i data-lucide="chevron-left" class="w-5 h-5"></i></button>
                    <button id="bsNext"
                        class="w-11 h-11 rounded-full bg-ink text-white flex items-center justify-center hover:bg-signal hover:text-ink transition"
                        aria-label="Scroll right"><i data-lucide="chevron-right" class="w-5 h-5"></i></button>
                </div>
            </div>
            <div id="bestSellers" class="h-scroll">
                <?php foreach ($best as $r => $p): ?>
                    <div class="w-[200px] sm:w-[240px]"><?= pcard($p, $r + 1) ?></div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ============ PROMO ============ -->
    <section class="py-12 lg:py-16">
        <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">
            <div
                class="relative overflow-hidden rounded-3xl bg-signal text-ink p-8 sm:p-12 lg:p-16 grid grid-cols-1 lg:grid-cols-2 gap-8 items-center">
                <div class="absolute -right-24 -top-24 w-80 h-80 rounded-full bg-white/25 blur-3xl pointer-events-none">
                </div>
                <div class="relative">
                    <h2
                        class="font-display font-extrabold tracking-tight leading-[.9] text-5xl sm:text-6xl lg:text-7xl">
                        Buy 2,<br>get 1 free</h2>
                    <p class="mt-5 text-lg max-w-md font-medium">On all accessories: chargers, cables, cases and
                        adapters. Applied automatically at checkout, no coupon needed.</p>
                    <div class="mt-6 flex flex-wrap gap-3">
                        <a href="<?= $base_url ?>/shop.php?cat=charger"
                            class="inline-flex items-center gap-2 px-7 py-3.5 rounded-full bg-ink text-white font-bold hover:bg-white hover:text-ink transition">Shop
                            accessories <i data-lucide="arrow-right" class="w-4 h-4"></i></a>
                    </div>
                </div>
                <div class="relative grid grid-cols-2 gap-3">
                    <?php foreach ([['plug-zap', 'Chargers', '12+ options'], ['cable', 'Cables', 'Type-C, Lightning'], ['shield', 'Cases', 'Premium protection'], ['power', 'Adapters', 'Universal fit']] as $a): ?>
                        <a href="<?= $base_url ?>/shop.php?cat=charger"
                            class="bg-white rounded-2xl p-5 hover:-translate-y-1 transition">
                            <span class="w-11 h-11 rounded-xl bg-ink text-white flex items-center justify-center mb-4"><i
                                    data-lucide="<?= $a[0] ?>" class="w-5 h-5"></i></span>
                            <p class="font-display font-bold"><?= $a[1] ?></p>
                            <p class="text-xs text-muted"><?= $a[2] ?></p>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- ============ NEW ARRIVALS ============ -->
    <section class="pb-12 lg:pb-16">
        <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-end justify-between mb-6">
                <h2 class="font-display text-3xl lg:text-4xl font-bold tracking-tight">New arrivals</h2>
                <a href="<?= $base_url ?>/shop.php" class="text-sm font-bold hover:text-signal transition">View all</a>
            </div>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 lg:gap-4">
                <?php foreach ($newArrivals as $p)
                    echo pcard($p); ?>
            </div>
        </div>
    </section>

    <!-- ============ RECENTLY VIEWED (NEW) ============ -->
    <?php if (!empty($recentlyViewed)): ?>
        <section class="pb-12 lg:pb-16">
            <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex items-end justify-between mb-6">
                    <h2 class="font-display text-3xl lg:text-4xl font-bold tracking-tight">Recently Viewed</h2>
                </div>
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 lg:gap-4">
                    <?php foreach ($recentlyViewed as $p)
                        echo pcard($p); ?>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <!-- ============ REVIEWS ============ -->
    <section class="py-12 lg:py-16 bg-card border-y border-line">
        <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-8">
                <h2 class="font-display text-3xl lg:text-4xl font-bold tracking-tight">What customers say</h2>
                <p class="flex items-center gap-2 text-sm">
                    <span class="flex"><?php for ($s = 0; $s < 5; $s++): ?><i data-lucide="star"
                                class="w-4 h-4 fill-signal text-signal"></i><?php endfor; ?></span>
                    <span class="font-bold tnum">4.9</span>
                    <span class="text-muted">from 2,400+ reviews</span>
                </p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <?php
                $reviews = [
                    ['Rahim Ahmed', 'Dhaka', 'RA', 5, 'Got the original product, delivery was super fast. The packaging was premium. Will order again for sure!', 'Quantum Watch Pro X'],
                    ['Nusrat Jahan', 'Chittagong', 'NJ', 5, 'Best gadget shop in BD. Ordered AirPulse Buds, sound quality is amazing. Customer support was very helpful.', 'AirPulse Buds Max'],
                    ['Sakib Hasan', 'Sylhet', 'SH', 5, 'Warranty claim was very smooth. They replaced my charger without any hassle. Highly recommended!', 'Nitro Charger 65W'],
                    ['Farhan Khan', 'Rajshahi', 'FK', 4, 'Good pricing and genuine products. Delivery took 2 days but worth the wait. Quality is top notch.', 'Titan PowerBank 20K'],
                ];
                foreach ($reviews as $r): ?>
                    <article class="bg-paper rounded-2xl p-5 border border-line flex flex-col">
                        <div class="flex items-center justify-between mb-3">
                            <span class="flex"><?php for ($s = 0; $s < 5; $s++): ?><i data-lucide="star"
                                        class="w-4 h-4 <?= $s < $r[3] ? 'fill-signal text-signal' : 'text-line' ?>"></i><?php endfor; ?></span>
                            <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-ink"><i
                                    data-lucide="badge-check" class="w-3.5 h-3.5 text-volt"></i> Verified buyer</span>
                        </div>
                        <p class="text-sm leading-relaxed flex-1"><?= e($r[4]) ?></p>
                        <p class="text-xs text-muted mt-4">Bought: <span
                                class="text-ink font-semibold"><?= e($r[5]) ?></span></p>
                        <div class="flex items-center gap-3 mt-4 pt-4 border-t border-line">
                            <span
                                class="w-10 h-10 rounded-full bg-ink text-signal flex items-center justify-center font-display font-bold text-sm"><?= e($r[2]) ?></span>
                            <span>
                                <span class="block text-sm font-bold leading-none"><?= e($r[0]) ?></span>
                                <span class="text-xs text-muted"><?= e($r[1]) ?></span>
                            </span>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ============ NEWSLETTER ============ -->
    <section class="py-12 lg:py-16">
        <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-2 gap-8 items-center rounded-3xl bg-ink text-white p-8 lg:p-14">
                <div>
                    <h2 class="font-display text-4xl lg:text-5xl font-bold tracking-tight leading-[.95]">Get 10% off
                        your first order</h2>
                    <p class="text-white/60 mt-4 max-w-md">Join the list for new arrivals and member-only deals.
                        Unsubscribe any time.</p>
                </div>
                <div>
                    <form id="newsletterForm" class="flex flex-col sm:flex-row gap-3">
                        <label for="nlEmail" class="sr-only">Email address</label>
                        <input id="nlEmail" type="email" placeholder="you@email.com" required
                            class="flex-1 px-6 py-4 rounded-full bg-white text-ink text-sm placeholder-muted focus:outline-none focus:ring-2 focus:ring-signal">
                        <button type="submit"
                            class="px-8 py-4 rounded-full bg-signal text-ink font-bold hover:bg-white transition">Get my
                            code</button>
                    </form>
                    <p id="nlDone" class="hidden font-semibold" role="status">You're in. Check your inbox for your 10%
                        code.</p>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
    window.CART_ENDPOINT = '<?= $base_url ?>/index.php';

    /* HERO SLIDER */
    (function () {
        const slides = document.querySelectorAll('.slide');
        const dots = document.querySelectorAll('[data-dot]');
        let cur = 0, timer;

        if (slides.length > 0) {
            slides.forEach((s, i) => {
                s.style.opacity = (i === 0) ? '1' : '0';
                s.style.visibility = (i === 0) ? 'visible' : 'hidden';
                s.classList.toggle('is-active', i === 0);
            });
        }

        function go(i) {
            if (slides.length < 2) return;
            cur = (i + slides.length) % slides.length;
            slides.forEach((s, k) => {
                const active = (k === cur);
                s.style.opacity = active ? '1' : '0';
                s.style.visibility = active ? 'visible' : 'hidden';
                s.classList.toggle('is-active', active);
            });
            dots.forEach((d, k) => d.setAttribute('aria-current', String(k === cur)));
        }

        function auto() {
            if (slides.length < 2) return;
            clearInterval(timer);
            timer = setInterval(() => go(cur + 1), 6500);
        }

        const heroPrev = document.getElementById('heroPrev'), heroNext = document.getElementById('heroNext'), hero = document.getElementById('hero');
        if (heroPrev) heroPrev.addEventListener('click', () => { go(cur - 1); auto(); });
        if (heroNext) heroNext.addEventListener('click', () => { go(cur + 1); auto(); });
        dots.forEach(d => d.addEventListener('click', () => { go(Number(d.dataset.dot)); auto(); }));

        if (hero) {
            hero.addEventListener('mouseenter', () => clearInterval(timer));
            hero.addEventListener('mouseleave', auto);
        }
        if (slides.length > 1 && !matchMedia('(prefers-reduced-motion: reduce)').matches) auto();
    })();

    /* FLASH SALE TIMER */
    (function () {
        const flashEndMs = <?= $flashEndTimeJs ? (int) $flashEndTimeJs : 'null' ?>;
        const fh = document.getElementById('fh');
        const fm = document.getElementById('fm');
        const fs = document.getElementById('fs');
        if (!fh || !fm || !fs) return;

        function updateTimer() {
            if (!flashEndMs) {
                fh.textContent = '00'; fm.textContent = '00'; fs.textContent = '00';
                return;
            }
            const now = new Date().getTime();
            let distance = flashEndMs - now;
            if (distance <= 0) {
                fh.textContent = '00'; fm.textContent = '00'; fs.textContent = '00';
                return;
            }
            const hours = Math.floor(distance / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            const seconds = Math.floor((distance % (1000 * 60)) / 1000);
            fh.textContent = String(hours).padStart(2, '0');
            fm.textContent = String(minutes).padStart(2, '0');
            fs.textContent = String(seconds).padStart(2, '0');
        }
        updateTimer();
        setInterval(updateTimer, 1000);
    })();

    /* FEATURED TABS */
    function normalizeCat(s) {
        return String(s || '').toLowerCase().replace(/[\s\-_]+/g, '');
    }

    document.querySelectorAll('#featuredTabs .tab-btn').forEach(t => t.addEventListener('click', () => {
        const f = t.dataset.filter || 'all';
        const fNorm = normalizeCat(f);
        let shown = 0;

        document.querySelectorAll('#featuredTabs .tab-btn').forEach(b => b.setAttribute('aria-pressed', String(b === t)));

        document.querySelectorAll('#featuredGrid .pcard').forEach(c => {
            const cardCat = normalizeCat(c.dataset.tab || c.dataset.category || '');
            let show = false;
            if (f === 'all') show = true;
            else if (cardCat === fNorm) show = true;
            else if (cardCat.indexOf(fNorm) !== -1 || fNorm.indexOf(cardCat) !== -1) show = true;
            c.hidden = !show;
            if (show) shown++;
        });

        const empty = document.getElementById('featuredEmpty');
        if (empty) empty.classList.toggle('hidden', shown > 0);
    }));

    /* BEST SELLERS SCROLL */
    const bsPrev = document.getElementById('bsPrev'), bsNext = document.getElementById('bsNext'), bsBox = document.getElementById('bestSellers');
    if (bsPrev && bsBox) bsPrev.addEventListener('click', () => bsBox.scrollBy({ left: -280, behavior: 'smooth' }));
    if (bsNext && bsBox) bsNext.addEventListener('click', () => bsBox.scrollBy({ left: 280, behavior: 'smooth' }));

    /* NEWSLETTER */
    const nlForm = document.getElementById('newsletterForm');
    if (nlForm) nlForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        const emailInput = document.getElementById('nlEmail');
        const email = emailInput.value.trim();
        const submitBtn = nlForm.querySelector('button[type="submit"]');
        const originalBtnText = submitBtn.innerHTML;

        submitBtn.disabled = true;
        submitBtn.innerHTML = 'Subscribing...';

        try {
            const fd = new FormData();
            fd.append('email', email);

            const res = await fetch('<?= $base_url ?>/subscribe_handler.php', {
                method: 'POST',
                body: fd
            });
            const data = await res.json();

            if (data.ok) {
                nlForm.classList.add('hidden');
                document.getElementById('nlDone').classList.remove('hidden');
            } else {
                if (typeof window.toast === 'function') {
                    window.toast(data.error, 'error');
                } else {
                    alert(data.error);
                }
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalBtnText;
            }
        } catch (err) {
            alert('Something went wrong. Please try again.');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalBtnText;
        }
    });

    /* ADD TO CART HANDLER FOR PRODUCT CARDS */
    document.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-add]');
        if (!btn) return;

        const productId = btn.dataset.add;
        const fd = new FormData();
        fd.append('action', 'add');
        fd.append('id', productId);
        fd.append('qty', 1);
        fd.append('color', '');
        fd.append('_csrf', '<?= csrf_token() ?>');

        btn.disabled = true;
        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i data-lucide="loader" class="w-4 h-4 animate-spin"></i>';

        fetch('<?= $base_url ?>/cart.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                document.querySelectorAll('.cart-badge, .cart-badge-text, .cart-count').forEach(el => { el.textContent = data.count; });
                if (typeof window.toast === 'function') window.toast('Added to cart!');
            })
            .catch(() => { alert('Could not add to cart'); })
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
                if (typeof lucide !== 'undefined') lucide.createIcons();
            });
    });
</script>

<?php include __DIR__ . '/ufooter.php'; ?>
