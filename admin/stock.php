<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

require_once '../includes/db.php';

$success = '';
$error   = '';

// Handle stock update
if (isset($_POST['update_stock'])) {
    $pid   = (int)$_POST['product_id'];
    $stock = max(0, (int)$_POST['stock']);
    $pdo->prepare("UPDATE products SET stock = ? WHERE id = ?")->execute([$stock, $pid]);
    $success = "Stock updated successfully!";
}

// Handle bulk stock reset (add to existing)
if (isset($_POST['add_stock'])) {
    $pid = (int)$_POST['product_id'];
    $add = max(0, (int)$_POST['add_amount']);
    $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?")->execute([$add, $pid]);
    $success = "Stock added successfully!";
}

$products = $pdo->query("SELECT * FROM products ORDER BY name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Stock Management | Concrete Workshop Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { display: flex; font-family: 'Inter', sans-serif; background: #f4f6f8; margin: 0; }

        /* Sidebar */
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

        .admin-main { margin-left: 260px; padding: 40px; width: 100%; min-height: 100vh; }

        .card { background: white; padding: 28px; border-radius: 15px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); margin-bottom: 30px; }

        /* Stock table */
        .stock-table { width: 100%; border-collapse: collapse; font-size: 0.9rem; }
        .stock-table th {
            background: #f8f9fa; padding: 13px 16px;
            text-align: left; font-weight: 600; color: #555;
            border-bottom: 2px solid #eee;
        }
        .stock-table td { padding: 16px 16px; border-bottom: 1px solid #f0f0f0; vertical-align: middle; }
        .stock-table tr:last-child td { border-bottom: none; }
        .stock-table tr:hover td { background: #fafafa; }

        /* Stock level bar */
        .stock-bar-wrap { display: flex; align-items: center; gap: 12px; }
        .stock-bar { flex: 1; height: 8px; background: #eee; border-radius: 99px; overflow: hidden; max-width: 160px; }
        .stock-bar-fill { height: 100%; border-radius: 99px; transition: width 0.4s; }
        .stock-num { font-size: 1.1rem; font-weight: 700; min-width: 36px; }

        /* Badges */
        .badge { padding: 4px 11px; border-radius: 20px; font-size: 0.78rem; font-weight: 600; display: inline-block; white-space: nowrap; }
        .badge-out   { background: #fde8e8; color: #c0392b; }
        .badge-low   { background: #fff3cd; color: #856404; }
        .badge-ok    { background: #e1f7e7; color: #1a7a40; }

        /* Alert banner */
        .alert-banner {
            border-radius: 12px; padding: 16px 20px;
            display: flex; align-items: flex-start; gap: 14px; margin-bottom: 24px;
        }
        .alert-danger  { background: #fde8e8; border-left: 4px solid #e74c3c; }
        .alert-warning { background: #fff8e1; border-left: 4px solid #f39c12; }
        .alert-success { background: #e1f7e7; border-left: 4px solid #2ecc71; }
        .alert-banner .icon { font-size: 1.4rem; line-height: 1; }
        .alert-banner .text strong { display: block; font-size: 0.95rem; margin-bottom: 3px; }
        .alert-banner .text span  { font-size: 0.83rem; color: #555; }

        /* Inline form */
        .form-row { display: flex; gap: 8px; align-items: center; }
        .form-row input[type="number"] {
            width: 80px; padding: 7px 10px; border: 1.5px solid #ddd;
            border-radius: 8px; font-size: 0.88rem;
        }
        .form-row input[type="number"]:focus { border-color: #f1c40f; outline: none; }
        .btn-set  { background:#1e272e; color:white; border:none; padding:7px 14px; border-radius:8px; font-size:0.82rem; font-weight:600; cursor:pointer; transition:background 0.2s; }
        .btn-set:hover  { background:#2c3e50; }
        .btn-add  { background:#2ecc71; color:white; border:none; padding:7px 14px; border-radius:8px; font-size:0.82rem; font-weight:600; cursor:pointer; transition:background 0.2s; }
        .btn-add:hover  { background:#27ae60; }

        /* Summary cards */
        .summary-row { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px,1fr)); gap: 18px; margin-bottom: 28px; }
        .sum-card { background:white; border-radius:12px; padding:18px 20px; box-shadow:0 4px 20px rgba(0,0,0,0.06); }
        .sum-card .lbl { font-size:0.75rem; color:#888; font-weight:600; text-transform:uppercase; letter-spacing:.5px; margin-bottom:6px; }
        .sum-card .val { font-size:1.7rem; font-weight:700; }
    </style>
</head>
<body>

<!-- Sidebar -->
<div class="admin-sidebar">
    <h2>🏗 Workshop Admin</h2>
    <p class="sidebar-subtitle">Concrete Works CMS</p>
    <ul class="sidebar-nav">
        <li><a href="index.php">📊 Dashboard</a></li>
        <li><a href="products.php">📦 Manage Products</a></li>
        <li><a href="stock.php" class="active">📈 Stock Management</a></li>
        <li><a href="settings.php">⚙️ Site Settings</a></li>
        <div class="divider"></div>
        <li><a href="../index.php" target="_blank">🌐 View Site</a></li>
        <li><a href="logout.php" class="danger">🚪 Logout</a></li>
    </ul>
</div>

<!-- Main -->
<div class="admin-main">
    <h1 style="margin-bottom:6px;">📈 Stock Management</h1>
    <p style="color:#888;margin-bottom:28px;font-size:0.9rem;">Set and monitor product stock levels</p>

    <?php if ($success): ?>
    <div class="alert-banner alert-success">
        <div class="icon">✅</div>
        <div class="text"><strong><?php echo $success; ?></strong></div>
    </div>
    <?php endif; ?>

    <?php
        $out_of_stock = array_filter($products, fn($p) => (int)$p['stock'] === 0);
        $low_stock    = array_filter($products, fn($p) => (int)$p['stock'] > 0 && (int)$p['stock'] <= 10);
        $total_stock  = array_sum(array_column($products, 'stock'));
    ?>

    <!-- Alert banners -->
    <?php if (!empty($out_of_stock)): ?>
    <div class="alert-banner alert-danger">
        <div class="icon">🚨</div>
        <div class="text">
            <strong>Out of Stock Alert!</strong>
            <span><?php foreach($out_of_stock as $p) echo htmlspecialchars($p['name']) . ', '; ?> — restock immediately!</span>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($low_stock)): ?>
    <div class="alert-banner alert-warning">
        <div class="icon">⚠️</div>
        <div class="text">
            <strong>Low Stock Warning</strong>
            <span><?php foreach($low_stock as $p) echo htmlspecialchars($p['name']) . ' (' . $p['stock'] . ' left), '; ?></span>
        </div>
    </div>
    <?php endif; ?>

    <!-- Summary -->
    <div class="summary-row">
        <div class="sum-card">
            <div class="lbl">Total Products</div>
            <div class="val"><?php echo count($products); ?></div>
        </div>
        <div class="sum-card">
            <div class="lbl">Total Stock Units</div>
            <div class="val" style="color:#2ecc71;"><?php echo $total_stock; ?></div>
        </div>
        <div class="sum-card">
            <div class="lbl">Out of Stock</div>
            <div class="val" style="color:#e74c3c;"><?php echo count($out_of_stock); ?></div>
        </div>
        <div class="sum-card">
            <div class="lbl">Low Stock (≤10)</div>
            <div class="val" style="color:#f39c12;"><?php echo count($low_stock); ?></div>
        </div>
    </div>

    <!-- Stock Table -->
    <div class="card">
        <h3 style="margin:0 0 20px;">Product Stock Levels</h3>
        <table class="stock-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Current Stock</th>
                    <th>Status</th>
                    <th>Set Stock</th>
                    <th>Add to Stock</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($products as $p):
                $stock = (int)$p['stock'];
                $max   = max($stock, 100);
                $pct   = $max > 0 ? min(100, round($stock / $max * 100)) : 0;

                if ($stock === 0) {
                    $bar_color = '#e74c3c'; $badge_cls = 'badge-out'; $badge_txt = '🚨 Out of Stock';
                } elseif ($stock <= 10) {
                    $bar_color = '#f39c12'; $badge_cls = 'badge-low'; $badge_txt = '⚠️ Low Stock';
                } else {
                    $bar_color = '#2ecc71'; $badge_cls = 'badge-ok';  $badge_txt = '✅ In Stock';
                }
            ?>
            <tr>
                <td><strong><?php echo htmlspecialchars($p['name']); ?></strong></td>
                <td>
                    <div class="stock-bar-wrap">
                        <div class="stock-bar">
                            <div class="stock-bar-fill" style="width:<?php echo $pct; ?>%; background:<?php echo $bar_color; ?>;"></div>
                        </div>
                        <span class="stock-num" style="color:<?php echo $bar_color; ?>;"><?php echo $stock; ?></span>
                    </div>
                </td>
                <td><span class="badge <?php echo $badge_cls; ?>"><?php echo $badge_txt; ?></span></td>

                <!-- Set absolute stock -->
                <td>
                    <form method="POST" class="form-row">
                        <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                        <input type="number" name="stock" min="0" placeholder="e.g. 50"
                               value="<?php echo $stock; ?>" required>
                        <button type="submit" name="update_stock" class="btn-set">Set</button>
                    </form>
                </td>

                <!-- Add to existing stock -->
                <td>
                    <form method="POST" class="form-row">
                        <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                        <input type="number" name="add_amount" min="1" placeholder="+qty" required>
                        <button type="submit" name="add_stock" class="btn-add">+ Add</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>
