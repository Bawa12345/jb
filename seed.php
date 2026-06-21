<?php
require_once __DIR__ . '/includes/db.php';

// Clear existing tables to prevent duplication and ensure clean state
try {
    $pdo->exec("DELETE FROM product_variants");
    $pdo->exec("DELETE FROM products");
    $pdo->exec("DELETE FROM categories");
    $pdo->exec("DELETE FROM admins");
    echo "Existing database tables cleared.\n";
} catch (PDOException $e) {
    echo "Warning: Error clearing tables: " . $e->getMessage() . "\n";
}

// Seed Categories
$pdo->exec("INSERT INTO categories (id, name) VALUES (1, 'Cylinders'), (2, 'Blocks'), (3, 'Decorative')");
echo "Categories seeded.\n";

// Seed Products — 5 real J&B products + 5 premium products
$products = [
    // ---- REAL J&B CONCRETE WORKS PRODUCTS ----
    [
        1,
        'Circular Concrete Pipes',
        'Heavy-duty precast circular concrete pipes suitable for drainage, culverts, and underground construction. Available in multiple diameters.',
        'concrete_pipes.jpg',
        45.00,
        [
            ['Small (6" dia)', 45.00],
            ['Medium (9" dia)', 75.00],
            ['Large (12" dia)', 110.00],
        ]
    ],
    [
        3,
        'Decorative Concrete Pillars',
        'Ornate precast concrete pillars featuring classical architectural designs. Perfect for gates, verandas, and garden entrances.',
        'concrete_pillars.jpg',
        180.00,
        [
            ['Classic Column', 180.00],
            ['Fluted Column', 220.00],
            ['Square Pillar', 150.00],
        ]
    ],
    [
        2,
        'Reinforced Concrete Fence Posts',
        'Pre-stressed reinforced concrete fence posts for durable boundary fencing. Resistant to rot, termites, and weather.',
        'fence_posts.jpg',
        18.00,
        [
            ['4ft Post', 18.00],
            ['5ft Post', 22.00],
            ['6ft Post', 28.00],
        ]
    ],
    [
        3,
        'Concrete Garden Picket Fence',
        'Elegant white concrete picket fence panels with decorative cross and circle motifs. Ideal for garden borders and landscaping.',
        'picket_fence.jpg',
        55.00,
        [
            ['1m Panel', 55.00],
            ['2m Panel', 95.00],
        ]
    ],
    [
        2,
        'Garden Paving Slabs',
        'Premium interlocking concrete paving slabs with a textured finish. Suitable for garden paths, patios, and driveways.',
        'paving_slabs.jpg',
        12.00,
        [
            ['Single Slab (40x40cm)', 12.00],
            ['Pack of 10', 100.00],
            ['Pack of 20', 190.00],
        ]
    ],

    // ---- PREMIUM PRODUCTS ----
    [
        1,
        'Standard Cylinder',
        'High-strength concrete cylinder for structural and quality assurance testing.',
        'cylinder_std.jpg',
        50.00,
        [
            ['Small (4x8)', 50.00],
            ['Medium (6x12)', 75.00],
            ['Large (8x16)', 100.00],
        ]
    ],
    [
        1,
        'Refined Cylinder',
        'Polished architectural-grade concrete cylinder for mockups, models, and exhibitions.',
        'cylinder_refined.jpg',
        75.00,
        [
            ['Small (4x8)', 75.00],
            ['Medium (6x12)', 100.00],
            ['Large (8x16)', 125.00],
        ]
    ],
    [
        2,
        'Industrial Block',
        'Heavy-duty load-bearing concrete block designed for robust construction requirements.',
        'block_industrial.jpg',
        20.00,
        [
            ['Standard Block', 20.00],
            ['Reinforced Block', 35.00],
        ]
    ],
    [
        3,
        'Geometric Planter Set',
        'Trio of modern hexagonal concrete planters with subtle metallic paint accents.',
        'geometric_planter.jpg',
        35.00,
        [
            ['Set of 3 (Mixed)', 35.00],
        ]
    ],
    [
        3,
        'Concrete Wall Clock',
        'Modern sweep-movement wall clock cast from raw architectural concrete with walnut wood hands.',
        'concrete_clock.jpg',
        95.00,
        [
            ['Walnut Hands', 95.00],
            ['Black Steel Hands', 95.00],
        ]
    ],
];

foreach ($products as $p) {
    $stmt = $pdo->prepare("INSERT INTO products (category_id, name, description, image_url, base_price) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$p[0], $p[1], $p[2], $p[3], $p[4]]);
    $productId = $pdo->lastInsertId();

    foreach ($p[5] as $v) {
        $vStmt = $pdo->prepare("INSERT INTO product_variants (product_id, size_name, price) VALUES (?, ?, ?)");
        $vStmt->execute([$productId, $v[0], $v[1]]);
    }
}
echo "10 Products and their variants seeded successfully.\n";

// Seed Admin
$admin_pass = password_hash('admin123', PASSWORD_BCRYPT);
$pdo->prepare("INSERT INTO admins (username, password_hash) VALUES (?, ?)")->execute(['admin', $admin_pass]);
echo "Admin credentials seeded (username: admin, password: admin123).\n";

echo "Database seeding process completed successfully!\n";
?>
