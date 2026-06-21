<?php
/**
 * settings.php - Helper functions for reading/writing site settings
 */

/**
 * Get a single setting value from the database.
 *
 * @param PDO    $pdo     Database connection
 * @param string $key     Setting key
 * @param string $default Default value if not found
 * @return string
 */
function get_setting(PDO $pdo, string $key, string $default = ''): string {
    $stmt = $pdo->prepare("SELECT value FROM site_settings WHERE key = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetchColumn();
    return ($row !== false && $row !== null) ? $row : $default;
}

/**
 * Save/update a setting in the database (upsert).
 *
 * @param PDO    $pdo   Database connection
 * @param string $key   Setting key
 * @param string $value Setting value
 */
function save_setting(PDO $pdo, string $key, string $value): void {
    $stmt = $pdo->prepare("INSERT INTO site_settings (key, value) VALUES (?, ?)
                           ON CONFLICT(key) DO UPDATE SET value = excluded.value");
    $stmt->execute([$key, $value]);
}

/**
 * Get all settings as an associative array.
 *
 * @param PDO $pdo Database connection
 * @return array
 */
function get_all_settings(PDO $pdo): array {
    $rows = $pdo->query("SELECT key, value FROM site_settings")->fetchAll();
    $settings = [];
    foreach ($rows as $row) {
        $settings[$row['key']] = $row['value'];
    }
    return $settings;
}

/**
 * Seed default settings if they don't already exist.
 * Safe to call multiple times — only inserts missing keys.
 *
 * @param PDO $pdo Database connection
 */
function seed_default_settings(PDO $pdo): void {
    $defaults = [
        // Branding
        'site_title'          => 'Concrete Workshop | Solid Craftsmanship',
        'logo_url'            => 'logo.png',

        // Hero Section
        'logo_nav_height'     => '50',
        'hero_logo'           => 'hero-logo.png',
        'hero_logo_height'    => '65',
        'hero_title_line1'    => 'Solid Design.',
        'hero_title_line2'    => 'Modern Living.',
        'hero_description'    => 'Meticulously crafted concrete items for your home and workspace. Durable, elegant, and timeless.',
        'hero_btn1_text'      => 'Shop Collection',
        'hero_btn1_link'      => 'products.php',
        'hero_btn2_text'      => 'View Featured',
        'hero_btn2_link'      => '#featured',
        'hero_bg_image'       => 'hero-bg.jpg',

        // Theme Colors styling
        'style_accent_color'               => '#f1c40f',
        'style_primary_color'              => '#2d3436',
        'style_bg_color'                   => '#f8f9fa',
        'style_card_bg'                    => '#ffffff',
        'style_text_color'                 => '#2d3436',
        'style_text_light'                 => '#636e72',
        
        // Hero Spacing & Typography styling
        'style_hero_grad_start'            => '#2d3436',
        'style_hero_grad_end'              => '#000000',
        'style_hero_padding_vertical'      => '100',
        'style_hero_margin_bottom'         => '60',
        'style_hero_title_size'            => '4',
        'style_hero_title_line_height'     => '1.1',
        'style_hero_desc_size'             => '1.2',
        'style_hero_logo_margin_bottom'    => '0',
        'style_hero_content_padding_right' => '40',

        // Featured Section
        'featured_title'      => 'Featured Products',
        'featured_subtitle'   => 'Our most popular concrete pieces, hand-picked for you.',

        // Navigation
        'nav_home'            => 'Home',
        'nav_products'        => 'Products',
        'nav_cart'            => 'Cart',
        'nav_cart_btn'        => 'Cart',

        // Footer
        'footer_company_name' => 'Concrete Workshop',
        'footer_description'  => 'Pioneering modern concrete craftsmanship for architecture and design.',
        'footer_address'      => '123 Industrial Way, Concrete City',
        'footer_email'        => 'hi@concreteworkshop.com',
        'footer_phone'        => '0770 543 407',
        'footer_copyright'    => 'Concrete Workshop',
        'google_maps_url'     => '',

        // Features Section
        'features_title'      => 'Why Choose Us',
        'features_subtitle'   => 'Quality you can feel, service you can trust.',
        'features_photo'      => 'features-photo.png',
        'feature1_icon'       => '🚚',
        'feature1_title'      => 'Island-Wide Delivery',
        'feature1_desc'       => 'We deliver to your doorstep anywhere in Sri Lanka, safely and on time.',
        'feature2_icon'       => '💪',
        'feature2_title'      => 'Superior Durability',
        'feature2_desc'       => 'Our concrete products are built to last decades, resistant to weather and wear.',
        'feature3_icon'       => '✨',
        'feature3_title'      => 'Premium Finishing',
        'feature3_desc'       => 'Each piece is hand-finished to a smooth, elegant surface with precise detailing.',
        'feature4_icon'       => '🏆',
        'feature4_title'      => 'Trusted Craftsmanship',
        'feature4_desc'       => 'Years of experience producing top-quality concrete works for homes and businesses.',
    ];

    try {
        $stmt = $pdo->prepare("INSERT OR IGNORE INTO site_settings (key, value) VALUES (?, ?)");
        foreach ($defaults as $key => $value) {
            $stmt->execute([$key, $value]);
        }
    } catch (PDOException $e) {
        // Table might not exist yet during migration
        return;
    }
}
?>
