<?php
session_start();
if (!isset($_SESSION['admin_logged_in'])) {
    header('Location: login.php');
    exit;
}

require_once '../includes/db.php';
require_once '../includes/settings.php';

// Seed defaults for any missing keys on first visit
seed_default_settings($pdo);

$message = '';
$message_type = '';

// ── Handle Save ────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['section'])) {
    $section = $_POST['section'];

    // Text fields — save all posted non-file, non-section fields
    $skip = ['section', 'MAX_FILE_SIZE'];
    foreach ($_POST as $key => $value) {
        if (!in_array($key, $skip)) {
            save_setting($pdo, $key, trim($value));
        }
    }

    // Handle file uploads
    $uploadFields = [
        'logo_upload' => 'logo_url',
        'hero_bg_upload' => 'hero_bg_image',
        'hero_logo_upload' => 'hero_logo',
        'features_photo_upload' => 'features_photo'
    ];
    foreach ($uploadFields as $fileField => $settingKey) {
        if (!empty($_FILES[$fileField]['name'])) {
            $ext     = strtolower(pathinfo($_FILES[$fileField]['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','gif','webp','svg'];
            if (in_array($ext, $allowed)) {
                $filename = $settingKey . '_' . time() . '.' . $ext;
                $dest     = __DIR__ . '/../assets/images/' . $filename;
                if (move_uploaded_file($_FILES[$fileField]['tmp_name'], $dest)) {
                    save_setting($pdo, $settingKey, $filename);
                }
            }
        }
    }

    $message = '✅ ' . ucfirst($section) . ' settings saved successfully!';
    $message_type = 'success';
}

// Reload all settings after save
$S = get_all_settings($pdo);
function s(array $S, string $key, string $default = ''): string {
    return htmlspecialchars($S[$key] ?? $default);
}

$active_tab = $_GET['tab'] ?? 'branding';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Site Settings | Concrete Workshop Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { display: flex; font-family: 'SinhalaFont', 'Inter', sans-serif; background: #f4f6f8; margin: 0; }

        /* ── Sidebar ── */
        .admin-sidebar {
            background: linear-gradient(180deg, #1e272e 0%, #16213e 100%);
            color: white; height: 100vh; width: 260px;
            padding: 30px 20px; position: fixed; top: 0; left: 0; overflow-y: auto;
        }
        .admin-sidebar h2 { font-size: 1.2rem; font-weight: 700; letter-spacing: 1px; color: #f1c40f; margin-bottom: 5px; }
        .sidebar-subtitle { font-size: 0.75rem; color: rgba(255,255,255,0.4); margin-bottom: 40px; }
        .sidebar-nav { list-style: none; padding: 0; }
        .sidebar-nav li { margin-bottom: 5px; }
        .sidebar-nav a {
            display: flex; align-items: center; gap: 12px;
            padding: 12px 16px; border-radius: 10px; text-decoration: none;
            color: rgba(255,255,255,0.65); font-weight: 500; font-size: 0.9rem; transition: all 0.2s;
        }
        .sidebar-nav a:hover, .sidebar-nav a.active { background: rgba(241,196,15,0.15); color: #f1c40f; }
        .sidebar-divider { height: 1px; background: rgba(255,255,255,0.1); margin: 15px 0; }
        .sidebar-nav a.danger { color: rgba(255,100,100,0.8); }
        .sidebar-nav a.danger:hover { background: rgba(255,70,70,0.1); color: #ff6b6b; }

        /* ── Main ── */
        .admin-main { margin-left: 260px; padding: 40px; width: 100%; min-height: 100vh; }
        .page-header { margin-bottom: 30px; }
        .page-header h1 { font-size: 1.8rem; font-weight: 700; margin-bottom: 5px; }
        .page-header p { color: #888; font-size: 0.9rem; }

        /* ── Alert ── */
        .alert { padding: 14px 20px; border-radius: 10px; margin-bottom: 25px; font-weight: 500; }
        .alert-success { background: #e1f7e7; color: #27ae60; border: 1px solid #a9dfc0; }
        .alert-error   { background: #fde8e8; color: #e74c3c; border: 1px solid #f5b7b1; }

        /* ── Tab Nav ── */
        .tab-nav {
            display: flex; gap: 5px; margin-bottom: 30px;
            background: white; padding: 8px; border-radius: 14px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.06); width: fit-content;
        }
        .tab-nav a {
            padding: 10px 20px; border-radius: 10px; text-decoration: none;
            font-weight: 600; font-size: 0.85rem; color: #888; transition: all 0.2s;
        }
        .tab-nav a:hover { color: #333; background: #f5f5f5; }
        .tab-nav a.active { background: #f1c40f; color: #000; }

        /* ── Card ── */
        .card { background: white; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); overflow: hidden; margin-bottom: 25px; }
        .card-header { padding: 20px 25px; border-bottom: 1px solid #f0f0f0; }
        .card-header h3 { font-size: 1rem; font-weight: 700; margin: 0; }
        .card-header p  { font-size: 0.82rem; color: #999; margin: 4px 0 0; }
        .card-body { padding: 25px; }

        /* ── Form ── */
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 18px; }
        .form-grid .full { grid-column: 1 / -1; }
        .form-group { display: flex; flex-direction: column; gap: 6px; }
        .form-group label { font-weight: 600; font-size: 0.82rem; color: #555; }
        .form-group input[type=text],
        .form-group input[type=email],
        .form-group input[type=url],
        .form-group textarea {
            padding: 10px 14px; border: 1.5px solid #e5e5e5; border-radius: 9px;
            font-family: 'SinhalaFont', 'Inter', sans-serif; font-size: 0.9rem; color: #333;
            transition: border-color 0.2s; outline: none; background: #fff; width: 100%;
        }
        .form-group input:focus, .form-group textarea:focus {
            border-color: #f1c40f; box-shadow: 0 0 0 3px rgba(241,196,15,0.15);
        }
        .form-group textarea { min-height: 80px; resize: vertical; }
        .form-group input[type=file] { font-size: 0.85rem; color: #666; }
        .form-hint { font-size: 0.75rem; color: #aaa; margin-top: 3px; }

        /* Image Preview */
        .img-preview { width: 90px; height: 70px; object-fit: cover; border-radius: 10px; border: 2px solid #eee; margin-top: 8px; display: block; }
        .img-preview-logo { width: 120px; height: 50px; object-fit: contain; border-radius: 8px; border: 1px solid #eee; padding: 6px; background: #1e272e; margin-top: 8px; display: block; }

        /* Save Button */
        .form-footer { margin-top: 25px; display: flex; align-items: center; gap: 15px; }
        .btn-save { background: #f1c40f; color: #000; padding: 12px 30px; border-radius: 10px; font-weight: 700; border: none; cursor: pointer; font-size: 0.95rem; transition: all 0.2s; }
        .btn-save:hover { background: #d4ac0d; transform: translateY(-1px); }
        .save-note { font-size: 0.8rem; color: #aaa; }

        /* Live Preview Badge */
        .preview-chip {
            display: inline-flex; align-items: center; gap: 6px;
            background: #f0fff4; color: #27ae60; border: 1px solid #a9dfc0;
            padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600;
            margin-left: 12px; vertical-align: middle;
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
        <li><a href="products.php">📦 Manage Products</a></li>
        <li><a href="stock.php">📈 Stock Management</a></li>
        <li><a href="settings.php" class="active">⚙️ Site Settings</a></li>
        <div class="sidebar-divider"></div>
        <li><a href="../index.php" target="_blank">🌐 View Site</a></li>
        <li><a href="logout.php" class="danger">🚪 Logout</a></li>
    </ul>
</div>

<!-- Main -->
<div class="admin-main">
    <div class="page-header">
        <h1>⚙️ Site Settings
            <span class="preview-chip">🔴 Live</span>
        </h1>
        <p>Changes are saved to the database and reflected on the public website immediately.</p>
    </div>

    <?php if ($message): ?>
    <div class="alert alert-<?php echo $message_type; ?>">
        <?php echo $message; ?>
    </div>
    <?php endif; ?>

    <!-- Tab Navigation -->
    <div class="tab-nav">
        <a href="?tab=branding"  class="<?php echo $active_tab==='branding'  ? 'active':'' ?>">🎨 Branding</a>
        <a href="?tab=hero"      class="<?php echo $active_tab==='hero'      ? 'active':'' ?>">🏠 Hero</a>
        <a href="?tab=features"  class="<?php echo $active_tab==='features'  ? 'active':'' ?>">✨ Features</a>
        <a href="?tab=navigation"class="<?php echo $active_tab==='navigation'? 'active':'' ?>">🔗 Navigation</a>
        <a href="?tab=footer"    class="<?php echo $active_tab==='footer'    ? 'active':'' ?>">🦶 Footer</a>
        <a href="?tab=contact"   class="<?php echo $active_tab==='contact'   ? 'active':'' ?>">📞 Contact</a>
        <a href="?tab=design"    class="<?php echo $active_tab==='design'    ? 'active':'' ?>">🎨 Design & Styles</a>
    </div>

    <!-- ── BRANDING TAB ──────────────────────────────────────── -->
    <?php if ($active_tab === 'branding'): ?>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="section" value="branding">

        <div class="card">
            <div class="card-header">
                <h3>🎨 Branding & Identity</h3>
                <p>Set the site title and logo that appear in the browser tab and navigation bar.</p>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group full">
                        <label>Browser / Site Title</label>
                        <input type="text" name="site_title" value="<?php echo s($S,'site_title'); ?>">
                        <span class="form-hint">Shown in the browser tab and search engine results.</span>
                    </div>
                    <div class="form-group">
                        <label>Logo Image</label>
                        <input type="file" name="logo_upload" accept="image/*">
                        <span class="form-hint">Upload a new logo (PNG recommended). Leave empty to keep current.</span>
                        <?php $logo = $S['logo_url'] ?? 'logo.png'; ?>
                        <img src="../assets/images/<?php echo htmlspecialchars($logo); ?>" class="img-preview-logo" alt="Current Logo" onerror="this.style.display='none'">
                    </div>
                    <div class="form-group">
                        <label>Hero Background Image</label>
                        <input type="file" name="hero_bg_upload" accept="image/*">
                        <span class="form-hint">Upload a new hero background image. Leave empty to keep current.</span>
                        <?php $bg = $S['hero_bg_image'] ?? 'hero-bg.jpg'; ?>
                        <img src="../assets/images/<?php echo htmlspecialchars($bg); ?>" class="img-preview" alt="Hero BG" onerror="this.style.display='none'">
                    </div>
                    <div class="form-group full" style="margin-top: 8px;">
                        <label>Nav Header Logo Size (Height in px)</label>
                        <div style="display: flex; align-items: center; gap: 16px;">
                            <input type="range" name="logo_nav_height" id="logoNavRange"
                                min="20" max="120" step="1"
                                value="<?php echo (int)($S['logo_nav_height'] ?? 50); ?>"
                                style="flex: 1; accent-color: #f1c40f; height: 6px; cursor: pointer;"
                                oninput="document.getElementById('logoNavPx').textContent = this.value + 'px';
                                         document.getElementById('logoNavPreview').style.height = this.value + 'px';">
                            <span id="logoNavPx" style="font-weight: 700; font-size: 1rem; min-width: 50px; color: #f1c40f;">
                                <?php echo (int)($S['logo_nav_height'] ?? 50); ?>px
                            </span>
                        </div>
                        <div style="margin-top: 12px; background: rgba(255,255,255,0.95); border: 1px solid #eee; border-radius: 10px; padding: 12px 20px; display: inline-flex; align-items: center; gap: 12px;">
                            <span style="font-size: 0.75rem; color: #aaa;">Nav Preview:</span>
                            <img id="logoNavPreview"
                                src="../assets/images/<?php echo htmlspecialchars($S['logo_url'] ?? 'logo.png'); ?>"
                                alt="Logo Preview"
                                style="height: <?php echo (int)($S['logo_nav_height'] ?? 50); ?>px; width: auto; object-fit: contain;"
                                onerror="this.style.display='none'">
                        </div>
                        <span class="form-hint">Drag to resize the navigation bar logo. Default is 50px.</span>
                    </div>
                </div>
                <div class="form-footer">
                    <button type="submit" class="btn-save">💾 Save Branding</button>
                    <span class="save-note">Changes take effect immediately on the public site.</span>
                </div>
            </div>
        </div>
    </form>

    <!-- ── HERO TAB ─────────────────────────────────────────── -->
    <?php elseif ($active_tab === 'hero'): ?>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="section" value="hero">

        <div class="card">
            <div class="card-header">
                <h3>🏠 Hero Section</h3>
                <p>The large banner shown at the top of the homepage.</p>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Headline — Line 1</label>
                        <input type="text" name="hero_title_line1" value="<?php echo s($S,'hero_title_line1'); ?>">
                        <span class="form-hint">e.g. "Solid Design."</span>
                    </div>
                    <div class="form-group">
                        <label>Headline — Line 2 (accent color)</label>
                        <input type="text" name="hero_title_line2" value="<?php echo s($S,'hero_title_line2'); ?>">
                        <span class="form-hint">e.g. "Modern Living."</span>
                    </div>
                    <div class="form-group full">
                        <label>Hero Logo Image (Above Headline)</label>
                        <input type="file" name="hero_logo_upload" accept="image/*">
                        <span class="form-hint">Upload a logo to display above the hero text. Leave empty to keep current.</span>
                        <?php $hero_logo = $S['hero_logo'] ?? 'hero-logo.png'; ?>
                        <img src="../assets/images/<?php echo htmlspecialchars($hero_logo); ?>" class="img-preview-logo" alt="Hero Logo" onerror="this.style.display='none'">
                    </div>
                    <div class="form-group full">
                        <label>Hero Logo Size (Height in px)</label>
                        <div style="display: flex; align-items: center; gap: 16px;">
                            <input type="range" name="hero_logo_height" id="logoSizeRange"
                                min="30" max="500" step="1"
                                value="<?php echo (int)($S['hero_logo_height'] ?? 65); ?>"
                                style="flex: 1; accent-color: #f1c40f; height: 6px; cursor: pointer;"
                                oninput="document.getElementById('logoSizePx').textContent = this.value + 'px';
                                         document.getElementById('logoPreviewImg').style.height = this.value + 'px';">
                            <span id="logoSizePx" style="font-weight: 700; font-size: 1rem; min-width: 50px; color: #f1c40f;">
                                <?php echo (int)($S['hero_logo_height'] ?? 65); ?>px
                            </span>
                        </div>
                        <div style="margin-top: 14px; background: #1e272e; border-radius: 12px; padding: 16px 24px; display: inline-flex; align-items: center; justify-content: center;">
                            <img id="logoPreviewImg"
                                src="../assets/images/<?php echo htmlspecialchars($hero_logo); ?>"
                                alt="Logo Preview"
                                style="height: <?php echo (int)($S['hero_logo_height'] ?? 65); ?>px; object-fit: contain; max-width: 600px;"
                                onerror="this.style.display='none'">
                        </div>
                        <span class="form-hint">Drag the slider to resize the logo. The preview above updates live.</span>
                    </div>
                    <div class="form-group full">
                        <label>Hero Description Paragraph</label>
                        <textarea name="hero_description"><?php echo s($S,'hero_description'); ?></textarea>
                    </div>
                    <div class="form-group">
                        <label>Button 1 — Text</label>
                        <input type="text" name="hero_btn1_text" value="<?php echo s($S,'hero_btn1_text'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Button 1 — Link (URL)</label>
                        <input type="text" name="hero_btn1_link" value="<?php echo s($S,'hero_btn1_link'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Button 2 — Text</label>
                        <input type="text" name="hero_btn2_text" value="<?php echo s($S,'hero_btn2_text'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Button 2 — Link (anchor / URL)</label>
                        <input type="text" name="hero_btn2_link" value="<?php echo s($S,'hero_btn2_link','#featured'); ?>">
                    </div>
                </div>
                <div class="form-footer">
                    <button type="submit" class="btn-save">💾 Save Hero</button>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>⭐ Featured Products Section</h3>
                <p>The section below the hero that showcases featured products.</p>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Section Title</label>
                        <input type="text" name="featured_title" value="<?php echo s($S,'featured_title'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Section Subtitle</label>
                        <input type="text" name="featured_subtitle" value="<?php echo s($S,'featured_subtitle'); ?>">
                    </div>
                </div>
            </div>
        </div>
    </form>

    <!-- ── NAVIGATION TAB ───────────────────────────────────── -->
    <?php elseif ($active_tab === 'navigation'): ?>
    <form method="POST">
        <input type="hidden" name="section" value="navigation">

        <div class="card">
            <div class="card-header">
                <h3>🔗 Navigation Labels</h3>
                <p>Customize the text of each navigation link in the header.</p>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Home Link Text</label>
                        <input type="text" name="nav_home" value="<?php echo s($S,'nav_home','Home'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Products Link Text</label>
                        <input type="text" name="nav_products" value="<?php echo s($S,'nav_products','Products'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Cart Link Text</label>
                        <input type="text" name="nav_cart" value="<?php echo s($S,'nav_cart','Cart'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Cart Button Text</label>
                        <input type="text" name="nav_cart_btn" value="<?php echo s($S,'nav_cart_btn','Cart'); ?>">
                        <span class="form-hint">The yellow CTA button in the header (item count is appended automatically).</span>
                    </div>
                </div>
                <div class="form-footer">
                    <button type="submit" class="btn-save">💾 Save Navigation</button>
                </div>
            </div>
        </div>
    </form>

    <!-- ── FOOTER TAB ────────────────────────────────────────── -->
    <?php elseif ($active_tab === 'footer'): ?>
    <form method="POST">
        <input type="hidden" name="section" value="footer">

        <div class="card">
            <div class="card-header">
                <h3>🦶 Footer Content</h3>
                <p>Update company info, description, and copyright text in the footer.</p>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Company Name</label>
                        <input type="text" name="footer_company_name" value="<?php echo s($S,'footer_company_name'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Copyright Text</label>
                        <input type="text" name="footer_copyright" value="<?php echo s($S,'footer_copyright'); ?>">
                        <span class="form-hint">Year is added automatically. e.g. "Concrete Workshop"</span>
                    </div>
                    <div class="form-group full">
                        <label>Company Description</label>
                        <textarea name="footer_description"><?php echo s($S,'footer_description'); ?></textarea>
                    </div>
                </div>
                <div class="form-footer">
                    <button type="submit" class="btn-save">💾 Save Footer</button>
                </div>
            </div>
        </div>
    </form>

    <!-- ── CONTACT TAB ───────────────────────────────────────── -->
    <?php elseif ($active_tab === 'contact'): ?>
    <form method="POST">
        <input type="hidden" name="section" value="contact">

        <div class="card">
            <div class="card-header">
                <h3>📞 Contact Information</h3>
                <p>Update the address, phone, and email shown in the footer contact section.</p>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="text" name="footer_phone" value="<?php echo s($S,'footer_phone'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="text" name="footer_email" value="<?php echo s($S,'footer_email'); ?>">
                    </div>
                    <div class="form-group full">
                        <label>Address</label>
                        <input type="text" name="footer_address" value="<?php echo s($S,'footer_address'); ?>">
                    </div>
                    <div class="form-group full">
                        <label>📍 Google Maps Location URL</label>
                        <input type="url" name="google_maps_url" id="mapsUrlInput"
                            value="<?php echo s($S,'google_maps_url'); ?>"
                            placeholder="https://maps.app.goo.gl/your-link-here"
                            oninput="updateMapsPreview(this.value)">
                        <span class="form-hint">
                            Paste your Google Maps share link here. Customers will see a
                            <strong>📍 Get Directions</strong> button in the footer.
                            <br>To get a link: Open Google Maps → find your location → click <em>Share</em> → copy the link.
                        </span>
                        <?php $maps_url = $S['google_maps_url'] ?? ''; ?>
                        <div id="mapsPreviewBox" style="margin-top: 12px; <?php echo $maps_url ? '' : 'display:none;'; ?>">
                            <a id="mapsPreviewLink" href="<?php echo htmlspecialchars($maps_url); ?>" target="_blank" rel="noopener noreferrer"
                                style="display: inline-flex; align-items: center; gap: 8px;
                                       background: #f1c40f; color: #000; font-weight: 700; font-size: 0.85rem;
                                       padding: 8px 18px; border-radius: 20px; text-decoration: none;">
                                📍 Get Directions — Preview
                            </a>
                            <span style="font-size: 0.75rem; color: #aaa; margin-left: 10px;">↑ Click to test your link</span>
                        </div>
                    </div>
                </div>
                <div class="form-footer">
                    <button type="submit" class="btn-save">💾 Save Contact</button>
                </div>
            </div>
        </div>
    </form>
    <script>
    function updateMapsPreview(url) {
        const box  = document.getElementById('mapsPreviewBox');
        const link = document.getElementById('mapsPreviewLink');
        if (url && url.trim() !== '') {
            link.href = url.trim();
            box.style.display = 'block';
        } else {
            box.style.display = 'none';
        }
    }
    </script>

    <!-- ── FEATURES TAB ───────────────────────────────────────── -->
    <?php elseif ($active_tab === 'features'): ?>
    <form method="POST" enctype="multipart/form-data">
        <input type="hidden" name="section" value="features">

        <div class="card">
            <div class="card-header">
                <h3>✨ Features / Why Choose Us</h3>
                <p>Manage the features and selling points highlighted on the homepage.</p>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Section Title</label>
                        <input type="text" name="features_title" value="<?php echo s($S,'features_title','Why Choose Us'); ?>">
                    </div>
                    <div class="form-group">
                        <label>Section Subtitle</label>
                        <input type="text" name="features_subtitle" value="<?php echo s($S,'features_subtitle','Quality you can feel, service you can trust.'); ?>">
                    </div>
                    <div class="form-group full">
                        <label>Features Section Photo</label>
                        <input type="file" name="features_photo_upload" accept="image/*">
                        <span class="form-hint">Upload a custom image to display alongside the feature cards. Leave empty to keep current.</span>
                        <?php $feat_photo = $S['features_photo'] ?? 'features-photo.png'; ?>
                        <img src="../assets/images/<?php echo htmlspecialchars($feat_photo); ?>" class="img-preview" alt="Features Section Photo" onerror="this.style.display='none'" style="max-width: 200px; height: auto;">
                    </div>
                </div>

                <div style="margin: 30px 0 15px; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px;">
                    <h4 style="margin: 0; color: #444; font-size: 1rem;">Feature Cards</h4>
                </div>

                <div class="form-grid">
                    <!-- Feature 1 -->
                    <div style="background: #fafbfc; border: 1px dashed #ddd; border-radius: 12px; padding: 20px;">
                        <h5 style="margin: 0 0 15px; color: #f1c40f; font-size: 0.9rem;">Feature 1</h5>
                        <div class="form-group" style="margin-bottom: 12px;">
                            <label>Icon (Emoji)</label>
                            <input type="text" name="feature1_icon" value="<?php echo s($S,'feature1_icon','🚚'); ?>" style="max-width: 80px; text-align: center;">
                        </div>
                        <div class="form-group" style="margin-bottom: 12px;">
                            <label>Title</label>
                            <input type="text" name="feature1_title" value="<?php echo s($S,'feature1_title','Island-Wide Delivery'); ?>">
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="feature1_desc"><?php echo s($S,'feature1_desc'); ?></textarea>
                        </div>
                    </div>

                    <!-- Feature 2 -->
                    <div style="background: #fafbfc; border: 1px dashed #ddd; border-radius: 12px; padding: 20px;">
                        <h5 style="margin: 0 0 15px; color: #f1c40f; font-size: 0.9rem;">Feature 2</h5>
                        <div class="form-group" style="margin-bottom: 12px;">
                            <label>Icon (Emoji)</label>
                            <input type="text" name="feature2_icon" value="<?php echo s($S,'feature2_icon','💪'); ?>" style="max-width: 80px; text-align: center;">
                        </div>
                        <div class="form-group" style="margin-bottom: 12px;">
                            <label>Title</label>
                            <input type="text" name="feature2_title" value="<?php echo s($S,'feature2_title','Superior Durability'); ?>">
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="feature2_desc"><?php echo s($S,'feature2_desc'); ?></textarea>
                        </div>
                    </div>

                    <!-- Feature 3 -->
                    <div style="background: #fafbfc; border: 1px dashed #ddd; border-radius: 12px; padding: 20px;">
                        <h5 style="margin: 0 0 15px; color: #f1c40f; font-size: 0.9rem;">Feature 3</h5>
                        <div class="form-group" style="margin-bottom: 12px;">
                            <label>Icon (Emoji)</label>
                            <input type="text" name="feature3_icon" value="<?php echo s($S,'feature3_icon','✨'); ?>" style="max-width: 80px; text-align: center;">
                        </div>
                        <div class="form-group" style="margin-bottom: 12px;">
                            <label>Title</label>
                            <input type="text" name="feature3_title" value="<?php echo s($S,'feature3_title','Premium Finishing'); ?>">
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="feature3_desc"><?php echo s($S,'feature3_desc'); ?></textarea>
                        </div>
                    </div>

                    <!-- Feature 4 -->
                    <div style="background: #fafbfc; border: 1px dashed #ddd; border-radius: 12px; padding: 20px;">
                        <h5 style="margin: 0 0 15px; color: #f1c40f; font-size: 0.9rem;">Feature 4</h5>
                        <div class="form-group" style="margin-bottom: 12px;">
                            <label>Icon (Emoji)</label>
                            <input type="text" name="feature4_icon" value="<?php echo s($S,'feature4_icon','🏆'); ?>" style="max-width: 80px; text-align: center;">
                        </div>
                        <div class="form-group" style="margin-bottom: 12px;">
                            <label>Title</label>
                            <input type="text" name="feature4_title" value="<?php echo s($S,'feature4_title','Trusted Craftsmanship'); ?>">
                        </div>
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="feature4_desc"><?php echo s($S,'feature4_desc'); ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="form-footer">
                    <button type="submit" class="btn-save">💾 Save Features</button>
                    <span class="save-note">Changes take effect immediately on the public homepage.</span>
                </div>
            </div>
        </div>
    </form>
    
    <!-- ── DESIGN TAB ───────────────────────────────────────── -->
    <?php elseif ($active_tab === 'design'): ?>
    <form method="POST" id="designForm">
        <input type="hidden" name="section" value="design">

        <div class="card">
            <div class="card-header">
                <h3>🎨 Site-Wide Colors</h3>
                <p>Customize the palette for buttons, text, cards, and backgrounds.</p>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Accent Color (Buttons, Highlights)</label>
                        <input type="color" name="style_accent_color" id="style_accent_color" value="<?php echo s($S,'style_accent_color','#f1c40f'); ?>" style="height: 40px; padding: 2px; cursor: pointer; width: 100%; border: 1px solid #ccc; border-radius: 6px;" oninput="updateLivePreview()">
                        <span class="form-hint">Standard: #f1c40f (Yellow)</span>
                    </div>
                    <div class="form-group">
                        <label>Primary Theme Color</label>
                        <input type="color" name="style_primary_color" id="style_primary_color" value="<?php echo s($S,'style_primary_color','#2d3436'); ?>" style="height: 40px; padding: 2px; cursor: pointer; width: 100%; border: 1px solid #ccc; border-radius: 6px;" oninput="updateLivePreview()">
                        <span class="form-hint">Standard: #2d3436 (Dark Slate)</span>
                    </div>
                    <div class="form-group">
                        <label>Site Background Color</label>
                        <input type="color" name="style_bg_color" id="style_bg_color" value="<?php echo s($S,'style_bg_color','#f8f9fa'); ?>" style="height: 40px; padding: 2px; cursor: pointer; width: 100%; border: 1px solid #ccc; border-radius: 6px;" oninput="updateLivePreview()">
                        <span class="form-hint">Standard: #f8f9fa (Light Gray)</span>
                    </div>
                    <div class="form-group">
                        <label>Card Background Color</label>
                        <input type="color" name="style_card_bg" id="style_card_bg" value="<?php echo s($S,'style_card_bg','#ffffff'); ?>" style="height: 40px; padding: 2px; cursor: pointer; width: 100%; border: 1px solid #ccc; border-radius: 6px;" oninput="updateLivePreview()">
                        <span class="form-hint">Standard: #ffffff (White)</span>
                    </div>
                    <div class="form-group">
                        <label>Main Body Text Color</label>
                        <input type="color" name="style_text_color" id="style_text_color" value="<?php echo s($S,'style_text_color','#2d3436'); ?>" style="height: 40px; padding: 2px; cursor: pointer; width: 100%; border: 1px solid #ccc; border-radius: 6px;" oninput="updateLivePreview()">
                        <span class="form-hint">Standard: #2d3436 (Dark Slate)</span>
                    </div>
                    <div class="form-group">
                        <label>Secondary / Muted Text Color</label>
                        <input type="color" name="style_text_light" id="style_text_light" value="<?php echo s($S,'style_text_light','#636e72'); ?>" style="height: 40px; padding: 2px; cursor: pointer; width: 100%; border: 1px solid #ccc; border-radius: 6px;" oninput="updateLivePreview()">
                        <span class="form-hint">Standard: #636e72 (Muted Gray)</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h3>🏠 Hero Section Styling</h3>
                <p>Modify spacing, background gradients, alignment padding, and text sizes for the homepage hero section.</p>
            </div>
            <div class="card-body">
                <div class="form-grid">
                    <!-- Spacing group -->
                    <div style="background: #fafbfc; border: 1px dashed #ddd; border-radius: 12px; padding: 20px;">
                        <h4 style="margin: 0 0 15px; color: #f1c40f; font-size: 0.95rem;">📏 Hero Layout Spacing</h4>
                        
                        <div class="form-group" style="margin-bottom: 15px;">
                            <label>Hero Vertical Padding: <span id="lbl_hero_padding" style="color: #f1c40f; font-weight: bold;"><?php echo (int)($S['style_hero_padding_vertical'] ?? 100); ?>px</span></label>
                            <input type="range" name="style_hero_padding_vertical" id="style_hero_padding_vertical" min="20" max="200" value="<?php echo (int)($S['style_hero_padding_vertical'] ?? 100); ?>" style="accent-color: #f1c40f; height: 6px; cursor: pointer; width: 100%;" oninput="updateLivePreview()">
                        </div>

                        <div class="form-group" style="margin-bottom: 15px;">
                            <label>Hero Bottom Margin (Spacing to Featured): <span id="lbl_hero_margin" style="color: #f1c40f; font-weight: bold;"><?php echo (int)($S['style_hero_margin_bottom'] ?? 60); ?>px</span></label>
                            <input type="range" name="style_hero_margin_bottom" id="style_hero_margin_bottom" min="0" max="150" value="<?php echo (int)($S['style_hero_margin_bottom'] ?? 60); ?>" style="accent-color: #f1c40f; height: 6px; cursor: pointer; width: 100%;" oninput="updateLivePreview()">
                        </div>

                        <div class="form-group" style="margin-bottom: 15px;">
                            <label>Hero Logo Bottom Margin: <span id="lbl_logo_margin" style="color: #f1c40f; font-weight: bold;"><?php echo (int)($S['style_hero_logo_margin_bottom'] ?? 0); ?>px</span></label>
                            <input type="range" name="style_hero_logo_margin_bottom" id="style_hero_logo_margin_bottom" min="0" max="100" value="<?php echo (int)($S['style_hero_logo_margin_bottom'] ?? 0); ?>" style="accent-color: #f1c40f; height: 6px; cursor: pointer; width: 100%;" oninput="updateLivePreview()">
                        </div>

                        <div class="form-group">
                            <label>Hero Content Right Padding: <span id="lbl_content_padding" style="color: #f1c40f; font-weight: bold;"><?php echo (int)($S['style_hero_content_padding_right'] ?? 40); ?>px</span></label>
                            <input type="range" name="style_hero_content_padding_right" id="style_hero_content_padding_right" min="0" max="100" value="<?php echo (int)($S['style_hero_content_padding_right'] ?? 40); ?>" style="accent-color: #f1c40f; height: 6px; cursor: pointer; width: 100%;" oninput="updateLivePreview()">
                        </div>
                    </div>

                    <!-- Typography group -->
                    <div style="background: #fafbfc; border: 1px dashed #ddd; border-radius: 12px; padding: 20px;">
                        <h4 style="margin: 0 0 15px; color: #f1c40f; font-size: 0.95rem;">🔤 Hero Typography Sizes</h4>

                        <div class="form-group" style="margin-bottom: 15px;">
                            <label>Hero Title Font Size: <span id="lbl_title_size" style="color: #f1c40f; font-weight: bold;"><?php echo htmlspecialchars($S['style_hero_title_size'] ?? '4'); ?>rem</span></label>
                            <input type="range" name="style_hero_title_size" id="style_hero_title_size" min="2" max="6" step="0.1" value="<?php echo htmlspecialchars($S['style_hero_title_size'] ?? '4'); ?>" style="accent-color: #f1c40f; height: 6px; cursor: pointer; width: 100%;" oninput="updateLivePreview()">
                        </div>

                        <div class="form-group" style="margin-bottom: 15px;">
                            <label>Hero Title Line Height: <span id="lbl_title_lh" style="color: #f1c40f; font-weight: bold;"><?php echo htmlspecialchars($S['style_hero_title_line_height'] ?? '1.1'); ?></span></label>
                            <input type="range" name="style_hero_title_line_height" id="style_hero_title_line_height" min="0.8" max="2" step="0.05" value="<?php echo htmlspecialchars($S['style_hero_title_line_height'] ?? '1.1'); ?>" style="accent-color: #f1c40f; height: 6px; cursor: pointer; width: 100%;" oninput="updateLivePreview()">
                        </div>

                        <div class="form-group">
                            <label>Hero Description Font Size: <span id="lbl_desc_size" style="color: #f1c40f; font-weight: bold;"><?php echo htmlspecialchars($S['style_hero_desc_size'] ?? '1.2'); ?>rem</span></label>
                            <input type="range" name="style_hero_desc_size" id="style_hero_desc_size" min="0.8" max="2.5" step="0.05" value="<?php echo htmlspecialchars($S['style_hero_desc_size'] ?? '1.2'); ?>" style="accent-color: #f1c40f; height: 6px; cursor: pointer; width: 100%;" oninput="updateLivePreview()">
                        </div>
                    </div>

                    <!-- Background Gradient group -->
                    <div class="full" style="background: #fafbfc; border: 1px dashed #ddd; border-radius: 12px; padding: 20px;">
                        <h4 style="margin: 0 0 15px; color: #f1c40f; font-size: 0.95rem;">🌌 Hero Background Gradient</h4>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>Gradient Start Color</label>
                                <input type="color" name="style_hero_grad_start" id="style_hero_grad_start" value="<?php echo s($S,'style_hero_grad_start','#2d3436'); ?>" style="height: 40px; padding: 2px; cursor: pointer; width: 100%; border: 1px solid #ccc; border-radius: 6px;" oninput="updateLivePreview()">
                            </div>
                            <div class="form-group">
                                <label>Gradient End Color</label>
                                <input type="color" name="style_hero_grad_end" id="style_hero_grad_end" value="<?php echo s($S,'style_hero_grad_end','#000000'); ?>" style="height: 40px; padding: 2px; cursor: pointer; width: 100%; border: 1px solid #ccc; border-radius: 6px;" oninput="updateLivePreview()">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Live Design Preview Panel -->
        <div class="card">
            <div class="card-header" style="background: #fcfcfc;">
                <h3>👁️ Live Design Preview</h3>
                <p>Simulated rendering of the homepage Hero content updated in real-time as you tweak values above.</p>
            </div>
            <div class="card-body" style="background: #f0f2f5; display: flex; align-items: center; justify-content: center; padding: 40px;">
                <div id="previewBox" style="width: 100%; max-width: 650px; border-radius: 20px; transition: all 0.1s ease; box-shadow: 0 10px 30px rgba(0,0,0,0.15); display: flex; flex-direction: column; align-items: flex-start; text-align: left; box-sizing: border-box;">
                    <div id="previewLogo" style="background: #f1c40f; border-radius: 8px; padding: 4px 12px; display: inline-flex; align-items: center; justify-content: center; font-size: 0.7rem; font-weight: bold; color: black; transition: all 0.1s ease;">LOGO PREVIEW</div>
                    <h1 id="previewTitle" style="color: white; margin: 0; font-family: 'Inter', sans-serif; font-weight: 700; transition: all 0.1s ease;">CONCRETE WORKS <br><span id="previewSubtitle" style="transition: all 0.1s ease;">Modern Living.</span></h1>
                    <p id="previewDesc" style="color: rgba(255,255,255,0.8); font-family: 'Inter', sans-serif; margin-top: 10px; margin-bottom: 20px; max-width: 450px; font-weight: 400; transition: all 0.1s ease;">Meticulously crafted concrete items for your home and workspace. Durable, elegant, and timeless.</p>
                    <div style="display: flex; gap: 10px;">
                        <button id="previewBtn1" type="button" style="border: none; padding: 8px 20px; border-radius: 20px; font-weight: 700; font-size: 0.8rem; cursor: pointer; transition: all 0.1s ease; color: black;">Shop Collection</button>
                        <button id="previewBtn2" type="button" style="background: transparent; border: 1px solid white; color: white; padding: 8px 20px; border-radius: 20px; font-weight: 700; font-size: 0.8rem; cursor: pointer;">View Featured</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-footer">
            <button type="submit" class="btn-save">💾 Save Design Styles</button>
            <span class="save-note">Clicking Save applies these styles to the website immediately.</span>
        </div>
    </form>

    <script>
    function updateLivePreview() {
        const accent = document.getElementById('style_accent_color').value;
        const gradStart = document.getElementById('style_hero_grad_start').value;
        const gradEnd = document.getElementById('style_hero_grad_end').value;
        
        const heroPadding = document.getElementById('style_hero_padding_vertical').value;
        const titleSize = document.getElementById('style_hero_title_size').value;
        const titleLH = document.getElementById('style_hero_title_line_height').value;
        const descSize = document.getElementById('style_hero_desc_size').value;
        const logoMargin = document.getElementById('style_hero_logo_margin_bottom').value;
        const contentPadding = document.getElementById('style_hero_content_padding_right').value;

        // Elements
        const previewBox = document.getElementById('previewBox');
        const previewLogo = document.getElementById('previewLogo');
        const previewTitle = document.getElementById('previewTitle');
        const previewSubtitle = document.getElementById('previewSubtitle');
        const previewDesc = document.getElementById('previewDesc');
        const previewBtn1 = document.getElementById('previewBtn1');

        // Apply Colors
        previewBox.style.background = `linear-gradient(135deg, ${gradStart} 0%, ${gradEnd} 100%)`;
        previewSubtitle.style.color = accent;
        previewBtn1.style.background = accent;
        
        // Scale values slightly for the dashboard preview frame
        const pVal = Math.round(heroPadding / 2.5);
        previewBox.style.paddingTop = pVal + 'px';
        previewBox.style.paddingBottom = pVal + 'px';
        previewBox.style.paddingLeft = '30px';
        previewBox.style.paddingRight = Math.round(contentPadding / 1.5) + 'px';

        // Apply Typography
        previewTitle.style.fontSize = (titleSize * 0.55) + 'rem';
        previewTitle.style.lineHeight = titleLH;
        previewDesc.style.fontSize = (descSize * 0.75) + 'rem';

        // Apply Spacing
        previewLogo.style.marginBottom = logoMargin + 'px';

        // Update Text Labels
        document.getElementById('lbl_hero_padding').textContent = heroPadding + 'px';
        document.getElementById('lbl_hero_margin').textContent = document.getElementById('style_hero_margin_bottom').value + 'px';
        document.getElementById('lbl_logo_margin').textContent = logoMargin + 'px';
        document.getElementById('lbl_content_padding').textContent = contentPadding + 'px';
        document.getElementById('lbl_title_size').textContent = titleSize + 'rem';
        document.getElementById('lbl_title_lh').textContent = titleLH;
        document.getElementById('lbl_desc_size').textContent = descSize + 'rem';
    }

    // Trigger preview rendering on load
    document.addEventListener('DOMContentLoaded', function() {
        updateLivePreview();
    });
    // Fallback if DOMContentLoaded already fired
    setTimeout(updateLivePreview, 100);
    </script>
    <?php endif; ?>

</div><!-- /.admin-main -->

</body>
</html>
