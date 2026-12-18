<?php
require_once __DIR__ . '/admin_panel/db.php';
require_once __DIR__ . '/admin_panel/csrf.php';

/* Force login */
if (!is_logged_in()) {
    header('Location: /Quantam_Gadget/login.php?redirect=my-orders.php');
    exit;
}

$user = current_user();
$base_url = BASE_URL;

/* ============================================================
   USER TO ADMIN MESSAGE HANDLER
   ============================================================ */
$msg_sent = false;
$msg_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_admin_msg') {
    if (!csrf_verify()) {
        $msg_error = 'Invalid request. Please try again.';
    } else {
        $subject = trim($_POST['admin_subject'] ?? '');
        $message = trim($_POST['admin_message'] ?? '');

        if ($subject === '' || $message === '') {
            $msg_error = 'Subject and message are required.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO massegers 
                    (sender_name, sender_email, sender_phone, subject, message, read_status, replied, created_at) 
                    VALUES (:name, :email, :phone, :sub, :msg, 0, 0, NOW())
                ");
                $stmt->execute([
                    ':name' => $user['full_name'],
                    ':email' => $user['email'],
                    ':phone' => $user['phone'] ?? 'N/A',
                    ':sub' => $subject,
                    ':msg' => $message
                ]);
                $msg_sent = true;
            } catch (PDOException $e) {
                $msg_error = 'Could not send message. Please try again.';
            }
        }
    }
}

/* ============================================================
   FETCH NOTIFICATIONS
   ============================================================ */
$notifications = [];
$unreadNotif = 0;
try {
    $stmtNotif = $pdo->prepare("SELECT * FROM user_notifications WHERE user_id = :uid ORDER BY created_at DESC LIMIT 5");
    $stmtNotif->execute([':uid' => $user['id']]);
    $notifications = $stmtNotif->fetchAll();

    $unreadStmt = $pdo->prepare("SELECT COUNT(*) FROM user_notifications WHERE user_id = :uid AND is_read = 0");
    $unreadStmt->execute([':uid' => $user['id']]);
    $unreadNotif = (int) $unreadStmt->fetchColumn();

    if ($unreadNotif > 0) {
        $pdo->prepare("UPDATE user_notifications SET is_read = 1 WHERE user_id = :uid")->execute([':uid' => $user['id']]);
    }
} catch (Exception $e) {
}

/* ============================================================
   FETCH USER MESSAGES & ADMIN REPLIES
   ============================================================ */
$user_messages = [];
try {
    $msgStmt = $pdo->prepare("SELECT * FROM massegers WHERE sender_email = :email ORDER BY created_at DESC");
    $msgStmt->execute([':email' => $user['email']]);
    $user_messages = $msgStmt->fetchAll();
} catch (Exception $e) {
}

/* ============================================================
   FETCH USER ORDERS
   ============================================================ */
$orders = [];
$total_orders = 0;
$pending_orders = 0;
$delivered_orders = 0;

try {
    $query = "SELECT * FROM orders WHERE user_id = :uid OR customer_email = :e ORDER BY created_at DESC";
    $stmt = $pdo->prepare($query);
    $stmt->execute([':uid' => $user['id'], ':e' => $user['email']]);
    $orders = $stmt->fetchAll();

    foreach ($orders as &$o) {
        $itemStmt = $pdo->prepare("SELECT product_id, product_name, color, price, qty, image FROM order_items WHERE order_id = :oid");
        $itemStmt->execute([':oid' => $o['id']]);
        $o['items'] = $itemStmt->fetchAll();

        $total_orders++;
        if ($o['status'] === 'pending')
            $pending_orders++;
        if ($o['status'] === 'delivered')
            $delivered_orders++;
    }
    unset($o);
} catch (Exception $e) {
}

$page_title = 'My Dashboard — Quantum Gadget';
$current_page = 'dashboard';
include __DIR__ . '/uheader.php';
?>

<main id="main" class="min-h-[85vh] py-8 lg:py-12 bg-paper relative">
    <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">

        <div class="grid lg:grid-cols-12 gap-6 lg:gap-8">

            <!-- SIDEBAR -->
            <aside class="lg:col-span-3">
                <div class="bg-white border border-line rounded-[28px] p-6 shadow-soft sticky top-32">
                    <div class="flex items-center gap-4 mb-6 pb-6 border-b border-line">
                        <div
                            class="w-14 h-14 rounded-full bg-ink text-signal flex items-center justify-center font-display font-bold text-xl shadow-glow shrink-0">
                            <?= strtoupper(substr($user['full_name'], 0, 1)) ?>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[11px] text-muted font-bold uppercase tracking-widest mb-0.5">Welcome back
                            </p>
                            <h2 class="font-display text-lg font-bold text-ink truncate"><?= e($user['full_name']) ?>
                            </h2>
                        </div>
                    </div>

                    <nav class="space-y-1" id="dashTabs">
                        <button data-tab="overview"
                            class="dash-tab w-full flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-bold transition bg-ink text-white">
                            <i data-lucide="layout-dashboard" class="w-4 h-4"></i> Overview
                        </button>
                        <button data-tab="orders"
                            class="dash-tab w-full flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-bold transition text-muted hover:bg-paper hover:text-ink">
                            <i data-lucide="package" class="w-4 h-4"></i> My Orders
                            <span
                                class="ml-auto text-[10px] bg-signal/10 text-signal px-2 py-0.5 rounded-full"><?= $total_orders ?></span>
                        </button>
                        <button data-tab="messages"
                            class="dash-tab w-full flex items-center gap-3 px-4 py-3 rounded-xl text-sm font-bold transition text-muted hover:bg-paper hover:text-ink">
                            <i data-lucide="message-square" class="w-4 h-4"></i> Support
                        </button>
                    </nav>

                    <div class="mt-6 pt-6 border-t border-line space-y-2">
                        <button type="button"
                            onclick="document.getElementById('deleteAccModal').classList.remove('hidden'); document.getElementById('deleteAccModal').classList.add('flex');"
                            class="w-full flex items-center justify-center gap-2 py-3 rounded-xl border border-line text-sm font-bold text-red-600 hover:bg-red-50 transition">
                            <i data-lucide="trash-2" class="w-4 h-4"></i> Delete Account
                        </button>
                        <a href="<?= $base_url ?>/logout.php"
                            onclick="event.preventDefault(); document.getElementById('logout-form-dash').submit();"
                            class="w-full flex items-center justify-center gap-2 py-3 rounded-xl border border-line text-sm font-bold text-muted hover:bg-paper transition">
                            <i data-lucide="log-out" class="w-4 h-4"></i> Logout
                        </a>
                        <form id="logout-form-dash" method="POST" action="<?= $base_url ?>/logout.php" class="hidden">
                            <?= csrf_field() ?>
                        </form>
                    </div>
                </div>
            </aside>

            <!-- MAIN CONTENT -->
            <div class="lg:col-span-9">

                <!-- 1. OVERVIEW TAB -->
                <div id="tab-overview" class="dash-content block space-y-6">
                    <div class="grid sm:grid-cols-3 gap-4">
                        <div class="bg-white border border-line rounded-3xl p-6 shadow-soft">
                            <div
                                class="w-10 h-10 rounded-xl bg-signal/10 text-signal flex items-center justify-center mb-3">
                                <i data-lucide="shopping-bag" class="w-5 h-5"></i></div>
                            <p class="text-3xl font-display font-bold text-ink tnum"><?= $total_orders ?></p>
                            <p class="text-xs font-bold text-muted uppercase tracking-widest mt-1">Total Orders</p>
                        </div>
                        <div class="bg-white border border-line rounded-3xl p-6 shadow-soft">
                            <div
                                class="w-10 h-10 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center mb-3">
                                <i data-lucide="clock" class="w-5 h-5"></i></div>
                            <p class="text-3xl font-display font-bold text-ink tnum"><?= $pending_orders ?></p>
                            <p class="text-xs font-bold text-muted uppercase tracking-widest mt-1">Pending</p>
                        </div>
                        <div class="bg-white border border-line rounded-3xl p-6 shadow-soft">
                            <div
                                class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center mb-3">
                                <i data-lucide="check-circle-2" class="w-5 h-5"></i></div>
                            <p class="text-3xl font-display font-bold text-ink tnum"><?= $delivered_orders ?></p>
                            <p class="text-xs font-bold text-muted uppercase tracking-widest mt-1">Delivered</p>
                        </div>
                    </div>

                    <?php if (!empty($notifications)): ?>
                        <div class="bg-white border border-line rounded-3xl p-6 lg:p-8 shadow-soft mt-6">
                            <h3 class="font-display font-bold text-xl mb-4 flex items-center gap-2"><i data-lucide="bell"
                                    class="w-5 h-5 text-signal"></i> Recent Notifications</h3>
                            <div class="space-y-3">
                                <?php foreach ($notifications as $n): ?>
                                    <div class="p-4 rounded-2xl bg-blue-50/50 border border-blue-100 flex items-start gap-3">
                                        <div
                                            class="w-8 h-8 rounded-full bg-blue-500 text-white flex items-center justify-center shrink-0 mt-0.5">
                                            <i data-lucide="info" class="w-4 h-4"></i></div>
                                        <div>
                                            <p class="font-bold text-sm text-ink"><?= e($n['title']) ?></p>
                                            <p class="text-sm text-muted mt-1"><?= e($n['message']) ?></p>
                                            <p class="text-[10px] text-muted mt-2 font-bold uppercase tracking-wider">
                                                <?= date('d M Y, h:i A', strtotime($n['created_at'])) ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- 2. ORDERS TAB -->
                <div id="tab-orders" class="dash-content hidden space-y-4">
                    <?php if (empty($orders)): ?>
                        <div class="bg-white border border-line rounded-3xl p-16 text-center shadow-soft">
                            <div class="w-20 h-20 rounded-full bg-paper flex items-center justify-center mx-auto mb-5"><i
                                    data-lucide="package-search" class="w-10 h-10 text-muted"></i></div>
                            <h2 class="font-display text-2xl font-bold mb-2">No orders found</h2>
                            <p class="text-muted mb-6">You haven't placed any orders yet.</p>
                            <a href="<?= $base_url ?>/shop.php"
                                class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-ink text-white font-bold hover:bg-signal hover:text-ink transition">Start
                                Shopping</a>
                        </div>
                    <?php else: ?>
                        <?php foreach ($orders as $o):
                            $status = $o['status'] ?? 'pending';
                            $statusColor = [
                                'pending' => 'text-orange-600 bg-orange-50 border-orange-200',
                                'confirmed' => 'text-blue-600 bg-blue-50 border-blue-200',
                                'shipped' => 'text-indigo-600 bg-indigo-50 border-indigo-200',
                                'delivered' => 'text-emerald-600 bg-emerald-50 border-emerald-200',
                                'cancelled' => 'text-red-600 bg-red-50 border-red-200',
                            ][$status] ?? 'text-gray-600 bg-gray-50 border-gray-200';
                            ?>
                            <div class="bg-white border border-line rounded-3xl overflow-hidden shadow-soft">
                                <div
                                    class="p-5 lg:p-6 border-b border-line bg-card/30 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div>
                                        <p class="font-mono font-bold text-lg text-ink"><?= e($o['order_code']) ?></p>
                                        <p class="text-xs text-muted mt-1">Placed on
                                            <?= date('d M Y, h:i A', strtotime($o['created_at'])) ?></p>
                                    </div>
                                    <div class="sm:text-right">
                                        <span
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border text-xs font-bold uppercase tracking-wider <?= $statusColor ?>">
                                            <?= e($status) ?>
                                        </span>
                                        <p class="font-display font-bold text-xl text-ink tnum mt-2">
                                            ৳<?= number_format($o['total']) ?></p>
                                    </div>
                                </div>

                                <!-- ✅ Order Tracking Timeline (NEW) -->
                                <div class="p-5 lg:p-6 border-b border-line bg-white">
                                    <div class="flex items-center justify-between w-full max-w-2xl mx-auto relative">
                                        <div class="absolute left-0 right-0 top-1/2 h-1 bg-line -translate-y-1/2 z-0"></div>

                                        <?php
                                        $steps = ['pending' => 'Placed', 'confirmed' => 'Confirmed', 'shipped' => 'Shipped', 'delivered' => 'Delivered'];
                                        foreach ($steps as $key => $label):
                                            $isCurrent = ($status === $key);
                                            $isPast = false;
                                            if ($status === 'delivered' && $key !== 'delivered')
                                                $isPast = true;
                                            if ($status === 'shipped' && in_array($key, ['pending', 'confirmed']))
                                                $isPast = true;
                                            if ($status === 'confirmed' && $key === 'pending')
                                                $isPast = true;

                                            $isActive = $isCurrent || $isPast;
                                            ?>
                                            <div class="relative z-10 flex flex-col items-center gap-2">
                                                <div
                                                    class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs <?= $isActive ? 'bg-signal text-ink shadow-glow' : 'bg-line text-muted border-2 border-white' ?>">
                                                    <?php if ($isPast): ?>
                                                        <i data-lucide="check" class="w-4 h-4"></i>
                                                    <?php else: ?>
                                                        <span class="w-2 h-2 rounded-full bg-current"></span>
                                                    <?php endif; ?>
                                                </div>
                                                <span
                                                    class="text-[10px] font-bold uppercase tracking-wider <?= $isActive ? 'text-ink' : 'text-muted' ?>"><?= $label ?></span>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php if ($status === 'cancelled'): ?>
                                        <div class="mt-4 p-3 rounded-xl bg-red-50 border border-red-200 text-center">
                                            <p class="text-xs font-bold text-red-800"><i data-lucide="x-circle"
                                                    class="w-4 h-4 inline mr-1"></i> This order was cancelled.</p>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="p-5 lg:p-6">
                                    <div class="space-y-3 mb-6">
                                        <?php foreach ($o['items'] as $item): ?>
                                            <div class="flex items-center gap-4">
                                                <div
                                                    class="w-14 h-14 rounded-xl bg-paper border border-line overflow-hidden shrink-0">
                                                    <img src="<?= e($item['image']) ?>" alt="" class="w-full h-full object-cover">
                                                </div>
                                                <div class="flex-1 min-w-0">
                                                    <p class="font-bold text-sm text-ink truncate">
                                                        <?= e($item['product_name']) ?>
                                                        <?php if (!empty($item['color'])): ?>
                                                            <span class="text-xs text-muted font-normal"> -
                                                                <?= e($item['color']) ?></span>
                                                        <?php endif; ?>
                                                    </p>
                                                    <p class="text-xs text-muted mt-0.5">Qty: <?= (int) $item['qty'] ?> ×
                                                        ৳<?= number_format($item['price']) ?></p>
                                                </div>
                                                <div class="text-right shrink-0">
                                                    <p class="font-bold text-sm tnum">
                                                        ৳<?= number_format($item['price'] * $item['qty']) ?></p>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="pt-4 border-t border-line flex items-center justify-between">
                                        <a href="<?= $base_url ?>/pdetails.php?id=<?= $o['items'][0]['product_id'] ?? 0 ?>"
                                            class="text-sm font-bold text-signal hover:underline">View Products</a>
                                        <div class="flex gap-2">
                                            <a href="<?= $base_url ?>/invoice.php?id=<?= $o['id'] ?>&print=1"
                                                class="px-4 py-2 rounded-xl bg-paper text-ink text-xs font-bold hover:bg-ink hover:text-white transition inline-flex items-center gap-1.5"><i
                                                    data-lucide="printer" class="w-3.5 h-3.5"></i> Invoice</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- 3. MESSAGES TAB -->
                <div id="tab-messages" class="dash-content hidden">
                    <div class="bg-white border border-line rounded-3xl p-6 lg:p-8 shadow-soft mb-6">
                        <h3 class="font-display text-2xl font-bold mb-2">Message to Admin</h3>
                        <p class="text-sm text-muted mb-6">Have an issue with an order? Send us a direct message.</p>

                        <?php if ($msg_sent): ?>
                            <div
                                class="mb-6 p-4 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-xl text-sm font-bold flex items-start gap-3">
                                <i data-lucide="check-circle-2" class="w-5 h-5 shrink-0 mt-0.5"></i> Your message has been
                                sent successfully!
                            </div>
                        <?php endif; ?>
                        <?php if ($msg_error): ?>
                            <div
                                class="mb-6 p-4 bg-red-50 text-red-700 border border-red-200 rounded-xl text-sm font-bold flex items-start gap-3">
                                <i data-lucide="alert-circle" class="w-5 h-5 shrink-0 mt-0.5"></i> <?= e($msg_error) ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" class="space-y-5">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="send_admin_msg">
                            <div>
                                <label
                                    class="block text-xs font-bold uppercase tracking-widest text-muted mb-2">Subject</label>
                                <input type="text" name="admin_subject" required
                                    placeholder="e.g. Question about my recent order"
                                    class="w-full px-4 py-3.5 rounded-xl bg-paper border border-line text-sm focus:outline-none focus:border-ink focus:ring-4 focus:ring-signal/10 transition">
                            </div>
                            <div>
                                <label
                                    class="block text-xs font-bold uppercase tracking-widest text-muted mb-2">Message</label>
                                <textarea name="admin_message" rows="4" required
                                    placeholder="Write your message here..."
                                    class="w-full px-4 py-3.5 rounded-xl bg-paper border border-line text-sm resize-none focus:outline-none focus:border-ink focus:ring-4 focus:ring-signal/10 transition"></textarea>
                            </div>
                            <button type="submit"
                                class="px-6 py-3.5 rounded-xl bg-ink text-white font-bold hover:bg-signal hover:text-ink transition inline-flex items-center gap-2">
                                <i data-lucide="send" class="w-4 h-4"></i> Send Message
                            </button>
                        </form>
                    </div>

                    <?php if (!empty($user_messages)): ?>
                        <div class="bg-white border border-line rounded-3xl p-6 lg:p-8 shadow-soft">
                            <h3 class="font-display text-xl font-bold mb-4 flex items-center gap-2">
                                <i data-lucide="message-square" class="w-5 h-5 text-signal"></i> Your Previous Messages
                            </h3>
                            <div class="space-y-4">
                                <?php foreach ($user_messages as $msg): ?>
                                    <div
                                        class="rounded-2xl border <?= !empty($msg['admin_reply']) ? 'border-emerald-200 bg-emerald-50/30' : 'border-line bg-paper' ?> overflow-hidden">
                                        <div class="p-4 sm:p-5">
                                            <div class="flex items-start justify-between gap-4 mb-2">
                                                <p class="font-bold text-ink"><?= e($msg['subject']) ?></p>
                                                <span
                                                    class="text-[10px] text-muted shrink-0 mt-1"><?= date('d M Y, h:i A', strtotime($msg['created_at'])) ?></span>
                                            </div>
                                            <p class="text-sm text-muted leading-relaxed"><?= nl2br(e($msg['message'])) ?></p>
                                        </div>

                                        <?php if (!empty($msg['admin_reply'])): ?>
                                            <div class="bg-emerald-50 border-t border-emerald-200 p-4 sm:p-5 relative">
                                                <div class="flex items-center gap-2 mb-2">
                                                    <div
                                                        class="w-6 h-6 rounded-full bg-emerald-500 text-white flex items-center justify-center shrink-0">
                                                        <i data-lucide="badge-check" class="w-3.5 h-3.5"></i></div>
                                                    <p class="text-xs font-bold text-emerald-800 uppercase tracking-wider">Reply
                                                        from Admin</p>
                                                </div>
                                                <p class="text-sm text-emerald-900 leading-relaxed pl-8">
                                                    <?= nl2br(e($msg['admin_reply'])) ?></p>
                                            </div>
                                        <?php else: ?>
                                            <div
                                                class="bg-gray-50 border-t border-line p-3 px-5 text-xs text-muted flex items-center gap-2 font-medium">
                                                <i data-lucide="clock" class="w-3.5 h-3.5"></i> Waiting for admin response...
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
    </div>
</main>

<!-- DELETE ACCOUNT MODAL -->
<div id="deleteAccModal" class="hidden fixed inset-0 z-[80] items-center justify-center p-4">
    <div class="absolute inset-0 bg-ink/60 backdrop-blur-sm"
        onclick="document.getElementById('deleteAccModal').classList.add('hidden'); document.getElementById('deleteAccModal').classList.remove('flex');">
    </div>
    <div class="modal-card relative w-full max-w-md bg-white rounded-[28px] shadow-elevated p-6">
        <div class="flex items-start gap-4 mb-5">
            <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-600 flex items-center justify-center shrink-0">
                <i data-lucide="alert-triangle" class="w-6 h-6"></i>
            </div>
            <div class="flex-1">
                <h3 class="font-display text-xl font-bold mb-1">Delete your account?</h3>
                <p class="text-sm text-muted">This will permanently remove your access. You won't be able to login again
                    with this email.</p>
            </div>
        </div>
        <form method="POST" action="<?= $base_url ?>/delete-account.php">
            <?= csrf_field() ?>
            <div class="mb-5">
                <label class="block text-[11px] font-bold uppercase tracking-widest text-muted mb-2">Type <strong
                        class="text-ink">DELETE</strong> to confirm</label>
                <input type="text" name="confirm_delete" required placeholder="DELETE"
                    class="w-full px-4 py-3 rounded-xl bg-paper border border-line text-sm focus:outline-none focus:border-red-500 focus:ring-4 focus:ring-red-100 transition">
            </div>
            <div class="flex items-center justify-end gap-3">
                <button type="button"
                    onclick="document.getElementById('deleteAccModal').classList.add('hidden'); document.getElementById('deleteAccModal').classList.remove('flex');"
                    class="px-5 py-3 rounded-full border border-line text-sm font-semibold hover:bg-paper transition">Cancel</button>
                <button type="submit"
                    class="px-6 py-3 rounded-full bg-red-600 text-white text-sm font-bold hover:bg-red-700 transition inline-flex items-center gap-2">
                    <i data-lucide="trash-2" class="w-4 h-4"></i> Delete Permanently
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const tabs = document.querySelectorAll('.dash-tab');
        const contents = document.querySelectorAll('.dash-content');

        tabs.forEach(tab => {
            tab.addEventListener('click', () => {
                tabs.forEach(t => {
                    t.classList.remove('bg-ink', 'text-white');
                    t.classList.add('text-muted', 'hover:bg-paper', 'hover:text-ink');
                });
                contents.forEach(c => {
                    c.classList.add('hidden');
                    c.classList.remove('block');
                });

                tab.classList.remove('text-muted', 'hover:bg-paper', 'hover:text-ink');
                tab.classList.add('bg-ink', 'text-white');

                const targetId = 'tab-' + tab.dataset.tab;
                document.getElementById(targetId).classList.remove('hidden');
                document.getElementById(targetId).classList.add('block');
            });
        });
    });
    lucide.createIcons();
</script>

<?php include __DIR__ . '/ufooter.php'; ?>