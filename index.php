<?php
require_once 'includes/db.php';
include 'templates/header.php';
?>

<main>
    <section class="hero">
        <div class="hero-container"
            style="max-width: 1600px; margin: 0 auto; padding: 0 40px; display: flex; align-items: center; justify-content: space-between; width: 100%;">
            <div class="hero-content"
                style="flex: 1; display: flex; flex-direction: column; align-items: flex-start; text-align: left; padding: 10px <?php echo htmlspecialchars(get_setting($pdo, 'style_hero_content_padding_right', '40')); ?>px 10px 0;">
                <img src="assets/images/<?php echo htmlspecialchars(get_setting($pdo, 'hero_logo', 'hero-logo.png')); ?>?v=<?php echo time(); ?>"
                    alt="J&B Concrete Works Logo"
                    style="height: <?php echo htmlspecialchars(get_setting($pdo, 'hero_logo_height', '65')); ?>px; max-width: 100%; object-fit: contain; object-position: left; margin-bottom: <?php echo htmlspecialchars(get_setting($pdo, 'style_hero_logo_margin_bottom', '0')); ?>px;">
                <h1><?php echo htmlspecialchars(get_setting($pdo, 'hero_title_line1', 'Solidadbgaa Design.')); ?><br><span
                        style="color: var(--accent-color)"><?php echo htmlspecialchars(get_setting($pdo, 'hero_title_line2', 'Modern Living.')); ?></span>
                </h1>
                <p><?php echo htmlspecialchars(get_setting($pdo, 'hero_description', 'Meticulously crafted concrete items for your home and workspace. Durable, elegant, and timeless.')); ?>
                </p>
                <div class="hero-btns" style="display: flex; gap: 15px;">
                    <a href="<?php echo htmlspecialchars(get_setting($pdo, 'hero_btn1_link', 'products.php')); ?>"
                        class="btn btn-primary"><?php echo htmlspecialchars(get_setting($pdo, 'hero_btn1_text', 'Shop Collection')); ?></a>
                    <a href="<?php echo htmlspecialchars(get_setting($pdo, 'hero_btn2_link', '#featured')); ?>"
                        class="btn"
                        style="color: white; border: 1px solid white;"><?php echo htmlspecialchars(get_setting($pdo, 'hero_btn2_text', 'View Featured')); ?></a>
                </div>
            </div>
            <div class="hero-image" style="flex: 1; text-align: right;">
                <img src="assets/images/<?php echo htmlspecialchars(get_setting($pdo, 'hero_bg_image', 'hero-bg.jpg')); ?>"
                    alt="Concrete Product"
                    style="max-width: 100%; border-radius: 20px; box-shadow: 0 30px 60px rgba(0,0,0,0.5);">
            </div>
        </div>
    </section>

    <section id="featured" class="container">
        <div class="section-title">
            <h2><?php echo htmlspecialchars(get_setting($pdo, 'featured_title', 'Featured Products')); ?></h2>
            <p><?php echo htmlspecialchars(get_setting($pdo, 'featured_subtitle', 'Our most popular concrete pieces, hand-picked for you.')); ?>
            </p>
        </div>

        <div class="product-grid">
            <?php
            $stmt = $pdo->query("SELECT * FROM products LIMIT 3");
            while ($product = $stmt->fetch()) {
                echo '<div class="product-card">
                    <div class="product-image">
                        <img src="assets/images/' . $product['image_url'] . '" alt="' . $product['name'] . '">
                    </div>
                    <div class="product-info">
                        <h3>' . htmlspecialchars($product['name']) . '</h3>
                        <p class="product-price">From Rs.' . number_format($product['base_price'], 2) . '</p>
                        <a href="product-detail.php?id=' . $product['id'] . '" class="btn btn-primary" style="width: 100%; text-align: center;">View Details</a>
                    </div>
                </div>';
            }
            ?>
        </div>

        <div style="text-align: right; margin-top: 30px;">
            <a href="products.php" class="btn btn-primary" style="display: inline-flex; align-items: center; gap: 8px;">
                More Products
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
                    stroke-linecap="round" stroke-linejoin="round">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </a>
        </div>
    </section>

    <!-- ── Why Choose Us / Features Section ── -->
    <?php
    $feat_title = get_setting($pdo, 'features_title', 'Why Choose Us');
    $feat_subtitle = get_setting($pdo, 'features_subtitle', 'Quality you can feel, service you can trust.');
    $feat_photo = get_setting($pdo, 'features_photo', 'features-photo.png');
    $features = [
        [
            'icon' => get_setting($pdo, 'feature1_icon', '🚚'),
            'title' => get_setting($pdo, 'feature1_title', 'Island-Wide Delivery'),
            'desc' => get_setting($pdo, 'feature1_desc', 'We deliver to your doorstep anywhere in Sri Lanka, safely and on time.'),
        ],
        [
            'icon' => get_setting($pdo, 'feature2_icon', '💪'),
            'title' => get_setting($pdo, 'feature2_title', 'Superior Durability'),
            'desc' => get_setting($pdo, 'feature2_desc', 'Our concrete products are built to last decades, resistant to weather and wear.'),
        ],
        [
            'icon' => get_setting($pdo, 'feature3_icon', '✨'),
            'title' => get_setting($pdo, 'feature3_title', 'Premium Finishing'),
            'desc' => get_setting($pdo, 'feature3_desc', 'Each piece is hand-finished to a smooth, elegant surface with precise detailing.'),
        ],
        [
            'icon' => get_setting($pdo, 'feature4_icon', '🏆'),
            'title' => get_setting($pdo, 'feature4_title', 'Trusted Craftsmanship'),
            'desc' => get_setting($pdo, 'feature4_desc', 'Years of experience producing top-quality concrete works for homes and businesses.'),
        ],
    ];
    ?>
    <section id="features"
        style="padding: 80px 0; background: linear-gradient(135deg, #1e272e 0%, #16213e 100%); margin-top: 60px;">
        <div class="container">
            <!-- Section heading -->
            <div class="section-title" style="margin-bottom: 50px;">
                <h2 style="color: #fff;"><?php echo htmlspecialchars($feat_title); ?></h2>
                <p style="color: rgba(255,255,255,0.6);"><?php echo htmlspecialchars($feat_subtitle); ?></p>
            </div>

            <!-- Two-column layout: photo left, feature cards right -->
            <div style="display: flex; gap: 50px; align-items: center; flex-wrap: wrap;">

                <!-- Photo -->
                <div style="flex: 1; min-width: 280px;">
                    <img src="assets/images/<?php echo htmlspecialchars($feat_photo); ?>" alt="Our Features"
                        style="width:100%; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.5); object-fit: cover; max-height: 420px;">
                </div>

                <!-- Feature cards grid -->
                <div style="flex: 1.2; min-width: 280px; display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <?php foreach ($features as $feat): ?>
                        <div style="
                        background: rgba(255,255,255,0.05);
                        border: 1px solid rgba(255,255,255,0.1);
                        border-radius: 16px; padding: 24px;
                        transition: transform 0.25s, background 0.25s;
                        cursor: default;
                    " onmouseover="this.style.transform='translateY(-4px)';this.style.background='rgba(241,196,15,0.08)';"
                            onmouseout="this.style.transform='';this.style.background='rgba(255,255,255,0.05)';">
                            <div style="font-size: 2rem; margin-bottom: 12px; line-height:1;">
                                <?php echo htmlspecialchars($feat['icon']); ?>
                            </div>
                            <h4 style="color: #f1c40f; font-size: 1rem; font-weight: 700; margin: 0 0 8px;">
                                <?php echo htmlspecialchars($feat['title']); ?>
                            </h4>
                            <p style="color: rgba(255,255,255,0.65); font-size: 0.85rem; margin: 0; line-height: 1.6;">
                                <?php echo htmlspecialchars($feat['desc']); ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include 'templates/footer.php'; ?>