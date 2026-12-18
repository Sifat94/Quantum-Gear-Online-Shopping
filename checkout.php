<?php
require_once __DIR__ . '/admin_panel/db.php';
require_once __DIR__ . '/admin_panel/csrf.php';

/* ============================================================
   LOAD PRODUCTS
   ============================================================ */
$stmt = $pdo->query("SELECT * FROM products WHERE status = 'active'");
$dbProducts = $stmt->fetchAll();
$byId = [];
foreach ($dbProducts as $p) {
    $byId[(int) $p['id']] = $p;
}
$products = $dbProducts;

$base_url = BASE_URL;

/* ============================================================
   CART AJAX
   ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] !== 'place_order') {
    if (handle_cart_ajax())
        exit;
}

/* ============================================================
   CART DATA
   ============================================================ */
$cart_payload = cart_payload();
$cart_count = $cart_payload['count'];

if ($cart_count === 0 && (!isset($_POST['action']) || $_POST['action'] !== 'place_order')) {
    header('Location: ' . $base_url . '/cart.php');
    exit;
}

$cart_items = $cart_payload['items'];

/* Compute totals with FRESH DB prices */
$subtotal = 0.0;
$priceChanged = false;

if (!empty($cart_items)) {
    $ids = array_column($cart_items, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    try {
        $stmt = $pdo->prepare("SELECT id, price, product_name FROM products WHERE id IN ($placeholders) AND status = 'active'");
        $stmt->execute($ids);
        $priceMap = [];
        foreach ($stmt->fetchAll() as $row) {
            $priceMap[(int) $row['id']] = ['price' => (float) $row['price'], 'name' => $row['product_name']];
        }
        foreach ($cart_items as $it) {
            $pid = (int) $it['id'];
            $freshPrice = isset($priceMap[$pid]) ? $priceMap[$pid]['price'] : (float) $it['price'];
            if (abs($freshPrice - (float) $it['price']) > 0.01) {
                $priceChanged = true;
            }
            $subtotal += $freshPrice * (int) $it['qty'];
        }
    } catch (PDOException $ex) {
        foreach ($cart_items as $it) {
            $subtotal += (float) $it['price'] * (int) $it['qty'];
        }
    }
}

$shipping = $subtotal >= FREE_SHIP ? 0 : SHIPPING_FEE;
$total = $subtotal + $shipping;

/* ============================================================
   PLACE ORDER
   ============================================================ */
$order_success = '';
$order_error = '';
$placed_order_code = '';
$whatsapp_url = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'place_order') {
    if (!csrf_verify()) {
        $order_error = 'Invalid request. Please refresh and try again.';
    } else {
        $customer_name = trim($_POST['customer_name'] ?? '');
        $customer_phone = trim($_POST['customer_phone'] ?? '');
        $customer_email = trim($_POST['customer_email'] ?? '');
        $full_address = trim($_POST['full_address'] ?? '');

        if ($customer_name === '') {
            $order_error = 'Please enter your full name.';
        } elseif (!preg_match('/^01[3-9]\d{8}$/', $customer_phone)) {
            $order_error = 'Please enter a valid Bangladeshi phone number (e.g. 01712345678).';
        } elseif ($customer_email !== '' && !filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
            $order_error = 'Please enter a valid email address.';
        } elseif ($full_address === '') {
            $order_error = 'Please enter your full delivery address.';
        } else {

            // ✅ কার্ট চেক করা হচ্ছে
            if (empty($cart_items)) {
                $order_error = 'Your cart is empty. Please add items before checkout.';
            } else {
                try {
                    $pdo->beginTransaction();

                    $validatedItems = [];
                    $freshSubtotal = 0.0;

                    foreach ($cart_items as $item) {
                        $lockStmt = $pdo->prepare("SELECT id, product_name, price, stock, image FROM products WHERE id = :pid AND status = 'active' FOR UPDATE");
                        $lockStmt->execute([':pid' => $item['id']]);
                        $row = $lockStmt->fetch();

                        if (!$row) {
                            throw new RuntimeException('Product "' . $item['name'] . '" is no longer available.');
                        }
                        if ((int) $row['stock'] <= 0) {
                            throw new RuntimeException('"' . $row['product_name'] . '" is out of stock.');
                        }
                        if ((int) $item['qty'] > (int) $row['stock']) {
                            throw new RuntimeException('Only ' . $row['stock'] . ' unit(s) of "' . $row['product_name'] . '" available.');
                        }

                        $validatedItems[] = [
                            'id' => (int) $row['id'],
                            'name' => $row['product_name'],
                            'color' => $item['color'] ?? '',
                            'img' => $row['image'],
                            'price' => (float) $row['price'],
                            'qty' => (int) $item['qty']
                        ];
                        $freshSubtotal += (float) $row['price'] * (int) $item['qty'];
                    }

                    $freshShipping = $freshSubtotal >= FREE_SHIP ? 0 : SHIPPING_FEE;
                    $freshTotal = $freshSubtotal + $freshShipping;

                    do {
                        $order_code = 'QG-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
                        $checkStmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE order_code = :c");
                        $checkStmt->execute([':c' => $order_code]);
                    } while ((int) $checkStmt->fetchColumn() > 0);

                    $user = current_user();
                    $user_id = $user ? (int) $user['id'] : null;
                    $safe_email = $customer_email !== '' ? $customer_email : null;

                    $sql = "INSERT INTO orders 
                            (user_id, order_code, customer_name, customer_phone, customer_email, full_address, subtotal, shipping, total, payment_method, payment_status, status, stock_deducted, created_at) 
                            VALUES 
                            (:uid, :code, :cname, :cphone, :cemail, :caddress, :subtotal, :shipping, :total, 'cod', 'pending', 'pending', 1, NOW())";

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':uid' => $user_id,
                        ':code' => $order_code,
                        ':cname' => $customer_name,
                        ':cphone' => $customer_phone,
                        ':cemail' => $safe_email,
                        ':caddress' => $full_address,
                        ':subtotal' => $freshSubtotal,
                        ':shipping' => $freshShipping,
                        ':total' => $freshTotal,
                    ]);

                    $order_id = (int) $pdo->lastInsertId();

                    $itemStmt = $pdo->prepare("INSERT INTO order_items (order_id, product_id, product_name, color, price, qty, image, created_at) VALUES (:oid, :pid, :iname, :icolor, :iprice, :iqty, :iimg, NOW())");
                    foreach ($validatedItems as $item) {
                        $itemStmt->execute([
                            ':oid' => $order_id,
                            ':pid' => $item['id'],
                            ':iname' => $item['name'],
                            ':icolor' => $item['color'] ?: null,
                            ':iprice' => $item['price'],
                            ':iqty' => $item['qty'],
                            ':iimg' => $item['img']
                        ]);
                    }

                    $deductStmt = $pdo->prepare("UPDATE products SET stock = stock - :qty WHERE id = :pid AND stock >= :qty_check");
                    foreach ($validatedItems as $item) {
                        $deductStmt->execute([
                            ':qty' => $item['qty'],
                            ':pid' => $item['id'],
                            ':qty_check' => $item['qty']
                        ]);
                        if ($deductStmt->rowCount() === 0) {
                            throw new RuntimeException('Stock changed during checkout.');
                        }
                    }

                    cart_clear();
                    $pdo->commit();

                    $order_success = '1';
                    $placed_order_code = $order_code;

                    $admin_whatsapp = '8801887836268';
                    $wa_message = "*🔔 নতুন অর্ডার এসেছে!*\n\n*অর্ডার কোড:* " . $order_code . "\n*কাস্টমার:* " . $customer_name . "\n*মোবাইল:* " . $customer_phone . "\n*ঠিকানা:* " . $full_address . "\n\n*পণ্যসমূহ:*\n";
                    foreach ($validatedItems as $item) {
                        $wa_message .= "• " . $item['name'] . (!empty($item['color']) ? ' (' . $item['color'] . ')' : '') . " (Qty: " . $item['qty'] . ") = ৳" . number_format($item['price'] * $item['qty']) . "\n";
                    }
                    $wa_message .= "\n*সাবটোটাল:* ৳" . number_format($freshSubtotal) . "\n*ডেলিভারি:* ৳" . number_format($freshShipping) . "\n*সর্বমোট:* ৳" . number_format($freshTotal) . "\n\n*পেমেন্ট:* COD";
                    $whatsapp_url = "https://wa.me/" . $admin_whatsapp . "?text=" . urlencode($wa_message);

                } catch (RuntimeException $ex) {
                    if ($pdo->inTransaction())
                        $pdo->rollBack();
                    $order_error = $ex->getMessage();
                } catch (PDOException $ex) {
                    if ($pdo->inTransaction())
                        $pdo->rollBack();
                    $order_error = 'Database Error: ' . $ex->getMessage();
                }
            }
        }
    }
}

$page_title = 'Checkout — Quantum Gadget';
$page_desc = 'Complete your order at Quantum Gadget.';
$current_page = 'checkout';

include __DIR__ . '/uheader.php';
?>

<style>
    .page-grid {
        background-image: linear-gradient(to right, rgba(13, 15, 18, .05) 1px, transparent 1px), linear-gradient(to bottom, rgba(13, 15, 18, .05) 1px, transparent 1px);
        background-size: 64px 64px;
    }

    .form-input {
        width: 100%;
        padding: 1rem 1.25rem;
        background: #FFFFFF;
        border: 1.5px solid #CED2D8;
        border-radius: 14px;
        font-size: 0.9375rem;
        transition: border-color .25s, box-shadow .25s;
    }

    .form-input:focus {
        outline: none;
        border-color: #0D0F12;
        box-shadow: 0 0 0 4px rgba(255, 77, 26, .1);
    }
</style>

<main id="main">
    <section class="relative overflow-hidden border-b border-line bg-white">
        <div class="absolute inset-0 page-grid opacity-40 pointer-events-none"></div>
        <div class="relative max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-10 lg:py-14">
            <nav aria-label="Breadcrumb" class="mb-6">
                <ol class="flex items-center gap-2 text-sm text-muted">
                    <li><a href="<?= $base_url ?>/index.php" class="hover:text-signal">Home</a></li>
                    <li><i data-lucide="chevron-right" class="w-4 h-4"></i></li>
                    <li><a href="<?= $base_url ?>/cart.php" class="hover:text-signal">Cart</a></li>
                    <li><i data-lucide="chevron-right" class="w-4 h-4"></i></li>
                    <li class="text-ink font-medium">Checkout</li>
                </ol>
            </nav>
            <span
                class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-ink text-white text-xs font-bold tracking-widest uppercase mb-5"><span
                    class="w-1.5 h-1.5 rounded-full bg-signal animate-pulse"></span> Secure Checkout</span>
            <h1 class="font-display text-4xl sm:text-5xl lg:text-6xl font-bold tracking-tighter leading-[.9]">Complete
                Your Order</h1>
        </div>
    </section>

    <?php if ($order_success): ?>
        <section class="py-16">
            <div class="max-w-xl mx-auto px-4 text-center">
                <div
                    class="w-24 h-24 mx-auto rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mb-6">
                    <i data-lucide="check-circle-2" class="w-12 h-12"></i>
                </div>
                <h2 class="font-display text-3xl font-bold mb-3">Order Placed Successfully!</h2>
                <p class="text-muted mb-6">Your order code is:</p>
                <div class="inline-block px-6 py-4 rounded-2xl bg-ink text-white font-mono text-xl font-bold mb-8">
                    <?= e($placed_order_code) ?>
                </div>

                <div class="mb-8 p-6 bg-green-50 border border-green-200 rounded-[24px] max-w-sm mx-auto shadow-sm">
                    <p class="text-sm text-green-800 font-bold mb-3">অ্যাডমিনকে অর্ডারের ডিটেইলস পাঠান</p>
                    <a href="<?= $whatsapp_url ?>" target="_blank"
                        class="w-full flex items-center justify-center gap-2 py-3.5 rounded-xl bg-[#25D366] text-white font-bold hover:bg-[#1EBE5D] transition shadow-lg shadow-green-500/30">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                            <path
                                d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z" />
                        </svg>
                        Send to WhatsApp
                    </a>
                    <p class="text-xs text-green-700 mt-3 leading-relaxed">*হোয়াটসঅ্যাপ ওপেন হয়ে গেলে শুধু <b>Send</b>
                        বাটনে ক্লিক করুন।</p>
                </div>

                <p class="text-sm text-muted mb-8">We'll call you shortly to confirm your order.</p>
                <div class="flex flex-wrap gap-3 justify-center">
                    <a href="<?= $base_url ?>/shop.php"
                        class="inline-flex items-center gap-2 px-6 py-3.5 rounded-2xl bg-ink text-white font-bold hover:bg-signal hover:text-ink transition">Continue
                        Shopping <i data-lucide="arrow-right" class="w-4 h-4"></i></a>
                    <a href="<?= $base_url ?>/index.php"
                        class="inline-flex items-center gap-2 px-6 py-3.5 rounded-2xl bg-white border border-line font-bold hover:border-ink transition">Go
                        Home</a>
                </div>
            </div>
        </section>
    <?php else: ?>
        <section class="py-10 lg:py-14">
            <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">
                <?php if ($order_error): ?>
                    <div class="max-w-3xl mx-auto mb-6 p-5 rounded-2xl bg-red-50 border border-red-200 flex items-start gap-3">
                        <i data-lucide="alert-circle" class="w-5 h-5 text-red-600 shrink-0 mt-0.5"></i>
                        <p class="text-sm font-medium text-red-800"><?= e($order_error) ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($priceChanged): ?>
                    <div
                        class="max-w-3xl mx-auto mb-6 p-5 rounded-2xl bg-orange-50 border border-orange-200 flex items-start gap-3">
                        <i data-lucide="alert-triangle" class="w-5 h-5 text-orange-600 shrink-0 mt-0.5"></i>
                        <div class="text-sm">
                            <p class="font-bold text-orange-900">Some prices have changed since you added items.</p>
                            <p class="text-orange-800 mt-0.5">The totals below reflect current prices.</p>
                        </div>
                    </div>
                <?php endif; ?>

                <form method="POST" action="<?= $base_url ?>/checkout.php" class="grid lg:grid-cols-12 gap-8">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="place_order">
                    <div class="lg:col-span-7 space-y-6">
                        <div class="bg-white border border-line rounded-3xl p-6 lg:p-8">
                            <div class="flex items-center gap-3 mb-6 pb-5 border-b border-line">
                                <div class="w-11 h-11 rounded-2xl bg-ink text-white flex items-center justify-center"><i
                                        data-lucide="user" class="w-5 h-5"></i></div>
                                <div>
                                    <h3 class="font-display font-bold text-lg">Customer Information</h3>
                                    <p class="text-xs text-muted">We'll use this to deliver your order</p>
                                </div>
                            </div>
                            <div class="grid sm:grid-cols-2 gap-5">
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-bold uppercase tracking-widest text-muted mb-2">Full
                                        Name *</label>
                                    <input type="text" name="customer_name" required placeholder="Rahim Ahmed"
                                        class="form-input">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-widest text-muted mb-2">Phone
                                        Number *</label>
                                    <input type="tel" name="customer_phone" required placeholder="01712345678"
                                        pattern="01[3-9][0-9]{8}" class="form-input">
                                </div>
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-widest text-muted mb-2">Email
                                        (optional)</label>
                                    <input type="email" name="customer_email" placeholder="you@email.com"
                                        class="form-input">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-bold uppercase tracking-widest text-muted mb-2">Full
                                        Delivery Address *</label>
                                    <textarea name="full_address" rows="3" required placeholder="House, Road, Area, City..."
                                        class="form-input resize-none"></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="bg-white border border-line rounded-3xl p-6 lg:p-8">
                            <div class="flex items-center gap-3 mb-6 pb-5 border-b border-line">
                                <div class="w-11 h-11 rounded-2xl bg-signal text-ink flex items-center justify-center"><i
                                        data-lucide="wallet" class="w-5 h-5"></i></div>
                                <div>
                                    <h3 class="font-display font-bold text-lg">Payment Method</h3>
                                    <p class="text-xs text-muted">Pay when you receive your order</p>
                                </div>
                            </div>
                            <div class="p-5 rounded-2xl border-2 border-ink bg-paper">
                                <div class="flex items-start gap-4">
                                    <div
                                        class="w-5 h-5 rounded-full bg-ink text-white flex items-center justify-center shrink-0 mt-0.5">
                                        <i data-lucide="check" class="w-3 h-3"></i>
                                    </div>
                                    <div class="flex-1">
                                        <p class="font-bold mb-1">Cash on Delivery (COD)</p>
                                        <p class="text-sm text-muted">Pay in cash when your order arrives. No advance
                                            payment needed.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-5">
                        <div class="lg:sticky lg:top-32 space-y-3">
                            <div class="bg-white border border-line rounded-3xl shadow-elevated overflow-hidden">
                                <div class="flex items-center gap-3 p-6 pb-5 border-b border-line">
                                    <div class="w-11 h-11 rounded-2xl bg-ink text-white flex items-center justify-center"><i
                                            data-lucide="receipt" class="w-5 h-5"></i></div>
                                    <div>
                                        <h3 class="font-display font-bold text-lg">Order Summary</h3>
                                        <p class="text-xs text-muted"><?= count($cart_items) ?>
                                            item<?= count($cart_items) > 1 ? 's' : '' ?></p>
                                    </div>
                                </div>
                                <div class="p-6 max-h-[300px] overflow-y-auto divide-y divide-line">
                                    <?php foreach ($cart_items as $it): ?>
                                        <div class="flex gap-3 py-3 first:pt-0">
                                            <div class="w-14 h-14 rounded-xl bg-paper overflow-hidden shrink-0"><img
                                                    src="<?= e($it['img']) ?>" alt="" class="w-full h-full object-cover"></div>
                                            <div class="flex-1 min-w-0">
                                                <p class="text-sm font-semibold line-clamp-1"><?= e($it['name']) ?>
                                                    <?= !empty($it['color']) ? '<span class="text-muted font-normal"> - ' . e($it['color']) . '</span>' : '' ?>
                                                </p>
                                                <p class="text-xs text-muted">Qty: <?= $it['qty'] ?></p>
                                            </div>
                                            <p class="font-bold text-sm tnum shrink-0">
                                                ৳<?= number_format($it['price'] * $it['qty']) ?></p>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <div class="p-6 pt-4 border-t border-line space-y-3">
                                    <div class="flex justify-between text-sm"><span class="text-muted">Subtotal</span><span
                                            class="font-semibold tnum">৳<?= number_format($subtotal) ?></span></div>
                                    <div class="flex justify-between text-sm"><span class="text-muted">Shipping</span><span
                                            class="font-semibold tnum"><?= $shipping === 0 ? '<span class="text-emerald-600">Free</span>' : '৳' . number_format($shipping) ?></span>
                                    </div>
                                    <div class="h-px bg-line"></div>
                                    <div class="flex justify-between items-baseline"><span
                                            class="font-display font-bold text-lg">Total</span><span
                                            class="font-display font-bold text-3xl tnum text-signal">৳<?= number_format($total) ?></span>
                                    </div>
                                </div>
                                <div class="p-6 pt-0">
                                    <button type="submit"
                                        class="group w-full flex items-center justify-center gap-3 px-6 py-4 rounded-2xl bg-ink text-white font-bold hover:bg-signal hover:text-ink transition-all duration-300 hover:shadow-glow">
                                        Place Order <i data-lucide="check-circle-2"
                                            class="w-5 h-5 group-hover:scale-110 transition"></i>
                                    </button>
                                    <div class="flex items-center justify-center gap-2 pt-4"><i data-lucide="lock"
                                            class="w-3.5 h-3.5 text-emerald-600"></i>
                                        <p class="text-[11px] text-muted">Your information is secure</p>
                                    </div>
                                </div>
                            </div>
                            <a href="<?= $base_url ?>/cart.php"
                                class="block text-center text-sm font-semibold text-muted hover:text-signal transition"><i
                                    data-lucide="arrow-left" class="w-4 h-4 inline"></i> Back to Cart</a>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    <?php endif; ?>
</main>
<script>lucide.createIcons();</script>
<?php include __DIR__ . '/ufooter.php'; ?>