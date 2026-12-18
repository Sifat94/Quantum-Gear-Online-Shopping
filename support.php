<?php
/* ============================================================
   support.php — Support & AI Chat (SECURE + THEME PRESERVED)
   ============================================================ */

require_once __DIR__ . '/admin_panel/db.php';
require_once __DIR__ . '/admin_panel/csrf.php';

/* ============================================================
   GROQ AI CONFIG
   ============================================================ */
define('GROQ_MODELS', [
    'llama-3.3-70b-versatile',
    'openai/gpt-oss-120b',
    'mixtral-8x7b-32768',
    'gemma2-9b-it',
]);

/* ============================================================
   HELPERS
   ============================================================ */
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
$products = $dbProducts;

$byId = [];
foreach ($dbProducts as $p) {
    $byId[(int) $p['id']] = $p;
}

/* ============================================================
   CART SESSION
   ============================================================ */
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

/* ============================================================
   LOCAL AI FALLBACK (global scope)
   ============================================================ */
if (!function_exists('local_ai_fallback')) {
    function local_ai_fallback($message, $products)
    {
        $msg = mb_strtolower(trim($message), 'UTF-8');

        if (preg_match('/^(hi|hello|hey|assalam|salam|hlw|hlo|suno|vai|ভাই|হাই|হ্যালো|সালাম|আসসালামু|kmn acho|kemon acho)/iu', $msg)) {
            return "আসসালামু আলাইকুম! 👋 আমি Quantum Assistant।\n\nআমি আপনাকে সাহায্য করতে পারি:\n• 🎁 গিফট সাজেশন\n• 💰 দাম ও পণ্য\n• 🚚 ডেলিভারি\n• 💳 পেমেন্ট\n• 🔧 ওয়ারেন্টি\n\nকী জানতে চান?";
        }

        if (preg_match('/(gift|গিফট|উপহার|boyfriend|girlfriend|বয়ফ্রেন্ড|গার্লফ্রেন্ড|bf|gf|husband|wife)/iu', $msg)) {
            return "🎁 গিফট কিনতে চান? দুর্দান্ত!\n\nকার জন্য কিনবেন আর বাজেট কত — এই দুটো জানালে আমি সেরা অপশন সাজেস্ট করব।\n\n(যেমন: 'বয়ফ্রেন্ডের জন্য ৩০০০ টাকার মধ্যে')";
        }

        if (preg_match('/(delivery|ডেলিভারি|কতদিন|কত দিন|shipping|শিপিং|কবে পাব)/iu', $msg)) {
            return "🚚 ডেলিভারি তথ্য:\n\n• ঢাকার ভিতরে: ২৪–৪৮ ঘণ্টা\n• ঢাকার বাইরে: ৪৮–৭২ ঘণ্টা\n• ৳5,000+ অর্ডারে ফ্রি ডেলিভারি ✨";
        }

        if (preg_match('/(payment|পেমেন্ট|bkash|বিকাশ|nagad|নগদ|cod|ক্যাশ)/iu', $msg)) {
            return "💳 পেমেন্ট অপশন:\n\nআমরা বর্তমানে শুধুমাত্র **Cash on Delivery (COD)** সাপোর্ট করি। পণ্য হাতে পেয়ে টাকা পরিশোধ করবেন।";
        }

        if (preg_match('/(warranty|ওয়ারেন্টি|গ্যারান্টি|guarantee|repair)/iu', $msg)) {
            return "🔧 ওয়ারেন্টি পলিসি:\n\n• ৬ মাস – ১ বছর অফিসিয়াল ওয়ারেন্টি\n• ম্যানুফ্যাকচারিং ডিফেক্ট কভার করে\n• ক্লেইম: Order ID + ছবি/ভিডিও\n\nবিস্তারিত: /policy.php";
        }

        return "🤖 আমি ঠিক বুঝতে পারিনি।\n\nআপনি জিজ্ঞেস করতে পারেন:\n• 🎁 'বয়ফ্রেন্ডকে কী গিফট দিব?'\n• 💰 '৩০০০ টাকার মধ্যে কী পাব?'\n• 🚚 'Delivery কত দিন লাগে?'\n• 💳 'Payment পদ্ধতি কী?'\n• 🔧 'Warranty কত দিন?'\n\nঅথবা কল করুন: +880 1887-836268";
    }
}

/* ============================================================
   AI CHAT AJAX (SECURE)
   ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ai_chat') {
    header('Content-Type: application/json; charset=utf-8');

    $userMsg = trim($_POST['message'] ?? '');
    if ($userMsg === '') {
        echo json_encode(['ok' => false, 'error' => 'Empty message']);
        exit;
    }

    /* Rate limiting — max 20 messages per minute per session */
    if (!isset($_SESSION['ai_chat_ts']))
        $_SESSION['ai_chat_ts'] = [];
    $_SESSION['ai_chat_ts'] = array_values(array_filter($_SESSION['ai_chat_ts'], fn($t) => $t > time() - 60));
    if (count($_SESSION['ai_chat_ts']) >= 20) {
        echo json_encode(['ok' => false, 'reply' => 'অনুগ্রহ করে একটু অপেক্ষা করুন। আপনি অনেক দ্রুত মেসেজ পাঠাচ্ছেন।']);
        exit;
    }
    $_SESSION['ai_chat_ts'][] = time();

    $catalogLines = [];
    foreach (array_slice($dbProducts, 0, 40) as $p) {
        $price = number_format((float) $p['price']);
        $cat = $p['category_name'] ?? '';
        $brand = !empty($p['brand']) ? $p['brand'] : '';
        $catalogLines[] = "- {$p['product_name']} | {$cat}" . ($brand ? " | {$brand}" : "") . " | ৳{$price}";
    }
    $catalogText = implode("\n", $catalogLines);

    $systemPrompt = "You are 'Quantum Assistant', an extremely smart, friendly, and conversational AI for Quantum Gadget (Bangladesh).\n"
        . "Your goal is to help customers find products, answer queries, and act like a human sales assistant.\n\n"
        . "PERSONALITY:\n"
        . "- Warm, conversational, like a helpful friend\n"
        . "- Use emojis sparingly (1-2 per message)\n"
        . "- Be concise (max 100 words). Do not write long paragraphs.\n"
        . "- ALWAYS answer in SAME language as user (Bangla / English / Banglish). If user writes Banglish, reply in Bangla.\n\n"
        . "STORE FACTS (STRICT):\n"
        . "• Delivery: Inside Dhaka 24-48h, outside 48-72h\n"
        . "• FREE delivery ৳5,000+\n"
        . "• Payment: Cash on Delivery (COD) ONLY. We DO NOT accept bKash or Nagad right now. Do not offer them.\n"
        . "• Warranty: 6 months to 1 year\n"
        . "• Return: 7-day (unused, original packaging)\n"
        . "• Contact: +880 1887836268\n\n"
        . "CATALOG:\n" . $catalogText . "\n\n"
        . "EXAMPLES:\n"
        . "User: suno vai\n"
        . "Bot: জি ভাই, বলেন! কীভাবে সাহায্য করতে পারি? 😊\n"
        . "User: bhai dam koto?\n"
        . "Bot: ভাই, কোন প্রোডাক্টটার দাম জানতে চাইছেন? স্মার্টওয়াচ নাকি ইয়ারবাডস?\n"
        . "User: payment ki ki ase?\n"
        . "Bot: ভাই, আমরা শুধুমাত্র ক্যাশ অন ডেলিভারি (COD) সাপোর্ট করি। পণ্য হাতে পেয়ে টাকা দিবেন। 😊\n"
        . "User: 3000 takar moddhe gift ki hobe?\n"
        . "Bot: ৩০০০ টাকার মধ্যে দারুণ অপশন আছে! আপনি কি গেমিং গিয়ার পছন্দ করেন নাকি স্মার্টওয়াচ? একটু বললে সাজেস্ট করি। 🎁\n"
        . "User: how long for delivery?\n"
        . "Bot: It takes 24-48 hours inside Dhaka and 48-72 hours outside Dhaka. 🚚";

    $models = GROQ_MODELS;
    $aiText = null;
    $lastErr = '';

    /* If cURL not available or key empty → local fallback */
    if (!function_exists('curl_init') || empty(GROQ_API_KEY)) {
        $aiText = local_ai_fallback($userMsg, $dbProducts);
        echo json_encode(['ok' => true, 'reply' => $aiText]);
        exit;
    }

    foreach ($models as $model) {
        $body = [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userMsg],
            ],
            'temperature' => 0.7,
            'max_tokens' => 250,
        ];

        $ch = curl_init('https://api.groq.com/openai/v1/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . GROQ_API_KEY,
            ],
            CURLOPT_POSTFIELDS => json_encode($body),
            CURLOPT_TIMEOUT => 20,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr) {
            $lastErr = 'Curl: ' . $curlErr;
            error_log('[GROQ CURL] ' . $lastErr);
            continue;
        }

        $data = json_decode($response, true);

        if ($httpCode === 200 && !empty($data['choices'][0]['message']['content'])) {
            $aiText = trim($data['choices'][0]['message']['content']);
            break;
        }

        $lastErr = $data['error']['message'] ?? ('HTTP ' . $httpCode);
        error_log('[GROQ ' . $model . '] ' . $lastErr);
    }

    if ($aiText === null || $aiText === '') {
        $aiText = local_ai_fallback($userMsg, $dbProducts);
    }

    echo json_encode(['ok' => true, 'reply' => $aiText]);
    exit;
}

/* ============================================================
   CART AJAX (centralized)
   ============================================================ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] !== 'ai_chat') {
    if (handle_cart_ajax())
        exit;
}

$cart_count = cart_payload()['count'];

/* ============================================================
   HAPPY CUSTOMERS COUNT
   ============================================================ */
$totalReviewsCount = 0;
$totalOrderCustomers = 0;

try {
    $totalReviewsCount = (int) $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
} catch (Exception $e) {
}
try {
    $totalOrderCustomers = (int) $pdo->query("SELECT COUNT(DISTINCT customer_phone) FROM orders WHERE status IN ('delivered','shipped','confirmed')")->fetchColumn();
} catch (Exception $e) {
}

$happyCustomers = $totalReviewsCount + $totalOrderCustomers;
if ($happyCustomers < 50)
    $happyCustomers += 50;

if ($happyCustomers >= 1000) {
    $happyCustomersDisplay = number_format(round($happyCustomers / 1000, 1), 1) . 'K';
} else {
    $happyCustomersDisplay = (string) $happyCustomers;
}

/* ============================================================
   FAQ DATA
   ============================================================ */
$faqs = [
    ['q' => 'How do I track my order?', 'a' => 'Once shipped, you will receive an SMS with a tracking link. You can also log in and check the "My Orders" page for live updates.', 'tags' => ['track', 'tracking', 'order']],
    ['q' => 'What payment methods do you accept?', 'a' => 'We currently accept Cash on Delivery (COD) only. You can pay in cash when your order arrives.', 'tags' => ['payment', 'cod', 'pay', 'bkash', 'nagad']],
    ['q' => 'How long does delivery take?', 'a' => 'Inside Dhaka: 24–48 hours. Outside Dhaka: 48–72 hours. Free delivery on orders above ৳5,000.', 'tags' => ['delivery', 'time', 'shipping', 'when']],
    ['q' => 'What is your warranty policy?', 'a' => 'Every product includes 6 months to 1 year official manufacturer warranty. Share your order ID + a photo of the issue to claim — we handle it end-to-end.', 'tags' => ['warranty', 'guarantee', 'repair', 'claim']],
    ['q' => 'Can I return a product?', 'a' => 'Yes, you can return or exchange within 7 days of delivery if the product is unused and in original packaging.', 'tags' => ['return', 'refund', 'exchange', 'money back']],
];

/* ============================================================
   CONTACT CHANNELS
   ============================================================ */
$whatsappText = "আসসালামু আলাইকুম। Quantum Gadget এর ওয়েবসাইট থেকে যোগাযোগ করছি। আমি জানতে চাই — ";
$gmailSubject = "Inquiry from Quantum Gadget Website";

$channels = [
    [
        'icon' => 'phone',
        'title' => 'Call Us',
        'desc' => '9 AM – 11 PM, daily',
        'action' => '+880 1887-836268',
        'href' => 'tel:+8801887836268',
        'onclick' => 'handleCallClick(event, "+880 1887-836268")',
    ],
    [
        'icon' => 'mail',
        'title' => 'Email (Gmail)',
        'desc' => 'Response within 2h',
        'action' => 'abdullahallsifat94@gmail.com',
        'href' => 'https://mail.google.com/mail/?view=cm&fs=1&to=abdullahallsifat94@gmail.com&su=' . urlencode($gmailSubject),
        'onclick' => '',
    ],
    [
        'icon' => 'message-square',
        'title' => 'WhatsApp',
        'desc' => 'Chat with us 24/7',
        'action' => '+880 1887-836268',
        'href' => 'https://wa.me/8801887836268?text=' . urlencode($whatsappText),
        'onclick' => '',
    ],
];

/* ============================================================
   PAGE VARIABLES
   ============================================================ */
$page_title = 'Support — Quantum Gadget';
$page_desc = 'Get help with orders, warranty, payments & more.';
$current_page = 'support';

include __DIR__ . '/uheader.php';
?>

<style>
    .page-grid {
        background-image:
            linear-gradient(to right, rgba(13, 15, 18, .06) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(13, 15, 18, .06) 1px, transparent 1px);
        background-size: 56px 56px;
    }

    .sup-card {
        transition: transform .35s cubic-bezier(.2, .8, .2, 1), box-shadow .35s, border-color .3s;
    }

    .sup-card:hover {
        transform: translateY(-6px);
        box-shadow: 0 24px 50px -24px rgba(13, 15, 18, .35);
        border-color: #0D0F12;
    }

    .faq-item {
        transition: box-shadow .4s cubic-bezier(.2, .8, .2, 1), border-color .3s;
    }

    .faq-item:hover {
        border-color: #0D0F12;
    }

    .faq-item.open {
        box-shadow: 0 20px 50px -30px rgba(13, 15, 18, .35);
        border-color: #0D0F12;
    }

    .faq-item.open .faq-accent {
        opacity: 1;
    }

    .faq-item.open .faq-num {
        color: #FF4D1A;
    }

    .faq-item.open .faq-q {
        color: #FF4D1A;
    }

    .faq-item.hidden-by-filter {
        display: none;
    }

    .faq-icon {
        transition: transform .45s cubic-bezier(.2, .8, .2, 1), background .25s, color .25s, border-color .25s;
    }

    .faq-item:hover .faq-icon {
        border-color: #0D0F12;
        background: #ECEEF1;
    }

    .faq-item.open .faq-icon {
        transform: rotate(135deg);
        background: #FF4D1A;
        color: #0D0F12;
        border-color: #FF4D1A;
    }

    .faq-a {
        display: grid;
        grid-template-rows: 0fr;
        transition: grid-template-rows .5s cubic-bezier(.2, .8, .2, 1);
    }

    .faq-item.open .faq-a {
        grid-template-rows: 1fr;
    }

    .faq-a>div {
        overflow: hidden;
        visibility: hidden;
        transition: visibility 0s .5s;
    }

    .faq-item.open .faq-a>div {
        visibility: visible;
        transition-delay: 0s;
    }

    @keyframes spin {
        to {
            transform: rotate(360deg);
        }
    }

    .spin {
        animation: spin 22s linear infinite;
    }

    .chat-panel {
        position: fixed;
        bottom: 100px;
        right: 24px;
        width: 380px;
        max-width: calc(100vw - 48px);
        height: 560px;
        max-height: calc(100vh - 140px);
        background: #fff;
        border: 1px solid #CED2D8;
        border-radius: 24px;
        box-shadow: 0 30px 80px -20px rgba(13, 15, 18, .4);
        z-index: 70;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        transform: translateY(20px) scale(.96);
        opacity: 0;
        pointer-events: none;
        transition: transform .3s cubic-bezier(.2, .8, .2, 1), opacity .3s;
    }

    .chat-panel.open {
        transform: translateY(0) scale(1);
        opacity: 1;
        pointer-events: auto;
    }

    @media (max-width: 640px) {
        .chat-panel {
            bottom: 0;
            right: 0;
            left: 0;
            width: 100%;
            height: 85vh;
            border-radius: 24px 24px 0 0;
        }
    }

    .chat-body {
        flex: 1;
        overflow-y: auto;
        padding: 16px;
        background: #F8F9FB;
        scroll-behavior: smooth;
    }

    .chat-body::-webkit-scrollbar {
        width: 6px;
    }

    .chat-body::-webkit-scrollbar-thumb {
        background: #CED2D8;
        border-radius: 4px;
    }

    .chat-msg {
        display: flex;
        gap: 8px;
        margin-bottom: 12px;
        animation: msgIn .3s ease both;
    }

    .chat-msg.user {
        justify-content: flex-end;
    }

    @keyframes msgIn {
        from {
            opacity: 0;
            transform: translateY(8px);
        }

        to {
            opacity: 1;
            transform: none;
        }
    }

    .chat-bubble {
        max-width: 82%;
        padding: 10px 14px;
        border-radius: 16px;
        font-size: 14px;
        line-height: 1.6;
        word-wrap: break-word;
        white-space: pre-wrap;
    }

    .chat-msg.bot .chat-bubble {
        background: #fff;
        border: 1px solid #CED2D8;
        border-top-left-radius: 4px;
        color: #0D0F12;
    }

    .chat-msg.user .chat-bubble {
        background: #FF4D1A;
        color: #0D0F12;
        border-top-right-radius: 4px;
        font-weight: 500;
    }

    .chat-avatar {
        width: 32px;
        height: 32px;
        border-radius: 50%;
        flex-shrink: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: bold;
    }

    .chat-msg.bot .chat-avatar {
        background: #0D0F12;
        color: #FF4D1A;
    }

    .chat-msg.user .chat-avatar {
        background: #FF4D1A;
        color: #0D0F12;
    }

    .typing-dot {
        display: inline-block;
        width: 6px;
        height: 6px;
        border-radius: 50%;
        background: #5B616B;
        margin: 0 1px;
        animation: typing 1.2s infinite;
    }

    .typing-dot:nth-child(2) {
        animation-delay: .15s;
    }

    .typing-dot:nth-child(3) {
        animation-delay: .3s;
    }

    @keyframes typing {

        0%,
        60%,
        100% {
            transform: translateY(0);
            opacity: .4;
        }

        30% {
            transform: translateY(-4px);
            opacity: 1;
        }
    }

    .quick-chip {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        background: #fff;
        border: 1px solid #CED2D8;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 600;
        color: #0D0F12;
        cursor: pointer;
        transition: all .2s;
        margin: 0 6px 6px 0;
    }

    .quick-chip:hover {
        border-color: #FF4D1A;
        color: #FF4D1A;
    }

    .chat-fab-btn {
        position: fixed;
        bottom: 24px;
        right: 24px;
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: linear-gradient(135deg, #FF4D1A, #FF7A4D);
        color: #0D0F12;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 15px 40px -10px rgba(255, 77, 26, .6);
        z-index: 71;
        cursor: pointer;
        border: none;
        transition: transform .3s, box-shadow .3s;
    }

    .chat-fab-btn:hover {
        transform: translateY(-3px) scale(1.05);
        box-shadow: 0 20px 50px -10px rgba(255, 77, 26, .8);
    }

    @media (max-width: 640px) {
        .chat-fab-btn {
            bottom: 80px;
            right: 16px;
        }
    }
</style>

<main id="main">

    <!-- PAGE HEADER -->
    <section class="relative overflow-hidden border-b border-line">
        <div class="absolute inset-0 page-grid opacity-60 pointer-events-none"></div>
        <div
            class="absolute -top-32 -left-32 w-[500px] h-[500px] bg-signal/10 rounded-full blur-[120px] pointer-events-none">
        </div>
        <div
            class="absolute -top-32 -right-32 w-[500px] h-[500px] bg-volt/10 rounded-full blur-[120px] pointer-events-none">
        </div>

        <div class="relative max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-14 lg:py-20">
            <nav aria-label="Breadcrumb" class="mb-8">
                <ol
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white border border-line shadow-sm text-sm">
                    <li><a href="index.php" class="text-muted hover:text-signal transition font-medium">Home</a></li>
                    <li><i data-lucide="chevron-right" class="w-3.5 h-3.5 text-muted"></i></li>
                    <li class="font-semibold text-ink" aria-current="page">Support</li>
                </ol>
            </nav>

            <div class="grid lg:grid-cols-12 gap-10 items-end">
                <div class="lg:col-span-8">
                    <span
                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-ink text-white text-xs font-bold tracking-widest uppercase mb-6">
                        <span class="w-1.5 h-1.5 rounded-full bg-signal animate-pulse"></span> Help Center
                    </span>

                    <h1 class="font-display text-5xl sm:text-6xl lg:text-8xl font-bold tracking-tighter leading-[.88]">
                        How can we<br>
                        help you <span class="relative inline-block">
                            today?
                            <span
                                class="absolute left-0 right-0 bottom-2 h-3 lg:h-5 bg-signal/25 -z-0 rounded-sm"></span>
                        </span>
                    </h1>

                    <p class="text-muted text-lg lg:text-xl mt-7 max-w-xl leading-relaxed">
                        Answers, guides, and smart AI support. Find exactly what you need in seconds.
                    </p>

                    <div class="mt-10 max-w-2xl relative">
                        <div class="relative group">
                            <div
                                class="absolute -inset-1 bg-gradient-to-r from-signal/20 via-volt/20 to-signal/20 rounded-full blur-md opacity-0 group-focus-within:opacity-100 transition-opacity duration-500 pointer-events-none">
                            </div>
                            <div
                                class="relative flex items-center gap-2 p-1.5 bg-white border-2 border-ink rounded-full shadow-[0_10px_40px_-15px_rgba(13,15,18,.3)]">
                                <div class="pl-5 pr-2 text-muted"><i data-lucide="search" class="w-5 h-5"></i></div>
                                <input id="faqSearchInput" type="text"
                                    placeholder="Search for answers (warranty, delivery, refund...)" autocomplete="off"
                                    class="flex-1 py-3.5 pr-2 bg-transparent border-0 text-sm sm:text-base placeholder-muted focus:outline-none">
                                <button type="button" id="faqSearchBtn"
                                    class="shrink-0 px-6 sm:px-8 py-3 rounded-full bg-ink text-white font-bold text-sm hover:bg-signal hover:text-ink transition-all duration-300 flex items-center gap-2">
                                    Search <i data-lucide="arrow-right" class="w-4 h-4 hidden sm:inline"></i>
                                </button>
                            </div>
                        </div>
                        <p id="faqSearchResult" class="hidden text-xs text-muted mt-2 px-3"></p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 mt-5">
                        <span class="text-xs text-muted font-semibold uppercase tracking-wider mr-1">Popular:</span>
                        <button type="button" data-faq-tag="delivery"
                            class="popular-tag text-xs px-3 py-1.5 rounded-full bg-white border border-line hover:border-signal hover:text-signal transition font-medium">Delivery
                            time</button>
                        <button type="button" data-faq-tag="payment"
                            class="popular-tag text-xs px-3 py-1.5 rounded-full bg-white border border-line hover:border-signal hover:text-signal transition font-medium">Payment</button>
                        <button type="button" data-faq-tag="warranty"
                            class="popular-tag text-xs px-3 py-1.5 rounded-full bg-white border border-line hover:border-signal hover:text-signal transition font-medium">Warranty</button>
                        <button type="button" data-faq-tag="track"
                            class="popular-tag text-xs px-3 py-1.5 rounded-full bg-white border border-line hover:border-signal hover:text-signal transition font-medium">Tracking</button>
                    </div>
                </div>

                <div class="lg:col-span-4">
                    <div class="grid grid-cols-2 gap-4">
                        <div
                            class="rounded-2xl bg-white border border-line p-5 hover:border-ink transition-all duration-300">
                            <div
                                class="w-10 h-10 rounded-xl bg-signal/10 text-signal flex items-center justify-center mb-4">
                                <i data-lucide="zap" class="w-5 h-5"></i>
                            </div>
                            <p class="font-display text-3xl font-bold tnum leading-none mb-1">Instant</p>
                            <p class="text-xs text-muted font-semibold tracking-widest uppercase">AI Reply</p>
                        </div>
                        <div
                            class="rounded-2xl bg-ink text-white p-5 hover:shadow-lg transition-all duration-300 relative overflow-hidden">
                            <div class="absolute -top-8 -right-8 w-24 h-24 bg-signal/40 rounded-full blur-2xl"></div>
                            <div class="relative">
                                <div
                                    class="w-10 h-10 rounded-xl bg-signal/20 text-signal flex items-center justify-center mb-4">
                                    <i data-lucide="clock" class="w-5 h-5"></i>
                                </div>
                                <p class="font-display text-3xl font-bold tnum leading-none mb-1">24/7</p>
                                <p class="text-xs text-white/50 font-semibold tracking-widest uppercase">Live Chat</p>
                            </div>
                        </div>
                        <div
                            class="col-span-2 rounded-2xl bg-white border border-line p-5 flex items-center gap-4 hover:border-ink transition-all duration-300">
                            <div class="flex -space-x-2">
                                <div
                                    class="w-9 h-9 rounded-full bg-signal text-ink flex items-center justify-center font-bold text-xs border-2 border-white">
                                    RA</div>
                                <div
                                    class="w-9 h-9 rounded-full bg-ink text-white flex items-center justify-center font-bold text-xs border-2 border-white">
                                    NJ</div>
                                <div
                                    class="w-9 h-9 rounded-full bg-volt text-ink flex items-center justify-center font-bold text-xs border-2 border-white">
                                    SH</div>
                                <div
                                    class="w-9 h-9 rounded-full bg-paper border-2 border-white flex items-center justify-center font-bold text-[10px]">
                                    +<?= e($happyCustomersDisplay) ?></div>
                            </div>
                            <div>
                                <p class="text-sm font-bold leading-tight"><?= number_format($happyCustomers) ?>+ happy
                                    customers</p>
                                <p class="text-xs text-muted">helped in the last year</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SUPPORT CATEGORIES -->
    <section class="py-20 lg:py-28 relative">
        <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-2 gap-10 items-end mb-14">
                <div>
                    <span
                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-ink text-white text-xs font-semibold mb-5"><i
                            data-lucide="compass" class="w-3.5 h-3.5 text-volt"></i> Browse Topics</span>
                    <h2 class="font-display text-4xl lg:text-6xl font-bold tracking-tight leading-[.92]">What can
                        we<br>help with?</h2>
                </div>
                <p class="text-muted text-lg leading-relaxed lg:text-right max-w-md lg:ml-auto">Jump straight into the
                    topic you need — every answer is a click away.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                <?php
                $topics = [
                    ['icon' => 'package', 'title' => 'Orders', 'desc' => 'Track, modify or cancel your order', 'count' => '12', 'gradient' => 'from-signal to-orange-500', 'tag' => 'track'],
                    ['icon' => 'credit-card', 'title' => 'Payments', 'desc' => 'COD & refund queries', 'count' => '8', 'gradient' => 'from-volt to-blue-500', 'tag' => 'payment'],
                    ['icon' => 'shield-check', 'title' => 'Warranty', 'desc' => 'Claims, coverage & replacements', 'count' => '10', 'gradient' => 'from-emerald-400 to-teal-600', 'tag' => 'warranty'],
                ];
                foreach ($topics as $i => $t):
                    $num = str_pad($i + 1, 2, '0', STR_PAD_LEFT); ?>
                    <button type="button" data-faq-tag="<?= $t['tag'] ?>"
                        class="sup-card topic-card group relative overflow-hidden rounded-[28px] bg-white border border-line p-7 lg:p-8 text-left">
                        <span
                            class="absolute top-6 right-6 font-display text-6xl font-extrabold text-ink/[0.05] group-hover:text-ink/10 transition-colors duration-500 leading-none tnum"><?= $num ?></span>
                        <div
                            class="relative w-16 h-16 rounded-2xl bg-gradient-to-br <?= $t['gradient'] ?> flex items-center justify-center mb-8 shadow-[0_10px_30px_-10px_rgba(0,0,0,.4)] group-hover:scale-110 group-hover:-rotate-6 transition-all duration-500">
                            <i data-lucide="<?= $t['icon'] ?>" class="w-7 h-7 text-white"></i>
                        </div>
                        <h3
                            class="font-display font-bold text-2xl mb-2 group-hover:text-signal transition-colors duration-300">
                            <?= $t['title'] ?>
                        </h3>
                        <p class="text-sm text-muted leading-relaxed mb-8"><?= $t['desc'] ?></p>
                        <div class="flex items-center justify-between pt-5 border-t border-line">
                            <span class="inline-flex items-center gap-1.5 text-xs font-bold text-muted"><i
                                    data-lucide="file-text" class="w-3.5 h-3.5"></i> <?= $t['count'] ?> articles</span>
                            <span
                                class="w-9 h-9 rounded-full bg-paper group-hover:bg-ink transition-colors duration-300 flex items-center justify-center">
                                <i data-lucide="arrow-up-right"
                                    class="w-4 h-4 text-muted group-hover:text-signal group-hover:translate-x-0.5 group-hover:-translate-y-0.5 transition"></i>
                            </span>
                        </div>
                        <div
                            class="absolute bottom-0 left-0 right-0 h-1 bg-gradient-to-r <?= $t['gradient'] ?> scale-x-0 group-hover:scale-x-100 transition-transform duration-500 origin-left">
                        </div>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- AI CHAT HERO -->
    <section class="py-20 lg:py-28 bg-ink text-white relative overflow-hidden">
        <div class="absolute inset-0 opacity-[0.04] pointer-events-none"
            style="background-image: linear-gradient(rgba(255,255,255,.5) 1px, transparent 1px), linear-gradient(90deg, rgba(255,255,255,.5) 1px, transparent 1px); background-size: 64px 64px;">
        </div>
        <div
            class="absolute -top-40 -left-40 w-[500px] h-[500px] bg-signal/20 rounded-full blur-[130px] pointer-events-none">
        </div>
        <div
            class="absolute -bottom-40 -right-40 w-[500px] h-[500px] bg-volt/15 rounded-full blur-[130px] pointer-events-none">
        </div>

        <div class="relative max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-12 gap-12 items-center">
                <div class="lg:col-span-5">
                    <span
                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 border border-white/20 text-white text-xs font-semibold backdrop-blur-md mb-6"><i
                            data-lucide="sparkles" class="w-3.5 h-3.5 text-signal"></i> AI-Powered Support</span>
                    <h2 class="font-display text-5xl lg:text-7xl font-bold tracking-tighter leading-[.9] mb-6">Ask
                        us<br><span class="text-signal">anything.</span></h2>
                    <p class="text-white/60 text-lg leading-relaxed mb-10 max-w-md">Smart AI that knows our catalog. Ask
                        about gifts, styles, budget — get real recommendations.</p>

                    <div class="grid grid-cols-2 gap-4 mb-10">
                        <?php
                        $aiFeatures = [
                            ['icon' => 'zap', 'text' => 'Instant replies'],
                            ['icon' => 'globe', 'text' => 'Bangla + English'],
                            ['icon' => 'package', 'text' => 'Knows our catalog'],
                            ['icon' => 'heart', 'text' => 'Personalized picks'],
                        ];
                        foreach ($aiFeatures as $f): ?>
                            <div
                                class="flex items-center gap-3 p-3 rounded-xl bg-white/[0.04] border border-white/10 backdrop-blur-sm">
                                <div
                                    class="w-8 h-8 rounded-lg bg-signal/20 text-signal flex items-center justify-center shrink-0">
                                    <i data-lucide="<?= $f['icon'] ?>" class="w-4 h-4"></i>
                                </div>
                                <span class="text-sm font-medium leading-tight"><?= $f['text'] ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" onclick="openChat()"
                        class="group inline-flex items-center gap-3 px-7 py-4 rounded-full bg-signal text-ink font-bold hover:bg-white hover:shadow-[0_20px_50px_-15px_rgba(255,77,26,.6)] transition-all duration-300">
                        <i data-lucide="message-circle" class="w-5 h-5"></i> Start AI Chat <i data-lucide="arrow-right"
                            class="w-4 h-4 group-hover:translate-x-1 transition"></i>
                    </button>
                </div>

                <div class="lg:col-span-7">
                    <div class="relative">
                        <div
                            class="absolute -inset-8 bg-gradient-to-br from-signal/30 via-volt/20 to-transparent rounded-[60px] blur-3xl pointer-events-none">
                        </div>
                        <div
                            class="relative rounded-[28px] bg-white overflow-hidden shadow-[0_40px_100px_-40px_rgba(0,0,0,.7)] ring-1 ring-white/20">
                            <div class="flex items-center gap-3 px-5 py-4 border-b border-line bg-paper/60">
                                <div class="flex gap-1.5">
                                    <span class="w-3 h-3 rounded-full bg-signal"></span>
                                    <span class="w-3 h-3 rounded-full bg-yellow-400"></span>
                                    <span class="w-3 h-3 rounded-full bg-volt"></span>
                                </div>
                                <div class="flex-1 flex items-center justify-center gap-2">
                                    <div class="w-5 h-5 rounded-full bg-ink flex items-center justify-center"><i
                                            data-lucide="bot" class="w-3 h-3 text-signal"></i></div>
                                    <span class="text-xs font-bold text-ink tracking-wider uppercase">Quantum
                                        Assistant</span>
                                </div>
                                <div class="flex items-center gap-1.5 text-[10px] font-bold text-emerald-600">
                                    <span class="relative flex w-1.5 h-1.5"><span
                                            class="absolute inset-0 rounded-full bg-emerald-500 animate-ping"></span><span
                                            class="relative w-1.5 h-1.5 rounded-full bg-emerald-500"></span></span>
                                    ONLINE
                                </div>
                            </div>
                            <div class="p-6 space-y-5 bg-white">
                                <div class="flex gap-3">
                                    <div
                                        class="w-9 h-9 rounded-full bg-ink text-signal flex items-center justify-center shrink-0">
                                        <i data-lucide="bot" class="w-4 h-4"></i>
                                    </div>
                                    <div
                                        class="bg-card rounded-2xl rounded-tl-sm px-4 py-3 max-w-md border border-line">
                                        <p class="text-sm leading-relaxed text-ink">Hi! 👋 Ask me about gifts, styles,
                                            products, or anything else!</p>
                                    </div>
                                </div>
                                <div class="flex gap-3 justify-end">
                                    <div
                                        class="bg-signal text-ink rounded-2xl rounded-tr-sm px-4 py-3 max-w-md shadow-[0_10px_25px_-10px_rgba(255,77,26,.6)]">
                                        <p class="text-sm leading-relaxed font-semibold">payment ki ki ase?</p>
                                    </div>
                                </div>
                                <div class="flex gap-3">
                                    <div
                                        class="w-9 h-9 rounded-full bg-ink text-signal flex items-center justify-center shrink-0">
                                        <i data-lucide="bot" class="w-4 h-4"></i>
                                    </div>
                                    <div
                                        class="bg-card rounded-2xl rounded-tl-sm px-4 py-3 max-w-md border border-line">
                                        <p class="text-sm leading-relaxed text-ink">ভাই, আমরা শুধুমাত্র ক্যাশ অন
                                            ডেলিভারি (COD) সাপোর্ট করি। পণ্য হাতে পেয়ে টাকা দিবেন। 😊</p>
                                    </div>
                                </div>
                                <div class="flex gap-3 justify-end">
                                    <div
                                        class="bg-signal text-ink rounded-2xl rounded-tr-sm px-4 py-3 max-w-md shadow-[0_10px_25px_-10px_rgba(255,77,26,.6)]">
                                        <p class="text-sm leading-relaxed font-semibold">Delivery koto din lage?</p>
                                    </div>
                                </div>
                                <div class="flex gap-3">
                                    <div
                                        class="w-9 h-9 rounded-full bg-ink text-signal flex items-center justify-center shrink-0">
                                        <i data-lucide="bot" class="w-4 h-4"></i>
                                    </div>
                                    <div
                                        class="bg-card rounded-2xl rounded-tl-sm px-4 py-3.5 inline-flex items-center gap-1.5 border border-line">
                                        <span class="typing-dot"></span><span class="typing-dot"></span><span
                                            class="typing-dot"></span>
                                    </div>
                                </div>
                            </div>
                            <div class="p-4 border-t border-line bg-paper/40 flex items-center gap-2">
                                <button type="button" onclick="openChat()"
                                    class="flex-1 text-left px-4 py-2.5 rounded-full bg-white border border-line text-sm text-muted hover:border-ink transition">Ask
                                    anything...</button>
                                <button type="button" onclick="openChat()"
                                    class="w-10 h-10 rounded-full bg-ink flex items-center justify-center hover:bg-signal hover:text-ink transition"><i
                                        data-lucide="send" class="w-4 h-4"></i></button>
                            </div>
                        </div>
                        <div
                            class="absolute -bottom-6 -left-6 hidden sm:flex items-center gap-3 px-5 py-4 rounded-2xl bg-signal text-ink shadow-[0_20px_40px_-15px_rgba(255,77,26,.6)]">
                            <i data-lucide="heart" class="w-5 h-5"></i>
                            <div>
                                <p class="font-display font-extrabold text-lg leading-none tnum">Personal</p>
                                <p class="text-[10px] font-bold tracking-widest uppercase opacity-70">Recommendations
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ -->
    <section id="faq" class="py-20 lg:py-24">
        <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-[360px_1fr] gap-12 lg:gap-16">
                <div class="lg:sticky lg:top-32 lg:self-start">
                    <span
                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-signal text-ink text-xs font-semibold mb-5"><i
                            data-lucide="help-circle" class="w-3.5 h-3.5"></i> FAQ</span>
                    <h2 class="font-display text-4xl lg:text-5xl font-bold tracking-tight leading-[.95] mb-6">
                        Frequently<br>asked questions</h2>
                    <p class="text-muted text-base leading-relaxed mb-8">Can't find what you need? Our AI replies in
                        seconds — 24/7.</p>
                    <button type="button" onclick="openChat()"
                        class="group w-full flex items-center justify-between gap-4 px-6 py-4 rounded-[20px] bg-signal text-ink font-bold hover:shadow-[0_20px_50px_-20px_rgba(255,77,26,.6)] transition-all duration-300">
                        <span class="flex items-center gap-3"><i data-lucide="sparkles" class="w-5 h-5"></i> Ask AI
                            instead</span>
                        <i data-lucide="arrow-right" class="w-5 h-5 group-hover:translate-x-1 transition"></i>
                    </button>
                </div>

                <div id="faqList" class="space-y-3">
                    <?php foreach ($faqs as $i => $f):
                        $num = str_pad($i + 1, 2, '0', STR_PAD_LEFT);
                        $tagsAttr = implode(' ', $f['tags']); ?>
                        <div class="faq-item<?= $i === 0 ? ' open' : '' ?> relative rounded-[20px] bg-card border border-line overflow-hidden"
                            data-faq-item data-faq-tags="<?= e($tagsAttr) ?>" data-faq-q="<?= e(strtolower($f['q'])) ?>"
                            data-faq-a="<?= e(strtolower($f['a'])) ?>">
                            <div
                                class="faq-accent absolute left-0 top-0 bottom-0 w-1 bg-gradient-to-b from-signal to-signal/0 opacity-0 transition-opacity duration-300">
                            </div>
                            <button class="faq-head w-full text-left flex items-center gap-4 p-5 lg:p-6 group"
                                aria-expanded="<?= $i === 0 ? 'true' : 'false' ?>">
                                <span
                                    class="faq-num shrink-0 font-display font-extrabold text-xl tnum w-8 text-line transition-colors duration-300 group-hover:text-signal"><?= $num ?></span>
                                <span
                                    class="faq-q flex-1 font-display font-semibold text-base lg:text-lg leading-snug transition-colors duration-300 pr-3"><?= e($f['q']) ?></span>
                                <span
                                    class="faq-icon w-10 h-10 shrink-0 rounded-full border border-line bg-paper flex items-center justify-center"><i
                                        data-lucide="plus" class="w-4 h-4"></i></span>
                            </button>
                            <div class="faq-a">
                                <div>
                                    <div class="px-5 lg:px-6 pb-6 pl-[3.25rem]">
                                        <p class="text-muted text-sm leading-relaxed max-w-2xl"><?= e($f['a']) ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    <p id="faqNoResult" class="hidden text-center text-muted py-8 text-sm"><i data-lucide="search-x"
                            class="w-10 h-10 mx-auto mb-2 text-line"></i> No matching questions found. Try the AI chat
                        for instant help.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CONTACT CHANNELS -->
    <section class="py-20 lg:py-24 bg-card border-y border-line">
        <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-14 max-w-2xl mx-auto">
                <span
                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-ink text-white text-xs font-semibold mb-5"><i
                        data-lucide="radio" class="w-3.5 h-3.5 text-signal animate-pulse"></i> Reach Us</span>
                <h2 class="font-display text-4xl lg:text-5xl font-bold tracking-tight leading-[.95] mb-4">Still need
                    help? Talk to a human.</h2>
                <p class="text-muted text-lg">Pick whatever works best — we're online right now.</p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <button type="button" onclick="openChat()"
                    class="sup-card group relative overflow-hidden rounded-[24px] bg-ink text-white border border-ink p-7 text-left">
                    <div
                        class="w-14 h-14 rounded-2xl bg-signal text-ink flex items-center justify-center mb-6 group-hover:rotate-[-8deg] transition-all duration-500">
                        <i data-lucide="sparkles" class="w-6 h-6"></i>
                    </div>
                    <h3 class="font-display font-bold text-xl mb-1">AI Chat</h3>
                    <p class="text-sm text-white/60 mb-6">Instant reply — 24/7</p>
                    <div class="flex items-center gap-2 text-signal font-bold text-sm">Start now <i
                            data-lucide="arrow-up-right"
                            class="w-4 h-4 group-hover:translate-x-1 group-hover:-translate-y-1 transition"></i></div>
                </button>

                <?php foreach ($channels as $c): ?>
                    <a href="<?= e($c['href']) ?>" <?php if (!empty($c['onclick'])): ?>onclick="<?= e($c['onclick']) ?>"
                        <?php endif; ?>     <?php if (empty($c['onclick'])): ?>target="_blank" rel="noopener" <?php endif; ?>
                        class="sup-card group relative overflow-hidden rounded-[24px] bg-paper border border-line p-7 cursor-pointer">
                        <div
                            class="w-14 h-14 rounded-2xl bg-ink text-white flex items-center justify-center mb-6 group-hover:bg-signal group-hover:text-ink transition-all duration-500">
                            <i data-lucide="<?= e($c['icon']) ?>" class="w-6 h-6"></i>
                        </div>
                        <h3 class="font-display font-bold text-xl mb-1"><?= e($c['title']) ?></h3>
                        <p class="text-sm text-muted mb-6"><?= e($c['desc']) ?></p>
                        <div class="flex items-center gap-2 text-signal font-bold text-sm"><?= e($c['action']) ?> <i
                                data-lucide="arrow-up-right"
                                class="w-4 h-4 group-hover:translate-x-1 group-hover:-translate-y-1 transition"></i></div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- FOOTER CTA -->
    <section class="px-4 sm:px-6 lg:px-8 py-20 lg:py-28">
        <div class="max-w-[1400px] mx-auto">
            <div class="relative overflow-hidden rounded-[32px] bg-ink text-white p-10 lg:p-16">
                <div
                    class="absolute -top-40 -right-40 w-[500px] h-[500px] bg-signal/30 rounded-full blur-[120px] pointer-events-none">
                </div>
                <div
                    class="absolute -bottom-40 -left-40 w-[400px] h-[400px] bg-volt/20 rounded-full blur-[120px] pointer-events-none">
                </div>
                <div class="relative grid lg:grid-cols-2 gap-8 items-center">
                    <div>
                        <span
                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 border border-white/20 text-xs font-semibold mb-6"><i
                                data-lucide="sparkles" class="w-3.5 h-3.5 text-signal"></i> We're here for you</span>
                        <h2 class="font-display text-3xl lg:text-5xl font-bold tracking-tight leading-[.95] mb-4">Every
                            question,<br>answered fast.</h2>
                        <p class="text-white/70 text-lg max-w-lg mb-8">Our AI replies instantly — usually before you
                            finish typing.</p>
                        <div class="flex flex-wrap gap-3">
                            <button type="button" onclick="openChat()"
                                class="inline-flex items-center gap-2 px-7 py-4 rounded-full bg-signal text-ink font-bold hover:bg-white transition group"><i
                                    data-lucide="message-circle" class="w-5 h-5"></i> Chat with AI <i
                                    data-lucide="arrow-right"
                                    class="w-5 h-5 group-hover:translate-x-1 transition"></i></button>
                            <a href="contact.php"
                                class="inline-flex items-center gap-2 px-7 py-4 rounded-full border border-white/25 hover:bg-white/10 transition font-semibold"><i
                                    data-lucide="mail" class="w-4 h-4"></i> Contact Human</a>
                        </div>
                    </div>
                    <div class="hidden lg:flex justify-end">
                        <div class="relative w-56 h-56">
                            <svg viewBox="0 0 200 200" class="spin absolute inset-0 w-full h-full" aria-hidden="true">
                                <defs>
                                    <path id="ringPathS" d="M100,100 m-82,0 a82,82 0 1,1 164,0 a82,82 0 1,1 -164,0" />
                                </defs>
                                <text font-size="14" font-weight="700" fill="#ffffff" letter-spacing="2"
                                    textLength="510" lengthAdjust="spacing"
                                    style="font-family:'Instrument Sans',sans-serif">
                                    <textPath href="#ringPathS">AI SUPPORT · 24/7 · INSTANT · HELP · </textPath>
                                </text>
                            </svg>
                            <div
                                class="absolute inset-[3.5rem] rounded-full bg-signal text-ink flex items-center justify-center">
                                <i data-lucide="bot" class="w-12 h-12"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<!-- CHAT PANEL -->
<button type="button" id="chatFab" class="chat-fab-btn" onclick="toggleChat()" aria-label="Open AI chat">
    <i data-lucide="sparkles" class="w-6 h-6" id="chatFabIcon"></i>
</button>

<div id="chatPanel" class="chat-panel" role="dialog" aria-label="AI Chat">
    <div class="flex items-center gap-3 px-5 py-4 border-b border-line bg-white shrink-0">
        <div class="w-10 h-10 rounded-full bg-ink flex items-center justify-center shrink-0"><i data-lucide="bot"
                class="w-5 h-5 text-signal"></i></div>
        <div class="flex-1 min-w-0">
            <p class="font-display font-bold text-sm">Quantum Assistant</p>
            <p class="text-[10px] text-emerald-600 font-bold flex items-center gap-1.5"><span
                    class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Online · Powered by AI</p>
        </div>
        <button type="button" onclick="toggleChat()"
            class="w-9 h-9 rounded-full hover:bg-paper flex items-center justify-center shrink-0"
            aria-label="Close chat"><i data-lucide="x" class="w-4 h-4"></i></button>
    </div>

    <div id="chatBody" class="chat-body">
        <div class="chat-msg bot">
            <div class="chat-avatar">AI</div>
            <div class="chat-bubble">Hi! 👋 Ask me about gifts, styles, products, prices — anything!</div>
        </div>
        <div class="mt-3">
            <button class="quick-chip" data-chat-quick="suno vai"><i data-lucide="message-circle" class="w-3 h-3"></i>
                suno vai</button>
            <button class="quick-chip" data-chat-quick="আমার বয়ফ্রেন্ডকে কী গিফট দিব?"><i data-lucide="heart"
                    class="w-3 h-3"></i> Gift for BF</button>
            <button class="quick-chip" data-chat-quick="Payment ki ki ase?"><i data-lucide="credit-card"
                    class="w-3 h-3"></i> Payment</button>
            <button class="quick-chip" data-chat-quick="How long does delivery take?"><i data-lucide="truck"
                    class="w-3 h-3"></i> Delivery</button>
            <button class="quick-chip" data-chat-quick="How do I claim warranty?"><i data-lucide="shield-check"
                    class="w-3 h-3"></i> Warranty</button>
        </div>
    </div>

    <div class="p-3 border-t border-line bg-white flex items-center gap-2 shrink-0">
        <input type="text" id="chatInput" placeholder="Type your message..."
            class="flex-1 px-4 py-3 rounded-full bg-paper border border-line text-sm focus:outline-none focus:border-ink transition"
            autocomplete="off">
        <button type="button" id="chatSend"
            class="w-11 h-11 rounded-full bg-ink text-white flex items-center justify-center hover:bg-signal hover:text-ink transition disabled:opacity-50 shrink-0"
            aria-label="Send message"><i data-lucide="send" class="w-4 h-4"></i></button>
    </div>
</div>

<script>
    lucide.createIcons();

    /* FAQ ACCORDION */
    document.querySelectorAll('[data-faq-item]').forEach(item => {
        const head = item.querySelector('.faq-head');
        head.addEventListener('click', () => {
            const isOpen = item.classList.contains('open');
            document.querySelectorAll('[data-faq-item]').forEach(i => {
                i.classList.remove('open');
                i.querySelector('.faq-head').setAttribute('aria-expanded', 'false');
            });
            if (!isOpen) {
                item.classList.add('open');
                head.setAttribute('aria-expanded', 'true');
            }
        });
    });

    /* FAQ SEARCH */
    const faqSearchInput = document.getElementById('faqSearchInput');
    const faqSearchBtn = document.getElementById('faqSearchBtn');
    const faqSearchResult = document.getElementById('faqSearchResult');
    const faqNoResult = document.getElementById('faqNoResult');

    function filterFAQ(query) {
        query = (query || '').toLowerCase().trim();
        let shown = 0;
        document.querySelectorAll('[data-faq-item]').forEach(item => {
            const q = item.dataset.faqQ || '';
            const a = item.dataset.faqA || '';
            const match = query === '' || q.includes(query) || a.includes(query);
            item.classList.toggle('hidden-by-filter', !match);
            if (match) shown++;
        });

        if (faqSearchResult) {
            if (query) { faqSearchResult.textContent = `Found ${shown} match${shown === 1 ? '' : 'es'} for "${query}"`; faqSearchResult.classList.remove('hidden'); }
            else { faqSearchResult.classList.add('hidden'); }
        }
        if (faqNoResult) faqNoResult.classList.toggle('hidden', shown > 0);
        if (shown > 0 && query) document.getElementById('faq').scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    faqSearchBtn?.addEventListener('click', () => filterFAQ(faqSearchInput.value));
    faqSearchInput?.addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); filterFAQ(faqSearchInput.value); } });

    document.querySelectorAll('[data-faq-tag]').forEach(btn => {
        btn.addEventListener('click', () => {
            const tag = (btn.dataset.faqTag || '').toLowerCase();
            let shown = 0;
            document.querySelectorAll('[data-faq-item]').forEach(item => {
                const tags = (item.dataset.faqTags || '').toLowerCase();
                const match = tags.split(' ').includes(tag);
                item.classList.toggle('hidden-by-filter', !match);
                if (match) shown++;
            });
            if (faqSearchResult && tag) { faqSearchResult.textContent = `Showing ${shown} result${shown === 1 ? '' : 's'} for "${tag}"`; faqSearchResult.classList.remove('hidden'); }
            if (faqNoResult) faqNoResult.classList.toggle('hidden', shown > 0);
            if (shown > 0) document.getElementById('faq').scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });

    /* SMART CALL */
    window.handleCallClick = function (event, phone) {
        const isMobile = /Android|iPhone|iPad|iPod|Opera Mini|IEMobile|WPDesktop/i.test(navigator.userAgent);
        if (isMobile) return true;
        event.preventDefault();
        const cleanNumber = phone.replace(/\s+/g, '');
        const displayNumber = phone;

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(cleanNumber).then(() => showCopyToast('✅ নাম্বার কপি হয়েছে: ' + displayNumber)).catch(() => fallbackCopy(cleanNumber, displayNumber));
        } else { fallbackCopy(cleanNumber, displayNumber); }
        return false;
    };

    function fallbackCopy(text, display) {
        const ta = document.createElement('textarea'); ta.value = text; ta.style.position = 'fixed'; ta.style.opacity = '0';
        document.body.appendChild(ta); ta.select();
        try { document.execCommand('copy'); showCopyToast('✅ নাম্বার কপি হয়েছে: ' + display); }
        catch (e) { showCopyToast('❌ কপি করা যায়নি। নাম্বার: ' + display); }
        ta.remove();
    }

    function showCopyToast(message) {
        let toast = document.getElementById('copyToast');
        if (!toast) {
            toast = document.createElement('div'); toast.id = 'copyToast';
            toast.style.cssText = 'position:fixed;bottom:32px;left:50%;transform:translateX(-50%) translateY(20px);background:#0D0F12;color:#fff;padding:12px 20px;border-radius:999px;font-size:14px;font-weight:600;box-shadow:0 10px 40px -10px rgba(0,0,0,.4);z-index:9999;transition:opacity .3s,transform .3s;opacity:0;';
            document.body.appendChild(toast);
        }
        toast.textContent = message;
        requestAnimationFrame(() => { toast.style.opacity = '1'; toast.style.transform = 'translateX(-50%) translateY(0)'; });
        clearTimeout(window.__toastTimer);
        window.__toastTimer = setTimeout(() => { toast.style.opacity = '0'; toast.style.transform = 'translateX(-50%) translateY(20px)'; }, 2500);
    }

    /* CHAT PANEL */
    const chatPanel = document.getElementById('chatPanel'), chatBody = document.getElementById('chatBody'), chatInput = document.getElementById('chatInput'), chatSend = document.getElementById('chatSend');
    let chatBusy = false;

    window.toggleChat = function () { chatPanel.classList.toggle('open'); if (chatPanel.classList.contains('open')) setTimeout(() => chatInput?.focus(), 300); };
    window.openChat = function () { if (!chatPanel.classList.contains('open')) { chatPanel.classList.add('open'); setTimeout(() => chatInput?.focus(), 300); } };

    function addMessage(text, role) {
        const wrap = document.createElement('div'); wrap.className = 'chat-msg ' + role;
        if (role === 'bot') wrap.innerHTML = `<div class="chat-avatar">AI</div><div class="chat-bubble">${escapeHtml(text)}</div>`;
        else wrap.innerHTML = `<div class="chat-bubble">${escapeHtml(text)}</div><div class="chat-avatar">You</div>`;
        chatBody.appendChild(wrap); chatBody.scrollTop = chatBody.scrollHeight;
    }
    function showTyping() {
        const wrap = document.createElement('div'); wrap.className = 'chat-msg bot'; wrap.id = 'chatTyping';
        wrap.innerHTML = `<div class="chat-avatar">AI</div><div class="chat-bubble"><span class="typing-dot"></span><span class="typing-dot"></span><span class="typing-dot"></span></div>`;
        chatBody.appendChild(wrap); chatBody.scrollTop = chatBody.scrollHeight;
    }
    function hideTyping() { const t = document.getElementById('chatTyping'); if (t) t.remove(); }
    function escapeHtml(s) { return String(s).replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c])); }

    async function sendChat(text) {
        text = (text || '').trim(); if (!text || chatBusy) return;
        chatBusy = true; chatSend.disabled = true; addMessage(text, 'user'); chatInput.value = ''; showTyping();
        try {
            const fd = new FormData(); fd.append('action', 'ai_chat'); fd.append('message', text);
            const res = await fetch('support.php', { method: 'POST', body: fd });
            const data = await res.json(); hideTyping();
            if (data.ok && data.reply) { addMessage(data.reply, 'bot'); } else { addMessage(data.reply || 'Sorry, something went wrong. Please try again.', 'bot'); }
        } catch (err) { hideTyping(); addMessage('Connection error. Please try again.', 'bot'); }
        finally { chatBusy = false; chatSend.disabled = false; chatInput.focus(); }
    }

    chatSend?.addEventListener('click', () => sendChat(chatInput.value));
    chatInput?.addEventListener('keydown', e => { if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); sendChat(chatInput.value); } });
    document.querySelectorAll('[data-chat-quick]').forEach(btn => btn.addEventListener('click', () => sendChat(btn.dataset.chatQuick)));
</script>

<?php include __DIR__ . '/ufooter.php'; ?>