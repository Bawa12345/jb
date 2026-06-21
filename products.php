<?php
require_once 'includes/db.php';
include 'templates/header.php';

$category_id = isset($_GET['category']) ? $_GET['category'] : null;
$query = "SELECT * FROM products";
if ($category_id) {
    $query .= " WHERE category_id = " . intval($category_id);
}
$stmt = $pdo->query($query);
?>

<main class="container" style="padding-top: 50px;">
    <div class="section-title">
        <h1>All Products</h1>
        <p>Explore our range of high-quality concrxxete items.</p>
    </div>

    <div class="category-filters"
        style="display: flex; justify-content: center; gap: 15px; margin-bottom: 45px; flex-wrap: wrap;">
        <a href="products.php" class="btn <?php echo !$category_id ? 'btn-primary' : ''; ?>"
            style="border: 1px solid var(--primary-color); padding: 10px 25px; border-radius: 25px; transition: var(--transition); text-decoration: none; color: <?php echo !$category_id ? '#000' : 'var(--text-color)'; ?>;">All
            Collection</a>
        <a href="products.php?category=1" class="btn <?php echo $category_id == 1 ? 'btn-primary' : ''; ?>"
            style="border: 1px solid var(--primary-color); padding: 10px 25px; border-radius: 25px; transition: var(--transition); text-decoration: none; color: <?php echo $category_id == 1 ? '#000' : 'var(--text-color)'; ?>;">Cylinders</a>
        <a href="products.php?category=2" class="btn <?php echo $category_id == 2 ? 'btn-primary' : ''; ?>"
            style="border: 1px solid var(--primary-color); padding: 10px 25px; border-radius: 25px; transition: var(--transition); text-decoration: none; color: <?php echo $category_id == 2 ? '#000' : 'var(--text-color)'; ?>;">Blocks</a>
        <a href="products.php?category=3" class="btn <?php echo $category_id == 3 ? 'btn-primary' : ''; ?>"
            style="border: 1px solid var(--primary-color); padding: 10px 25px; border-radius: 25px; transition: var(--transition); text-decoration: none; color: <?php echo $category_id == 3 ? '#000' : 'var(--text-color)'; ?>;">Decorative</a>
        <a href="products.php?category=4" class="btn <?php echo $category_id == 4 ? 'btn-primary' : ''; ?>"
            style="border: 1px solid var(--primary-color); padding: 10px 25px; border-radius: 25px; transition: var(--transition); text-decoration: none; color: <?php echo $category_id == 3 ? '#000' : 'var(--text-color)'; ?>;">hii</a>

    </div>

    <div class="product-grid">
        <?php while ($product = $stmt->fetch()): ?>
            <div class="product-card">
                <div class="product-image">
                    <img src="assets/images/<?php echo $product['image_url']; ?>"
                        alt="<?php echo htmlspecialchars($product['name']); ?>">
                </div>
                <div class="product-info">
                    <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                    <p class="product-price">From Rs. <?php echo number_format($product['base_price'], 2); ?></p>
                    <a href="product-detail.php?id=<?php echo $product['id']; ?>" class="btn btn-primary"
                        style="width: 100%; text-align: center;">View Options</a>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</main>

<?php include 'templates/footer.php'; ?>