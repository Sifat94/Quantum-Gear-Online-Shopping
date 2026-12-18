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

if (!function_exists('formatDescription')) {
    function formatDescription($text)
    {
        $text = e($text);
        $text = preg_replace('/^### (.*)$/m', '<h3 class="font-display font-bold text-xl mt-6 mb-3 text-ink">$1</h3>', $text);
        $text = preg_replace('/^- (.*)$/m', '<li class="ml-5 list-disc mb-1">$1</li>', $text);
        $text = nl2br($text);
        return $text;
    }
}

/* LOAD ALL PRODUCTS */
$stmt = $pdo->query("SELECT * FROM products WHERE status = 'active' ORDER BY id DESC");
$dbProducts = $stmt->fetchAll();
$byId = [];
foreach ($dbProducts as $p) {
    $byId[(int) $p['id']] = $p;
}
$products = $dbProducts;

/* CART AJAX */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] !== 'submit_review') {
    if (handle_cart_ajax())
        exit;
}
$cart_count = cart_payload()['count'];

/* GET CURRENT PRODUCT */
$product_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if (!isset($byId[$product_id])) {
    $page_title = 'Product not found — Quantum Gadget';
    $current_page = 'shop';
    include __DIR__ . '/uheader.php';
    ?>
    <main id="main" class="min-h-[60vh] flex items-center justify-center py-20">
        <div class="text-center max-w-md mx-auto px-4">
            <h1 class="font-display text-4xl font-bold mb-4">Product not found</h1>
            <a href="<?= $base_url ?>/shop.php"
                class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-ink text-white font-bold">Browse shop</a>
        </div>
    </main>
    <?php
    include __DIR__ . '/ufooter.php';
    exit;
}

$p = $byId[$product_id];

track_recently_viewed($product_id);
$product_stock = (int) ($p['stock'] ?? 0);
$old_price = (float) $p['old_price'];
$new_price = (float) $p['price'];
$discount = $old_price > 0 ? round((($old_price - $new_price) / $old_price) * 100) : 0;
$u = is_logged_in() ? current_user() : null;

/* ✅ Recently Viewed Session Update */
if (!isset($_SESSION['recently_viewed'])) {
    $_SESSION['recently_viewed'] = [];
}
$_SESSION['recently_viewed'] = array_diff($_SESSION['recently_viewed'], [$product_id]);
array_unshift($_SESSION['recently_viewed'], $product_id);
$_SESSION['recently_viewed'] = array_slice($_SESSION['recently_viewed'], 0, 6);

/* SECURE REVIEW SUBMISSION */
$review_success = '';
$review_error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'submit_review') {
    if (!is_logged_in()) {
        $review_error = 'You must be logged in to write a review.';
    } elseif (!csrf_verify()) {
        $review_error = 'Invalid request. Please refresh and try again.';
    } else {
        $r_rating = max(1, min(5, (int) ($_POST['reviewer_rating'] ?? 5)));
        $r_text = trim($_POST['reviewer_text'] ?? '');

        if ($r_text === '') {
            $review_error = 'Please write your review text.';
        } else {
            $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);

            $boughtStmt = $pdo->prepare("SELECT COUNT(*) FROM orders o JOIN order_items oi ON o.id = oi.order_id WHERE (o.customer_email = :email OR o.customer_phone = :phone) AND oi.product_id = :pid AND o.status = 'delivered'");
            $boughtStmt->execute([':email' => $u['email'], ':phone' => $u['phone'] ?: 'none', ':pid' => $product_id]);
            $hasBought = (int) $boughtStmt->fetchColumn();

            $existStmt = $pdo->prepare("SELECT COUNT(*) FROM reviews WHERE user_id = :uid AND product_id = :pid");
            $existStmt->execute([':uid' => $u['id'], ':pid' => $product_id]);
            $alreadyReviewed = (int) $existStmt->fetchColumn();

            if (!$hasBought && !$isAdmin) {
                $review_error = 'You can only review products after the order is delivered.';
            } elseif ($alreadyReviewed > 0) {
                $review_error = 'You have already reviewed this product.';
            } else {
                $initials = strtoupper(substr($u['full_name'], 0, 1));

                $imagePath = null;
                if (isset($_FILES['review_image']) && $_FILES['review_image']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = __DIR__ . '/uploads/reviews/';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0777, true);
                    }
                    $fileTmpPath = $_FILES['review_image']['tmp_name'];
                    $fileName = $_FILES['review_image']['name'];
                    $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                    $newFileName = uniqid('rev_', true) . '.' . $fileExtension;

                    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
                    if (in_array($fileExtension, $allowedExtensions)) {
                        if (move_uploaded_file($fileTmpPath, $uploadDir . $newFileName)) {
                            $imagePath = 'uploads/reviews/' . $newFileName;
                        }
                    }
                }

                try {
                    $stmt = $pdo->prepare("INSERT INTO reviews (user_id, product_id, rating, verified, review_text, review_image, product_bought, avatar_initials, customer_name, created_at) VALUES (:uid, :pid, :rating, 1, :text, :img, :bought, :initials, :name, NOW())");
                    $stmt->execute([
                        ':uid' => $u['id'],
                        ':pid' => $product_id,
                        ':rating' => $r_rating,
                        ':text' => $r_text,
                        ':img' => $imagePath,
                        ':bought' => $p['product_name'],
                        ':initials' => $initials,
                        ':name' => $u['full_name']
                    ]);
                    $pdo->prepare("UPDATE products SET total_reviews = (SELECT COUNT(*) FROM reviews WHERE product_id = :pid1), rating = (SELECT COALESCE(AVG(rating), 0) FROM reviews WHERE product_id = :pid2) WHERE id = :pid3")->execute([':pid1' => $product_id, ':pid2' => $product_id, ':pid3' => $product_id]);
                    $review_success = 'Thanks! Your review has been submitted.';
                } catch (PDOException $ex) {
                    $review_error = 'Could not save review. Please try again.';
                }
            }
        }
    }
}

/* LOAD VARIANTS, IMAGES, SPECS */
$colors = [];
try {
    $stmt = $pdo->prepare("SELECT variant_value AS name, color_hex AS hex, stock_quantity FROM product_variant WHERE product_id = :pid ORDER BY id ASC");
    $stmt->execute([':pid' => $product_id]);
    $colors = $stmt->fetchAll();
} catch (PDOException $e) {
}

$imgs = [];
try {
    $stmt = $pdo->prepare("SELECT image FROM product_images WHERE product_id = :pid ORDER BY sort_order ASC, id ASC");
    $stmt->execute([':pid' => $product_id]);
    foreach ($stmt->fetchAll() as $row)
        $imgs[] = $row['image'];
} catch (PDOException $e) {
}

if (!empty($p['image']) && !in_array($p['image'], $imgs))
    array_unshift($imgs, $p['image']);
if (empty($imgs))
    $imgs = [$p['image'] ?: 'https://via.placeholder.com/600?text=No+Image'];

$specs = [];
try {
    $stmt = $pdo->prepare("SELECT spec_key, spec_value FROM product_specs WHERE product_id = :pid ORDER BY sort_order ASC, id ASC");
    $stmt->execute([':pid' => $product_id]);
    foreach ($stmt->fetchAll() as $row)
        $specs[$row['spec_key']] = $row['spec_value'];
} catch (PDOException $e) {
}

/* LOAD REVIEWS */
$reviews = [];
try {
    $stmt = $pdo->prepare("SELECT * FROM reviews WHERE product_id = :pid ORDER BY created_at DESC LIMIT 50");
    $stmt->execute([':pid' => $product_id]);
    $reviews = $stmt->fetchAll();
} catch (PDOException $e) {
}

$statsStmt = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(AVG(rating), 0) AS avg_r FROM reviews WHERE product_id = :pid");
$statsStmt->execute([':pid' => $product_id]);
$stats = $statsStmt->fetch();
$displayRating = round((float) $stats['avg_r'], 1);
$displayReviewCount = (int) $stats['cnt'];

/* RELATED PRODUCTS */
$related = [];
foreach ($dbProducts as $rp) {
    if ((int) $rp['id'] !== (int) $p['id'] && $rp['category_name'] === $p['category_name'])
        $related[] = $rp;
}
if (count($related) < 4) {
    foreach ($dbProducts as $rp) {
        if ((int) $rp['id'] === (int) $p['id'])
            continue;
        $found = false;
        foreach ($related as $r) {
            if ((int) $r['id'] === (int) $rp['id']) {
                $found = true;
                break;
            }
        }
        if (!$found)
            $related[] = $rp;
        if (count($related) >= 4)
            break;
    }
}
$related = array_slice($related, 0, 4);

$page_title = $p['product_name'] . ' — Quantum Gadget';
$page_desc = !empty($p['short_desc']) ? $p['short_desc'] : mb_substr($p['description'] ?? '', 0, 150);
$current_page = 'shop';

include __DIR__ . '/uheader.php';
?>

<style>
    .tab-btn {
        position: relative;
        color: #5B616B;
        background: transparent;
        border: none;
        cursor: pointer;
        transition: color .25s;
        font-weight: 700;
    }

    .tab-btn:hover,
    .tab-btn.active {
        color: #0D0F12;
    }

    .tab-btn.active::after {
        content: '';
        position: absolute;
        left: 1rem;
        right: 1rem;
        bottom: -1px;
        height: 3px;
        background: #FF4D1A;
        border-radius: 3px 3px 0 0;
    }

    .tab-panel {
        display: none;
        animation: fadeTabPanel .35s ease;
    }

    .tab-panel.active {
        display: block;
    }

    @keyframes fadeTabPanel {
        from {
            opacity: 0;
            transform: translateY(8px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .qty-btn {
        transition: background .2s, color .2s;
    }

    .qty-btn:hover:not(:disabled) {
        background: #0D0F12;
        color: #fff;
    }

    .qty-btn:disabled {
        opacity: .4;
        cursor: not-allowed;
    }

    .thumb-btn {
        transition: border-color .2s, transform .2s;
    }

    .thumb-btn.active {
        border-color: #0D0F12 !important;
    }

    .thumb-btn:hover {
        border-color: #0D0F12;
    }

    .color-chip {
        transition: transform .2s, box-shadow .2s;
        cursor: pointer;
        border: 2px solid #fff;
        box-shadow: 0 0 0 1px #CED2D8;
    }

    .color-chip.active {
        outline: 2px solid #0D0F12;
        outline-offset: 2px;
        transform: scale(1.1);
    }

    .rating-star {
        background: transparent;
        border: none;
        cursor: pointer;
        transition: transform .15s;
    }

    .rating-star:hover {
        transform: scale(1.15);
    }

    /* ✅ Updated Rel Card Design */
    .rel-card {
        transition: transform .35s cubic-bezier(.2, .8, .2, 1), box-shadow .35s, border-color .3s;
    }

    .rel-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 24px 48px -24px rgba(13, 15, 18, .25);
        border-color: #0D0F12;
    }

    .main-img-wrapper {
        background-color: #F8F9FB;
        display: flex;
        align-items: center;
        justify-content: center;
        height: 500px;
        padding: 1.5rem;
    }

    #mainImage {
        max-width: 100%;
        max-height: 100%;
        object-fit: contain;
        transition: transform .4s ease;
    }

    #mainImage:hover {
        transform: scale(1.03);
    }

    /* কাস্টম স্টার কালার */
    .star {
        cursor: pointer;
        font-size: 2rem;
        line-height: 1;
        transition: color 0.2s;
    }

    .star.text-signal {
        color: #FF4D1A;
    }

    .star.text-line {
        color: #CED2D8;
    }
</style>

<main id="main">
    <section class="bg-white border-b border-line">
        <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-5">
            <nav aria-label="Breadcrumb">
                <ol class="flex items-center gap-2 text-sm text-muted flex-wrap">
                    <li><a href="<?= $base_url ?>/index.php" class="hover:text-ink transition">Home</a></li>
                    <li><i data-lucide="chevron-right" class="w-4 h-4"></i></li>
                    <li><a href="<?= $base_url ?>/shop.php" class="hover:text-ink transition">Shop</a></li>
                    <li><i data-lucide="chevron-right" class="w-4 h-4"></i></li>
                    <li class="text-ink font-medium truncate"><?= e($p['product_name']) ?></li>
                </ol>
            </nav>
        </div>
    </section>

    <section class="py-10 lg:py-14">
        <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-12 gap-10 lg:gap-14">
                <div class="lg:col-span-7">
                    <div
                        class="relative rounded-[24px] overflow-hidden bg-white border border-line shadow-elevated main-img-wrapper">
                        <img id="mainImage" src="<?= e($imgs[0] ?? '') ?>" alt="<?= e($p['product_name']) ?>">
                    </div>
                    <?php if (count($imgs) > 1): ?>
                        <div class="grid grid-cols-4 gap-3 mt-4">
                            <?php foreach ($imgs as $i => $img): ?>
                                <button type="button" data-img="<?= e($img) ?>"
                                    class="thumb-btn <?= $i === 0 ? 'active' : '' ?> rounded-[16px] overflow-hidden bg-white border-2 border-line aspect-square p-1">
                                    <img src="<?= e($img) ?>" alt="Thumbnail" class="w-full h-full object-contain">
                                </button>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="lg:col-span-5">
                    <div class="lg:sticky lg:top-32">
                        <h1
                            class="font-display text-3xl lg:text-4xl xl:text-5xl font-bold tracking-tight leading-[1.05] mb-4">
                            <?= e($p['product_name']) ?>
                        </h1>

                        <div class="flex items-center gap-3 mb-4 text-sm">
                            <div class="flex items-center gap-1">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i data-lucide="star"
                                        class="w-4 h-4 <?= $i <= round($displayRating) ? 'fill-signal text-signal' : 'text-line' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="font-bold tnum"><?= number_format($displayRating, 1) ?></span>
                            <span class="text-muted">(<?= $displayReviewCount ?>
                                review<?= $displayReviewCount === 1 ? '' : 's' ?>)</span>
                        </div>

                        <div class="flex items-baseline gap-3 mb-6 pb-6 border-b border-line">
                            <span
                                class="font-display font-bold text-3xl lg:text-4xl tnum">৳<?= number_format($new_price) ?></span>
                            <?php if ($old_price > 0): ?>
                                <span class="text-lg text-muted line-through tnum">৳<?= number_format($old_price) ?></span>
                                <span
                                    class="px-2 py-1 rounded-md bg-signal text-ink text-xs font-bold">-<?= $discount ?>%</span>
                            <?php endif; ?>
                        </div>

                        <div class="mb-6">
                            <?php if ($product_stock > 0): ?>
                                <span
                                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                    In Stock (<?= $product_stock ?> available)
                                </span>
                            <?php else: ?>
                                <span
                                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-red-50 border border-red-200 text-red-700 text-xs font-bold">
                                    <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                                    Out of Stock
                                </span>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($colors)): ?>
                            <div class="mb-6">
                                <p class="text-xs font-bold uppercase tracking-widest text-muted mb-3">Color: <span
                                        id="colorName" class="text-ink"><?= e($colors[0]['name']) ?></span></p>
                                <div class="flex items-center gap-3 flex-wrap">
                                    <?php foreach ($colors as $i => $color): ?>
                                        <button type="button" data-color="<?= e($color['name']) ?>"
                                            class="color-chip <?= $i === 0 ? 'active' : '' ?> w-10 h-10 rounded-full shadow-md"
                                            style="background: <?= e($color['hex'] ?: '#0D0F12') ?>"
                                            title="<?= e($color['name']) ?>"></button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 mb-4">
                            <?php if ($product_stock > 0): ?>
                                <div
                                    class="inline-flex items-center rounded-2xl bg-white border border-line overflow-hidden">
                                    <button type="button" id="qtyMinus"
                                        class="qty-btn w-12 h-14 flex items-center justify-center text-muted"><i
                                            data-lucide="minus" class="w-4 h-4"></i></button>
                                    <input id="qtyInput" type="text" value="1" readonly
                                        class="w-12 h-14 text-center font-display font-bold text-lg tnum border-0 bg-transparent focus:outline-none">
                                    <button type="button" id="qtyPlus"
                                        class="qty-btn w-12 h-14 flex items-center justify-center text-muted"><i
                                            data-lucide="plus" class="w-4 h-4"></i></button>
                                </div>
                                <button type="button" id="addToCartBtn"
                                    class="group flex-1 inline-flex items-center justify-center gap-2 px-6 py-4 rounded-2xl bg-ink text-white font-bold hover:bg-signal hover:text-ink transition-all duration-300">
                                    <i data-lucide="shopping-cart" class="w-5 h-5"></i> Add to Cart
                                </button>
                            <?php else: ?>
                                <button disabled
                                    class="w-full flex-1 inline-flex items-center justify-center gap-2 px-6 py-4 rounded-2xl bg-gray-200 text-gray-500 font-bold border border-gray-300">Out
                                    of Stock</button>
                            <?php endif; ?>
                        </div>

                        <?php if ($product_stock > 0): ?>
                            <button type="button" id="buyNowBtn"
                                class="w-full inline-flex items-center justify-center gap-3 px-6 py-4 rounded-2xl bg-signal text-ink font-bold hover:shadow-glow transition-all duration-300 mb-6">
                                <i data-lucide="truck" class="w-5 h-5"></i> <span>Buy Now</span> <i
                                    data-lucide="arrow-right" class="w-4 h-4"></i>
                            </button>
                        <?php endif; ?>

                        <!-- ✅ Compare Button (NEW) -->
                        <button type="button" onclick="addToCompare(<?= $p['id'] ?>)"
                            class="w-full flex items-center justify-center gap-2 px-6 py-3 rounded-2xl border border-line bg-white font-bold hover:bg-paper transition mb-6">
                            <i data-lucide="scale" class="w-4 h-4"></i> Add to Compare
                        </button>

                        <div class="grid grid-cols-3 gap-2 pt-6 border-t border-line">
                            <div class="text-center">
                                <i data-lucide="truck" class="w-5 h-5 mx-auto mb-1 text-signal"></i>
                                <p class="text-[10px] font-bold text-muted uppercase tracking-wider">Free Delivery</p>
                            </div>
                            <div class="text-center">
                                <i data-lucide="shield-check" class="w-5 h-5 mx-auto mb-1 text-signal"></i>
                                <p class="text-[10px] font-bold text-muted uppercase tracking-wider">Warranty</p>
                            </div>
                            <div class="text-center">
                                <i data-lucide="refresh-cw" class="w-5 h-5 mx-auto mb-1 text-signal"></i>
                                <p class="text-[10px] font-bold text-muted uppercase tracking-wider">7-Day Return</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- TABS SECTION -->
            <div class="mt-16 pt-10 border-t border-line">
                <div class="flex items-center gap-6 border-b border-line overflow-x-auto" role="tablist">
                    <button class="tab-btn active pb-3 whitespace-nowrap" data-tab="description">Description</button>
                    <button class="tab-btn pb-3 whitespace-nowrap" data-tab="specs">Specifications</button>
                    <button class="tab-btn pb-3 whitespace-nowrap" data-tab="reviews">Reviews
                        (<?= $displayReviewCount ?>)</button>
                </div>

                <!-- Description Panel -->
                <div class="tab-panel active pt-8" data-panel="description">
                    <div class="max-w-3xl text-muted leading-relaxed text-base">
                        <?php if (!empty($p['description'])): ?>
                            <?= formatDescription($p['description']) ?>
                        <?php else: ?>
                            <p class="italic">No description available for this product.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Specs Panel -->
                <div class="tab-panel pt-8" data-panel="specs">
                    <?php if (!empty($specs)): ?>
                        <div class="max-w-3xl overflow-hidden rounded-2xl border border-line">
                            <table class="w-full text-left text-sm">
                                <tbody class="divide-y divide-line">
                                    <?php foreach ($specs as $k => $v): ?>
                                        <tr class="bg-white hover:bg-paper/40">
                                            <td class="px-5 py-4 font-bold text-ink w-1/3"><?= e($k) ?></td>
                                            <td class="px-5 py-4 text-muted"><?= e($v) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted italic">No specifications listed for this product.</p>
                    <?php endif; ?>
                </div>

                <!-- Reviews Panel -->
                <div class="tab-panel pt-8" data-panel="reviews">
                    <div class="grid lg:grid-cols-12 gap-8">
                        <div class="lg:col-span-4">
                            <div class="bg-card border border-line rounded-2xl p-6 text-center sticky top-32">
                                <p class="text-xs font-bold uppercase tracking-widest text-muted mb-2">Average Rating
                                </p>
                                <p class="font-display text-5xl font-bold tnum leading-none mb-2">
                                    <?= number_format($displayRating, 1) ?>
                                </p>
                                <div class="flex justify-center gap-1 mb-3">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i data-lucide="star"
                                            class="w-5 h-5 <?= $i <= round($displayRating) ? 'fill-signal text-signal' : 'text-line' ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <p class="text-sm text-muted">Based on <?= $displayReviewCount ?>
                                    review<?= $displayReviewCount === 1 ? '' : 's' ?></p>
                            </div>
                        </div>

                        <div class="lg:col-span-8 space-y-6">
                            <?php if ($review_success): ?>
                                <div
                                    class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-bold flex items-center gap-2">
                                    <i data-lucide="check-circle-2" class="w-5 h-5"></i> <?= e($review_success) ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($review_error): ?>
                                <div
                                    class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-sm font-bold flex items-center gap-2">
                                    <i data-lucide="alert-circle" class="w-5 h-5"></i> <?= e($review_error) ?>
                                </div>
                            <?php endif; ?>

                            <?php if (is_logged_in()): ?>
                                <form method="POST" enctype="multipart/form-data"
                                    class="bg-white border border-line rounded-2xl p-6">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="submit_review">
                                    <h3 class="font-display font-bold text-lg mb-4">Write a Review</h3>

                                    <!-- স্টার রেটিং -->
                                    <div class="mb-4">
                                        <label
                                            class="block text-xs font-bold uppercase tracking-widest text-muted mb-2">Your
                                            Rating</label>
                                        <div class="flex gap-1" id="ratingStars">
                                            <span class="star text-line" data-rating="1">★</span>
                                            <span class="star text-line" data-rating="2">★</span>
                                            <span class="star text-line" data-rating="3">★</span>
                                            <span class="star text-line" data-rating="4">★</span>
                                            <span class="star text-line" data-rating="5">★</span>
                                        </div>
                                        <input type="hidden" name="reviewer_rating" id="ratingInput" value="5">
                                    </div>

                                    <!-- টেক্সট এরিয়া -->
                                    <div class="mb-4">
                                        <label
                                            class="block text-xs font-bold uppercase tracking-widest text-muted mb-2">Your
                                            Review</label>
                                        <textarea name="reviewer_text" rows="4" required
                                            placeholder="Share your experience..."
                                            class="w-full px-4 py-3 rounded-xl bg-paper border border-line text-sm resize-none focus:outline-none focus:border-ink transition"></textarea>
                                    </div>

                                    <!-- ইমেজ আপলোড ফিল্ড -->
                                    <div class="mb-4">
                                        <label class="block text-xs font-bold uppercase tracking-widest text-muted mb-2">Add
                                            Image (Optional)</label>
                                        <input type="file" name="review_image" accept="image/*"
                                            class="w-full px-4 py-2.5 rounded-xl bg-paper border border-line text-sm focus:outline-none focus:border-ink transition file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-ink file:text-white hover:file:bg-signal hover:file:text-ink">
                                    </div>

                                    <button type="submit"
                                        class="px-6 py-3 rounded-full bg-ink text-white font-bold text-sm hover:bg-signal hover:text-ink transition inline-flex items-center gap-2">
                                        <i data-lucide="send" class="w-4 h-4"></i> Submit Review
                                    </button>
                                </form>
                            <?php else: ?>
                                <div class="bg-card border border-line rounded-2xl p-6 text-center">
                                    <p class="text-sm text-muted mb-3">Please login to write a review.</p>
                                    <a href="<?= $base_url ?>/login.php"
                                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-ink text-white font-bold text-sm hover:bg-signal hover:text-ink transition">
                                        <i data-lucide="log-in" class="w-4 h-4"></i> Login to Review
                                    </a>
                                </div>
                            <?php endif; ?>

                            <?php if (empty($reviews)): ?>
                                <div class="bg-card border border-line rounded-2xl p-10 text-center">
                                    <i data-lucide="message-square-dashed" class="w-10 h-10 mx-auto mb-3 text-line"></i>
                                    <p class="font-bold">No reviews yet</p>
                                    <p class="text-sm text-muted">Be the first to review this product.</p>
                                </div>
                            <?php else: ?>
                                <div class="space-y-4">
                                    <?php foreach ($reviews as $r): ?>
                                        <div class="bg-white border border-line rounded-2xl p-5">
                                            <div class="flex items-start gap-3 mb-3">
                                                <div
                                                    class="w-10 h-10 rounded-full bg-signal text-ink flex items-center justify-center font-bold text-sm shrink-0">
                                                    <?= e($r['avatar_initials'] ?: strtoupper(substr($r['customer_name'] ?? 'U', 0, 1))) ?>
                                                </div>
                                                <div class="flex-1 min-w-0">
                                                    <div class="flex items-center gap-2 flex-wrap">
                                                        <p class="font-bold text-sm"><?= e($r['customer_name'] ?? 'Customer') ?>
                                                        </p>
                                                        <?php if (!empty($r['verified'])): ?>
                                                            <span
                                                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-volt/15 text-ink text-[10px] font-bold">
                                                                <i data-lucide="badge-check" class="w-3 h-3"></i> Verified
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="flex items-center gap-2 mt-1">
                                                        <div class="flex gap-0.5">
                                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                                <i data-lucide="star"
                                                                    class="w-3.5 h-3.5 <?= $i <= (int) $r['rating'] ? 'fill-signal text-signal' : 'text-line' ?>"></i>
                                                            <?php endfor; ?>
                                                        </div>
                                                        <span
                                                            class="text-xs text-muted"><?= date('d M Y', strtotime($r['created_at'])) ?></span>
                                                    </div>
                                                </div>
                                            </div>
                                            <p class="text-sm text-muted leading-relaxed"><?= nl2br(e($r['review_text'])) ?></p>

                                            <!-- রিভিউ ইমেজ ডিসপ্লে -->
                                            <?php if (!empty($r['review_image'])): ?>
                                                <div class="mt-3">
                                                    <img src="<?= $base_url ?>/<?= e($r['review_image']) ?>" alt="Review Image"
                                                        class="max-w-[150px] max-h-[150px] object-cover rounded-xl border border-line shadow-sm">
                                                </div>
                                            <?php endif; ?>

                                            <?php if (!empty($r['admin_reply'])): ?>
                                                <div class="mt-3 p-3 rounded-xl bg-emerald-50 border border-emerald-200">
                                                    <p
                                                        class="text-[10px] font-bold uppercase tracking-widest text-emerald-700 mb-1">
                                                        Reply from Quantum Gadget</p>
                                                    <p class="text-sm text-emerald-900 leading-relaxed">
                                                        <?= nl2br(e($r['admin_reply'])) ?>
                                                    </p>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ✅ RELATED PRODUCTS (Fixed Design matching index.php pcard) -->
            <?php if (!empty($related)): ?>
                <div class="mt-16 pt-10 border-t border-line">
                    <h2 class="font-display text-2xl lg:text-3xl font-bold tracking-tight mb-6">You may also like</h2>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 lg:gap-4">
                        <?php foreach ($related as $rp):
                            $rOld = (float) $rp['old_price'];
                            $rNew = (float) $rp['price'];
                            $rDisc = $rOld > 0 ? round((($rOld - $rNew) / $rOld) * 100) : 0;
                            $rBadgeColor = ['HOT' => 'bg-signal text-ink', 'NEW' => 'bg-volt text-ink', 'SALE' => 'bg-ink text-white'][$rp['products_tag'] ?? ''] ?? '';
                            ?>
                            <article
                                class="pcard group relative bg-white rounded-[26px] border border-line/70 shadow-soft overflow-hidden flex flex-col hover:shadow-elevated hover:-translate-y-1 transition-all duration-300">
                                <div class="relative m-2 rounded-[20px] overflow-hidden aspect-square bg-paper">
                                    <a href="<?= $base_url ?>/pdetails.php?id=<?= $rp['id'] ?>" class="block w-full h-full">
                                        <img src="<?= e($rp['image']) ?>" alt="<?= e($rp['product_name']) ?>" loading="lazy"
                                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                                    </a>
                                    <div class="absolute top-2.5 left-2.5 flex flex-col gap-1 items-start pointer-events-none">
                                        <?php if ($rDisc > 0): ?>
                                            <span
                                                class="px-2.5 py-1 rounded-full bg-signal text-ink text-[11px] font-bold">-<?= $rDisc ?>%</span>
                                        <?php endif; ?>
                                        <?php if (!empty($rp['products_tag']) && $rp['products_tag'] !== 'SALE'): ?>
                                            <span
                                                class="px-2.5 py-1 rounded-full text-[10px] font-bold <?= $rBadgeColor ?>"><?= e($rp['products_tag']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="px-4 pt-1 pb-4 flex-1 flex flex-col">
                                    <p class="text-[11px] text-muted"><?= e($rp['category_name']) ?></p>
                                    <h3
                                        class="font-display font-semibold text-[15px] leading-snug line-clamp-2 min-h-[2.6em] mt-0.5">
                                        <a href="<?= $base_url ?>/pdetails.php?id=<?= $rp['id'] ?>"
                                            class="hover:text-signal transition"><?= e($rp['product_name']) ?></a>
                                    </h3>
                                    <div class="flex items-center gap-1 mt-1.5 text-xs">
                                        <i data-lucide="star" class="w-3.5 h-3.5 fill-signal text-signal"></i>
                                        <span class="font-semibold tnum"><?= number_format((float) $rp['rating'], 1) ?></span>
                                        <span class="text-muted tnum">(<?= (int) $rp['total_reviews'] ?>)</span>
                                    </div>
                                    <div class="flex items-baseline gap-2 mt-2.5">
                                        <span
                                            class="font-display font-bold text-xl tracking-tight tnum">৳<?= number_format($rNew) ?></span>
                                        <?php if ($rOld > 0): ?>
                                            <span class="text-xs text-muted line-through tnum">৳<?= number_format($rOld) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <button type="button" data-add="<?= $rp['id'] ?>"
                                        class="mt-3 w-full inline-flex items-center justify-center gap-2 py-3 rounded-full bg-ink text-white text-sm font-bold hover:bg-signal hover:text-ink transition">
                                        <i data-lucide="shopping-cart" class="w-4 h-4"></i> Add to cart
                                    </button>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- ✅ RECENTLY VIEWED PRODUCTS (Fixed Design matching index.php pcard) -->
            <?php
            $recent_ids = $_SESSION['recently_viewed'] ?? [];
            $recent_ids = array_filter($recent_ids, fn($id) => (int) $id !== (int) $p['id']);
            $recent_ids = array_slice($recent_ids, 0, 4);

            if (!empty($recent_ids)):
                $inQuery = implode(',', array_fill(0, count($recent_ids), '?'));
                $stmt = $pdo->prepare("SELECT * FROM products WHERE id IN ($inQuery) AND status = 'active'");
                $stmt->execute($recent_ids);
                $recentProducts = $stmt->fetchAll();
                usort($recentProducts, function ($a, $b) use ($recent_ids) {
                    return array_search($a['id'], $recent_ids) - array_search($b['id'], $recent_ids);
                });
                ?>
                <div class="mt-16 pt-10 border-t border-line">
                    <h2 class="font-display text-2xl lg:text-3xl font-bold tracking-tight mb-6">Recently Viewed</h2>
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3 lg:gap-4">
                        <?php foreach ($recentProducts as $rp):
                            $rOld = (float) $rp['old_price'];
                            $rNew = (float) $rp['price'];
                            $rDisc = $rOld > 0 ? round((($rOld - $rNew) / $rOld) * 100) : 0;
                            $rBadgeColor = ['HOT' => 'bg-signal text-ink', 'NEW' => 'bg-volt text-ink', 'SALE' => 'bg-ink text-white'][$rp['products_tag'] ?? ''] ?? '';
                            ?>
                            <article
                                class="pcard group relative bg-white rounded-[26px] border border-line/70 shadow-soft overflow-hidden flex flex-col hover:shadow-elevated hover:-translate-y-1 transition-all duration-300">
                                <div class="relative m-2 rounded-[20px] overflow-hidden aspect-square bg-paper">
                                    <a href="<?= $base_url ?>/pdetails.php?id=<?= $rp['id'] ?>" class="block w-full h-full">
                                        <img src="<?= e($rp['image']) ?>" alt="<?= e($rp['product_name']) ?>" loading="lazy"
                                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-700">
                                    </a>
                                    <div class="absolute top-2.5 left-2.5 flex flex-col gap-1 items-start pointer-events-none">
                                        <?php if ($rDisc > 0): ?>
                                            <span
                                                class="px-2.5 py-1 rounded-full bg-signal text-ink text-[11px] font-bold">-<?= $rDisc ?>%</span>
                                        <?php endif; ?>
                                        <?php if (!empty($rp['products_tag']) && $rp['products_tag'] !== 'SALE'): ?>
                                            <span
                                                class="px-2.5 py-1 rounded-full text-[10px] font-bold <?= $rBadgeColor ?>"><?= e($rp['products_tag']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="px-4 pt-1 pb-4 flex-1 flex flex-col">
                                    <p class="text-[11px] text-muted"><?= e($rp['category_name']) ?></p>
                                    <h3
                                        class="font-display font-semibold text-[15px] leading-snug line-clamp-2 min-h-[2.6em] mt-0.5">
                                        <a href="<?= $base_url ?>/pdetails.php?id=<?= $rp['id'] ?>"
                                            class="hover:text-signal transition"><?= e($rp['product_name']) ?></a>
                                    </h3>
                                    <div class="flex items-center gap-1 mt-1.5 text-xs">
                                        <i data-lucide="star" class="w-3.5 h-3.5 fill-signal text-signal"></i>
                                        <span class="font-semibold tnum"><?= number_format((float) $rp['rating'], 1) ?></span>
                                        <span class="text-muted tnum">(<?= (int) $rp['total_reviews'] ?>)</span>
                                    </div>
                                    <div class="flex items-baseline gap-2 mt-2.5">
                                        <span
                                            class="font-display font-bold text-xl tracking-tight tnum">৳<?= number_format($rNew) ?></span>
                                        <?php if ($rOld > 0): ?>
                                            <span class="text-xs text-muted line-through tnum">৳<?= number_format($rOld) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <button type="button" data-add="<?= $rp['id'] ?>"
                                        class="mt-3 w-full inline-flex items-center justify-center gap-2 py-3 rounded-full bg-ink text-white text-sm font-bold hover:bg-signal hover:text-ink transition">
                                        <i data-lucide="shopping-cart" class="w-4 h-4"></i> Add to cart
                                    </button>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </section>
</main>

<script>
    (function () {
        'use strict';
        window.CART_ENDPOINT = '<?= $base_url ?>/cart.php';

        /* TABS */
        document.querySelectorAll('.tab-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                document.querySelectorAll('.tab-panel').forEach(p => p.classList.remove('active'));
                const target = document.querySelector('.tab-panel[data-panel="' + btn.dataset.tab + '"]');
                if (target) target.classList.add('active');
            });
        });

        /* QTY STEPPER */
        const qtyInput = document.getElementById('qtyInput');
        const qtyMinus = document.getElementById('qtyMinus');
        const qtyPlus = document.getElementById('qtyPlus');
        const maxStock = <?= $product_stock > 0 ? $product_stock : 1 ?>;
        const maxAllowed = Math.min(maxStock, 10);

        function updateQtyButtons() {
            const v = parseInt(qtyInput?.value || 1);
            if (qtyMinus) qtyMinus.disabled = (v <= 1);
            if (qtyPlus) qtyPlus.disabled = (v >= maxAllowed);
        }

        if (qtyMinus && qtyInput) qtyMinus.addEventListener('click', function (e) { e.preventDefault(); let v = parseInt(qtyInput.value) || 1; if (v > 1) qtyInput.value = v - 1; updateQtyButtons(); });
        if (qtyPlus && qtyInput) qtyPlus.addEventListener('click', function (e) { e.preventDefault(); let v = parseInt(qtyInput.value) || 1; if (v < maxAllowed) qtyInput.value = v + 1; updateQtyButtons(); });
        updateQtyButtons();

        /* THUMBNAILS */
        const mainImage = document.getElementById('mainImage');
        document.querySelectorAll('.thumb-btn').forEach(function (btn) {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                if (mainImage) mainImage.src = btn.dataset.img;
                document.querySelectorAll('.thumb-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
            });
        });

        /* COLOR SELECTION */
        let selectedColor = '';
        const firstChip = document.querySelector('.color-chip');
        if (firstChip) {
            selectedColor = firstChip.dataset.color;
        }

        document.querySelectorAll('.color-chip').forEach(function (chip) {
            chip.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelectorAll('.color-chip').forEach(c => c.classList.remove('active'));
                chip.classList.add('active');
                selectedColor = chip.dataset.color;
                const colorName = document.getElementById('colorName');
                if (colorName) colorName.textContent = selectedColor;
            });
        });

        /* RATING STARS */
        const stars = document.querySelectorAll('.star');
        const ratingInput = document.getElementById('ratingInput');

        function updateStars(rating) {
            stars.forEach(star => {
                const val = parseInt(star.dataset.rating);
                if (val <= rating) {
                    star.classList.add('text-signal');
                    star.classList.remove('text-line');
                } else {
                    star.classList.remove('text-signal');
                    star.classList.add('text-line');
                }
            });
        }

        if (stars.length && ratingInput) {
            updateStars(5);
            stars.forEach(star => {
                star.addEventListener('mouseenter', function () { updateStars(parseInt(this.dataset.rating)); });
                star.addEventListener('click', function () {
                    const rating = parseInt(this.dataset.rating);
                    ratingInput.value = rating;
                    updateStars(rating);
                });
            });
            document.getElementById('ratingStars').addEventListener('mouseleave', function () {
                updateStars(parseInt(ratingInput.value));
            });
        }

        /* ADD TO CART */
        const addBtn = document.getElementById('addToCartBtn');
        const buyBtn = document.getElementById('buyNowBtn');

        async function addToCart(qty) {
            const fd = new FormData();
            fd.append('action', 'add');
            fd.append('id', <?= (int) $p['id'] ?>);
            fd.append('qty', qty);
            fd.append('color', selectedColor);
            fd.append('_csrf', '<?= csrf_token() ?>');

            try {
                const r = await fetch('<?= $base_url ?>/cart.php', { method: 'POST', body: fd });
                if (!r.ok) throw new Error('bad response');
                const data = await r.json();
                document.querySelectorAll('.cart-badge, .cart-badge-text').forEach(el => { el.textContent = data.count; });
                if (typeof window.toast === 'function') window.toast('Added to cart!');
                return true;
            } catch (e) {
                if (typeof window.toast === 'function') window.toast('Could not add to cart', 'error');
                return false;
            }
        }

        if (addBtn) {
            addBtn.addEventListener('click', async function (e) {
                e.preventDefault(); e.stopPropagation();
                const qty = parseInt(qtyInput?.value || 1);
                addBtn.disabled = true;
                await addToCart(qty);
                addBtn.disabled = false;
                if (typeof window.lucide !== 'undefined') lucide.createIcons();
            });
        }

        if (buyBtn) {
            buyBtn.addEventListener('click', async function (e) {
                e.preventDefault(); e.stopPropagation();

                if (window.cart && window.cart.count > 0) {
                    if (!confirm("Your cart has other items. Do you want to clear your cart and buy only this product?")) {
                        return;
                    }
                }

                const qty = parseInt(qtyInput?.value || 1);
                const ok = await addToCart(qty);
                if (ok) window.location.href = '<?= $base_url ?>/checkout.php';
            });
        }

        /* ADD TO CART FOR RELATED/RECENT PRODUCTS */
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-add]');
            if (!btn || btn.id === 'addToCartBtn') return;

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
    })();
</script>

<?php include __DIR__ . '/ufooter.php'; ?>