<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

require_once '../includes/db.php';

$message = '';
$message_type = '';

if (isset($_SESSION['flash_message'])) {
    $message = $_SESSION['flash_message'];
    $message_type = $_SESSION['flash_message_type'] ?? 'success';
    unset($_SESSION['flash_message'], $_SESSION['flash_message_type']);
}

// ── Handle Delete Individual Secondary Image ───────────────────────────
if (isset($_GET['delete_sec_img']) && is_numeric($_GET['delete_sec_img'])) {
    $sec_img_id = intval($_GET['delete_sec_img']);
    $img_stmt = $pdo->prepare("SELECT image_url, product_id FROM product_images WHERE id = ?");
    $img_stmt->execute([$sec_img_id]);
    $sec_img = $img_stmt->fetch();
    if ($sec_img) {
        $img_path = __DIR__ . '/../assets/images/' . $sec_img['image_url'];
        if ($sec_img['image_url'] && file_exists($img_path)) {
            unlink($img_path);
        }
        $pdo->prepare("DELETE FROM product_images WHERE id = ?")->execute([$sec_img_id]);
        $_SESSION['flash_message'] = "Gallery image deleted successfully.";
        $_SESSION['flash_message_type'] = "success";
        header('Location: products.php?edit=' . $sec_img['product_id']);
        exit;
    }
}

// ── Handle Delete Product ──────────────────────────────────────────────
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    // Remove primary image file
    $img_stmt = $pdo->prepare("SELECT image_url FROM products WHERE id = ?");
    $img_stmt->execute([$del_id]);
    $img = $img_stmt->fetchColumn();
    $img_path = __DIR__ . '/../assets/images/' . $img;
    if ($img && file_exists($img_path)) {
        unlink($img_path);
    }
    // Remove secondary image files
    $sec_stmt = $pdo->prepare("SELECT image_url FROM product_images WHERE product_id = ?");
    $sec_stmt->execute([$del_id]);
    $sec_imgs = $sec_stmt->fetchAll(PDO::FETCH_COLUMN);
    foreach ($sec_imgs as $sec_img) {
        $sec_img_path = __DIR__ . '/../assets/images/' . $sec_img;
        if ($sec_img && file_exists($sec_img_path)) {
            unlink($sec_img_path);
        }
    }
    $pdo->prepare("DELETE FROM product_variants WHERE product_id = ?")->execute([$del_id]);
    $pdo->prepare("DELETE FROM product_images WHERE product_id = ?")->execute([$del_id]);
    $pdo->prepare("DELETE FROM products WHERE id = ?")->execute([$del_id]);
    $message = "Product deleted successfully.";
    $message_type = "success";
}

// ── Handle Add Product ─────────────────────────────────────────────────
if (isset($_POST['add_product'])) {
    $name = trim($_POST['name']);
    $desc = trim($_POST['description']);
    $price = floatval($_POST['base_price']);
    $category_id = intval($_POST['category_id']);
    $image_url = '';

    if (!empty($_FILES['image']['name'])) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($ext, $allowed)) {
            $filename = 'product_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $dest = __DIR__ . '/../assets/images/' . $filename;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                $image_url = $filename;
            }
        } else {
            $message = "Invalid image format. Allowed: jpg, jpeg, png, gif, webp.";
            $message_type = "error";
        }
    }

    if ($message_type !== 'error') {
        $stmt = $pdo->prepare("INSERT INTO products (category_id, name, description, image_url, base_price) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$category_id, $name, $desc, $image_url, $price]);
        $new_product_id = $pdo->lastInsertId();

        // Handle multiple secondary images upload
        if (!empty($_FILES['secondary_images']['name'][0])) {
            $files = $_FILES['secondary_images'];
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            for ($i = 0; $i < count($files['name']); $i++) {
                if ($files['error'][$i] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($files['name'][$i], PATHINFO_EXTENSION));
                    if (in_array($ext, $allowed)) {
                        $filename = 'product_sec_' . time() . '_' . rand(1000, 9999) . '_' . $i . '.' . $ext;
                        $dest = __DIR__ . '/../assets/images/' . $filename;
                        if (move_uploaded_file($files['tmp_name'][$i], $dest)) {
                            $sec_stmt = $pdo->prepare("INSERT INTO product_images (product_id, image_url) VALUES (?, ?)");
                            $sec_stmt->execute([$new_product_id, $filename]);
                        }
                    }
                }
            }
        }

        $message = "Product \"$name\" added successfully!";
        $message_type = "success";
    }
}

// ── Handle Edit Product ────────────────────────────────────────────────
if (isset($_POST['edit_product'])) {
    $edit_id = intval($_POST['product_id']);
    $name = trim($_POST['name']);
    $desc = trim($_POST['description']);
    $price = floatval($_POST['base_price']);
    $cat_id = intval($_POST['category_id']);
    $image_url = $_POST['current_image'];

    if (!empty($_FILES['image']['name'])) {
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($ext, $allowed)) {
            $filename = 'product_' . time() . '_' . rand(1000, 9999) . '.' . $ext;
            $dest = __DIR__ . '/../assets/images/' . $filename;
            if (move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
                // Delete old image
                $old_path = __DIR__ . '/../assets/images/' . $image_url;
                if ($image_url && file_exists($old_path))
                    unlink($old_path);
                $image_url = $filename;
            }
        } else {
            $message = "Invalid image format.";
            $message_type = "error";
        }
    }

    if ($message_type !== 'error') {
        $stmt = $pdo->prepare("UPDATE products SET category_id=?, name=?, description=?, image_url=?, base_price=? WHERE id=?");
        $stmt->execute([$cat_id, $name, $desc, $image_url, $price, $edit_id]);

        // Handle multiple secondary images upload
        if (!empty($_FILES['secondary_images']['name'][0])) {
            $files = $_FILES['secondary_images'];
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            for ($i = 0; $i < count($files['name']); $i++) {
                if ($files['error'][$i] === UPLOAD_ERR_OK) {
                    $ext = strtolower(pathinfo($files['name'][$i], PATHINFO_EXTENSION));
                    if (in_array($ext, $allowed)) {
                        $filename = 'product_sec_' . time() . '_' . rand(1000, 9999) . '_' . $i . '.' . $ext;
                        $dest = __DIR__ . '/../assets/images/' . $filename;
                        if (move_uploaded_file($files['tmp_name'][$i], $dest)) {
                            $sec_stmt = $pdo->prepare("INSERT INTO product_images (product_id, image_url) VALUES (?, ?)");
                            $sec_stmt->execute([$edit_id, $filename]);
                        }
                    }
                }
            }
        }

        $message = "Product \"$name\" updated successfully!";
        $message_type = "success";
    }
}

// ── Handle Variation Actions ───────────────────────────────────────────
if (isset($_POST['add_variant'])) {
    $product_id = intval($_POST['product_id']);
    $size_name = trim($_POST['size_name']);
    $price = floatval($_POST['price']);
    $image_url = trim($_POST['image_url'] ?? '');

    if (!empty($size_name)) {
        $stmt = $pdo->prepare("INSERT INTO product_variants (product_id, size_name, price, image_url) VALUES (?, ?, ?, ?)");
        $stmt->execute([$product_id, $size_name, $price, $image_url]);
        $_SESSION['flash_message'] = "Variation added successfully.";
        $_SESSION['flash_message_type'] = "success";
        header('Location: products.php?edit=' . $product_id);
        exit;
    }
}

if (isset($_POST['update_variants'])) {
    $product_id = intval($_POST['product_id']);
    $variants_data = $_POST['variants'] ?? [];

    foreach ($variants_data as $v_id => $data) {
        $size_name = trim($data['size_name']);
        $price = floatval($data['price']);
        $image_url = trim($data['image_url'] ?? '');

        if (!empty($size_name)) {
            $stmt = $pdo->prepare("UPDATE product_variants SET size_name = ?, price = ?, image_url = ? WHERE id = ? AND product_id = ?");
            $stmt->execute([$size_name, $price, $image_url, intval($v_id), $product_id]);
        }
    }
    $_SESSION['flash_message'] = "Variations updated successfully.";
    $_SESSION['flash_message_type'] = "success";
    header('Location: products.php?edit=' . $product_id);
    exit;
}

if (isset($_GET['delete_variant']) && is_numeric($_GET['delete_variant']) && isset($_GET['product_id']) && is_numeric($_GET['product_id'])) {
    $variant_id = intval($_GET['delete_variant']);
    $product_id = intval($_GET['product_id']);
    $pdo->prepare("DELETE FROM product_variants WHERE id = ? AND product_id = ?")->execute([$variant_id, $product_id]);
    $_SESSION['flash_message'] = "Variation deleted successfully.";
    $_SESSION['flash_message_type'] = "success";
    header('Location: products.php?edit=' . $product_id);
    exit;
}

// ── Fetch Data ─────────────────────────────────────────────────────────
$products = $pdo->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories ORDER BY id")->fetchAll();

// Edit mode — load product for editing
$edit_product = null;
$secondary_images = [];
$edit_variants = [];
if (isset($_GET['edit']) && is_numeric($_GET['edit'])) {
    $ep = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $ep->execute([intval($_GET['edit'])]);
    $edit_product = $ep->fetch();

    if ($edit_product) {
        $sec_stmt = $pdo->prepare("SELECT * FROM product_images WHERE product_id = ?");
        $sec_stmt->execute([$edit_product['id']]);
        $secondary_images = $sec_stmt->fetchAll();

        $variants_stmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = ?");
        $variants_stmt->execute([$edit_product['id']]);
        $edit_variants = $variants_stmt->fetchAll();
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products | Concrete Workshop Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            display: flex;
            font-family: 'SinhalaFont', 'Inter', sans-serif;
            background: #f4f6f8;
        }

        /* Sidebar */
        .admin-sidebar {
            background: linear-gradient(180deg, #1e272e 0%, #16213e 100%);
            color: white;
            height: 100vh;
            width: 260px;
            padding: 30px 20px;
            position: fixed;
            top: 0;
            left: 0;
            overflow-y: auto;
        }

        .admin-sidebar h2 {
            font-size: 1.2rem;
            font-weight: 700;
            letter-spacing: 1px;
            color: #f1c40f;
            margin-bottom: 10px;
        }

        .admin-sidebar .sidebar-subtitle {
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.4);
            margin-bottom: 40px;
        }

        .sidebar-nav {
            list-style: none;
        }

        .sidebar-nav li {
            margin-bottom: 5px;
        }

        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            border-radius: 10px;
            text-decoration: none;
            color: rgba(255, 255, 255, 0.65);
            font-weight: 500;
            font-size: 0.9rem;
            transition: all 0.2s;
        }

        .sidebar-nav a:hover,
        .sidebar-nav a.active {
            background: rgba(241, 196, 15, 0.15);
            color: #f1c40f;
        }

        .sidebar-nav .divider {
            height: 1px;
            background: rgba(255, 255, 255, 0.1);
            margin: 15px 0;
        }

        .sidebar-nav a.danger {
            color: rgba(255, 100, 100, 0.8);
        }

        .sidebar-nav a.danger:hover {
            background: rgba(255, 70, 70, 0.1);
            color: #ff6b6b;
        }

        /* Main Content */
        .admin-main {
            margin-left: 260px;
            padding: 40px;
            width: 100%;
            min-height: 100vh;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
        }

        .page-header h1 {
            font-size: 1.8rem;
            font-weight: 700;
        }

        /* Alert Messages */
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert-success {
            background: #e1f7e7;
            color: #27ae60;
            border: 1px solid #a9dfc0;
        }

        .alert-error {
            background: #fde8e8;
            color: #e74c3c;
            border: 1px solid #f5b7b1;
        }

        /* Cards */
        .card {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.06);
            margin-bottom: 30px;
            overflow: hidden;
        }

        .card-header {
            padding: 20px 25px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .card-header h3 {
            font-size: 1.1rem;
            font-weight: 700;
        }

        .card-body {
            padding: 25px;
        }

        /* Table */
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            text-align: left;
            padding: 12px 16px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #888;
            background: #fafafa;
            border-bottom: 2px solid #f0f0f0;
        }

        .data-table td {
            padding: 14px 16px;
            border-bottom: 1px solid #f5f5f5;
            vertical-align: middle;
        }

        .data-table tr:last-child td {
            border-bottom: none;
        }

        .data-table tr:hover td {
            background: #fafcff;
        }

        .product-thumb {
            width: 60px;
            height: 50px;
            object-fit: cover;
            border-radius: 8px;
        }

        .product-thumb-placeholder {
            width: 60px;
            height: 50px;
            background: #eee;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #aaa;
            font-size: 0.7rem;
        }

        /* Badges */
        .badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .badge-cylinder {
            background: #e8f4fd;
            color: #2980b9;
        }

        .badge-block {
            background: #fef9e7;
            color: #d4a017;
        }

        .badge-decorative {
            background: #f0e6ff;
            color: #8e44ad;
        }

        /* Action Buttons */
        .btn-sm {
            padding: 6px 14px;
            font-size: 0.8rem;
            border-radius: 7px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.2s;
            display: inline-block;
            text-decoration: none;
        }

        .btn-edit {
            background: #eaf4ff;
            color: #2980b9;
        }

        .btn-edit:hover {
            background: #2980b9;
            color: white;
        }

        .btn-delete {
            background: #fdecea;
            color: #e74c3c;
        }

        .btn-delete:hover {
            background: #e74c3c;
            color: white;
        }

        .btn-add {
            background: #f1c40f;
            color: #000;
            padding: 10px 22px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 0.9rem;
            border: none;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }

        .btn-add:hover {
            background: #d4ac0d;
            transform: translateY(-1px);
        }

        .btn-save {
            background: #27ae60;
            color: white;
            padding: 12px 28px;
            border-radius: 10px;
            font-weight: 700;
            border: none;
            cursor: pointer;
            font-size: 0.95rem;
            transition: all 0.2s;
        }

        .btn-save:hover {
            background: #1e8449;
        }

        .btn-cancel {
            background: #ecf0f1;
            color: #555;
            padding: 12px 22px;
            border-radius: 10px;
            font-weight: 600;
            border: none;
            cursor: pointer;
            font-size: 0.95rem;
            text-decoration: none;
            transition: all 0.2s;
        }

        /* Form */
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-grid .full-width {
            grid-column: 1 / -1;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .form-group label {
            font-weight: 600;
            font-size: 0.85rem;
            color: #444;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            padding: 10px 14px;
            border: 1.5px solid #e0e0e0;
            border-radius: 9px;
            font-family: 'SinhalaFont', 'Inter', sans-serif;
            font-size: 0.9rem;
            color: #333;
            transition: border-color 0.2s;
            outline: none;
            background: #fff;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #f1c40f;
            box-shadow: 0 0 0 3px rgba(241, 196, 15, 0.15);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 90px;
        }

        /* Image Preview */
        .image-preview-wrap {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-top: 8px;
        }

        .current-img-preview {
            width: 80px;
            height: 70px;
            object-fit: cover;
            border-radius: 10px;
            border: 2px solid #eee;
        }

        .image-preview-label {
            font-size: 0.78rem;
            color: #888;
        }

        /* Form actions */
        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 25px;
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #aaa;
        }

        .empty-state p {
            font-size: 1rem;
            margin-top: 10px;
        }
    </style>
</head>

<body>

    <!-- Sidebar -->
    <div class="admin-sidebar">
        <h2>🏗 Workshop Admin</h2>
        <p class="sidebar-subtitle">Concrete Works CMS</p>
        <ul class="sidebar-nav">
            <li><a href="index.php">📊 Dashboard</a></li>
            <li><a href="products.php" class="active">📦 Manage Products</a></li>
            <li><a href="stock.php">📈 Stock Management</a></li>
            <li><a href="settings.php">⚙️ Site Settings</a></li>
            <div class="divider"></div>
            <li><a href="../index.php" target="_blank">🌐 View Site</a></li>
            <li><a href="logout.php" class="danger">🚪 Logout</a></li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="admin-main">
        <div class="page-header">
            <h1>📦 Manage Products</h1>
            <a href="products.php?show_add=1" class="btn-add">+ Add New Product</a>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo $message_type === 'success' ? '✅' : '❌'; ?>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- ── ADD PRODUCT FORM ───────────────────────────────────────── -->
        <?php if (isset($_GET['show_add']) && !$edit_product): ?>
            <div class="card">
                <div class="card-header">
                    <h3>➕ Add New Product</h3>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Product Name *</label>
                                <input type="text" name="name" placeholder="e.g. Standard Concrete Block" required>
                            </div>
                            <div class="form-group">
                                <label>Category *</label>
                                <select name="category_id" required>
                                    <option value="">— Select Category —</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group full-width">
                                <label>Description</label>
                                <textarea name="description" placeholder="Describe the product..."></textarea>
                            </div>
                            <div class="form-group">
                                <label>Base Price (USD) *</label>
                                <input type="number" name="base_price" step="0.01" min="0" placeholder="0.00" required>
                            </div>
                            <div class="form-group">
                                <label>Primary / Cover Image</label>
                                <input type="file" name="image" accept="image/*">
                            </div>
                            <div class="form-group">
                                <label>Secondary / Gallery Images</label>
                                <input type="file" name="secondary_images[]" accept="image/*" multiple>
                                <span style="font-size: 0.75rem; color: #888;">Select one or more additional images.</span>
                            </div>
                        </div>
                        <div class="form-actions">
                            <button type="submit" name="add_product" class="btn-save">💾 Save Product</button>
                            <a href="products.php" class="btn-cancel">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- ── EDIT PRODUCT FORM ──────────────────────────────────────── -->
        <?php if ($edit_product): ?>
            <div class="card">
                <div class="card-header">
                    <h3>✏️ Edit Product: <?php echo htmlspecialchars($edit_product['name']); ?></h3>
                </div>
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="product_id" value="<?php echo $edit_product['id']; ?>">
                        <input type="hidden" name="current_image"
                            value="<?php echo htmlspecialchars($edit_product['image_url']); ?>">
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Product Name *</label>
                                <input type="text" name="name"
                                    value="<?php echo htmlspecialchars($edit_product['name']); ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Category *</label>
                                <select name="category_id" required>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" <?php echo $cat['id'] == $edit_product['category_id'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group full-width">
                                <label>Description</label>
                                <textarea
                                    name="description"><?php echo htmlspecialchars($edit_product['description']); ?></textarea>
                            </div>
                            <div class="form-group">
                                <label>Base Price (USD) *</label>
                                <input type="number" name="base_price" step="0.01" min="0"
                                    value="<?php echo $edit_product['base_price']; ?>" required>
                            </div>
                            <div class="form-group">
                                <label>Replace Cover Image</label>
                                <input type="file" name="image" accept="image/*">
                                <?php if ($edit_product['image_url']): ?>
                                    <div class="image-preview-wrap">
                                        <img src="../assets/images/<?php echo htmlspecialchars($edit_product['image_url']); ?>"
                                            class="current-img-preview" alt="Current image" onerror="this.style.display='none'">
                                        <span class="image-preview-label">Current cover image</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="form-group">
                                <label>Upload More Gallery Images</label>
                                <input type="file" name="secondary_images[]" accept="image/*" multiple>
                                <span style="font-size: 0.75rem; color: #888;">Select additional images to add to the
                                    gallery.</span>
                            </div>
                        </div>

                        <?php if (!empty($secondary_images)): ?>
                            <div style="margin-top: 25px; margin-bottom: 25px;">
                                <label
                                    style="font-weight: 600; font-size: 0.85rem; color: #444; display: block; margin-bottom: 10px;">Current
                                    Gallery Images</label>
                                <div style="display: flex; gap: 15px; flex-wrap: wrap;">
                                    <?php foreach ($secondary_images as $sec_img): ?>
                                        <div
                                            style="position: relative; width: 100px; height: 90px; border-radius: 10px; overflow: hidden; border: 1.5px solid #e0e0e0;">
                                            <img src="../assets/images/<?php echo htmlspecialchars($sec_img['image_url']); ?>"
                                                style="width: 100%; height: 100%; object-fit: cover;">
                                            <a href="products.php?delete_sec_img=<?php echo $sec_img['id']; ?>"
                                                onclick="return confirm('Remove this image from the gallery?')"
                                                style="position: absolute; top: 5px; right: 5px; background: rgba(231,76,60,0.9); color: white; border-radius: 50%; width: 22px; height: 22px; display: flex; align-items: center; justify-content: center; text-decoration: none; font-size: 0.75rem; font-weight: bold; box-shadow: 0 2px 5px rgba(0,0,0,0.2);">
                                                ✕
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="form-actions">
                            <button type="submit" name="edit_product" class="btn-save">💾 Save Changes</button>
                            <a href="products.php" class="btn-cancel">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- ── MANAGE VARIATIONS CARD ─────────────────────────────────── -->
            <div class="card" style="margin-top: 30px;">
                <div class="card-header">
                    <h3>📏 Manage Sizes & Variations for "<?php echo htmlspecialchars($edit_product['name']); ?>"</h3>
                </div>
                <div class="card-body">

                    <!-- Existing Variations Form -->
                    <?php if (!empty($edit_variants)): ?>
                        <form method="POST" style="margin-bottom: 30px;">
                            <input type="hidden" name="product_id" value="<?php echo $edit_product['id']; ?>">
                            <table class="data-table" style="margin-bottom: 20px;">
                                <thead>
                                    <tr>
                                        <th>Size / Variation Name</th>
                                        <th>Price (Rs.)</th>
                                        <th>Linked Image</th>
                                        <th style="width: 100px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($edit_variants as $v): ?>
                                        <tr>
                                            <td>
                                                <input type="text" name="variants[<?php echo $v['id']; ?>][size_name]"
                                                    value="<?php echo htmlspecialchars($v['size_name']); ?>" required
                                                    style="width: 100%; padding: 8px 12px; border: 1.5px solid #e0e0e0; border-radius: 6px;">
                                            </td>
                                            <td>
                                                <input type="number" step="0.01" min="0"
                                                    name="variants[<?php echo $v['id']; ?>][price]"
                                                    value="<?php echo $v['price']; ?>" required
                                                    style="width: 100%; padding: 8px 12px; border: 1.5px solid #e0e0e0; border-radius: 6px;">
                                            </td>
                                            <td>
                                                <select name="variants[<?php echo $v['id']; ?>][image_url]"
                                                    style="width: 100%; padding: 8px 12px; border: 1.5px solid #e0e0e0; border-radius: 6px; background: white;">
                                                    <option value="">— No Image (Default Cover) —</option>
                                                    <?php if ($edit_product['image_url']): ?>
                                                        <option value="<?php echo htmlspecialchars($edit_product['image_url']); ?>"
                                                            <?php echo $v['image_url'] === $edit_product['image_url'] ? 'selected' : ''; ?>>
                                                            🖼️ Cover: <?php echo htmlspecialchars($edit_product['image_url']); ?>
                                                        </option>
                                                    <?php endif; ?>
                                                    <?php foreach ($secondary_images as $sec): ?>
                                                        <option value="<?php echo htmlspecialchars($sec['image_url']); ?>" <?php echo $v['image_url'] === $sec['image_url'] ? 'selected' : ''; ?>>
                                                            🖼️ Gallery: <?php echo htmlspecialchars($sec['image_url']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </td>
                                            <td>
                                                <a href="products.php?delete_variant=<?php echo $v['id']; ?>&product_id=<?php echo $edit_product['id']; ?>"
                                                    class="btn-sm btn-delete"
                                                    onclick="return confirm('Delete variant \'<?php echo addslashes($v['size_name']); ?>\'?')">
                                                    ✕ Delete
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                            <button type="submit" name="update_variants" class="btn-save"
                                style="padding: 10px 20px; font-size: 0.9rem;">💾 Save Variations</button>
                        </form>
                    <?php else: ?>
                        <p style="color: #888; font-style: italic; margin-bottom: 30px;">No variations added to this product
                            yet. Add one below!</p>
                    <?php endif; ?>

                    <!-- Add New Variation Section -->
                    <hr style="border: 0; border-top: 1px solid #eee; margin: 30px 0;">
                    <h4 style="margin-bottom: 15px; font-size: 1rem; font-weight: 600;">➕ Add New Variation</h4>
                    <form method="POST">
                        <input type="hidden" name="product_id" value="<?php echo $edit_product['id']; ?>">
                        <div style="display: grid; grid-template-columns: 2fr 1fr 2fr auto; gap: 15px; align-items: end;">
                            <div class="form-group" style="margin: 0;">
                                <label>Size / Variation Name *</label>
                                <input type="text" name="size_name" placeholder="e.g. Large / 10kg" required
                                    style="padding: 8px 12px;">
                            </div>
                            <div class="form-group" style="margin: 0;">
                                <label>Price (Rs.) *</label>
                                <input type="number" step="0.01" min="0" name="price" placeholder="0.00" required
                                    style="padding: 8px 12px;">
                            </div>
                            <div class="form-group" style="margin: 0;">
                                <label>Link to Image</label>
                                <select name="image_url" style="padding: 8px 12px; background: white;">
                                    <option value="">— No Image (Default Cover) —</option>
                                    <?php if ($edit_product['image_url']): ?>
                                        <option value="<?php echo htmlspecialchars($edit_product['image_url']); ?>">
                                            🖼️ Cover: <?php echo htmlspecialchars($edit_product['image_url']); ?>
                                        </option>
                                    <?php endif; ?>
                                    <?php foreach ($secondary_images as $sec): ?>
                                        <option value="<?php echo htmlspecialchars($sec['image_url']); ?>">
                                            🖼️ Gallery: <?php echo htmlspecialchars($sec['image_url']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <button type="submit" name="add_variant" class="btn-add"
                                style="margin: 0; padding: 10px 20px; font-size: 0.9rem;">＋ Add Variant</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <!-- ── PRODUCT LIST ───────────────────────────────────────────── -->
        <div class="card">
            <div class="card-header">
                <h3>All Products (<?php echo count($products); ?>)</h3>
            </div>
            <?php if (empty($products)): ?>
                <div class="empty-state">
                    <div style="font-size: 3rem;">📦</div>
                    <p>No products yet. Click <strong>Add New Product</strong> to get started.</p>
                </div>
            <?php else: ?>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Product Name</th>
                            <th>Category</th>
                            <th>Base Price</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                            <tr>
                                <td>
                                    <?php if ($p['image_url']): ?>
                                        <img src="../assets/images/<?php echo htmlspecialchars($p['image_url']); ?>"
                                            class="product-thumb" alt="<?php echo htmlspecialchars($p['name']); ?>"
                                            onerror="this.style.display='none'">
                                    <?php else: ?>
                                        <div class="product-thumb-placeholder">No img</div>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?php echo htmlspecialchars($p['name']); ?></strong></td>
                                <td>
                                    <?php
                                    $cat_lower = strtolower($p['category_name'] ?? '');
$badge_class = str_contains($cat_lower, 'cylinder') ? 'badge-cylinder'
    : (str_contains($cat_lower, 'block') ? 'badge-block'
    : (str_contains($cat_lower, 'sphere') ? 'badge-sphere'
    : (str_contains($cat_lower, 'cone') ? 'badge-cone'
    : 'badge-decorative')));
    ?>
                                    <span
                                        class="badge <?php echo $badge_class; ?>"><?php echo htmlspecialchars($p['category_name'] ?? '—'); ?></span>
                                </td>
                                <td><strong>Rs. <?php echo number_format($p['base_price'], 2); ?></strong></td>
                                <td style="display: flex; gap: 8px; align-items: center;">
                                    <a href="products.php?edit=<?php echo $p['id']; ?>" class="btn-sm btn-edit">✏️ Edit</a>
                                    <a href="products.php?delete=<?php echo $p['id']; ?>" class="btn-sm btn-delete"
                                        onclick="return confirm('Are you sure you want to delete \'<?php echo addslashes($p['name']); ?>\'? This cannot be undone.')">
                                        🗑️ Delete
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>

</body>

</html>