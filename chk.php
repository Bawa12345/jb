<?php
require 'includes/db.php';

$products = $pdo->query("SELECT id, name FROM products ORDER BY id")->fetchAll();
foreach ($products as $p) {
    $variants = $pdo->query("SELECT id, size_name, price, image_url FROM product_variants WHERE product_id = {$p['id']}")->fetchAll();
    $imgs = $pdo->query("SELECT id, image_url FROM product_images WHERE product_id = {$p['id']}")->fetchAll();
    $cover = $pdo->query("SELECT image_url FROM products WHERE id = {$p['id']}")->fetchColumn();
    if (!empty($variants) || !empty($imgs)) {
        echo "[{$p['id']}] {$p['name']}\n";
        echo "  Cover: " . ($cover ?: 'none') . "\n";
        echo "  Gallery: " . count($imgs) . " images\n";
        foreach ($imgs as $img) echo "    img#{$img['id']}: {$img['image_url']}\n";
        echo "  Variants: " . count($variants) . "\n";
        foreach ($variants as $v) echo "    var#{$v['id']}: {$v['size_name']} | Rs.{$v['price']} | linked: " . ($v['image_url'] ?: 'none') . "\n";
        echo "\n";
    }
}
