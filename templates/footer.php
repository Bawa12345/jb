    <footer>
        <div class="container">
            <div class="footer-grid">
                <div class="footer-info">
                    <h3><?php echo htmlspecialchars(get_setting($pdo, 'footer_company_name', 'Concrete Workshop')); ?></h3>
                    <p><?php echo htmlspecialchars(get_setting($pdo, 'footer_description', 'Pioneering modern concrete craftsmanship for architecture and design.')); ?></p>
                </div>
                <div class="footer-links">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="products.php">Shop All</a></li>
                        <li><a href="privacy.php">Privacy Policy</a></li>
                    </ul>
                </div>
                <div class="footer-contact">
                    <h4>Contact Us</h4>
                    <p><?php echo htmlspecialchars(get_setting($pdo, 'footer_address', '123 Industrial Way, Concrete City')); ?></p>
                    <?php
                    $maps_url = get_setting($pdo, 'google_maps_url', '');
                    if ($maps_url): ?>
                    <a href="<?php echo htmlspecialchars($maps_url); ?>" target="_blank" rel="noopener noreferrer"
                        style="display: inline-flex; align-items: center; gap: 8px; margin-top: 8px; margin-bottom: 10px;
                               background: #f1c40f; color: #000; font-weight: 700; font-size: 0.85rem;
                               padding: 8px 16px; border-radius: 20px; text-decoration: none;
                               transition: background 0.2s, transform 0.2s;"
                        onmouseover="this.style.background='#d4ac0d';this.style.transform='translateY(-2px)'"
                        onmouseout="this.style.background='#f1c40f';this.style.transform=''">
                        📍 Get Directions
                    </a>
                    <?php endif; ?>
                    <p>Email: <?php echo htmlspecialchars(get_setting($pdo, 'footer_email', 'hi@concreteworkshop.com')); ?></p>
                    <?php
                    $phone = get_setting($pdo, 'footer_phone', '0770 543 407');
                    if ($phone): ?>
                        <p>Phone: <?php echo htmlspecialchars($phone); ?></p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars(get_setting($pdo, 'footer_copyright', 'Concrete Workshop')); ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>
    <script src="assets/js/main.js"></script>
</body>
</html>
