<?php
/* ============================================================
   invoice.php — Professional Printable Invoice
   ============================================================ */

require_once __DIR__ . '/admin_panel/db.php';

$base_url = BASE_URL;

/* Get order ID from URL */
$order_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if (!$order_id) {
    die('Invalid order ID');
}

/* Fetch order with items */
try {
    $stmt = $pdo->prepare("
        SELECT * FROM orders WHERE id = :id LIMIT 1
    ");
    $stmt->execute([':id' => $order_id]);
    $order = $stmt->fetch();

    if (!$order) {
        die('Order not found');
    }

    $itemStmt = $pdo->prepare("
        SELECT * FROM order_items WHERE order_id = :oid ORDER BY id
    ");
    $itemStmt->execute([':oid' => $order_id]);
    $items = $itemStmt->fetchAll();

} catch (PDOException $e) {
    die('Database error: ' . $e->getMessage());
}

/* Status colors for print */
$statusColors = [
    'pending' => '#F59E0B',
    'confirmed' => '#3B82F6',
    'shipped' => '#6366F1',
    'delivered' => '#10B981',
    'cancelled' => '#EF4444',
];
$statusColor = $statusColors[$order['status']] ?? '#6B7280';

/* Payment status */
$paymentStatus = $order['payment_status'] ?? 'pending';
$paymentColors = [
    'paid' => '#10B981',
    'pending' => '#F59E0B',
    'failed' => '#EF4444',
    'refunded' => '#6366F1',
];
$paymentColor = $paymentColors[$paymentStatus] ?? '#6B7280';

/* Calculate subtotal */
$subtotal = 0;
foreach ($items as $item) {
    $subtotal += $item['price'] * $item['qty'];
}

/* Shipping - try to get from order, fallback to calculation */
$shipping = (float) ($order['shipping'] ?? 0);
if ($shipping <= 0) {
    $shipping = (float) ($order['total'] - $subtotal);
    if ($shipping < 0) $shipping = 0;
}

/* Helper */
function e($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice <?= e($order['order_code']) ?> - Quantum Gadget</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Space+Grotesk:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --ink: #0D0F12;
            --ink-2: #171A1F;
            --ink-3: #23272E;
            --paper: #ECEEF1;
            --card: #F8F9FB;
            --line: #CED2D8;
            --signal: #FF4D1A;
            --signal-600: #E04318;
            --muted: #5B616B;
            --white: #FFFFFF;
        }

        @page {
            margin: 0;
            size: A4;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: var(--paper);
            color: var(--ink);
            line-height: 1.5;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .invoice-wrapper {
            max-width: 210mm;
            margin: 0 auto;
            background: var(--white);
            box-shadow: 0 0 0 1px var(--line);
        }

        /* ===== HEADER ===== */
        .invoice-header {
            background: linear-gradient(135deg, var(--ink) 0%, var(--ink-2) 100%);
            color: var(--white);
            padding: 32mm 20mm 24mm;
            position: relative;
            overflow: hidden;
        }

        .invoice-header::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 60%;
            height: 200%;
            background: radial-gradient(ellipse at center, rgba(255, 77, 26, 0.15) 0%, transparent 70%);
            pointer-events: none;
        }

        .header-grid {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 24px;
            align-items: start;
            position: relative;
            z-index: 1;
        }

        .brand-section {
            max-width: 300px;
        }

        .logo {
            height: 56px;
            width: auto;
            margin-bottom: 16px;
            filter: drop-shadow(0 4px 12px rgba(0, 0, 0, 0.3));
        }

        .brand-tagline {
            font-size: 13px;
            color: rgba(255, 255, 255, 0.6);
            font-weight: 400;
            letter-spacing: 0.02em;
        }

        .invoice-meta {
            text-align: right;
        }

        .invoice-label {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.15em;
            color: rgba(255, 255, 255, 0.5);
            margin-bottom: 8px;
        }

        .invoice-number {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 28px;
            font-weight: 700;
            letter-spacing: -0.02em;
            color: var(--signal);
            line-height: 1.1;
        }

        .invoice-date {
            margin-top: 12px;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.7);
        }

        .status-badges {
            display: flex;
            gap: 8px;
            margin-top: 16px;
            justify-content: flex-end;
        }

        .badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .badge-order {
            background: var(--signal);
            color: var(--ink);
        }

        .badge-payment {
            background: rgba(255, 255, 255, 0.1);
            color: var(--white);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        /* ===== CONTENT ===== */
        .invoice-content {
            padding: 24mm 20mm;
        }

        .section-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 32px;
            margin-bottom: 32px;
        }

        .section-title {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--muted);
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .section-title::before {
            content: '';
            width: 24px;
            height: 2px;
            background: var(--signal);
            border-radius: 1px;
        }

        .address-block {
            line-height: 1.7;
        }

        .address-name {
            font-weight: 700;
            font-size: 15px;
            margin-bottom: 4px;
        }

        .address-line {
            font-size: 13px;
            color: var(--ink-3);
        }

        .address-phone,
        .address-email {
            font-size: 13px;
            color: var(--muted);
            margin-top: 8px;
        }

        .address-phone a,
        .address-email a {
            color: inherit;
            text-decoration: none;
        }

        .company-info {
            text-align: right;
        }

        .company-name {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 20px;
            font-weight: 700;
            color: var(--ink);
            margin-bottom: 8px;
        }

        .company-details {
            font-size: 12px;
            color: var(--muted);
            line-height: 1.8;
            text-align: right;
        }

        .company-details a {
            color: var(--signal);
            text-decoration: none;
        }

        /* ===== TABLE ===== */
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
            font-size: 13px;
        }

        .items-table thead {
            background: var(--ink);
            color: var(--white);
        }

        .items-table th {
            padding: 14px 16px;
            text-align: left;
            font-weight: 600;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .items-table th:first-child {
            border-top-left-radius: 8px;
        }

        .items-table th:last-child {
            border-top-right-radius: 8px;
        }

        .items-table td {
            padding: 14px 16px;
            border-bottom: 1px solid var(--line);
            vertical-align: middle;
        }

        .items-table tbody tr:last-child td {
            border-bottom: none;
        }

        .items-table tbody tr:hover td {
            background: var(--card);
        }

        .items-table .col-product {
            width: 45%;
        }

        .items-table .col-color {
            width: 12%;
        }

        .items-table .col-qty {
            width: 10%;
            text-align: center;
        }

        .items-table .col-price {
            width: 15%;
            text-align: right;
        }

        .items-table .col-total {
            width: 18%;
            text-align: right;
        }

        .product-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .product-img {
            width: 48px;
            height: 48px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid var(--line);
            background: var(--paper);
        }

        .product-name {
            font-weight: 600;
            color: var(--ink);
        }

        .product-color {
            display: inline-block;
            margin-top: 2px;
            padding: 2px 8px;
            background: var(--paper);
            border: 1px solid var(--line);
            border-radius: 4px;
            font-size: 11px;
            color: var(--muted);
        }

        .qty-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 6px;
            background: var(--ink);
            color: var(--white);
            font-weight: 600;
            font-size: 12px;
        }

        .price-col,
        .total-col {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 600;
            color: var(--ink);
        }

        .total-col {
            font-size: 14px;
        }

        /* ===== TOTALS ===== */
        .totals-section {
            display: grid;
            grid-template-columns: 1fr 320px;
            gap: 24px;
        }

        .totals-card {
            background: var(--card);
            border: 1px solid var(--line);
            border-radius: 16px;
            padding: 24px;
        }

        .totals-title {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--muted);
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid var(--line);
        }

        .totals-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px dashed var(--line);
        }

        .totals-row:last-child {
            border-bottom: none;
        }

        .totals-label {
            font-size: 13px;
            color: var(--ink-3);
        }

        .totals-value {
            font-family: 'Space Grotesk', sans-serif;
            font-weight: 600;
            font-size: 14px;
            color: var(--ink);
        }

        .totals-row.grand {
            border-bottom: none;
            padding-top: 16px;
            margin-top: 4px;
            border-top: 2px solid var(--signal);
        }

        .totals-row.grand .totals-label {
            font-size: 14px;
            font-weight: 700;
            color: var(--ink);
        }

        .totals-row.grand .totals-value {
            font-size: 20px;
            font-weight: 800;
            color: var(--signal);
        }

        /* ===== FOOTER ===== */
        .invoice-footer {
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px solid var(--line);
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 32px;
        }

        .footer-section h4 {
            font-family: 'Space Grotesk', sans-serif;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: var(--muted);
            margin-bottom: 12px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .footer-section h4::before {
            content: '';
            width: 24px;
            height: 2px;
            background: var(--signal);
            border-radius: 1px;
        }

        .footer-text {
            font-size: 12px;
            color: var(--ink-3);
            line-height: 1.8;
        }

        .footer-text strong {
            color: var(--ink);
        }

        .signature-line {
            margin-top: 24px;
            padding-top: 16px;
            border-top: 1px dashed var(--line);
        }

        .signature-area {
            display: flex;
            justify-content: space-between;
            margin-top: 40px;
        }

        .sig-block {
            text-align: center;
            width: 45%;
        }

        .sig-line {
            width: 100%;
            height: 1px;
            background: var(--line);
            margin-bottom: 8px;
        }

        .sig-label {
            font-size: 11px;
            color: var(--muted);
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        /* ===== PRINT BUTTON (screen only) ===== */
        .print-bar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            background: var(--ink);
            color: var(--white);
            padding: 12px 20mm;
            display: flex;
            justify-content: space-between;
            align-items: center;
            z-index: 1000;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
        }

        .print-bar .left {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .print-bar .logo-sm {
            height: 28px;
            width: auto;
        }

        .print-bar .title {
            font-weight: 600;
            font-size: 14px;
        }

        .print-bar .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            background: var(--signal);
            color: var(--ink);
            font-weight: 700;
            font-size: 13px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            transition: background 0.2s, transform 0.1s;
        }

        .print-bar .btn:hover {
            background: var(--signal-600);
        }

        .print-bar .btn:active {
            transform: scale(0.98);
        }

        .print-bar .btn svg {
            width: 18px;
            height: 18px;
        }

        @media print {
            .print-bar {
                display: none !important;
            }

            .invoice-wrapper {
                box-shadow: none;
                max-width: none;
            }

            .invoice-header {
                padding: 20mm 15mm 16mm;
            }

            .invoice-content {
                padding: 16mm 15mm;
            }

            .section-grid {
                gap: 24px;
            }

            body {
                background: var(--white);
            }

            .items-table thead {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .badge {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }

        @media (max-width: 768px) {
            .section-grid {
                grid-template-columns: 1fr;
            }

            .totals-section {
                grid-template-columns: 1fr;
            }

            .footer-grid {
                grid-template-columns: 1fr;
            }

            .header-grid {
                grid-template-columns: 1fr;
                text-align: center;
            }

            .invoice-meta {
                text-align: center;
            }

            .status-badges {
                justify-content: center;
            }

            .company-info {
                text-align: center;
            }

            .company-details {
                text-align: center;
            }

            .print-bar {
                padding: 12px 16px;
                flex-wrap: wrap;
                gap: 12px;
            }
        }
    </style>
</head>

<body>
    <!-- Print Bar (Screen Only) -->
    <div class="print-bar" id="printBar">
        <div class="left">
            <img src="<?= $base_url ?>/Images/QG.png" alt="Quantum Gadget" class="logo-sm"
                onerror="this.style.display='none'">
            <span class="title">Invoice <?= e($order['order_code']) ?></span>
        </div>
        <button class="btn" onclick="window.print()">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="6 9 6 2 18 2 18 9"></polyline>
                <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
                <rect x="6" y="14" width="12" height="8"></rect>
            </svg>
            Print / Save as PDF
        </button>
    </div>

    <div class="invoice-wrapper">
        <!-- Header -->
        <header class="invoice-header">
            <div class="header-grid">
                <div class="brand-section">
                    <img src="<?= $base_url ?>/Images/QG.png" alt="Quantum Gadget" class="logo"
                        onerror="this.style.display='none'">
                    <p class="brand-tagline">Bangladesh's Premium Gadget Store</p>
                </div>
                <div class="invoice-meta">
                    <div class="invoice-label">Invoice</div>
                    <div class="invoice-number"><?= e($order['order_code']) ?></div>
                    <div class="invoice-date">Issued: <?= date('d M Y', strtotime($order['created_at'])) ?></div>
                    <div class="status-badges">
                        <span class="badge badge-order"
                            style="background: <?= $statusColor ?>; color: <?= in_array($order['status'], ['delivered']) ? '#fff' : '#0D0F12' ?>">
                            <?= ucfirst($order['status']) ?>
                        </span>
                        <span class="badge badge-payment"
                            style="background: <?= $paymentColor ?>20; color: <?= $paymentColor ?>; border-color: <?= $paymentColor ?>40">
                            Payment: <?= ucfirst($paymentStatus) ?>
                        </span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Content -->
        <main class="invoice-content">
            <!-- From / To -->
            <div class="section-grid">
                <div>
                    <h3 class="section-title">Bill To</h3>
                    <div class="address-block">
                        <div class="address-name"><?= e($order['customer_name']) ?></div>
                        <div class="address-line"><?= nl2br(e($order['full_address'])) ?></div>
                        <div class="address-phone"><a
                                href="tel:<?= e($order['customer_phone']) ?>"><?= e($order['customer_phone']) ?></a>
                        </div>
                        <div class="address-email"><a
                                href="mailto:<?= e($order['customer_email']) ?>"><?= e($order['customer_email']) ?></a>
                        </div>
                    </div>
                </div>
                <div>
                    <h3 class="section-title">From</h3>
                    <div class="company-info">
                        <div class="company-name">Quantum Gadget</div>
                        <div class="company-details">
                            House 12, Road 45, Gulshan-1<br>
                            Dhaka 1212, Bangladesh<br>
                            <a href="tel:+8801XXXXXXXXX">+880 1XXX-XXXXXX</a><br>
                            <a href="mailto:support@quantamgadget.com">support@quantamgadget.com</a><br>
                            <a href="<?= $base_url ?>"
                                target="_blank"><?= str_replace(['http://', 'https://'], '', $base_url) ?></a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Items Table -->
            <table class="items-table">
                <thead>
                    <tr>
                        <th class="col-product">Product</th>
                        <th class="col-color">Color</th>
                        <th class="col-qty">Qty</th>
                        <th class="col-price">Unit Price</th>
                        <th class="col-total">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($items as $idx => $item):
                        $lineTotal = $item['price'] * $item['qty'];
                        ?>
                        <tr>
                            <td>
                                <div class="product-info">
                                    <img src="<?= e($item['image']) ?>" alt="" class="product-img"
                                        onerror="this.src='https://via.placeholder.com/48'">
                                    <div>
                                        <div class="product-name"><?= e($item['product_name']) ?></div>
                                        <?php if (!empty($item['color'])): ?>
                                            <span class="product-color"><?= e($item['color']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <?php if (!empty($item['color'])): ?>
                                    <span class="product-color"><?= e($item['color']) ?></span>
                                <?php else: ?>
                                    <span style="color: var(--muted); font-size: 12px;">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="qty-badge"><?= (int) $item['qty'] ?></span>
                            </td>
                            <td class="price-col">৳<?= number_format($item['price'], 2) ?></td>
                            <td class="total-col">৳<?= number_format($lineTotal, 2) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Totals -->
            <div class="totals-section">
                <div class="totals-card">
                    <div class="totals-title">Payment Information</div>
                    <div class="totals-row">
                        <span class="totals-label">Payment Method</span>
                        <span
                            class="totals-value"><?= e(ucfirst(str_replace('_', ' ', $order['payment_method']))) ?></span>
                    </div>
                    <?php if (!empty($order['bkash_txn_id'])): ?>
                        <div class="totals-row">
                            <span class="totals-label">Transaction ID</span>
                            <span class="totals-value"
                                style="font-family: monospace; font-size: 12px;"><?= e($order['bkash_txn_id']) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="totals-row">
                        <span class="totals-label">Payment Status</span>
                        <span class="totals-value"
                            style="color: <?= $paymentColor ?>; font-weight: 700;"><?= ucfirst($paymentStatus) ?></span>
                    </div>
                    <div class="totals-row">
                        <span class="totals-label">Order Date</span>
                        <span class="totals-value"><?= date('d M Y, h:i A', strtotime($order['created_at'])) ?></span>
                    </div>
                    <?php if (!empty($order['confirmed_at'])): ?>
                        <div class="totals-row">
                            <span class="totals-label">Confirmed</span>
                            <span class="totals-value"><?= date('d M Y, h:i A', strtotime($order['confirmed_at'])) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($order['shipped_at'])): ?>
                        <div class="totals-row">
                            <span class="totals-label">Shipped</span>
                            <span class="totals-value"><?= date('d M Y, h:i A', strtotime($order['shipped_at'])) ?></span>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($order['delivered_at'])): ?>
                        <div class="totals-row">
                            <span class="totals-label">Delivered</span>
                            <span class="totals-value"><?= date('d M Y, h:i A', strtotime($order['delivered_at'])) ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="totals-card">
                    <div class="totals-title">Amount Summary</div>
                    <div class="totals-row">
                        <span class="totals-label">Subtotal (<?= count($items) ?>
                            item<?= count($items) > 1 ? 's' : '' ?>)</span>
                        <span class="totals-value">৳<?= number_format($subtotal, 2) ?></span>
                    </div>
                    <?php if ($shipping > 0): ?>
                        <div class="totals-row">
                            <span class="totals-label">Shipping</span>
                            <span class="totals-value">৳<?= number_format($shipping, 2) ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="totals-row grand">
                        <span class="totals-label">Total Payable</span>
                        <span class="totals-value">৳<?= number_format($order['total'], 2) ?></span>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <footer class="invoice-footer">
                <div class="footer-grid">
                    <div class="footer-section">
                        <h4>Terms & Conditions</h4>
                        <div class="footer-text">
                            <strong>Warranty:</strong> All products carry official manufacturer warranty. Claims
                            processed per brand policy.<br><br>
                            <strong>Returns:</strong> 7-day return window for defective items. Original packaging
                            required.<br><br>
                            <strong>Support:</strong> Contact us at <a
                                href="mailto:support@quantamgadget.com">support@quantamgadget.com</a> or call <a
                                href="tel:+8801XXXXXXXXX">+880 1XXX-XXXXXX</a>
                        </div>
                    </div>
                    <div class="footer-section">
                        <h4>Thank You</h4>
                        <div class="footer-text">
                            Thank you for shopping with Quantum Gadget!<br><br>
                            Your trust drives us to bring the best gadgets to Bangladesh.<br><br>
                            <strong>Follow us:</strong> Facebook · Instagram · YouTube · TikTok
                        </div>
                    </div>
                </div>

                <div class="signature-area">
                    <div class="sig-block">
                        <div class="sig-line"></div>
                        <div class="sig-label">Authorized Signature</div>
                    </div>
                    <div class="sig-block">
                        <div class="sig-line"></div>
                        <div class="sig-label">Customer Signature</div>
                    </div>
                </div>
            </footer>
        </main>
    </div>

    <script>
        // Auto-print if ?print=1 in URL
        (function () {
            var urlParams = new URLSearchParams(window.location.search);
            if (urlParams.get('print') === '1') {
                window.addEventListener('load', function () {
                    setTimeout(function () { window.print(); }, 500);
                });
            }
        })();

        // Keyboard shortcut: Ctrl/Cmd + P
        document.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
        });
    </script>
</body>

</html>