<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

require_once '../includes/db.php';

// Handle Price Update
if (isset($_POST['update_price'])) {
    $p_id = $_POST['product_id'];
    $new_price = $_POST['new_price'];
    $stmt = $pdo->prepare("UPDATE products SET base_price = ? WHERE id = ?");
    $stmt->execute([$new_price, $p_id]);
    $success = "Price updated successfully!";
}

// Handle Mark as Done
if (isset($_POST['mark_done'])) {
    $order_id = (int)$_POST['order_id'];
    $stmt = $pdo->prepare("UPDATE orders SET status = 'Done' WHERE id = ?");
    $stmt->execute([$order_id]);
    header('Location: index.php');
    exit;
}

$orders   = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC")->fetchAll();

// Fetch all order items with product details and variant details
$order_items_raw = $pdo->query("
    SELECT 
        oi.*, 
        p.name AS product_name, 
        p.image_url AS product_image,
        pv.size_name AS variant_name, 
        pv.image_url AS variant_image
    FROM order_items oi
    JOIN products p ON oi.product_id = p.id
    LEFT JOIN product_variants pv ON oi.variant_id = pv.id
")->fetchAll();

// Group items by order_id
$order_items = [];
foreach ($order_items_raw as $item) {
    $order_items[$item['order_id']][] = $item;
}

$products = $pdo->query("SELECT * FROM products")->fetchAll();
$total_revenue  = array_sum(array_column($orders, 'total_amount'));
$total_orders   = count($orders);
$out_of_stock   = $pdo->query("SELECT name FROM products WHERE stock = 0")->fetchAll();
$low_stock      = $pdo->query("SELECT name, stock FROM products WHERE stock > 0 AND stock <= 10")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard | Concrete Workshop</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { display: flex; font-family: 'Inter', sans-serif; background: #f4f6f8; margin: 0; }

        /* ── Sidebar ── */
        .admin-sidebar {
            background: linear-gradient(180deg, #1e272e 0%, #16213e 100%);
            color: white; height: 100vh; width: 260px;
            padding: 30px 20px; position: fixed; top: 0; left: 0; overflow-y: auto;
        }
        .admin-sidebar h2 { font-size: 1.2rem; font-weight: 700; letter-spacing: 1px; color: #f1c40f; margin-bottom: 10px; }
        .admin-sidebar .sidebar-subtitle { font-size: 0.75rem; color: rgba(255,255,255,0.4); margin-bottom: 40px; }
        .sidebar-nav { list-style: none; padding: 0; }
        .sidebar-nav li { margin-bottom: 5px; }
        .sidebar-nav a {
            display: flex; align-items: center; gap: 12px;
            padding: 12px 16px; border-radius: 10px;
            text-decoration: none; color: rgba(255,255,255,0.65);
            font-weight: 500; font-size: 0.9rem; transition: all 0.2s;
        }
        .sidebar-nav a:hover, .sidebar-nav a.active { background: rgba(241,196,15,0.15); color: #f1c40f; }
        .sidebar-nav .divider { height: 1px; background: rgba(255,255,255,0.1); margin: 15px 0; }
        .sidebar-nav a.danger { color: rgba(255,100,100,0.8); }
        .sidebar-nav a.danger:hover { background: rgba(255,70,70,0.1); color: #ff6b6b; }

        /* ── Main ── */
        .admin-main { margin-left: 260px; padding: 40px; width: 100%; min-height: 100vh; }

        /* ── Stats bar ── */
        .stats-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 14px; padding: 22px 24px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); }
        .stat-card .label { font-size: 0.78rem; color: #888; font-weight: 600; text-transform: uppercase; letter-spacing: .5px; margin-bottom: 8px; }
        .stat-card .value { font-size: 2rem; font-weight: 700; color: #1e272e; }
        .stat-card .value.green { color: #2ecc71; }

        /* ── Card ── */
        .card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); margin-bottom: 30px; }
        .card h3 { margin: 0 0 20px; font-size: 1.05rem; color: #1e272e; }

        /* ── Table ── */
        .orders-table { width: 100%; border-collapse: collapse; font-size: 0.88rem; }
        .orders-table th {
            background: #f8f9fa; padding: 12px 14px;
            text-align: left; font-weight: 600; color: #555;
            border-bottom: 2px solid #eee; white-space: nowrap;
        }
        .orders-table td { padding: 14px 14px; border-bottom: 1px solid #f0f0f0; vertical-align: top; }
        .orders-table tr:last-child td { border-bottom: none; }
        .orders-table tr:hover td { background: #fafafa; }

        /* ── Customer cell ── */
        .customer-name { font-weight: 600; color: #1e272e; margin-bottom: 2px; }
        .customer-detail { font-size: 0.8rem; color: #777; margin-top: 2px; display: flex; align-items: center; gap: 5px; }

        /* ── Badges ── */
        .badge { padding: 4px 11px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; display: inline-block; }
        .badge-pending  { background: #fff3cd; color: #856404; }
        .badge-paid     { background: #e1f7e7; color: #2ecc71; }
        .badge-done     { background: #d4edda; color: #155724; }
        .badge-cod      { background: #e8f4fd; color: #2980b9; }
        .badge-card     { background: #f0e6ff; color: #8e44ad; }

        /* ── Payment label ── */
        .pay-label { font-size: 0.78rem; font-weight: 600; }

        /* ── Notification toast ── */
        #notif-toast {
            position: fixed; top: 24px; right: 24px; z-index: 9999;
            background: linear-gradient(135deg, #1e272e, #16213e);
            color: white; padding: 18px 22px; border-radius: 14px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.25);
            display: none; min-width: 300px; max-width: 380px;
            border-left: 4px solid #f1c40f;
            animation: slideIn 0.4s ease;
        }
        @keyframes slideIn {
            from { transform: translateX(120%); opacity: 0; }
            to   { transform: translateX(0);    opacity: 1; }
        }
        @keyframes slideOut {
            from { transform: translateX(0);    opacity: 1; }
            to   { transform: translateX(120%); opacity: 0; }
        }
        #notif-toast .notif-title { font-weight: 700; font-size: 0.95rem; color: #f1c40f; margin-bottom: 6px; }
        #notif-toast .notif-body  { font-size: 0.85rem; color: rgba(255,255,255,0.85); }
        #notif-toast .notif-close {
            position: absolute; top: 10px; right: 14px;
            background: none; border: none; color: rgba(255,255,255,0.5);
            font-size: 1.1rem; cursor: pointer; line-height: 1;
        }
        #notif-toast .notif-close:hover { color: white; }

        /* Pulsing dot on sidebar when there's a new order */
        #new-order-dot {
            width: 10px; height: 10px; background: #f1c40f;
            border-radius: 50%; display: none;
            animation: pulse 1.2s ease-in-out infinite;
        }
        @keyframes pulse {
            0%,100% { transform: scale(1); opacity: 1; }
            50%      { transform: scale(1.5); opacity: 0.6; }
        }
    </style>
</head>
<body>

<!-- ── Sidebar ── -->
<div class="admin-sidebar">
    <h2>🏗 Workshop Admin</h2>
    <p class="sidebar-subtitle">Concrete Works CMS</p>
    <ul class="sidebar-nav">
        <li>
            <a href="index.php" class="active" style="justify-content: space-between;">
                <span>📊 Dashboard</span>
                <span id="new-order-dot"></span>
            </a>
        </li>
        <li><a href="products.php">📦 Manage Products</a></li>
        <li><a href="stock.php">📈 Stock Management</a></li>
        <li><a href="settings.php">⚙️ Site Settings</a></li>
        <div class="divider"></div>
        <li><a href="../index.php" target="_blank">🌐 View Site</a></li>
        <li><a href="logout.php" class="danger">🚪 Logout</a></li>
    </ul>
</div>

<!-- ── Notification Toast ── -->
<div id="notif-toast">
    <button class="notif-close" onclick="dismissNotif()">✕</button>
    <div class="notif-title">🛒 New Order Received!</div>
    <div class="notif-body" id="notif-body">A customer just placed an order.</div>
</div>

<!-- ── Main Content ── -->
<div class="admin-main">
    <h1 style="margin-bottom: 6px;">Dashboard Overview</h1>
    <p style="color:#888; margin-bottom:28px; font-size:0.9rem;">Welcome back, Admin</p>

    <?php if (!empty($out_of_stock)): ?>
    <div style="background:#fde8e8;border-left:4px solid #e74c3c;border-radius:12px;padding:16px 20px;margin-bottom:18px;display:flex;align-items:flex-start;gap:14px;">
        <span style="font-size:1.4rem;">🚨</span>
        <div>
            <strong style="display:block;font-size:0.95rem;color:#c0392b;margin-bottom:3px;">Out of Stock Alert!</strong>
            <span style="font-size:0.83rem;color:#555;">
                <?php echo implode(', ', array_column($out_of_stock, 'name')); ?> — restock immediately!
            </span>
            <a href="stock.php" style="display:inline-block;margin-top:8px;font-size:0.82rem;font-weight:600;color:#e74c3c;text-decoration:none;">→ Go to Stock Management</a>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($low_stock)): ?>
    <div style="background:#fff8e1;border-left:4px solid #f39c12;border-radius:12px;padding:16px 20px;margin-bottom:18px;display:flex;align-items:flex-start;gap:14px;">
        <span style="font-size:1.4rem;">⚠️</span>
        <div>
            <strong style="display:block;font-size:0.95rem;color:#856404;margin-bottom:3px;">Low Stock Warning</strong>
            <span style="font-size:0.83rem;color:#555;">
                <?php foreach($low_stock as $ls) echo htmlspecialchars($ls['name']) . ' (' . $ls['stock'] . ' left), '; ?>
            </span>
            <a href="stock.php" style="display:inline-block;margin-top:8px;font-size:0.82rem;font-weight:600;color:#f39c12;text-decoration:none;">→ Go to Stock Management</a>
        </div>
    </div>
    <?php endif; ?>

    <?php if (isset($success)): ?>
        <div style="background:#e1f7e7;color:#2ecc71;padding:15px;border-radius:10px;margin-bottom:20px;"><?php echo $success; ?></div>
    <?php endif; ?>

    <!-- Stats -->
    <div class="stats-row">
        <div class="stat-card">
            <div class="label">Total Orders</div>
            <div class="value"><?php echo $total_orders; ?></div>
        </div>
        <div class="stat-card">
            <div class="label">Total Revenue</div>
            <div class="value green">Rs. <?php echo number_format($total_revenue, 2); ?></div>
        </div>
        <div class="stat-card">
            <div class="label">Products</div>
            <div class="value"><?php echo count($products); ?></div>
        </div>
    </div>

    <!-- Orders Table -->
    <div class="card">
        <h3>📋 Customer Orders</h3>
        <?php if (empty($orders)): ?>
            <p style="color:#aaa;text-align:center;padding:30px 0;">No orders yet.</p>
        <?php else: ?>
        <table class="orders-table">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Customer Details</th>
                    <th>Items Ordered</th>
                    <th>Payment</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Date & Time</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orders as $o): ?>
                <tr>
                    <td><strong>#<?php echo $o['id']; ?></strong></td>
                    <td>
                        <div class="customer-name"><?php echo htmlspecialchars($o['customer_name']); ?></div>
                        <?php if (!empty($o['customer_mobile'])): ?>
                        <div class="customer-detail">📞 <?php echo htmlspecialchars($o['customer_mobile']); ?></div>
                        <?php elseif (!empty($o['customer_email'])): ?>
                        <div class="customer-detail">📞 <?php echo htmlspecialchars($o['customer_email']); ?></div>
                        <?php endif; ?>
                        <?php if (!empty($o['customer_address'])): ?>
                        <div class="customer-detail">
                            📍 
                            <?php if (!empty($o['google_maps_link'])): ?>
                                <a href="<?php echo htmlspecialchars($o['google_maps_link']); ?>" target="_blank" style="color: #3498db; text-decoration: underline; font-weight: 500;">
                                    <?php echo htmlspecialchars($o['customer_address']); ?>
                                </a>
                            <?php else: ?>
                                <?php echo htmlspecialchars($o['customer_address']); ?>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($o['google_maps_link'])): ?>
                        <div class="customer-detail" style="margin-top: 4px;">
                            🗺️ <a href="<?php echo htmlspecialchars($o['google_maps_link']); ?>" target="_blank" style="color: #2ecc71; font-weight: 600; text-decoration: none;">View Location on Map</a>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td style="min-width: 260px;">
                        <?php if (isset($order_items[$o['id']])): ?>
                            <div style="display: flex; flex-direction: column; gap: 10px;">
                                <?php foreach ($order_items[$o['id']] as $item): ?>
                                    <?php 
                                        $img = !empty($item['variant_image']) ? $item['variant_image'] : $item['product_image'];
                                        if (empty($img)) {
                                            $img = 'placeholder.png';
                                        }
                                    ?>
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <img src="../assets/images/<?php echo htmlspecialchars($img); ?>" 
                                             alt="<?php echo htmlspecialchars($item['product_name']); ?>" 
                                             style="width: 45px; height: 45px; object-fit: cover; border-radius: 8px; border: 1.5px solid #eee; flex-shrink: 0; box-shadow: 0 2px 5px rgba(0,0,0,0.05);">
                                        <div style="line-height: 1.35;">
                                            <div style="font-weight: 600; color: #1e272e; font-size: 0.88rem;">
                                                <?php echo htmlspecialchars($item['product_name']); ?>
                                            </div>
                                            <div style="font-size: 0.76rem; color: #666; margin-top: 2px;">
                                                <?php if (!empty($item['variant_name'])): ?>
                                                    <span style="background: #f1f2f6; padding: 2px 6px; border-radius: 4px; font-weight: 600; font-size: 0.7rem; color: #2c3e50; margin-right: 4px;">
                                                        <?php echo htmlspecialchars($item['variant_name']); ?>
                                                    </span>
                                                <?php endif; ?>
                                                Qty: <strong><?php echo htmlspecialchars($item['quantity']); ?></strong> @ Rs. <?php echo number_format($item['price'], 2); ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <span style="color: #aaa; font-style: italic;">No items found</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php
                            $pm = $o['payment_method'] ?? 'cash_on_delivery';
                            if ($pm === 'credit_debit_card') {
                                echo '<span class="badge badge-card">💳 Card</span>';
                            } else {
                                echo '<span class="badge badge-cod">💵 Cash on Delivery</span>';
                            }
                        ?>
                    </td>
                    <td><strong>Rs. <?php echo number_format($o['total_amount'], 2); ?></strong></td>
                    <td>
                        <?php
                            $status = $o['status'];
                            if ($status === 'Done')        $cls = 'badge-done';
                            elseif ($status === 'Paid')    $cls = 'badge-paid';
                            else                           $cls = 'badge-pending';
                            echo "<span class=\"badge $cls\">$status</span>";
                        ?>
                    </td>
                    <td style="white-space:nowrap;color:#777;"><?php echo date('M d, Y H:i', strtotime($o['created_at'])); ?></td>
                    <td>
                        <?php if ($o['status'] !== 'Done'): ?>
                        <form method="POST" style="margin:0;">
                            <input type="hidden" name="order_id" value="<?php echo $o['id']; ?>">
                            <button type="submit" name="mark_done"
                                style="background:#2ecc71;color:white;border:none;padding:6px 14px;border-radius:8px;font-size:0.82rem;font-weight:600;cursor:pointer;transition:background 0.2s;"
                                onmouseover="this.style.background='#27ae60'" onmouseout="this.style.background='#2ecc71'"
                                onclick="return confirm('Mark order #<?php echo $o['id']; ?> as Done?')">
                                ✓ Done
                            </button>
                        </form>
                        <?php else: ?>
                        <button disabled
                            style="background:#ccc;color:#888;border:none;padding:6px 14px;border-radius:8px;font-size:0.82rem;font-weight:600;cursor:not-allowed;opacity:0.65;">
                            ✓ Done
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <!-- Manage Products -->
    <div class="card">
        <h3>🛠 Manage Product Prices</h3>
        <table class="orders-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Base Price</th>
                    <th>Update Price</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): ?>
                <tr>
                    <td><?php echo htmlspecialchars($p['name']); ?></td>
                    <td>Rs. <?php echo number_format($p['base_price'], 2); ?></td>
                    <td>
                        <form method="POST" style="display:flex;gap:10px;align-items:center;">
                            <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                            <input type="number" step="0.01" name="new_price" placeholder="New price"
                                   required style="padding:6px 10px;border:1px solid #ddd;border-radius:6px;width:110px;">
                            <button type="submit" name="update_price" class="btn btn-primary"
                                    style="padding:6px 16px;font-size:0.82rem;">Update</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ── New Order Notification Script ── -->
<script>
(function () {
    // Store the latest known order ID in sessionStorage so we survive page refreshes
    var knownId = parseInt(sessionStorage.getItem('knownOrderId') || '<?php echo !empty($orders) ? $orders[0]["id"] : 0; ?>', 10);

    function dismissNotif() {
        var toast = document.getElementById('notif-toast');
        toast.style.animation = 'slideOut 0.4s ease forwards';
        setTimeout(function () { toast.style.display = 'none'; toast.style.animation = ''; }, 400);
        document.getElementById('new-order-dot').style.display = 'none';
    }
    window.dismissNotif = dismissNotif;

    function showNotif(order) {
        var body = 'Customer: <strong>' + order.customer_name + '</strong><br>' +
                   'Amount: <strong>$' + parseFloat(order.total_amount).toFixed(2) + '</strong><br>' +
                   '<small style="color:rgba(255,255,255,0.5);">' + order.created_at + '</small>';
        document.getElementById('notif-body').innerHTML = body;
        var toast = document.getElementById('notif-toast');
        toast.style.display = 'block';
        toast.style.animation = 'slideIn 0.4s ease';

        document.getElementById('new-order-dot').style.display = 'inline-block';

        // Play a subtle beep via Web Audio API
        try {
            var ctx = new (window.AudioContext || window.webkitAudioContext)();
            var osc = ctx.createOscillator();
            var gain = ctx.createGain();
            osc.connect(gain); gain.connect(ctx.destination);
            osc.type = 'sine'; osc.frequency.value = 880;
            gain.gain.setValueAtTime(0.3, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.6);
            osc.start(); osc.stop(ctx.currentTime + 0.6);
        } catch(e) {}

        // Auto-dismiss after 8 seconds
        setTimeout(dismissNotif, 8000);
    }

    function poll() {
        fetch('latest_order.php')
            .then(function(r){ return r.json(); })
            .then(function(data) {
                if (data && data.id && data.id > knownId) {
                    knownId = data.id;
                    sessionStorage.setItem('knownOrderId', knownId);
                    showNotif(data);
                    // Reload table after a short delay so new order appears
                    setTimeout(function(){ location.reload(); }, 9000);
                }
            })
            .catch(function(){}) // silent fail
            .finally(function(){ setTimeout(poll, 5000); }); // poll every 5 seconds
    }

    // Start polling after 5 seconds
    setTimeout(poll, 5000);
})();
</script>
</body>
</html>
