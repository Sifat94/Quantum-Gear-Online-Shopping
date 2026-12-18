<?php $__cp = $current_page ?? 'home'; ?>
<!-- FOOTER -->
<footer class="relative bg-ink text-white overflow-hidden rounded-t-[32px] md:rounded-t-[56px] mt-12 pb-28 md:pb-0">
    <!-- ambient glow -->
    <div
        class="pointer-events-none absolute -top-40 -left-32 w-[480px] h-[480px] rounded-full bg-signal/20 blur-[120px]">
    </div>
    <div
        class="pointer-events-none absolute -bottom-40 -right-32 w-[520px] h-[520px] rounded-full bg-volt/15 blur-[130px]">
    </div>

    <div class="relative max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 pt-14 md:pt-20">

        <!-- Trust strip -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-14 md:mb-20">
            <div class="flex items-center gap-3 p-4 rounded-2xl bg-white/[0.05] ring-1 ring-white/10">
                <span class="w-10 h-10 rounded-xl bg-signal/15 text-signal flex items-center justify-center shrink-0"><i
                        data-lucide="truck" class="w-5 h-5"></i></span>
                <p class="text-sm font-semibold leading-tight">Free delivery<span
                        class="block text-xs font-normal text-white/50 mt-0.5">over
                        ৳<?= defined('FREE_SHIP') ? (int) FREE_SHIP : 5000 ?></span></p>
            </div>
            <div class="flex items-center gap-3 p-4 rounded-2xl bg-white/[0.05] ring-1 ring-white/10">
                <span class="w-10 h-10 rounded-xl bg-volt/15 text-volt flex items-center justify-center shrink-0"><i
                        data-lucide="shield-check" class="w-5 h-5"></i></span>
                <p class="text-sm font-semibold leading-tight">Official warranty<span
                        class="block text-xs font-normal text-white/50 mt-0.5">on every gadget</span></p>
            </div>
            <div class="flex items-center gap-3 p-4 rounded-2xl bg-white/[0.05] ring-1 ring-white/10">
                <span class="w-10 h-10 rounded-xl bg-signal/15 text-signal flex items-center justify-center shrink-0"><i
                        data-lucide="wallet" class="w-5 h-5"></i></span>
                <p class="text-sm font-semibold leading-tight">Cash on delivery<span
                        class="block text-xs font-normal text-white/50 mt-0.5">pay when it arrives</span></p>
            </div>
            <div class="flex items-center gap-3 p-4 rounded-2xl bg-white/[0.05] ring-1 ring-white/10">
                <span class="w-10 h-10 rounded-xl bg-volt/15 text-volt flex items-center justify-center shrink-0"><i
                        data-lucide="rotate-ccw" class="w-5 h-5"></i></span>
                <p class="text-sm font-semibold leading-tight">7-day easy return<span
                        class="block text-xs font-normal text-white/50 mt-0.5">no hassle</span></p>
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-8 md:gap-10">

            <!-- Logo & Description -->
            <div class="col-span-2 md:col-span-1 mb-4 md:mb-0">
                <a href="index.php" class="flex items-center mb-5">
                    <img src="<?= $base_url ?>/Images/QG.png" alt="Quantum Gadget"
                        onerror="this.src='https://ui-avatars.com/api/?name=Quantum+Gadget&background=00D4FF&color=000&bold=true&size=400'"
                        class="h-14">
                </a>
                <p class="text-sm text-white/60 leading-relaxed max-w-xs">Bangladesh's premium destination for
                    smartwatches,
                    earbuds, power banks &amp; gaming gear.</p>
            </div>

            <!-- Shop Links -->
            <div>
                <h4 class="font-display font-semibold text-lg mb-5 flex items-center gap-2"><span
                        class="w-1.5 h-5 rounded-full bg-signal"></span>Shop</h4>
                <ul class="space-y-3 text-sm text-white/65">
                    <li><a href="shop.php"
                            class="inline-flex items-center gap-2 hover:text-white hover:translate-x-1 transition">All
                            products</a></li>
                    <li><a href="cart.php"
                            class="inline-flex items-center gap-2 hover:text-white hover:translate-x-1 transition">Cart</a>
                    </li>
                </ul>
            </div>

            <!-- Support Links -->
            <div>
                <h4 class="font-display font-semibold text-lg mb-5 flex items-center gap-2"><span
                        class="w-1.5 h-5 rounded-full bg-signal"></span>Support</h4>
                <ul class="space-y-3 text-sm text-white/65">
                    <li><a href="support.php"
                            class="inline-flex items-center gap-2 hover:text-white hover:translate-x-1 transition">Help
                            center</a></li>
                    <li><a href="contact.php"
                            class="inline-flex items-center gap-2 hover:text-white hover:translate-x-1 transition">Contact
                            us</a></li>
                    <li><a href="policy.php"
                            class="inline-flex items-center gap-2 hover:text-white hover:translate-x-1 transition">Warranty
                            policy</a></li>
                </ul>
            </div>

            <!-- Contact Links -->
            <div class="col-span-2 md:col-span-1 mt-4 md:mt-0">
                <h4 class="font-display font-semibold text-lg mb-5 flex items-center gap-2"><span
                        class="w-1.5 h-5 rounded-full bg-signal"></span>Contact</h4>
                <ul class="space-y-3 text-sm text-white/65">
                    <li class="flex items-start gap-3"><span
                            class="w-9 h-9 rounded-full bg-white/[0.07] ring-1 ring-white/10 flex items-center justify-center shrink-0"><i
                                data-lucide="map-pin" class="w-4 h-4 text-volt"></i></span><span class="pt-2">Rajshahi,
                            Bangladesh</span></li>
                    <li class="flex items-center gap-3"><span
                            class="w-9 h-9 rounded-full bg-white/[0.07] ring-1 ring-white/10 flex items-center justify-center shrink-0"><i
                                data-lucide="phone" class="w-4 h-4 text-volt"></i></span><a href="tel:+8801887836268"
                            class="hover:text-white transition">+880 1887836268</a></li>
                </ul>
            </div>
        </div>

        <!-- Bottom bar -->
        <div
            class="mt-14 pt-6 border-t border-white/10 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-white/45">
            <p>&copy; <?= date('Y') ?> Quantum Gadget. All rights reserved.</p>
            <p class="flex items-center gap-2"><span class="w-1.5 h-1.5 rounded-full bg-volt"></span>Made in Rajshahi
            </p>
        </div>
    </div>

    <!-- giant wordmark -->
    <div aria-hidden="true"
        class="relative select-none pointer-events-none overflow-hidden px-2 pt-2 pb-0 md:pb-2 text-center">
        <p class="wordmark font-display font-extrabold whitespace-nowrap"
            style="-webkit-mask-image:linear-gradient(to bottom,#000 30%,transparent 95%);mask-image:linear-gradient(to bottom,#000 30%,transparent 95%)">
            Quantum</p>
    </div>
</footer>

<!-- MOBILE BOTTOM NAV -->
<nav aria-label="Quick navigation"
    class="md:hidden fixed bottom-3 inset-x-3 z-40 grid grid-cols-3 h-16 p-1.5 gap-1 rounded-[26px] bg-ink/90 backdrop-blur-xl text-white ring-1 ring-white/15 shadow-elevated">
    <a href="index.php"
        class="flex flex-col items-center justify-center gap-0.5 rounded-[20px] text-[11px] font-semibold transition <?= $__cp === 'home' ? 'bg-white text-ink' : 'text-white/70' ?>"><i
            data-lucide="home" class="w-5 h-5"></i>Home</a>
    <a href="shop.php"
        class="flex flex-col items-center justify-center gap-0.5 rounded-[20px] text-[11px] font-semibold transition <?= $__cp === 'shop' ? 'bg-white text-ink' : 'text-white/70' ?>"><i
            data-lucide="layout-grid" class="w-5 h-5"></i>Shop</a>
    <button id="mCart"
        class="relative flex flex-col items-center justify-center gap-0.5 rounded-[20px] bg-signal text-ink text-[11px] font-bold">
        <i data-lucide="shopping-cart" class="w-5 h-5"></i>Cart
        <span
            class="cart-badge absolute top-1 left-1/2 ml-2 min-w-[18px] h-[18px] px-1 bg-ink text-white text-[10px] font-bold rounded-full flex items-center justify-center tnum"><?= (int) cart_payload()['count'] ?></span>
    </button>
</nav>

<!-- CART DRAWER -->
<div id="overlay"
    class="fixed inset-0 bg-ink/60 backdrop-blur-sm z-[60] opacity-0 pointer-events-none transition-opacity"></div>
<aside id="cartDrawer"
    class="fixed top-0 right-0 h-full w-full max-w-md bg-white z-[70] translate-x-full flex flex-col transition-transform sm:rounded-l-[32px] shadow-elevated overflow-hidden"
    aria-hidden="true">
    <div class="flex items-center justify-between px-5 py-4 bg-ink text-white">
        <h2 class="font-display text-xl font-bold flex items-center gap-2"><i data-lucide="shopping-bag"
                class="w-5 h-5 text-signal"></i>Your cart <span
                class="text-white/50 font-sans text-sm font-medium">(<span class="cart-badge-text tnum">0</span>)</span>
        </h2>
        <button id="closeCart"
            class="w-10 h-10 rounded-full bg-white/10 hover:bg-white hover:text-ink transition flex items-center justify-center"
            aria-label="Close cart"><i data-lucide="x" class="w-5 h-5"></i></button>
    </div>
    <div class="px-5 py-4 bg-card border-b border-line">
        <p id="shipMsg" class="text-sm font-medium"></p>
        <div class="h-2.5 rounded-full bg-line mt-2.5 overflow-hidden">
            <div id="shipBar"
                class="h-full bg-gradient-to-r from-signal to-volt rounded-full transition-all duration-500"
                style="width:0%"></div>
        </div>
    </div>
    <div id="cartItems" class="flex-1 overflow-y-auto px-5 divide-y divide-line"></div>
    <div class="border-t border-line p-5 space-y-3 bg-card">
        <div class="flex items-center justify-between text-lg"><span class="font-semibold">Subtotal</span><span
                id="cartSubtotal" class="font-display font-bold text-2xl tnum">৳0</span></div>
        <a href="cart.php"
            class="flex items-center justify-center gap-2 w-full py-4 rounded-full bg-signal text-ink font-bold hover:bg-ink hover:text-white transition shadow-glow">Go
            to checkout <i data-lucide="arrow-right" class="w-4 h-4"></i></a>
        <button type="button" id="keepShopping"
            class="w-full py-3 rounded-full border border-ink font-semibold hover:bg-ink hover:text-white transition">Keep
            shopping</button>
    </div>
</aside>

<!-- TOAST CONTAINER -->
<div id="toasts"
    class="fixed bottom-28 md:bottom-6 left-1/2 -translate-x-1/2 z-[90] flex flex-col items-center gap-2 w-[calc(100%-2rem)] max-w-sm pointer-events-none">
</div>

<script>
    // ✅ FIX: Global Toast Function
    window.showToast = function (message, isError = false) {
        const container = document.getElementById('toasts');
        if (!container) return;

        const toast = document.createElement('div');
        toast.className = `toast px-5 py-3 rounded-xl shadow-lg font-bold text-sm pointer-events-auto transition-all duration-300 transform translate-y-4 opacity-0 ${isError ? 'bg-red-600 text-white' : 'bg-ink text-white'}`;
        toast.textContent = message;

        container.appendChild(toast);

        setTimeout(() => {
            toast.classList.remove('translate-y-4', 'opacity-0');
        }, 10);

        setTimeout(() => {
            toast.classList.add('translate-y-4', 'opacity-0');
            setTimeout(() => toast.remove(), 300);
        }, 3000);
    };

    document.addEventListener('DOMContentLoaded', function () {
        const CART_CSRF = '<?= csrf_token() ?>';
        let cartData = <?= json_encode(cart_payload(), JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        const FREE_SHIP = <?= defined('FREE_SHIP') ? (int) FREE_SHIP : 5000 ?>;

        // ✅ Correct Endpoint Path
        const CART_ENDPOINT = '<?= $base_url ?>/cart.php';

        window.cartAjax = async function (action, id, qty = 1) {
            const fd = new FormData();
            fd.append('action', action);
            fd.append('id', id);
            fd.append('qty', qty);
            fd.append('_csrf', CART_CSRF);

            try {
                const res = await fetch(CART_ENDPOINT, { method: 'POST', body: fd });

                if (!res.ok) {
                    throw new Error("Server Error: " + res.status);
                }

                const text = await res.text();
                let data;
                try {
                    data = JSON.parse(text);
                } catch (e) {
                    console.error("Invalid JSON Response from Server:", text);
                    throw new Error("Server returned invalid JSON");
                }

                if (data && data.items !== undefined) {
                    cartData = data;
                    updateCartUI();

                    if (window.location.pathname.includes('cart.php')) {
                        window.location.reload();
                    }
                } else {
                    showToast('সার্ভার থেকে ভুল ডাটা এসেছে', true);
                }
            } catch (err) {
                console.error('Cart Error:', err);
                showToast('কার্ট আপডেট করা যায়নি। (Error: ' + err.message + ')', true);
            }
        };

        function updateCartUI() {
            const box = document.getElementById('cartItems');
            if (!box) return;

            document.querySelectorAll('.cart-badge, .cart-badge-text').forEach(b => b.textContent = cartData.count || 0);

            const subEl = document.getElementById('cartSubtotal');
            if (subEl) subEl.textContent = '৳' + Number(cartData.subtotal || 0).toLocaleString('en-US');

            const left = Math.max(0, FREE_SHIP - (cartData.subtotal || 0));
            const shipMsg = document.getElementById('shipMsg');
            if (shipMsg) {
                shipMsg.innerHTML = (cartData.count === 0)
                    ? `Free delivery over <b>৳${FREE_SHIP}</b>`
                    : left > 0 ? `Add <b>৳${left}</b> for free delivery` : `You've unlocked <b>free delivery</b>`;
            }

            const shipBar = document.getElementById('shipBar');
            if (shipBar) shipBar.style.width = Math.min(100, ((cartData.subtotal || 0) / FREE_SHIP) * 100) + '%';

            if (!cartData.items || cartData.items.length === 0) {
                box.innerHTML = `<div class="text-center py-16 px-6"><div class="w-16 h-16 mx-auto rounded-full bg-paper flex items-center justify-center mb-4"><i data-lucide="shopping-bag" class="w-7 h-7 text-muted"></i></div><p class="font-display font-bold text-lg">Your cart is empty</p><a href="shop.php" class="inline-flex items-center gap-2 mt-4 px-5 py-2.5 rounded-full bg-ink text-white text-sm font-bold hover:bg-signal hover:text-ink transition">Shop Now</a></div>`;
            } else {
                box.innerHTML = cartData.items.map(it => `
                    <div class="flex gap-3.5 py-4">
                        <img src="${it.img}" class="w-20 h-20 rounded-2xl object-cover bg-paper shrink-0 ring-1 ring-line">
                        <div class="flex-1 min-w-0 flex flex-col">
                            <div class="flex justify-between gap-2">
                                <p class="font-semibold text-sm line-clamp-2 leading-snug">${it.name} ${it.color ? `(${it.color})` : ''}</p>
                                <button onclick="window.cartAjax('remove', '${it.cart_key}')" class="text-muted hover:text-red-500 shrink-0 w-7 h-7 rounded-full hover:bg-red-50 flex items-center justify-center" aria-label="Remove">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </div>
                            <div class="mt-auto flex items-center justify-between pt-2">
                                <div class="inline-flex items-center bg-paper rounded-full p-0.5">
                                    <button onclick="window.cartAjax('set', '${it.cart_key}', ${it.qty - 1})" class="w-7 h-7 flex items-center justify-center hover:bg-white rounded-full transition"><i data-lucide="minus" class="w-3 h-3"></i></button>
                                    <span class="w-7 text-center text-sm font-bold tnum">${it.qty}</span>
                                    <button onclick="window.cartAjax('set', '${it.cart_key}', ${it.qty + 1})" class="w-7 h-7 flex items-center justify-center hover:bg-white rounded-full transition"><i data-lucide="plus" class="w-3 h-3"></i></button>
                                </div>
                                <p class="font-display font-bold tnum">৳${Number(it.price).toLocaleString('en-US')}</p>
                            </div>
                        </div>
                    </div>`).join('');
            }
            if (window.lucide) lucide.createIcons();
        }

        window.openCart = function () {
            document.getElementById('cartDrawer').classList.remove('translate-x-full');
            document.getElementById('overlay').classList.remove('opacity-0', 'pointer-events-none');
            document.body.style.overflow = 'hidden';
            updateCartUI();
        };
        window.closeCart = function () {
            document.getElementById('cartDrawer').classList.add('translate-x-full');
            document.getElementById('overlay').classList.add('opacity-0', 'pointer-events-none');
            document.body.style.overflow = '';
        };

        document.getElementById('closeCart')?.addEventListener('click', window.closeCart);
        document.getElementById('keepShopping')?.addEventListener('click', window.closeCart);
        document.getElementById('overlay')?.addEventListener('click', window.closeCart);
        document.getElementById('cartBtn')?.addEventListener('click', function (e) { e.preventDefault(); window.openCart(); });
        document.getElementById('mCart')?.addEventListener('click', function (e) { e.preventDefault(); window.openCart(); });

        document.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-add]');
            if (!btn) return;
            e.preventDefault();

            const id = btn.dataset.add;
            if (id) {
                window.cartAjax('add', id, 1).then(() => {
                    window.openCart();
                });
            }
        });

        updateCartUI();
        if (window.lucide) lucide.createIcons();
    });
</script>

<script src="<?= $base_url ?>/assets/js/cat-notification.js"></script>
</body>

</html>
