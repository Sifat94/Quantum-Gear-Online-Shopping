<?php
require_once __DIR__ . '/admin_panel/db.php';
require_once __DIR__ . '/admin_panel/csrf.php';

$base_url = BASE_URL;

/* ============================================================
   CART AJAX HANDLER (Must be at the very top)
   ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (handle_cart_ajax())
        exit;
}

/* ============================================================
   LOAD PAGE DATA
   ============================================================ */
$stmt = $pdo->query("SELECT * FROM products WHERE status = 'active'");
$dbProducts = $stmt->fetchAll();
$products = $dbProducts;

$cart_payload = cart_payload();
$cart_count = $cart_payload['count'];
$cart_items = $cart_payload['items'];

$subtotal = $cart_payload['subtotal'];
$shipping = $subtotal >= FREE_SHIP ? 0 : SHIPPING_FEE;
$total = $subtotal + $shipping;

$page_title = 'Your Cart — Quantum Gadget';
$page_desc = 'Review the items in your cart before checkout.';
$current_page = 'cart';

include __DIR__ . '/uheader.php';
?>

<main id="main" class="py-10 lg:py-16">
    <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">

        <!-- HEADER -->
        <div class="mb-8">
            <nav class="flex items-center gap-2 text-sm text-muted mb-4">
                <a href="<?= $base_url ?>/index.php" class="hover:text-signal">Home</a>
                <i data-lucide="chevron-right" class="w-4 h-4"></i>
                <span class="text-ink font-medium">Cart</span>
            </nav>
            <h1 class="font-display text-4xl lg:text-6xl font-bold tracking-tighter leading-[.9]">
                Your Cart
                <span class="text-muted text-xl font-sans font-medium">
                    (<?= $cart_count ?> item<?= $cart_count === 1 ? '' : 's' ?>)
                </span>
            </h1>
        </div>

        <?php if (empty($cart_items)): ?>
            <div class="bg-white border border-line rounded-[28px] p-16 text-center">
                <div class="w-20 h-20 rounded-full bg-paper flex items-center justify-center mx-auto mb-6">
                    <i data-lucide="shopping-cart" class="w-10 h-10 text-muted"></i>
                </div>
                <h2 class="font-display text-2xl font-bold mb-2">Your cart is empty</h2>
                <p class="text-muted mb-6">Browse our collection and add something you love.</p>
                <a href="<?= $base_url ?>/shop.php"
                    class="inline-flex items-center gap-2 px-7 py-3.5 rounded-full bg-ink text-white font-bold hover:bg-signal hover:text-ink transition">
                    <i data-lucide="layout-grid" class="w-4 h-4"></i> Shop now
                </a>
            </div>
        <?php else: ?>
            <div class="grid lg:grid-cols-12 gap-6">

                <!-- ITEMS -->
                <div class="lg:col-span-8">
                    <div class="bg-white border border-line rounded-[24px] overflow-hidden">
                        <?php foreach ($cart_items as $it): ?>
                            <div class="flex gap-4 p-5 border-b border-line last:border-0">
                                <a href="<?= $base_url ?>/pdetails.php?id=<?= $it['id'] ?>"
                                    class="w-24 h-24 rounded-2xl overflow-hidden bg-paper shrink-0">
                                    <img src="<?= e($it['img']) ?>" alt="" class="w-full h-full object-cover">
                                </a>
                                <div class="flex-1 min-w-0">
                                    <div class="flex justify-between gap-3">
                                        <a href="<?= $base_url ?>/pdetails.php?id=<?= $it['id'] ?>"
                                            class="font-bold leading-tight hover:text-signal line-clamp-2">
                                            <?= e($it['name']) ?>
                                            <?php if (!empty($it['color'])): ?>
                                                <span class="text-sm text-muted font-normal ml-1"> - <?= e($it['color']) ?></span>
                                            <?php endif; ?>
                                        </a>
                                        <button type="button" class="text-muted hover:text-red-600 shrink-0"
                                            data-remove="<?= $it['cart_key'] ?>" aria-label="Remove">
                                            <i data-lucide="trash-2" class="w-4 h-4"></i>
                                        </button>
                                    </div>
                                    <p class="text-xs text-muted mt-1"><?= e($it['cat']) ?></p>
                                    <p class="font-display font-bold text-lg tnum mt-2">
                                        ৳<?= number_format($it['price']) ?>
                                    </p>

                                    <div class="flex items-center justify-between mt-3">
                                        <div class="inline-flex items-center border border-line rounded-full">
                                            <button type="button" data-dec="<?= $it['cart_key'] ?>"
                                                class="w-8 h-8 flex items-center justify-center hover:bg-paper rounded-full">
                                                <i data-lucide="minus" class="w-3.5 h-3.5"></i>
                                            </button>
                                            <span class="w-9 text-center text-sm font-bold tnum"><?= $it['qty'] ?></span>
                                            <button type="button" data-inc="<?= $it['cart_key'] ?>"
                                                class="w-8 h-8 flex items-center justify-center hover:bg-paper rounded-full">
                                                <i data-lucide="plus" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </div>
                                        <p class="font-bold tnum">
                                            ৳<?= number_format($it['price'] * $it['qty']) ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <a href="<?= $base_url ?>/shop.php"
                        class="inline-flex items-center gap-2 mt-6 text-sm font-bold text-muted hover:text-signal">
                        <i data-lucide="arrow-left" class="w-4 h-4"></i> Continue shopping
                    </a>
                </div>

                <!-- SUMMARY -->
                <div class="lg:col-span-4">
                    <div class="bg-white border border-line rounded-[24px] p-6 sticky top-32">
                        <h3 class="font-display font-bold text-xl mb-5">Order Summary</h3>

                        <div class="space-y-3 pb-5 border-b border-line">
                            <div class="flex justify-between text-sm">
                                <span class="text-muted">Subtotal</span>
                                <span class="font-bold tnum">৳<?= number_format($subtotal) ?></span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-muted">Shipping</span>
                                <span class="font-bold tnum">
                                    <?= $shipping === 0
                                        ? '<span class="text-emerald-600">Free</span>'
                                        : '৳' . number_format($shipping) ?>
                                </span>
                            </div>
                        </div>

                        <div class="flex justify-between items-baseline pt-5 pb-5">
                            <span class="font-display font-bold text-lg">Total</span>
                            <span class="font-display font-bold text-3xl tnum text-signal">
                                ৳<?= number_format($total) ?>
                            </span>
                        </div>

                        <a href="<?= $base_url ?>/checkout.php"
                            class="w-full flex items-center justify-center gap-2 py-4 rounded-2xl bg-ink text-white font-bold hover:bg-signal hover:text-ink transition">
                            Proceed to Checkout
                            <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </a>

                        <?php if ($shipping > 0): ?>
                            <p class="text-xs text-muted text-center mt-3">
                                Add ৳<?= number_format(FREE_SHIP - $subtotal) ?> more for free delivery
                            </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<script>
    document.addEventListener('click', function (e) {
        const inc = e.target.closest('[data-inc]');
        const dec = e.target.closest('[data-dec]');
        const rm = e.target.closest('[data-remove]');

        async function call(action, cartKey, qty) {
            const fd = new FormData();
            fd.append('action', action);
            fd.append('id', cartKey);
            fd.append('qty', qty || 1);
            fd.append('_csrf', '<?= csrf_token() ?>');

            try {
                const r = await fetch('<?= $base_url ?>/cart.php', { method: 'POST', body: fd });
                if (!r.ok) throw new Error("Server responded with " + r.status);

                const data = await r.json();
                if (data && data.items !== undefined) {
                    location.reload();
                }
            } catch (err) {
                console.error(err);
                if (typeof window.showToast === 'function') {
                    window.showToast('Could not update cart. Check DB.', true);
                } else {
                    alert('Could not update cart!');
                }
            }
        }

        if (inc) {
            const cartKey = inc.dataset.inc;
            const cur = parseInt(inc.parentElement.querySelector('span').textContent) || 1;
            call('set', cartKey, cur + 1);
        }
        if (dec) {
            const cartKey = dec.dataset.dec;
            const cur = parseInt(dec.parentElement.querySelector('span').textContent) || 1;
            call('set', cartKey, Math.max(1, cur - 1));
        }
        if (rm) {
            call('remove', rm.dataset.remove);
        }
    });
</script>

<?php include __DIR__ . '/ufooter.php'; ?>