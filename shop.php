<?php
require_once __DIR__ . '/admin_panel/db.php';
require_once __DIR__ . '/admin_panel/csrf.php';

/* Base URL */
$base_url = BASE_URL;

/* HELPERS */
if (!function_exists('e')) {
    function e($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
    }
}

/* Normalize category key */
if (!function_exists('normalizeCatKey')) {
    function normalizeCatKey($name)
    {
        $key = strtolower(trim((string) $name));
        $key = preg_replace('/[\s\-_]+/', '', $key);
        if (strlen($key) > 3 && substr($key, -1) === 's' && substr($key, -2) !== 'ss') {
            $key = substr($key, 0, -1);
        }
        return $key;
    }
}

/* URL PARAMS */
$search_query = trim($_GET['q'] ?? '');
$filter_cat = trim($_GET['cat'] ?? '');
$sort_by = trim($_GET['sort'] ?? 'popular');

if (!in_array($sort_by, ['popular', 'newest', 'price-asc', 'price-desc', 'rating'], true)) {
    $sort_by = 'popular';
}

/* ============================================================
   ✅ SMART DYNAMIC SEARCH & LOAD PRODUCTS
   ============================================================ */
if ($search_query !== '') {
    // স্মার্ট সার্চ লজিক (Name, Category, Description, Brand, Tag)
    $searchTerm = '%' . $search_query . '%';

    $allStmt = $pdo->prepare("
        SELECT p.*, 
               (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS real_review_count,
               (SELECT COALESCE(AVG(r.rating), 0) FROM reviews r WHERE r.product_id = p.id) AS real_rating
        FROM products p 
        WHERE p.status = 'active' 
        AND (
            p.product_name LIKE :q1 
            OR p.category_name LIKE :q2 
            OR p.description LIKE :q3 
            OR p.brand LIKE :q4 
            OR p.products_tag LIKE :q5
        )
        ORDER BY 
            -- নামের শুরুতে থাকলে সেটি আগে দেখাবে
            CASE WHEN p.product_name LIKE :q_start THEN 1 ELSE 2 END,
            p.id DESC
    ");

    $allStmt->execute([
        ':q1' => $searchTerm,
        ':q2' => $searchTerm,
        ':q3' => $searchTerm,
        ':q4' => $searchTerm,
        ':q5' => $searchTerm,
        ':q_start' => $search_query . '%'
    ]);
} else {
    // সাধারণ লোড (সব প্রোডাক্ট)
    $allStmt = $pdo->query("
        SELECT p.*, 
               (SELECT COUNT(*) FROM reviews r WHERE r.product_id = p.id) AS real_review_count,
               (SELECT COALESCE(AVG(r.rating), 0) FROM reviews r WHERE r.product_id = p.id) AS real_rating
        FROM products p 
        WHERE p.status = 'active' 
        ORDER BY p.id DESC
    ");
}

$allProducts = $allStmt->fetchAll();

$byId = [];
foreach ($allProducts as $p) {
    $p['total_reviews'] = (int) $p['real_review_count'];
    $p['rating'] = (float) $p['real_rating'];
    $byId[(int) $p['id']] = $p;
}

$products = $allProducts;

/* LOAD CATEGORIES — DEDUPLICATED */
$categoryMap = [];
$seenKeys = [];

try {
    $catStmt = $pdo->query("SELECT id, name, slug FROM categories WHERE status = 'active' ORDER BY name ASC");
    foreach ($catStmt->fetchAll() as $c) {
        $name = trim($c['name'] ?? '');
        if ($name === '')
            continue;
        $key = normalizeCatKey($name);
        if ($key === '' || isset($seenKeys[$key]))
            continue;
        $seenKeys[$key] = true;
        $categoryMap[] = [
            'name' => $name,
            'slug' => !empty($c['slug']) ? $c['slug'] : strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name)),
            'key' => $key,
        ];
    }
} catch (PDOException $e) {
}

foreach ($allProducts as $p) {
    $name = trim($p['category_name'] ?? '');
    if ($name === '')
        continue;
    $key = normalizeCatKey($name);
    if ($key === '' || isset($seenKeys[$key]))
        continue;
    $seenKeys[$key] = true;
    $categoryMap[] = [
        'name' => $name,
        'slug' => strtolower(preg_replace('/[^a-z0-9]+/i', '-', $name)),
        'key' => $key,
    ];
}

usort($categoryMap, fn($a, $b) => strcasecmp($a['name'], $b['name']));
$categoryList = $categoryMap;

/* CATEGORY PRODUCT COUNTS */
$categoryCounts = [];
foreach ($categoryList as $c) {
    $count = 0;
    foreach ($allProducts as $pp) {
        if (normalizeCatKey($pp['category_name'] ?? '') === $c['key']) {
            $count++;
        }
    }
    $categoryCounts[$c['key']] = $count;
}

/* TOP NAV CATEGORIES */
$navCats = [
    ['label' => 'Smartwatches', 'slug' => 'smartwatches', 'icon' => 'watch'],
    ['label' => 'Earbuds', 'slug' => 'earbuds', 'icon' => 'headphones'],
    ['label' => 'Power Banks', 'slug' => 'power-banks', 'icon' => 'battery-charging'],
    ['label' => 'Gaming Gear', 'slug' => 'gaming-gear', 'icon' => 'gamepad-2'],
    ['label' => 'Chargers', 'slug' => 'chargers', 'icon' => 'plug-zap'],
];

/* CART AJAX (centralized) */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (handle_cart_ajax())
        exit;
}

$cart_count = cart_payload()['count'];

/* HERO PRODUCT */
$heroProduct = null;
if (!empty($allProducts)) {
    $sortedHero = $allProducts;
    usort($sortedHero, fn($a, $b) => ((float) ($b['rating'] ?? 0)) <=> ((float) ($a['rating'] ?? 0)));
    $heroProduct = $sortedHero[0];
}

/* PAGE VARIABLES */
$page_title = 'Shop — Quantum Gadget';
$page_desc = 'Explore our full collection of premium gadgets.';
$current_page = 'shop';

include __DIR__ . '/uheader.php';
?>

<style>
    .page-grid {
        background-image: linear-gradient(to right, rgba(13, 15, 18, .05) 1px, transparent 1px), linear-gradient(to bottom, rgba(13, 15, 18, .05) 1px, transparent 1px);
        background-size: 64px 64px;
    }

    .filter-block {
        padding: 1.5rem 0;
        border-bottom: 1px solid #E4E7EB;
    }

    .filter-block:last-child {
        border-bottom: none;
    }

    .cbx {
        appearance: none;
        width: 18px;
        height: 18px;
        border: 1.5px solid #CED2D8;
        border-radius: 5px;
        position: relative;
        cursor: pointer;
        transition: background .2s, border-color .2s;
        flex-shrink: 0;
        background: #fff;
    }

    .cbx:hover {
        border-color: #0D0F12;
    }

    .cbx:checked {
        background: #0D0F12;
        border-color: #0D0F12;
    }

    .cbx:checked::after {
        content: '';
        position: absolute;
        left: 5px;
        top: 1px;
        width: 5px;
        height: 10px;
        border: solid #fff;
        border-width: 0 2px 2px 0;
        transform: rotate(45deg);
    }

    input[type="range"] {
        -webkit-appearance: none;
        appearance: none;
        width: 100%;
        height: 4px;
        background: #CED2D8;
        border-radius: 9999px;
        outline: none;
    }

    input[type="range"]::-webkit-slider-thumb {
        -webkit-appearance: none;
        width: 18px;
        height: 18px;
        background: #0D0F12;
        border-radius: 50%;
        cursor: pointer;
        border: 2px solid #ECEEF1;
        box-shadow: 0 0 0 1px #0D0F12;
    }

    .cat-list-wrap {
        max-height: 280px;
        overflow-y: auto;
        padding-right: 6px;
        scrollbar-width: thin;
        scrollbar-color: #CED2D8 transparent;
    }

    .cat-list-wrap::-webkit-scrollbar {
        width: 5px;
    }

    .cat-list-wrap::-webkit-scrollbar-thumb {
        background: #CED2D8;
        border-radius: 4px;
    }

    .cat-search-input {
        width: 100%;
        padding: 0.6rem 0.9rem 0.6rem 2.25rem;
        background: #fff;
        border: 1.5px solid #CED2D8;
        border-radius: 12px;
        font-size: 0.8125rem;
        color: #0D0F12;
        transition: border-color .2s, box-shadow .2s;
    }

    .cat-search-input:focus {
        outline: none;
        border-color: #0D0F12;
        box-shadow: 0 0 0 3px rgba(255, 77, 26, .1);
    }

    .cat-filter-btn.hidden-by-search {
        display: none !important;
    }

    .products-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 0.75rem;
    }

    @media (min-width: 640px) {
        .products-grid {
            gap: 1rem;
        }
    }

    @media (min-width: 1024px) {
        .products-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }

    @media (min-width: 1280px) {
        .products-grid {
            grid-template-columns: repeat(4, 1fr);
        }
    }

    .product-card {
        transition: transform .35s cubic-bezier(.2, .8, .2, 1), box-shadow .35s, border-color .3s;
        display: flex;
        flex-direction: column;
        height: 100%;
    }

    .product-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 24px 48px -24px rgba(13, 15, 18, .25);
        border-color: #0D0F12;
    }

    .card-image {
        position: relative;
        margin: 8px;
        border-radius: 14px;
        overflow: hidden;
        aspect-ratio: 4/5;
        background: #171A1F;
        padding: 8px;
        flex-shrink: 0;
    }

    .card-image img {
        width: 100%;
        height: 100%;
        object-fit: contain;
    }

    .card-body {
        padding: 0.5rem 0.5rem 0.75rem 0.5rem;
        display: flex;
        flex-direction: column;
        flex: 1;
    }

    .card-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: auto;
        padding-top: 12px;
    }

    .btn-compare {
        width: 40px;
        height: 40px;
        flex-shrink: 0;
        border-radius: 9999px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 1px solid #CED2D8;
        background: #F8F9FB;
        transition: all 0.2s;
    }

    .btn-compare:hover {
        background: #FF4D1A;
        border-color: #FF4D1A;
        color: #0D0F12;
    }

    .btn-add-cart {
        flex: 1;
        height: 40px;
        border-radius: 9999px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        background: #0D0F12;
        color: #fff;
        font-weight: 700;
        font-size: 13px;
        transition: all 0.2s;
    }

    .btn-add-cart:hover {
        background: #FF4D1A;
        color: #0D0F12;
    }

    @media (min-width: 769px) {
        .products-grid.list-view {
            display: flex !important;
            flex-direction: column !important;
            gap: 1.5rem !important;
        }

        .products-grid.list-view .product-card {
            flex-direction: row !important;
            align-items: stretch !important;
        }

        .products-grid.list-view .card-image {
            width: 240px !important;
            min-width: 240px !important;
            height: auto !important;
            aspect-ratio: auto !important;
            margin: 12px !important;
        }

        .products-grid.list-view .card-body {
            padding: 1.5rem 2rem 1.5rem 1rem !important;
            justify-content: center;
        }

        .products-grid.list-view .list-desc {
            display: block !important;
            margin-bottom: 1rem;
        }

        .products-grid.list-view .card-actions {
            margin-top: 0;
            width: 100%;
            max-width: 300px;
        }
    }

    @media (max-width: 768px) {

        .products-grid,
        .products-grid.list-view {
            display: grid !important;
            grid-template-columns: repeat(2, 1fr) !important;
            gap: 0.5rem !important;
        }

        .products-grid.list-view .product-card {
            flex-direction: column !important;
        }

        .products-grid.list-view .card-image {
            width: calc(100% - 16px) !important;
            min-width: auto !important;
            height: auto !important;
            aspect-ratio: 4/5 !important;
            margin: 8px !important;
        }

        .products-grid.list-view .card-body {
            padding: 0.5rem 0.5rem 0.75rem 0.5rem !important;
        }

        .products-grid.list-view .list-desc {
            display: none !important;
        }

        .btn-compare {
            width: 34px;
            height: 34px;
        }

        .btn-add-cart {
            height: 34px;
            font-size: 11px;
            padding: 0 4px;
        }

        .btn-add-cart i {
            width: 14px;
            height: 14px;
        }
    }
</style>

<main id="main">
    <!-- HEADER SECTION -->
    <section class="relative overflow-hidden border-b border-line">
        <div class="absolute inset-0 page-grid opacity-70 pointer-events-none"></div>
        <div
            class="absolute -top-40 -left-40 w-[560px] h-[560px] bg-signal/25 rounded-full blur-[130px] pointer-events-none">
        </div>
        <div
            class="absolute -top-40 -right-40 w-[560px] h-[560px] bg-volt/25 rounded-full blur-[130px] pointer-events-none">
        </div>

        <div class="relative max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-10 lg:py-20">
            <nav aria-label="Breadcrumb" class="mb-6 lg:mb-8">
                <ol
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/80 backdrop-blur border border-line shadow-soft text-sm">
                    <li><a href="<?= $base_url ?>/index.php"
                            class="text-muted hover:text-signal transition font-medium">Home</a></li>
                    <li><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-muted"></i></li>
                    <li class="font-semibold text-ink" aria-current="page">Shop</li>
                </ol>
            </nav>

            <div class="grid lg:grid-cols-12 gap-10 lg:gap-16 items-center">
                <div class="lg:col-span-6">
                    <span
                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-ink text-white text-xs font-bold tracking-widest uppercase mb-4 lg:mb-6 shadow-elevated">
                        <span class="w-1.5 h-1.5 rounded-full bg-signal animate-pulse"></span>
                        <?= $search_query !== '' ? 'Search Results' : ($filter_cat !== '' && strtolower($filter_cat) !== 'all' ? 'Filtered' : 'All Products') ?>
                    </span>
                    <h1
                        class="font-display text-4xl sm:text-5xl lg:text-7xl xl:text-8xl font-bold tracking-tighter leading-[.88] text-ink">
                        <?php if ($search_query !== ''): ?>
                            Search:<br>"<?= e($search_query) ?>"
                        <?php elseif ($filter_cat !== '' && strtolower($filter_cat) !== 'all'): ?>
                            <?= e($filter_cat) ?><br>Collection
                        <?php else: ?>
                            Explore Our<br>Collection
                        <?php endif; ?>
                    </h1>
                    <p class="text-muted text-base lg:text-xl mt-6 lg:mt-8 max-w-xl leading-relaxed">
                        Browse premium gadgets — smartwatches, earbuds, power banks, chargers &amp; gaming gear.
                    </p>

                    <div class="flex flex-wrap items-center gap-2 mt-6 lg:mt-8" id="quickCatsBar">
                        <?php $isAllActive = ($filter_cat === '' || strtolower($filter_cat) === 'all'); ?>
                        <button type="button" data-cat="" data-slug=""
                            class="quick-cat-btn inline-flex items-center gap-1.5 px-4 py-2 rounded-full <?= $isAllActive ? 'bg-ink text-white' : 'bg-white border border-line text-ink hover:border-ink' ?> text-sm font-semibold transition-all">
                            <i data-lucide="layout-grid" class="w-3.5 h-3.5 text-signal"></i> All
                        </button>
                        <?php foreach ($navCats as $nc): ?>
                            <button type="button" data-cat="<?= e($nc['label']) ?>" data-slug="<?= e($nc['slug']) ?>"
                                class="quick-cat-btn inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white border border-line text-ink hover:border-ink text-sm font-semibold transition-all">
                                <i data-lucide="<?= e($nc['icon']) ?>" class="w-3.5 h-3.5 text-signal"></i>
                                <?= e($nc['label']) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <div class="flex flex-wrap items-center gap-6 mt-8 pt-6 lg:pt-8 border-t border-line">
                        <div>
                            <p class="font-display text-2xl lg:text-3xl font-bold tnum leading-none mb-1"
                                id="heroProductCount"><?= count($allProducts) ?></p>
                            <p class="text-[10px] text-muted font-bold tracking-widest uppercase">Products</p>
                        </div>
                        <div class="w-px h-8 lg:h-10 bg-line"></div>
                        <div>
                            <p class="font-display text-2xl lg:text-3xl font-bold tnum leading-none mb-1">
                                <?= count($categoryList) ?></p>
                            <p class="text-[10px] text-muted font-bold tracking-widest uppercase">Categories</p>
                        </div>
                    </div>
                </div>

                <?php if ($heroProduct): ?>
                    <div class="lg:col-span-6 relative hidden lg:block">
                        <div class="relative">
                            <div
                                class="absolute -inset-8 bg-gradient-to-br from-signal/25 via-volt/20 to-transparent rounded-[56px] blur-3xl pointer-events-none">
                            </div>
                            <div
                                class="relative rounded-[32px] bg-white border border-line shadow-elevated overflow-hidden">
                                <a href="<?= $base_url ?>/pdetails.php?id=<?= $heroProduct['id'] ?>"
                                    class="block relative m-3 rounded-[24px] overflow-hidden aspect-[16/10] bg-ink-2 group p-4">
                                    <img src="<?= e($heroProduct['image']) ?>" alt="Featured"
                                        class="w-full h-full object-contain group-hover:scale-105 transition-transform duration-700">
                                    <div
                                        class="absolute inset-0 bg-gradient-to-t from-ink/70 via-ink/10 to-transparent pointer-events-none">
                                    </div>
                                    <div class="absolute bottom-4 left-4 right-4 flex items-end justify-between">
                                        <div>
                                            <p class="text-[10px] text-white/70 font-bold tracking-widest uppercase mb-1">
                                                Featured</p>
                                            <p class="font-display font-bold text-white text-2xl leading-tight">
                                                <?= e($heroProduct['product_name']) ?></p>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- MAIN SHOP SECTION -->
    <section class="py-8 lg:py-16">
        <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">
            <button id="filterToggle"
                class="lg:hidden w-full mb-6 flex items-center justify-between px-5 py-4 rounded-2xl bg-white border border-line font-bold shadow-soft">
                <span class="flex items-center gap-2"><i data-lucide="sliders-horizontal" class="w-5 h-5"></i>
                    Filters</span>
                <i data-lucide="chevron-down" class="w-5 h-5"></i>
            </button>

            <div class="grid lg:grid-cols-[280px_1fr] gap-8 lg:gap-10">
                <!-- FILTER SIDEBAR -->
                <aside id="filterSidebar" class="hidden lg:block">
                    <div class="sticky top-32">
                        <div class="flex items-center justify-between pb-5 mb-2">
                            <h2 class="font-display font-bold text-xl flex items-center gap-2"><i
                                    data-lucide="sliders-horizontal" class="w-5 h-5"></i> Filters</h2>
                            <button type="button" id="resetFiltersBtn"
                                class="text-xs font-bold text-signal hover:underline">Reset</button>
                        </div>

                        <div class="filter-block">
                            <h3 class="font-display font-semibold text-xs tracking-widest uppercase text-muted mb-3">
                                Category</h3>
                            <div class="relative mb-3">
                                <i data-lucide="search"
                                    class="absolute left-3 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-muted pointer-events-none"></i>
                                <input type="text" id="catSearchInput" placeholder="Search categories…"
                                    class="cat-search-input" autocomplete="off">
                            </div>

                            <ul class="space-y-2.5 cat-list-wrap" id="categoryFilterList">
                                <li>
                                    <button type="button" data-cat-filter="" data-cat-key=""
                                        class="cat-filter-btn flex items-center gap-3 text-sm w-full text-left font-bold text-ink transition">
                                        <span class="w-1.5 h-1.5 rounded-full bg-signal"></span>
                                        All categories
                                        <span
                                            class="ml-auto text-[10px] text-muted font-mono tnum"><?= count($allProducts) ?></span>
                                    </button>
                                </li>
                                <?php foreach ($categoryList as $c): ?>
                                    <li data-cat-item>
                                        <button type="button" data-cat-filter="<?= e($c['name']) ?>"
                                            data-cat-key="<?= e($c['key']) ?>"
                                            class="cat-filter-btn flex items-center gap-3 text-sm w-full text-left text-muted hover:text-signal transition">
                                            <span class="w-1.5 h-1.5 rounded-full bg-line"></span>
                                            <span class="truncate flex-1"><?= e($c['name']) ?></span>
                                            <span
                                                class="text-[10px] text-muted font-mono tnum"><?= (int) ($categoryCounts[$c['key']] ?? 0) ?></span>
                                        </button>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                            <p id="catNoResult" class="hidden text-xs text-muted italic py-2 text-center">No categories
                                match.</p>
                        </div>

                        <div class="filter-block">
                            <h3 class="font-display font-semibold text-xs tracking-widest uppercase text-muted mb-4">
                                Price Range</h3>
                            <div class="flex items-center justify-between text-sm font-bold mb-3">
                                <span class="tnum">৳0</span>
                                <span class="tnum">৳<span id="priceMax">5000</span></span>
                            </div>
                            <input type="range" id="priceRange" min="0" max="5000" step="50" value="5000">
                            <p class="text-[10px] text-muted mt-2">Show products up to ৳<span
                                    id="priceMaxLabel">5,000</span></p>
                        </div>

                        <div class="filter-block">
                            <h3 class="font-display font-semibold text-xs tracking-widest uppercase text-muted mb-4">
                                Rating</h3>
                            <ul class="space-y-3">
                                <?php foreach ([5 => '5 stars', 4 => '4+ stars', 3 => '3+ stars'] as $r => $lbl): ?>
                                    <li>
                                        <label class="flex items-center gap-3 cursor-pointer group">
                                            <input type="checkbox" class="cbx" data-filter="rating" value="<?= $r ?>">
                                            <span class="text-sm group-hover:text-signal transition"><?= $lbl ?></span>
                                        </label>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>

                        <div class="pt-6">
                            <button id="applyFilters"
                                class="w-full py-4 rounded-2xl bg-ink text-white font-bold hover:bg-signal hover:text-ink transition-all duration-300 shadow-soft hover:shadow-glow inline-flex items-center justify-center gap-2">
                                <i data-lucide="check" class="w-4 h-4"></i> Apply Filters
                            </button>
                            <p id="activeFilterInfo" class="hidden text-[11px] text-center mt-3 text-muted"></p>
                        </div>
                    </div>
                </aside>

                <!-- PRODUCTS AREA -->
                <div>
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 mb-6">
                        <p class="text-sm text-muted">
                            Showing <span id="showingCount" class="text-ink font-bold"><?= count($allProducts) ?></span>
                            of <span class="text-ink font-bold" id="totalCount"><?= count($allProducts) ?></span>
                            products
                        </p>

                        <div class="flex items-center gap-2 sm:gap-3">
                            <div class="relative">
                                <select id="sortSelect"
                                    class="appearance-none pl-4 sm:pl-5 pr-10 sm:pr-12 py-2.5 sm:py-3 rounded-full bg-white border border-line text-xs sm:text-sm font-semibold focus:outline-none focus:border-ink cursor-pointer shadow-soft">
                                    <option value="popular" <?= $sort_by === 'popular' ? 'selected' : '' ?>>Sort:
                                        Popularity</option>
                                    <option value="newest" <?= $sort_by === 'newest' ? 'selected' : '' ?>>Newest Arrivals
                                    </option>
                                    <option value="price-asc" <?= $sort_by === 'price-asc' ? 'selected' : '' ?>>Price: Low
                                        to High</option>
                                    <option value="price-desc" <?= $sort_by === 'price-desc' ? 'selected' : '' ?>>Price:
                                        High to Low</option>
                                    <option value="rating" <?= $sort_by === 'rating' ? 'selected' : '' ?>>Top Rated
                                    </option>
                                </select>
                                <i data-lucide="chevron-down"
                                    class="absolute right-3 sm:right-4 top-1/2 -translate-y-1/2 w-3 h-3 sm:w-4 sm:h-4 pointer-events-none"></i>
                            </div>

                            <div class="flex items-center rounded-full bg-white border border-line p-1 shadow-soft">
                                <button
                                    class="view-btn w-9 h-9 sm:w-10 sm:h-10 rounded-full flex items-center justify-center transition-all duration-300 bg-ink text-white"
                                    data-view="grid" aria-label="Grid view" aria-pressed="true">
                                    <i data-lucide="layout-grid" class="w-3.5 h-3.5 sm:w-4 sm:h-4"></i>
                                </button>
                                <button
                                    class="view-btn w-9 h-9 sm:w-10 sm:h-10 rounded-full flex items-center justify-center transition-all duration-300 text-muted hover:text-ink"
                                    data-view="list" aria-label="List view" aria-pressed="false">
                                    <i data-lucide="list" class="w-3.5 h-3.5 sm:w-4 sm:h-4"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <?php if (empty($allProducts)): ?>
                        <div class="text-center py-20">
                            <div
                                class="w-20 h-20 rounded-full bg-signal/10 text-signal flex items-center justify-center mx-auto mb-6">
                                <i data-lucide="package-x" class="w-10 h-10"></i>
                            </div>
                            <h2 class="font-display text-3xl font-bold mb-3">No products found</h2>
                        </div>
                    <?php else: ?>
                        <div id="productsContainer" class="products-grid">
                            <?php foreach ($allProducts as $p):
                                $old_price = (float) $p['old_price'];
                                $new_price = (float) $p['price'];
                                $discount = $old_price > 0 ? round((($old_price - $new_price) / $old_price) * 100) : 0;
                                $badgeColor = ['HOT' => 'bg-signal text-ink', 'NEW' => 'bg-volt text-ink', 'SALE' => 'bg-ink text-white'][$p['products_tag'] ?? ''] ?? '';
                                $pRating = (float) ($p['rating'] ?? 0);
                                $pTotalReviews = (int) ($p['total_reviews'] ?? 0);
                                $pCat = trim($p['category_name'] ?? '');
                                $pCatKey = normalizeCatKey($pCat);
                                $stockQty = (int) ($p['stock'] ?? 0);
                                ?>
                                <article class="product-card bg-card rounded-[18px] border border-line overflow-hidden"
                                    data-category="<?= e($pCat) ?>" data-category-key="<?= e($pCatKey) ?>"
                                    data-price="<?= $new_price ?>" data-rating="<?= $pRating ?>" data-id="<?= $p['id'] ?>"
                                    data-idx="<?= (int) $p['id'] ?>">
                                    <!-- Image Area -->
                                    <div class="card-image">
                                        <a href="<?= $base_url ?>/pdetails.php?id=<?= $p['id'] ?>" class="block w-full h-full">
                                            <img src="<?= e($p['image']) ?>" alt="<?= e($p['product_name']) ?>" loading="lazy"
                                                class="w-full h-full object-contain hover:scale-105 transition-transform duration-700">
                                        </a>
                                        <div
                                            class="absolute top-2 left-2 sm:top-2.5 sm:left-2.5 flex flex-col gap-1 items-start pointer-events-none">
                                            <?php if ($discount > 0): ?><span
                                                    class="px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-md bg-signal text-ink text-[9px] sm:text-[10px] font-bold">-<?= $discount ?>%</span><?php endif; ?>
                                            <?php if (!empty($p['products_tag']) && $p['products_tag'] !== 'SALE'): ?><span
                                                    class="px-2 py-0.5 sm:px-2.5 sm:py-1 rounded-md text-[9px] sm:text-[10px] font-bold <?= $badgeColor ?>"><?= e($p['products_tag']) ?></span><?php endif; ?>
                                        </div>
                                        <button type="button" data-quick="<?= $p['id'] ?>"
                                            class="hidden md:flex absolute left-2.5 right-2.5 bottom-2.5 py-2.5 rounded-full bg-white/80 backdrop-blur-md text-ink text-xs font-bold items-center justify-center gap-1.5 opacity-0 translate-y-2 hover:opacity-100 hover:translate-y-0 transition">
                                            <i data-lucide="eye" class="w-3.5 h-3.5"></i> Quick view
                                        </button>
                                    </div>

                                    <!-- Body Area -->
                                    <div class="card-body">
                                        <p class="text-[9px] sm:text-[11px] text-muted truncate"><?= e($pCat) ?></p>

                                        <h3
                                            class="font-display font-semibold text-[12px] sm:text-[15px] leading-snug line-clamp-2 min-h-[2.4em] mt-0.5">
                                            <a href="<?= $base_url ?>/pdetails.php?id=<?= $p['id'] ?>"
                                                class="hover:text-signal transition"><?= e($p['product_name']) ?></a>
                                        </h3>

                                        <!-- Rating -->
                                        <?php if ($pTotalReviews > 0): ?>
                                            <div class="flex items-center gap-1 mt-1 sm:mt-1.5 text-[10px] sm:text-xs">
                                                <i data-lucide="star" class="w-3 h-3 sm:w-3.5 sm:h-3.5 fill-signal text-signal"></i>
                                                <span class="font-semibold tnum"><?= number_format($pRating, 1) ?></span>
                                                <span class="text-muted tnum">(<?= $pTotalReviews ?>)</span>
                                            </div>
                                        <?php else: ?>
                                            <div class="flex items-center gap-1 mt-1 sm:mt-1.5 text-[10px] sm:text-xs">
                                                <span class="text-muted text-[9px] sm:text-[10px] italic">No reviews yet</span>
                                            </div>
                                        <?php endif; ?>

                                        <!-- Description (Hidden in Grid, Visible in List) -->
                                        <p class="hidden list-desc text-sm text-muted mt-3 leading-relaxed">
                                            <?= e(!empty($p['short_desc']) ? $p['short_desc'] : mb_substr($p['description'] ?? '', 0, 150)) ?>
                                        </p>

                                        <!-- Price -->
                                        <div class="flex items-baseline gap-1 sm:gap-2 mt-1 sm:mt-2.5 mb-2">
                                            <span
                                                class="font-display font-bold text-[14px] sm:text-xl tracking-tight tnum">৳<?= number_format($new_price) ?></span>
                                            <?php if ($old_price > 0): ?><span
                                                    class="text-[9px] sm:text-xs text-muted line-through tnum">৳<?= number_format($old_price) ?></span><?php endif; ?>
                                        </div>

                                        <!-- Stock Status -->
                                        <p
                                            class="text-[10px] sm:text-[11px] font-semibold mb-2 <?= $stockQty > 0 ? 'text-emerald-600' : 'text-red-500' ?>">
                                            <?= $stockQty > 0 ? 'In stock' : 'Out of stock' ?>
                                        </p>

                                        <!-- Actions Area -->
                                        <div class="card-actions">
                                            <button type="button" onclick="addToCompare(<?= $p['id'] ?>)" class="btn-compare"
                                                title="Compare">
                                                <i data-lucide="scale" class="w-4 h-4 sm:w-5 sm:h-5"></i>
                                            </button>

                                            <?php if ($stockQty > 0): ?>
                                                <button type="button" data-add="<?= $p['id'] ?>" class="btn-add-cart">
                                                    <i data-lucide="shopping-cart" class="w-3.5 h-3.5 sm:w-4 sm:h-4"></i>
                                                    <span class="hidden sm:inline">Add to cart</span>
                                                    <span class="sm:hidden">Add</span>
                                                </button>
                                            <?php else: ?>
                                                <button type="button" disabled
                                                    class="flex-1 h-[34px] sm:h-[40px] rounded-full bg-gray-200 text-gray-500 font-bold text-[11px] sm:text-[13px] cursor-not-allowed border border-gray-300">
                                                    Out of Stock
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                        </div>

                        <p id="emptyState" class="hidden text-center text-muted py-16">
                            <i data-lucide="search-x" class="w-12 h-12 mx-auto mb-3 text-line"></i>
                            No products match your filters.
                            <button type="button" id="clearFiltersInline"
                                class="text-signal font-bold hover:underline">Clear filters</button>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
    window.CART_ENDPOINT = '<?= $base_url ?>/shop.php';

    const productsContainer = document.getElementById('productsContainer');
    const showingCount = document.getElementById('showingCount');
    const totalCount = document.getElementById('totalCount');
    const heroProductCount = document.getElementById('heroProductCount');
    const emptyState = document.getElementById('emptyState');
    const priceRange = document.getElementById('priceRange');
    const priceMaxEl = document.getElementById('priceMax');
    const priceMaxLabel = document.getElementById('priceMaxLabel');
    const catSearchInput = document.getElementById('catSearchInput');
    const categoryFilterList = document.getElementById('categoryFilterList');
    const catNoResult = document.getElementById('catNoResult');
    const activeFilterInfo = document.getElementById('activeFilterInfo');
    const sortSelect = document.getElementById('sortSelect');

    let activeCategoryKey = '';
    let activeCategoryName = '';
    let maxPrice = 5000;
    let minRating = 0;
    let searchTerm = '';
    let currentSort = 'popular';

    function normCat(s) {
        let key = String(s || '').toLowerCase().replace(/[\s\-_]+/g, '');
        if (key.length > 3 && key.endsWith('s') && !key.endsWith('ss')) {
            key = key.slice(0, -1);
        }
        return key;
    }

    function categoryMatches(cardKey, filterKey) {
        if (!filterKey) return true;
        if (!cardKey) return false;
        if (cardKey === filterKey) return true;
        if (cardKey.includes(filterKey) || filterKey.includes(cardKey)) return true;
        return false;
    }

    function applyFilters() {
        if (!productsContainer) return;

        let visible = 0;
        const cards = productsContainer.querySelectorAll('.product-card');

        cards.forEach(card => {
            const cardCatKey = card.dataset.categoryKey || '';
            const price = parseFloat(card.dataset.price) || 0;
            const rating = parseFloat(card.dataset.rating) || 0;

            let show = true;

            if (activeCategoryKey && !categoryMatches(cardCatKey, activeCategoryKey)) show = false;
            if (show && price > maxPrice) show = false;
            if (show && minRating > 0 && rating < minRating) show = false;

            card.style.display = show ? 'flex' : 'none';
            if (!show) card.style.display = 'none';

            if (show) {
                visible++;
                if (productsContainer.classList.contains('list-view')) {
                    card.style.flexDirection = 'row';
                } else {
                    card.style.flexDirection = '';
                }
            }
        });

        if (showingCount) showingCount.textContent = visible;
        if (heroProductCount) heroProductCount.textContent = visible;
        if (emptyState) emptyState.classList.toggle('hidden', visible > 0);

        if (productsContainer) {
            productsContainer.style.display = visible > 0 ? '' : 'none';
        }

        if (activeFilterInfo) {
            const parts = [];
            if (activeCategoryName) parts.push('Category: ' + activeCategoryName);
            if (maxPrice < 5000) parts.push('Max: ৳' + maxPrice);
            if (minRating > 0) parts.push(minRating + '+ stars');
            if (parts.length > 0) {
                activeFilterInfo.textContent = 'Active: ' + parts.join(' · ');
                activeFilterInfo.classList.remove('hidden');
            } else {
                activeFilterInfo.classList.add('hidden');
            }
        }
    }

    function applySort(mode) {
        if (!productsContainer) return;
        const cards = [...productsContainer.querySelectorAll('.product-card')];

        cards.sort((a, b) => {
            const priceA = parseFloat(a.dataset.price) || 0;
            const priceB = parseFloat(b.dataset.price) || 0;
            const ratingA = parseFloat(a.dataset.rating) || 0;
            const ratingB = parseFloat(b.dataset.rating) || 0;
            const idA = parseFloat(a.dataset.idx) || 0;
            const idB = parseFloat(b.dataset.idx) || 0;

            switch (mode) {
                case 'price-asc': return priceA - priceB;
                case 'price-desc': return priceB - priceA;
                case 'rating': return ratingB - ratingA;
                case 'newest': return idB - idA;
                default: return ratingB - ratingA || idB - idA;
            }
        });

        cards.forEach(c => productsContainer.appendChild(c));
    }

    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            currentSort = this.value;
            applySort(currentSort);
        });
    }

    if (catSearchInput) {
        catSearchInput.addEventListener('input', function () {
            searchTerm = this.value.trim().toLowerCase();
            filterCategoryList();
        });
    }

    function filterCategoryList() {
        if (!categoryFilterList) return;
        const items = categoryFilterList.querySelectorAll('li[data-cat-item]');
        let shown = 0;

        items.forEach(li => {
            const btn = li.querySelector('.cat-filter-btn');
            const name = (btn?.dataset.catFilter || '').toLowerCase();
            const match = searchTerm === '' || name.includes(searchTerm);
            li.classList.toggle('hidden-by-search', !match);
            if (match) shown++;
        });

        if (catNoResult) catNoResult.classList.toggle('hidden', shown > 0);
    }

    if (categoryFilterList) {
        categoryFilterList.querySelectorAll('.cat-filter-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const name = btn.dataset.catFilter || '';
                const key = btn.dataset.catKey || normCat(name);
                setActiveCategory(key, name);
                applyFilters();

                if (window.innerWidth < 1024) {
                    document.getElementById('filterSidebar')?.classList.add('hidden');
                    productsContainer?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });
    }

    function setActiveCategory(key, name) {
        activeCategoryKey = key || '';
        activeCategoryName = name || '';

        if (categoryFilterList) {
            categoryFilterList.querySelectorAll('.cat-filter-btn').forEach(b => {
                const bKey = b.dataset.catKey || normCat(b.dataset.catFilter || '');
                const isActive = (bKey === activeCategoryKey);
                b.classList.toggle('font-bold', isActive);
                b.classList.toggle('text-ink', isActive);
                b.classList.toggle('text-muted', !isActive);
                const dot = b.querySelector('span:first-child');
                if (dot) {
                    dot.classList.toggle('bg-signal', isActive);
                    dot.classList.toggle('bg-line', !isActive);
                }
            });
        }

        document.querySelectorAll('.quick-cat-btn').forEach(b => {
            const bCat = b.dataset.cat || '';
            const bSlug = b.dataset.slug || '';
            const bKey = normCat(bSlug || bCat);
            const isActive = (bKey && bKey === activeCategoryKey) ||
                (bCat && normCat(bCat) === activeCategoryKey) ||
                (activeCategoryKey === '' && bCat === '' && bSlug === '');
            b.classList.toggle('bg-ink', isActive);
            b.classList.toggle('text-white', isActive);
            b.classList.toggle('bg-white', !isActive);
            b.classList.toggle('border', !isActive);
            b.classList.toggle('border-line', !isActive);
            b.classList.toggle('hover:border-ink', !isActive);
        });
    }

    document.querySelectorAll('.quick-cat-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const name = btn.dataset.cat || '';
            const slug = btn.dataset.slug || '';
            const key = normCat(slug || name);
            setActiveCategory(key, name);
            applyFilters();
        });
    });

    if (priceRange) {
        priceRange.addEventListener('input', () => {
            maxPrice = parseInt(priceRange.value) || 0;
            if (priceMaxEl) priceMaxEl.textContent = maxPrice;
            if (priceMaxLabel) priceMaxLabel.textContent = maxPrice.toLocaleString('en-IN');
            applyFilters();
        });
    }

    const ratingCheckboxes = document.querySelectorAll('.cbx[data-filter="rating"]');
    ratingCheckboxes.forEach(cb => {
        cb.addEventListener('change', () => {
            const checked = [...ratingCheckboxes].filter(c => c.checked).map(c => Number(c.value));
            minRating = checked.length > 0 ? Math.min(...checked) : 0;
            applyFilters();
        });
    });

    document.getElementById('applyFilters')?.addEventListener('click', () => {
        applyFilters();
        if (window.innerWidth < 1024) {
            document.getElementById('filterSidebar')?.classList.add('hidden');
            productsContainer?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });

    document.getElementById('resetFiltersBtn')?.addEventListener('click', resetAll);
    document.getElementById('clearFiltersInline')?.addEventListener('click', resetAll);

    function resetAll() {
        activeCategoryKey = '';
        activeCategoryName = '';
        maxPrice = 5000;
        minRating = 0;
        searchTerm = '';

        if (priceRange) priceRange.value = 5000;
        if (priceMaxEl) priceMaxEl.textContent = '5000';
        if (priceMaxLabel) priceMaxLabel.textContent = '5,000';
        if (catSearchInput) catSearchInput.value = '';

        ratingCheckboxes.forEach(cb => cb.checked = false);
        setActiveCategory('', '');

        applyFilters();
    }

    document.querySelectorAll('.view-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const view = btn.dataset.view;
            document.querySelectorAll('.view-btn').forEach(b => {
                const isActive = b === btn;
                b.classList.toggle('bg-ink', isActive);
                b.classList.toggle('text-white', isActive);
                b.classList.toggle('text-muted', !isActive);
                b.classList.toggle('hover:text-ink', !isActive);
                b.setAttribute('aria-pressed', String(isActive));
            });
            if (productsContainer) {
                productsContainer.classList.toggle('list-view', view === 'list');
                applyFilters();
            }
            if (typeof lucide !== 'undefined') lucide.createIcons();
        });
    });

    /* ADD TO CART HANDLER */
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
        btn.innerHTML = '<i data-lucide="loader" class="w-4 h-4 animate-spin"></i>';

        fetch('<?= $base_url ?>/cart.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                document.querySelectorAll('.cart-badge, .cart-badge-text, .cart-count').forEach(el => { el.textContent = data.count; });
                if (typeof window.toast === 'function') window.toast('Added to cart!');
                else alert('Added to cart!');
            })
            .catch(() => {
                alert('Could not add to cart');
            })
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = '<i data-lucide="shopping-cart" class="w-3.5 h-3.5 sm:w-4 sm:h-4"></i><span class="hidden sm:inline">Add to cart</span><span class="sm:hidden">Add</span>';
                if (typeof lucide !== 'undefined') lucide.createIcons();
            });
    });

    const filterToggle = document.getElementById('filterToggle');
    const filterSidebar = document.getElementById('filterSidebar');
    if (filterToggle && filterSidebar) {
        filterToggle.addEventListener('click', () => filterSidebar.classList.toggle('hidden'));
    }

    document.addEventListener('DOMContentLoaded', () => {
        <?php if ($filter_cat !== '' && strtolower($filter_cat) !== 'all'): ?>
                (function () {
                    const urlCat = <?= json_encode($filter_cat) ?>;
                    const urlKey = normCat(urlCat);
                    let matchedName = urlCat;
                    let matchedKey = urlKey;

                    if (categoryFilterList) {
                        let btn = categoryFilterList.querySelector('.cat-filter-btn[data-cat-key="' + urlKey + '"]');
                        if (!btn) {
                            const buttons = categoryFilterList.querySelectorAll('.cat-filter-btn');
                            for (let b of buttons) {
                                if (normCat(b.dataset.catFilter) === urlKey) {
                                    btn = b; break;
                                }
                            }
                        }
                        if (btn) {
                            matchedName = btn.dataset.catFilter;
                            matchedKey = btn.dataset.catKey;
                        }
                    }
                    setActiveCategory(matchedKey, matchedName);
                })();
        <?php endif; ?>

        applyFilters();
        if (currentSort !== 'popular') applySort(currentSort);
        if (typeof lucide !== 'undefined') lucide.createIcons();
    });
</script>

<?php include __DIR__ . '/ufooter.php'; ?>