<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$cart_count = 0;
if (isset($_SESSION['cart']) && is_array($_SESSION['cart'])) {
    foreach ($_SESSION['cart'] as $item) {
        $cart_count += isset($item['quantity']) ? intval($item['quantity']) : 0;
    }
}

// Ensure database and settings are loaded
require_once __DIR__ . '/../includes/db.php';

$site_title = get_setting($pdo, 'site_title', 'Concrete Workshop | Solid Craftsmanship');
$logo_url = get_setting($pdo, 'logo_url', 'logo.png');
$nav_home = get_setting($pdo, 'nav_home', 'Home');
$nav_products = get_setting($pdo, 'nav_products', 'Products');
$nav_cart = get_setting($pdo, 'nav_cart', 'Cart');
$nav_cart_btn = get_setting($pdo, 'nav_cart_btn', 'Cart');
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($site_title); ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo time(); ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --accent-color: <?php echo htmlspecialchars(get_setting($pdo, 'style_accent_color', '#f1c40f')); ?>;
            --primary-color: <?php echo htmlspecialchars(get_setting($pdo, 'style_primary_color', '#2d3436')); ?>;
            --bg-color: <?php echo htmlspecialchars(get_setting($pdo, 'style_bg_color', '#f8f9fa')); ?>;
            --card-bg: <?php echo htmlspecialchars(get_setting($pdo, 'style_card_bg', '#ffffff')); ?>;
            --text-color: <?php echo htmlspecialchars(get_setting($pdo, 'style_text_color', '#2d3436')); ?>;
            --text-light: <?php echo htmlspecialchars(get_setting($pdo, 'style_text_light', '#636e72')); ?>;
        }

        .hero {
            padding: <?php echo htmlspecialchars(get_setting($pdo, 'style_hero_padding_vertical', '100')); ?>px 0;
            background: linear-gradient(135deg, <?php echo htmlspecialchars(get_setting($pdo, 'style_hero_grad_start', '#2d3436')); ?> 0%, <?php echo htmlspecialchars(get_setting($pdo, 'style_hero_grad_end', '#000000')); ?> 100%);
            margin-bottom: <?php echo htmlspecialchars(get_setting($pdo, 'style_hero_margin_bottom', '60')); ?>px;
        }

        .hero-content h1 {
            font-size: <?php echo htmlspecialchars(get_setting($pdo, 'style_hero_title_size', '4')); ?>rem;
            line-height: <?php echo htmlspecialchars(get_setting($pdo, 'style_hero_title_line_height', '1.1')); ?>;
        }

        .hero-content p {
            font-size: <?php echo htmlspecialchars(get_setting($pdo, 'style_hero_desc_size', '1.2')); ?>rem;
        }

        .header-logo {
            width: 250px;
            height: auto;
        }

        .logo img {
            height: <?php echo htmlspecialchars(get_setting($pdo, 'logo_nav_height', '50')); ?>px;
            width: auto;
        }
    </style>
</head>

<body>
    <header>
        <div class="container">
            <nav>

                <a href="index.php" class="logo">
                    <img src="assets/images/<?php echo htmlspecialchars($logo_url); ?>"
                        alt="<?php echo htmlspecialchars($site_title); ?> Logo">
                </a>
                <ul class="nav-links">
                    <li><a href="index.php"><?php echo htmlspecialchars($nav_home); ?></a></li>
                    <li><a href="products.php"><?php echo htmlspecialchars($nav_products); ?></a></li>
                    <li><a href="cart.php"><?php echo htmlspecialchars($nav_cart); ?></a></li>
                </ul>
                <div class="nav-actions">
                    <a href="cart.php" class="btn btn-primary"><?php echo htmlspecialchars($nav_cart_btn); ?>
                        (<?php echo $cart_count; ?>)</a>
                </div>
            </nav>
        </div>
    </header>