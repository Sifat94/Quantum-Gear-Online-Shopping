<?php
require_once __DIR__ . '/admin_panel/db.php';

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
   PAGE VARIABLES
   ============================================================ */
$page_title = 'Warranty Policy — Quantum Gadget';
$page_desc = 'Quantum Gadget warranty policy — official manufacturer warranty, claim process, coverage details and easy replacement.';
$current_page = 'policy';

include __DIR__ . '/uheader.php';
?>

<style>
    .hero-grid {
        background-image:
            linear-gradient(to right, rgba(13, 15, 18, .06) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(13, 15, 18, .06) 1px, transparent 1px);
        background-size: 56px 56px;
    }

    @keyframes fadeUp {
        from {
            opacity: 0;
            transform: translateY(24px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .fade-up {
        animation: fadeUp .7s cubic-bezier(.2, .8, .2, 1) both;
    }

    .fade-up-1 {
        animation-delay: .05s;
    }

    .fade-up-2 {
        animation-delay: .15s;
    }

    .fade-up-3 {
        animation-delay: .25s;
    }

    .fade-up-4 {
        animation-delay: .35s;
    }

    @keyframes blob {

        0%,
        100% {
            transform: translate(0, 0) scale(1);
        }

        50% {
            transform: translate(30px, -30px) scale(1.15);
        }
    }

    .animate-blob {
        animation: blob 14s ease-in-out infinite;
    }

    @keyframes float {

        0%,
        100% {
            transform: translateY(0);
        }

        50% {
            transform: translateY(-10px);
        }
    }

    .animate-float {
        animation: float 5s ease-in-out infinite;
    }

    .timeline-line::before {
        content: '';
        position: absolute;
        left: 27px;
        top: 60px;
        bottom: 20px;
        width: 2px;
        background: linear-gradient(to bottom, #FF4D1A, transparent);
    }

    .side-link.is-active {
        color: #0D0F12;
        font-weight: 700;
    }

    .side-link.is-active::before {
        transform: translateY(-50%) scaleY(1);
    }

    .side-link::before {
        content: '';
        position: absolute;
        left: -16px;
        top: 50%;
        transform: translateY(-50%) scaleY(0);
        width: 3px;
        height: 20px;
        background: #FF4D1A;
        border-radius: 2px;
        transition: transform .3s;
    }

    .acc-body {
        display: grid;
        grid-template-rows: 0fr;
        transition: grid-template-rows .4s cubic-bezier(.2, .8, .2, 1);
    }

    .acc-open .acc-body {
        grid-template-rows: 1fr;
    }

    .acc-body>div {
        overflow: hidden;
    }

    .acc-open .acc-icon {
        transform: rotate(45deg);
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

    <!-- HERO -->
    <section class="relative overflow-hidden bg-ink text-white border-b border-white/10">
        <div class="absolute inset-0 opacity-[0.06] pointer-events-none"
            style="background-image: linear-gradient(rgba(255,255,255,.5) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.5) 1px, transparent 1px); background-size: 64px 64px;">
        </div>
        <div
            class="absolute -top-40 -left-40 w-[600px] h-[600px] bg-signal/30 rounded-full blur-[140px] pointer-events-none animate-blob">
        </div>
        <div class="absolute -bottom-40 -right-40 w-[600px] h-[600px] bg-volt/20 rounded-full blur-[140px] pointer-events-none animate-blob"
            style="animation-delay: -7s;"></div>

        <div class="relative max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24">
            <nav aria-label="Breadcrumb" class="mb-8 fade-up">
                <ol
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/5 backdrop-blur-md border border-white/10 text-sm">
                    <li><a href="index.php" class="text-white/60 hover:text-white transition font-medium">Home</a></li>
                    <li><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-white/40"></i></li>
                    <li class="text-white font-medium" aria-current="page">Warranty Policy</li>
                </ol>
            </nav>

            <div class="grid lg:grid-cols-12 gap-12 lg:gap-16 items-center">
                <div class="lg:col-span-7">
                    <span
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-signal text-ink text-xs font-bold tracking-widest uppercase mb-6 fade-up fade-up-1 shadow-glow">
                        <i data-lucide="shield-check" class="w-3.5 h-3.5"></i> Warranty Policy
                    </span>

                    <h1
                        class="font-display text-5xl sm:text-6xl lg:text-7xl xl:text-8xl font-bold tracking-tighter leading-[.88] mb-6 fade-up fade-up-2">
                        Protected.<br>
                        <span class="text-signal italic">Every</span> Purchase.
                    </h1>

                    <p class="text-white/60 text-lg lg:text-xl max-w-2xl leading-relaxed fade-up fade-up-3">
                        Every gadget from Quantum Gadget comes with an <span class="text-white font-semibold">official
                            manufacturer warranty</span>.
                        Real protection. Real support. No fine print surprises.
                    </p>

                    <div class="flex flex-wrap items-center gap-x-6 gap-y-3 mt-8 fade-up fade-up-3">
                        <span class="flex items-center gap-2 text-sm text-white/80 font-medium"><i
                                data-lucide="check-circle-2" class="w-4 h-4 text-signal"></i>100% Genuine</span>
                        <span class="flex items-center gap-2 text-sm text-white/80 font-medium"><i
                                data-lucide="check-circle-2" class="w-4 h-4 text-signal"></i>48h Response</span>
                        <span class="flex items-center gap-2 text-sm text-white/80 font-medium"><i
                                data-lucide="check-circle-2" class="w-4 h-4 text-signal"></i>Free Replacement</span>
                    </div>

                    <div class="mt-10 flex flex-wrap gap-3 fade-up fade-up-4">
                        <a href="#claim"
                            class="group inline-flex items-center gap-2 px-7 py-4 rounded-full bg-signal text-ink font-bold hover:bg-white transition-all duration-300 hover:shadow-glow">
                            <i data-lucide="clipboard-check" class="w-4 h-4"></i> How to Claim
                            <i data-lucide="arrow-down" class="w-4 h-4 group-hover:translate-y-1 transition"></i>
                        </a>
                        <a href="contact.php"
                            class="inline-flex items-center gap-2 px-7 py-4 rounded-full border-2 border-white/20 text-white font-semibold hover:bg-white/10 hover:border-white/40 transition">
                            <i data-lucide="message-circle" class="w-4 h-4"></i> Contact Support
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-5 relative hidden lg:block fade-up fade-up-4">
                    <div class="relative w-full aspect-square max-w-md mx-auto">
                        <svg viewBox="0 0 200 200" class="spin absolute inset-0 w-full h-full" aria-hidden="true">
                            <defs>
                                <path id="warrantyRing" d="M100,100 m-84,0 a84,84 0 1,1 168,0 a84,84 0 1,1 -168,0" />
                            </defs>
                            <text font-size="11" font-weight="800" fill="#ffffff" letter-spacing="2.5" textLength="525"
                                lengthAdjust="spacing" style="font-family:'Instrument Sans',sans-serif">
                                <textPath href="#warrantyRing">WARRANTY · PROTECTED · 100% GENUINE · TRUSTED ·
                                </textPath>
                            </text>
                        </svg>

                        <div
                            class="absolute inset-[16%] rounded-full bg-gradient-to-br from-signal to-orange-500 flex items-center justify-center shadow-[0_30px_80px_-20px_rgba(255,77,26,.6)]">
                            <div class="absolute inset-3 rounded-full border-2 border-dashed border-white/30"></div>
                            <div class="text-center text-ink">
                                <i data-lucide="shield-check" class="w-16 h-16 mx-auto mb-2"></i>
                                <p class="font-display text-3xl font-extrabold leading-none tnum">12<span
                                        class="text-xl">mo</span></p>
                                <p class="text-[10px] font-bold uppercase tracking-widest opacity-70 mt-1">Max Warranty
                                </p>
                            </div>
                        </div>

                        <div
                            class="absolute top-0 -left-4 flex items-center gap-2.5 px-4 py-3 rounded-2xl bg-white text-ink shadow-elevated animate-float">
                            <div class="w-9 h-9 rounded-xl bg-signal/10 text-signal flex items-center justify-center">
                                <i data-lucide="package-check" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <p class="text-[10px] text-muted font-bold tracking-wider uppercase">Replacement</p>
                                <p class="text-xs font-bold leading-tight">In 7 days</p>
                            </div>
                        </div>

                        <div class="absolute bottom-0 -right-4 flex items-center gap-2.5 px-4 py-3 rounded-2xl bg-white text-ink shadow-elevated animate-float"
                            style="animation-delay: -2s;">
                            <div class="w-9 h-9 rounded-xl bg-signal/10 text-signal flex items-center justify-center">
                                <i data-lucide="zap" class="w-4 h-4"></i>
                            </div>
                            <div>
                                <p class="text-[10px] text-muted font-bold tracking-wider uppercase">Claim Response</p>
                                <p class="text-xs font-bold leading-tight">Within 48h</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div
                class="mt-16 grid grid-cols-2 lg:grid-cols-4 gap-px bg-white/10 border border-white/10 rounded-2xl overflow-hidden fade-up fade-up-4">
                <?php
                $stats = [
                    ['num' => '12', 'suffix' => 'mo', 'label' => 'Max Warranty'],
                    ['num' => '100', 'suffix' => '%', 'label' => 'Original Products'],
                    ['num' => '48', 'suffix' => 'h', 'label' => 'Claim Response'],
                    ['num' => '7', 'suffix' => 'day', 'label' => 'Replacement'],
                ];
                foreach ($stats as $s): ?>
                    <div class="bg-ink p-6 lg:p-8 hover:bg-white/5 transition">
                        <p class="font-display text-4xl lg:text-5xl font-bold tnum leading-none mb-2 text-white">
                            <?= $s['num'] ?><span class="text-signal text-2xl lg:text-3xl"><?= $s['suffix'] ?></span>
                        </p>
                        <p class="text-xs lg:text-sm text-white/50 font-semibold uppercase tracking-wider">
                            <?= $s['label'] ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- MAIN CONTENT -->
    <section class="py-16 lg:py-24">
        <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-12 gap-12 lg:gap-16">

                <aside class="lg:col-span-3 lg:sticky lg:top-32 lg:self-start">
                    <p class="text-xs font-bold tracking-widest uppercase text-muted mb-6">On this page</p>
                    <nav class="space-y-4 text-sm">
                        <a href="#coverage"
                            class="side-link relative block text-muted hover:text-ink transition is-active">Warranty
                            Coverage</a>
                        <a href="#duration"
                            class="side-link relative block text-muted hover:text-ink transition">Duration by
                            Category</a>
                        <a href="#claim" class="side-link relative block text-muted hover:text-ink transition">How to
                            Claim</a>
                        <a href="#not-covered"
                            class="side-link relative block text-muted hover:text-ink transition">What's Not Covered</a>
                        <a href="#faq" class="side-link relative block text-muted hover:text-ink transition">FAQ</a>
                    </nav>

                    <div class="mt-10 p-6 rounded-2xl bg-ink text-white">
                        <div class="w-11 h-11 rounded-full bg-signal flex items-center justify-center mb-4">
                            <i data-lucide="headphones" class="w-5 h-5 text-ink"></i>
                        </div>
                        <p class="font-display font-bold text-lg mb-2">Need help?</p>
                        <p class="text-sm text-white/60 mb-4 leading-relaxed">Our support team is available 24/7 for
                            warranty related queries.</p>
                        <a href="contact.php"
                            class="inline-flex items-center gap-2 text-sm font-bold text-signal hover:gap-3 transition-all">
                            Contact Us <i data-lucide="arrow-right" class="w-4 h-4"></i>
                        </a>
                    </div>
                </aside>

                <div class="lg:col-span-9 space-y-16">

                    <section id="coverage" class="scroll-mt-32">
                        <span
                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-signal text-ink text-xs font-bold mb-4">
                            <i data-lucide="shield" class="w-3.5 h-3.5"></i> Section 01
                        </span>
                        <h2 class="font-display text-3xl lg:text-5xl font-bold tracking-tight mb-6">Warranty Coverage
                        </h2>
                        <p class="text-muted text-lg leading-relaxed mb-8 max-w-3xl">
                            All products sold by Quantum Gadget are covered under official manufacturer warranty.
                            Our warranty covers genuine manufacturing defects and hardware failures under normal usage.
                        </p>

                        <div class="grid sm:grid-cols-2 gap-4">
                            <?php
                            $covered = [
                                ['icon' => 'cpu', 'title' => 'Hardware Defects', 'desc' => 'Faulty chips, boards, or components'],
                                ['icon' => 'battery-charging', 'title' => 'Battery Failure', 'desc' => 'Dead or swollen batteries within period'],
                                ['icon' => 'plug-zap', 'title' => 'Charging Issues', 'desc' => 'Port or charging malfunction'],
                                ['icon' => 'monitor', 'title' => 'Display Problems', 'desc' => 'Dead pixels or screen defects'],
                                ['icon' => 'speaker', 'title' => 'Audio Faults', 'desc' => 'Speaker or mic not working'],
                                ['icon' => 'wifi', 'title' => 'Connectivity', 'desc' => 'Bluetooth or Wi-Fi hardware issues'],
                            ];
                            foreach ($covered as $c): ?>
                                <div
                                    class="group flex items-start gap-4 p-6 rounded-2xl bg-card border border-line hover:border-ink transition">
                                    <div
                                        class="w-12 h-12 rounded-xl bg-ink text-signal flex items-center justify-center shrink-0 group-hover:bg-signal group-hover:text-ink transition">
                                        <i data-lucide="<?= $c['icon'] ?>" class="w-5 h-5"></i>
                                    </div>
                                    <div>
                                        <h3 class="font-display font-bold text-lg mb-1"><?= $c['title'] ?></h3>
                                        <p class="text-sm text-muted leading-relaxed"><?= $c['desc'] ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    

                    <section id="claim" class="scroll-mt-32">
                        <span
                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-signal text-ink text-xs font-bold mb-4">
                            <i data-lucide="clipboard-check" class="w-3.5 h-3.5"></i> Section 02
                        </span>
                        <h2 class="font-display text-3xl lg:text-5xl font-bold tracking-tight mb-6">How to Claim</h2>
                        <p class="text-muted text-lg leading-relaxed mb-10 max-w-3xl">Our claim process is simple, fast,
                            and hassle-free. Follow these 4 steps.</p>

                        <div class="relative timeline-line space-y-8 pl-0">
                            <?php
                            $steps = [
                                ['num' => '01', 'title' => 'Contact Our Support', 'desc' => 'Reach out via support@quantumgadget.com or call our helpline. Share your order ID and describe the issue.', 'icon' => 'message-square'],
                                ['num' => '02', 'title' => 'Submit Proof of Purchase', 'desc' => 'Provide your order confirmation email, invoice, or receipt. Warranty without proof cannot be processed.', 'icon' => 'file-text'],
                                ['num' => '03', 'title' => 'Product Inspection', 'desc' => 'Ship or drop off the product at our service center. Our team inspects within 48 hours of receiving.', 'icon' => 'search-check'],
                                ['num' => '04', 'title' => 'Repair or Replace', 'desc' => 'If the issue is covered, we either repair or issue a replacement within 7 working days — free of cost.', 'icon' => 'package-check'],
                            ];
                            foreach ($steps as $i => $s): ?>
                                <div class="relative flex gap-6 group">
                                    <div
                                        class="w-14 h-14 rounded-2xl bg-ink text-white flex items-center justify-center shrink-0 font-display font-bold text-lg group-hover:bg-signal group-hover:text-ink transition">
                                        <?= $s['num'] ?>
                                    </div>
                                    <div class="flex-1 pt-1">
                                        <div class="flex items-center gap-3 mb-2">
                                            <i data-lucide="<?= $s['icon'] ?>" class="w-5 h-5 text-signal"></i>
                                            <h3 class="font-display font-bold text-xl lg:text-2xl"><?= $s['title'] ?></h3>
                                        </div>
                                        <p class="text-muted leading-relaxed max-w-2xl"><?= $s['desc'] ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <section id="not-covered" class="scroll-mt-32">
                        <span
                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-ink text-white text-xs font-bold mb-4">
                            <i data-lucide="alert-triangle" class="w-3.5 h-3.5 text-signal"></i> Section 03
                        </span>
                        <h2 class="font-display text-3xl lg:text-5xl font-bold tracking-tight mb-6">What's Not Covered
                        </h2>
                        <p class="text-muted text-lg leading-relaxed mb-8 max-w-3xl">Warranty does not apply in the
                            following cases. Please read carefully to avoid claim rejection.</p>

                        <div class="p-8 rounded-2xl bg-card border-l-4 border-signal">
                            <ul class="space-y-4">
                                <?php
                                $notCovered = [
                                    'Physical damage (drops, cracks, dents) caused by the user',
                                    'Water or liquid damage (unless IP-rated and used correctly)',
                                    'Damage caused by unauthorized repair or modification',
                                    'Normal wear and tear (scratches, fading, worn-out cables)',
                                    'Products without valid proof of purchase',
                                    'Damage from voltage fluctuations or improper charging',
                                    'Battery degradation after normal usage cycles',
                                ];
                                foreach ($notCovered as $item): ?>
                                    <li class="flex items-start gap-3">
                                        <i data-lucide="x-circle" class="w-5 h-5 text-signal shrink-0 mt-0.5"></i>
                                        <span class="text-ink/85 leading-relaxed"><?= $item ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </section>

                    <section id="faq" class="scroll-mt-32">
                        <span
                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-signal text-ink text-xs font-bold mb-4">
                            <i data-lucide="help-circle" class="w-3.5 h-3.5"></i> Section 04
                        </span>
                        <h2 class="font-display text-3xl lg:text-5xl font-bold tracking-tight mb-8">Frequently Asked
                        </h2>

                        <div class="space-y-3">
                            <?php
                            $faqs = [
                                ['q' => 'Is the warranty free or paid?', 'a' => 'Warranty is completely free for all covered defects. You only need to provide proof of purchase. Shipping to our service center may be paid by you, but return shipping is on us.'],
                                ['q' => 'Can I claim warranty without the original box?', 'a' => 'Yes. The original box is not required, but you must provide the order ID, invoice, or receipt that proves you purchased the product from Quantum Gadget.'],
                                ['q' => 'How long does a warranty claim take?', 'a' => 'Inspection takes up to 48 hours after we receive your product. Repair or replacement is usually completed within 7 working days from approval.'],
                                ['q' => 'What if my product is out of stock for replacement?', 'a' => 'If the exact model is unavailable, we offer either a full refund or an equivalent product of the same value — your choice.'],
                                ['q' => 'Does warranty transfer if I sell the product?', 'a' => 'No. Warranty is non-transferable and applies only to the original purchaser mentioned on the invoice.'],
                                ['q' => 'Can I claim warranty for a gift purchase?', 'a' => 'Yes, as long as you have the order ID or invoice from the original purchase. The claim will be processed under the original buyer\'s details.'],
                            ];
                            foreach ($faqs as $i => $f): ?>
                                <div class="faq-item rounded-2xl bg-card border border-line overflow-hidden transition-colors hover:border-ink"
                                    data-faq>
                                    <button class="faq-trigger w-full flex items-center justify-between gap-4 p-6 text-left"
                                        aria-expanded="false">
                                        <span
                                            class="font-display font-semibold text-base lg:text-lg pr-4"><?= $f['q'] ?></span>
                                        <span
                                            class="acc-icon w-9 h-9 rounded-full bg-ink text-white flex items-center justify-center shrink-0 transition-transform duration-300">
                                            <i data-lucide="plus" class="w-4 h-4"></i>
                                        </span>
                                    </button>
                                    <div class="acc-body">
                                        <div>
                                            <p class="px-6 pb-6 text-muted leading-relaxed"><?= $f['a'] ?></p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <section class="relative overflow-hidden rounded-[28px] bg-ink text-white p-10 lg:p-14">
                        <div class="absolute inset-0 opacity-[0.08] pointer-events-none"
                            style="background-image: radial-gradient(circle, white 1.5px, transparent 1.5px); background-size: 32px 32px;">
                        </div>
                        <div
                            class="absolute -top-32 -right-32 w-[400px] h-[400px] bg-signal/25 rounded-full blur-[120px] pointer-events-none">
                        </div>

                        <div class="relative grid lg:grid-cols-2 gap-8 items-center">
                            <div>
                                <span
                                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 border border-white/20 text-xs font-bold tracking-wider uppercase mb-5">
                                    <span class="w-2 h-2 rounded-full bg-signal animate-pulse"></span>
                                    Still have questions?
                                </span>
                                <h2
                                    class="font-display text-4xl lg:text-5xl font-bold tracking-tight leading-[.95] mb-4">
                                    We're here to help.</h2>
                                <p class="text-white/70 text-lg max-w-md leading-relaxed">Can't find the answer you're
                                    looking for? Our support team responds within 24 hours.</p>
                            </div>

                            <div class="flex flex-col sm:flex-row lg:justify-end gap-3">
                                <a href="contact.php"
                                    class="inline-flex items-center justify-center gap-2 px-7 py-4 rounded-full bg-signal text-ink font-bold hover:bg-white transition">
                                    <i data-lucide="mail" class="w-4 h-4"></i> Email Support
                                </a>
                                <a href="support.php"
                                    class="inline-flex items-center justify-center gap-2 px-7 py-4 rounded-full border border-white/30 font-semibold hover:bg-white/10 transition">
                                    <i data-lucide="headphones" class="w-4 h-4"></i> Help Center
                                </a>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </section>
</main>

<script>
    /* ✅ FIX: Define $$ helper (jQuery-style) before use */
    const $$ = (sel, ctx = document) => ctx.querySelectorAll(sel);
    const $ = (sel, ctx = document) => ctx.querySelector(sel);

    window.CART_ENDPOINT = 'policy.php';

    $$('[data-faq]').forEach(item => {
        const trigger = item.querySelector('.faq-trigger');
        trigger.addEventListener('click', () => {
            const isOpen = item.classList.contains('acc-open');
            $$('[data-faq]').forEach(other => {
                other.classList.remove('acc-open');
                other.querySelector('.faq-trigger').setAttribute('aria-expanded', 'false');
            });
            if (!isOpen) {
                item.classList.add('acc-open');
                trigger.setAttribute('aria-expanded', 'true');
            }
        });
    });

    const sections = document.querySelectorAll('section[id]');
    const sideLinks = document.querySelectorAll('.side-link');
    const observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                const id = entry.target.id;
                sideLinks.forEach(link => {
                    const isActive = link.getAttribute('href') === '#' + id;
                    link.classList.toggle('is-active', isActive);
                });
            }
        });
    }, { rootMargin: '-30% 0px -60% 0px' });
    sections.forEach(s => observer.observe(s));
</script>

<?php include __DIR__ . '/ufooter.php'; ?>