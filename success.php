<?php
session_start();
include 'templates/header.php';
$order_id = $_SESSION['order_success'] ?? null;
unset($_SESSION['order_success']);
?>

<main class="container" style="padding: 100px 0; text-align: center;">
    <div style="background: #e1f7e7; color: #2ecc71; width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 30px; font-size: 2rem;">✓</div>
    <h1>Order Placed!</h1>
    <p style="font-size: 1.2rem; color: var(--text-light); margin: 20px 0 10px;">
        For more info, contact us.
    </p>
    <p style="font-size: 1.3rem; font-weight: 600; margin: 0 0 40px; letter-spacing: 0.5px;">
        📞 0770543407 &nbsp;/&nbsp; 0712726198
    </p>
    <a href="index.php" class="btn btn-primary">Back to Homepage</a>
</main>

<?php include 'templates/footer.php'; ?>
