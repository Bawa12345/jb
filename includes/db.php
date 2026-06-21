<?php
// db.php - Database connection using PDO (SQLite for portability)
$db_path = __DIR__ . '/../database.sqlite';

try {
    $pdo = new PDO("sqlite:" . $db_path);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    // Create tables if they don't exist
    $pdo->exec("CREATE TABLE IF NOT EXISTS categories (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS products (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        category_id INTEGER,
        name TEXT NOT NULL,
        description TEXT,
        image_url TEXT,
        base_price REAL,
        stock INTEGER DEFAULT 0,
        FOREIGN KEY (category_id) REFERENCES categories(id)
    )");

    // Add stock column if upgrading from older schema
    try { $pdo->exec("ALTER TABLE products ADD COLUMN stock INTEGER DEFAULT 0"); } catch (Exception $e) {}

    $pdo->exec("CREATE TABLE IF NOT EXISTS product_variants (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        product_id INTEGER,
        size_name TEXT,
        price REAL,
        image_url TEXT,
        FOREIGN KEY (product_id) REFERENCES products(id)
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS product_images (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        product_id INTEGER,
        image_url TEXT NOT NULL,
        FOREIGN KEY (product_id) REFERENCES products(id)
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS orders (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        customer_name TEXT,
        customer_email TEXT,
        customer_mobile TEXT,
        customer_address TEXT,
        google_maps_link TEXT,
        payment_method TEXT DEFAULT 'cash_on_delivery',
        total_amount REAL,
        status TEXT DEFAULT 'Pending',
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");

    // Add columns if upgrading from older schema
    try { $pdo->exec("ALTER TABLE orders ADD COLUMN customer_mobile TEXT"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE orders ADD COLUMN customer_address TEXT"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE orders ADD COLUMN payment_method TEXT DEFAULT 'cash_on_delivery'"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE orders ADD COLUMN google_maps_link TEXT"); } catch (Exception $e) {}
    try { $pdo->exec("ALTER TABLE product_variants ADD COLUMN image_url TEXT"); } catch (Exception $e) {}

    $pdo->exec("CREATE TABLE IF NOT EXISTS order_items (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        order_id INTEGER,
        product_id INTEGER,
        variant_id INTEGER,
        quantity INTEGER,
        price REAL,
        FOREIGN KEY (order_id) REFERENCES orders(id)
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS admins (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        username TEXT UNIQUE,
        password_hash TEXT
    )");

    $pdo->exec("CREATE TABLE IF NOT EXISTS site_settings (
        key TEXT PRIMARY KEY,
        value TEXT
    )");

    require_once __DIR__ . '/settings.php';
    seed_default_settings($pdo);

} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
