<?php
require_once __DIR__ . '/admin_panel/db.php';
require_once __DIR__ . '/admin_panel/csrf.php';

$base_url = BASE_URL;
$user_id = $_SESSION['user_id'] ?? null;
$session_id = session_id();

// Compare List লোড করা
$compareProducts = [];
try {
    $sql = $user_id
        ? "SELECT p.* FROM compare_list c JOIN products p ON c.product_id = p.id WHERE c.user_id = :uid AND p.status = 'active'"
        : "SELECT p.* FROM compare_list c JOIN products p ON c.product_id = p.id WHERE c.session_id = :sid AND c.user_id IS NULL AND p.status = 'active'";
    $params = $user_id ? [':uid' => $user_id] : [':sid' => $session_id];

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $compareProducts = $stmt->fetchAll();

    // স্পেসিফিকেশন লোড করা
    foreach ($compareProducts as &$cp) {
        $specStmt = $pdo->prepare("SELECT spec_key, spec_value FROM product_specs WHERE product_id = :pid");
        $specStmt->execute([':pid' => $cp['id']]);
        $cp['specs'] = [];
        foreach ($specStmt->fetchAll() as $s) {
            $cp['specs'][$s['spec_key']] = $s['spec_value'];
        }
    }
} catch (Exception $e) {
}

$page_title = 'Product Comparison — Quantum Gadget';
$current_page = 'compare';
include __DIR__ . '/uheader.php';
?>

<main id="main" class="py-12 bg-paper min-h-[80vh]">
    <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">

        <div class="mb-8">
            <h1 class="font-display text-3xl lg:text-5xl font-bold tracking-tight mb-2">Product Comparison</h1>
            <p class="text-muted">Compare features, prices, and ratings side-by-side to make the best choice.</p>
        </div>

        <?php if (empty($compareProducts)): ?>
            <div class="bg-white border border-line rounded-3xl p-16 text-center shadow-soft">
                <i data-lucide="scale" class="w-16 h-16 mx-auto mb-4 text-line"></i>
                <h2 class="font-display text-2xl font-bold mb-2">Your compare list is empty</h2>
                <p class="text-muted mb-6">You haven't selected any products to compare yet.</p>
                <a href="<?= $base_url ?>/shop.php"
                    class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-ink text-white font-bold hover:bg-signal hover:text-ink transition">Back
                    to Shop</a>
            </div>
        <?php else: ?>

            <?php
            $col_count = count($compareProducts);
            // ডাইনামিক গ্রিড টেমপ্লেট সেট করা (১টি হলে ১ কলাম, ২টি হলে ২ কলাম ইত্যাদি)
            // সর্বোচ্চ ৪টি কলাম হবে, এবং স্পেসিং সুন্দর রাখার জন্য minmax দেওয়া হলো
            $grid_style = "grid-template-columns: 200px repeat({$col_count}, minmax(250px, 1fr));";
            ?>

            <div class="bg-white border border-line rounded-3xl overflow-hidden shadow-elevated overflow-x-auto pb-4">
                <!-- ✅ Dynamic Grid applied here -->
                <div class="w-full min-w-[800px] grid divide-x divide-line" style="<?= $grid_style ?>">

                    <!-- Row 1: Product Header -->
                    <div
                        class="bg-card/50 p-6 flex items-center justify-start font-display font-bold text-lg text-ink border-b border-line">
                        Product</div>
                    <?php foreach ($compareProducts as $p): ?>
                        <div class="p-6 relative border-b border-line">
                            <button onclick="removeCompare(<?= $p['id'] ?>)"
                                class="absolute top-4 right-4 w-8 h-8 rounded-full bg-red-50 text-red-500 flex items-center justify-center hover:bg-red-500 hover:text-white transition z-10"
                                title="Remove">
                                <i data-lucide="x" class="w-4 h-4"></i>
                            </button>
                            <div class="w-full aspect-[4/5] rounded-2xl overflow-hidden bg-paper border border-line mb-4 p-2">
                                <img src="<?= e($p['image']) ?>" class="w-full h-full object-contain">
                            </div>
                            <a href="<?= $base_url ?>/pdetails.php?id=<?= $p['id'] ?>"
                                class="font-bold text-base leading-tight hover:text-signal line-clamp-2"><?= e($p['product_name']) ?></a>
                        </div>
                    <?php endforeach; ?>

                    <!-- Row 2: Price -->
                    <div
                        class="bg-card/50 p-6 flex items-center justify-start font-bold text-muted uppercase tracking-wider text-xs border-b border-line">
                        Price</div>
                    <?php foreach ($compareProducts as $p): ?>
                        <div class="p-6 border-b border-line">
                            <span
                                class="font-display font-bold text-2xl text-signal tnum">৳<?= number_format((float) $p['price']) ?></span>
                            <?php if ($p['old_price'] > 0): ?>
                                <span
                                    class="text-sm text-muted line-through block tnum">৳<?= number_format((float) $p['old_price']) ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>

                    <!-- Row 3: Rating -->
                    <div
                        class="bg-card/50 p-6 flex items-center justify-start font-bold text-muted uppercase tracking-wider text-xs border-b border-line">
                        Rating</div>
                    <?php foreach ($compareProducts as $p):
                        $rating = (float) $p['rating'];
                        ?>
                        <div class="p-6 border-b border-line">
                            <div class="flex items-center gap-2">
                                <div class="flex">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <i data-lucide="star"
                                            class="w-4 h-4 <?= $i <= round($rating) ? 'fill-signal text-signal' : 'text-line' ?>"></i>
                                    <?php endfor; ?>
                                </div>
                                <span class="font-bold text-sm"><?= number_format($rating, 1) ?>
                                    (<?= (int) $p['total_reviews'] ?>)</span>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <!-- Row 4: Specs -->
                    <div
                        class="bg-card/50 p-6 flex items-start justify-start font-bold text-muted uppercase tracking-wider text-xs border-b border-line pt-8">
                        Specifications</div>
                    <?php foreach ($compareProducts as $p): ?>
                        <div class="p-6 border-b border-line">
                            <?php if (!empty($p['specs'])): ?>
                                <ul class="space-y-3">
                                    <?php foreach ($p['specs'] as $k => $v): ?>
                                        <li class="text-sm">
                                            <span
                                                class="block text-muted text-[10px] uppercase tracking-wider mb-0.5"><?= e($k) ?></span>
                                            <span class="font-semibold text-ink"><?= e($v) ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="text-sm text-muted italic">No specs available</p>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>

                    <!-- Row 5: Action -->
                    <div
                        class="bg-card/50 p-6 flex items-center justify-start font-bold text-muted uppercase tracking-wider text-xs">
                        Action</div>
                    <?php foreach ($compareProducts as $p): ?>
                        <div class="p-6">
                            <?php if ($p['stock'] > 0): ?>
                                <button data-add="<?= $p['id'] ?>"
                                    class="w-full py-3 rounded-full bg-ink text-white font-bold text-sm hover:bg-signal hover:text-ink transition mb-2">Add
                                    to Cart</button>
                            <?php else: ?>
                                <button disabled
                                    class="w-full py-3 rounded-full bg-gray-200 text-gray-500 font-bold text-sm mb-2 cursor-not-allowed">Out
                                    of Stock</button>
                            <?php endif; ?>
                            <a href="<?= $base_url ?>/pdetails.php?id=<?= $p['id'] ?>"
                                class="block text-center text-xs font-bold text-signal hover:underline">View Full Details</a>
                        </div>
                    <?php endforeach; ?>

                </div>
            </div>

            <div class="mt-8 text-center">
                <a href="<?= $base_url ?>/shop.php"
                    class="inline-flex items-center gap-2 px-6 py-3 rounded-full border border-line bg-white font-bold hover:border-ink transition">Add
                    More Products</a>
            </div>
        <?php endif; ?>

    </div>
</main>

<script>
    async function removeCompare(productId) {
        const fd = new FormData();
        fd.append('action', 'remove');
        fd.append('product_id', productId);
        fd.append('_csrf', '<?= csrf_token() ?>');

        try {
            const res = await fetch('<?= $base_url ?>/product_compare_handler.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.ok) {
                window.location.reload();
            }
        } catch (e) {
            alert('Error removing product.');
        }
    }
</script>

<?php include __DIR__ . '/ufooter.php'; ?>