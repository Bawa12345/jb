<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Add to cart
if (isset($_POST['add_to_cart'])) {
    $product_id = $_POST['product_id'];
    $variant_id = isset($_POST['variant_id']) ? $_POST['variant_id'] : null;
    $quantity = intval($_POST['quantity']);

    $key = $product_id . ($variant_id ? '_' . $variant_id : '');
    
    if (isset($_SESSION['cart'][$key])) {
        $_SESSION['cart'][$key]['quantity'] += $quantity;
    } else {
        // Fetch details from DB
        $stmt = $pdo->prepare("SELECT p.name as p_name, v.size_name, v.price FROM products p LEFT JOIN product_variants v ON p.id = v.product_id WHERE p.id = ? AND (v.id = ? OR v.id IS NULL)");
        $stmt->execute([$product_id, $variant_id]);
        $details = $stmt->fetch();

        $_SESSION['cart'][$key] = [
            'product_id' => $product_id,
            'variant_id' => $variant_id,
            'name' => $details['p_name'],
            'variant_name' => $details['size_name'],
            'price' => $details['price'] ?? 0,
            'quantity' => $quantity
        ];
    }
    header('Location: cart.php');
    exit;
}

// Remove from cart
if (isset($_GET['remove'])) {
    unset($_SESSION['cart'][$_GET['remove']]);
    header('Location: cart.php');
    exit;
}

include 'templates/header.php';
?>

<main class="container" style="padding-top: 50px;">
    <h1>Your Shopping Cart</h1>

    <?php if (empty($_SESSION['cart'])): ?>
        <p style="margin: 30px 0;">Your cart is empty. <a href="products.php">Go shopping</a></p>
    <?php else: ?>
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Price</th>
                    <th>Quantity</th>
                    <th>Total</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $total_amount = 0;
                foreach ($_SESSION['cart'] as $key => $item): 
                    $item_total = $item['price'] * $item['quantity'];
                    $total_amount += $item_total;
                ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($item['name']); ?></strong>
                            <?php if ($item['variant_name']): ?>
                                <br><small>Size: <?php echo htmlspecialchars($item['variant_name']); ?></small>
                            <?php endif; ?>
                        </td>
                        <td>Rs. <?php echo number_format($item['price'], 2); ?></td>
                        <td><?php echo $item['quantity']; ?></td>
                        <td>Rs. <?php echo number_format($item_total, 2); ?></td>
                        <td><a href="cart.php?remove=<?php echo $key; ?>" style="color: red;">Remove</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div style="margin-top: 30px; text-align: right;">
            <h3>Total: Rs. <?php echo number_format($total_amount, 2); ?></h3>
            <a href="checkout.php" class="btn btn-primary" style="margin-top: 20px; display: inline-block;">Proceed to Checkout</a>
        </div>
    <?php endif; ?>
</main>

<?php include 'templates/footer.php'; ?>
