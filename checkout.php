<?php
session_start();
require_once 'includes/db.php';

if (empty($_SESSION['cart'])) {
    header('Location: products.php');
    exit;
}

$total_amount = 0;
foreach ($_SESSION['cart'] as $item) {
    $total_amount += $item['price'] * $item['quantity'];
}

if (isset($_POST['place_order'])) {
    // Process Order
    $name             = $_POST['name'];
    $mobile           = $_POST['mobile'];
    $address          = $_POST['address'];
    $google_maps_link = $_POST['google_maps_link'] ?? '';
    $payment          = $_POST['payment_method'] ?? 'cash_on_delivery';

    $stmt = $pdo->prepare("INSERT INTO orders (customer_name, customer_email, customer_mobile, customer_address, google_maps_link, payment_method, total_amount, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'Pending')");
    $stmt->execute([$name, $mobile, $mobile, $address, $google_maps_link, $payment, $total_amount]);
    $order_id = $pdo->lastInsertId();

    foreach ($_SESSION['cart'] as $item) {
        $stmt_item = $pdo->prepare("INSERT INTO order_items (order_id, product_id, variant_id, quantity, price) VALUES (?, ?, ?, ?, ?)");
        $stmt_item->execute([$order_id, $item['product_id'], $item['variant_id'], $item['quantity'], $item['price']]);
        // Deduct stock
        $pdo->prepare("UPDATE products SET stock = MAX(0, stock - ?) WHERE id = ?")
            ->execute([$item['quantity'], $item['product_id']]);
    }

    $_SESSION['cart'] = [];
    $_SESSION['order_success'] = $order_id;
    header('Location: success.php');
    exit;
}

include 'templates/header.php';
?>

<main class="container" style="padding-top: 50px; max-width: 800px;">
    <h1>Checkout</h1>
    <p>Complete your order for <strong>Rs. <?php echo number_format($total_amount, 2); ?></strong></p>

    <div style="background: white; padding: 40px; border-radius: 20px; box-shadow: var(--shadow); margin-top: 30px;">
        <form method="POST">

            <!-- Contact Info Section -->
            <h3 style="margin-bottom: 20px;">Contact Info</h3>

            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px;">Full Name</label>
                <input type="text" name="name" required class="btn"
                       style="width: 100%; border: 1px solid #ddd; text-align: left; background: #fff;">
            </div>

            <div style="margin-bottom: 15px;">
                <label style="display: block; margin-bottom: 5px;">Mobile Number</label>
                <input type="tel" name="mobile" required class="btn"
                       placeholder="e.g. 0771234567"
                       style="width: 100%; border: 1px solid #ddd; text-align: left; background: #fff;">
            </div>

            <div style="margin-bottom: 20px;">
                <label style="display: block; margin-bottom: 5px;">Address</label>
                <textarea name="address" required rows="3"
                          style="width: 100%; border: 1px solid #ddd; border-radius: 8px; padding: 10px; font-size: 1rem; resize: vertical; box-sizing: border-box;"></textarea>
            </div>

            <div style="margin-bottom: 30px;">
                <label style="display: block; margin-bottom: 5px;">Google Maps Location Link (Optional)</label>
                <div style="display: flex; gap: 10px; margin-bottom: 8px;">
                    <input type="url" name="google_maps_link" id="google-maps-link" placeholder="Paste Google Maps URL or coordinates here" class="btn"
                           style="flex: 1; border: 1px solid #ddd; text-align: left; background: #fff; margin: 0; padding: 10px 15px; border-radius: 8px;">
                    <button type="button" onclick="openGoogleMapsForLocation()" class="btn btn-secondary" 
                            style="white-space: nowrap; padding: 10px 20px; display: flex; align-items: center; gap: 8px; font-weight: 500; font-size: 0.9rem; border: 1px solid #ccc; background: #f1f2f6; cursor: pointer; border-radius: 8px;">
                        📍 Open Maps App
                    </button>
                </div>
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                    <span style="font-size: 0.8rem; color: #7f8c8d;">
                        Tap "Open Maps App" to search for your location, click share, and copy the link.
                    </span>
                    <button type="button" id="gps-btn" onclick="getGPSLocation(event)" class="btn btn-secondary" 
                            style="font-size: 0.82rem; padding: 8px 14px; display: inline-flex; align-items: center; gap: 6px; font-weight: 600; color: #2c3e50; border: 1px solid #bdc3c7; background: #fff; cursor: pointer; border-radius: 8px; transition: all 0.2s;">
                        📡 Get Current GPS Location
                    </button>
                </div>
            </div>

            <!-- Payment Section -->
            <h3 style="margin-bottom: 15px;">Payment Method</h3>

            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 30px; border: 1px solid #eee;">

                <!-- Cash on Delivery -->
                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; margin-bottom: 15px; font-size: 1rem;">
                    <input type="radio" name="payment_method" value="cash_on_delivery" id="cod" checked
                           onchange="toggleCardFields()"
                           style="width: 18px; height: 18px; accent-color: var(--primary, #e74c3c); cursor: pointer;">
                    <span>💵 Cash on Delivery</span>
                </label>

                <!-- Credit / Debit Card -->
                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; font-size: 1rem;">
                    <input type="radio" name="payment_method" value="credit_debit_card" id="card"
                           onchange="toggleCardFields()"
                           style="width: 18px; height: 18px; accent-color: var(--primary, #e74c3c); cursor: pointer;">
                    <span>💳 Credit / Debit Card</span>
                </label>

                <!-- Card Fields (hidden by default) -->
                <div id="card-fields" style="display: none; margin-top: 20px;">
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 5px; font-size: 0.85rem; color: #666;">Card Number</label>
                        <input type="text" name="card_number" placeholder="XXXX XXXX XXXX XXXX" class="btn"
                               style="width: 100%; border: 1px solid #ddd; text-align: left; background: #fff;">
                    </div>
                    <div style="display: flex; gap: 15px;">
                        <div style="flex: 1;">
                            <label style="display: block; margin-bottom: 5px; font-size: 0.85rem; color: #666;">Expiry Date</label>
                            <input type="text" name="card_expiry" placeholder="MM/YY" class="btn"
                                   style="width: 100%; border: 1px solid #ddd; text-align: left; background: #fff;">
                        </div>
                        <div style="flex: 1;">
                            <label style="display: block; margin-bottom: 5px; font-size: 0.85rem; color: #666;">CVC</label>
                            <input type="text" name="card_cvc" placeholder="CVC" class="btn"
                                   style="width: 100%; border: 1px solid #ddd; text-align: left; background: #fff;">
                        </div>
                    </div>
                </div>

            </div>

            <button type="submit" name="place_order" class="btn btn-primary"
                    style="width: 100%; padding: 15px; font-size: 1.1rem;">Pay &amp; Place Order</button>
        </form>
    </div>
</main>

<script>
function toggleCardFields() {
    var cardRadio  = document.getElementById('card');
    var cardFields = document.getElementById('card-fields');
    cardFields.style.display = cardRadio.checked ? 'block' : 'none';
}

function openGoogleMapsForLocation() {
    // Standard Google Maps link triggers the Google Maps app automatically on mobile devices, or falls back to web on desktop
    window.open("https://www.google.com/maps", "_blank");
}

function getGPSLocation(event) {
    if (navigator.geolocation) {
        var btn = document.getElementById('gps-btn');
        var originalText = btn.innerHTML;
        btn.innerHTML = "📡 Fetching GPS Location...";
        btn.style.opacity = '0.7';
        btn.disabled = true;
        
        navigator.geolocation.getCurrentPosition(function(position) {
            var lat = position.coords.latitude;
            var lng = position.coords.longitude;
            var mapsUrl = "https://www.google.com/maps?q=" + lat + "," + lng;
            document.getElementById('google-maps-link').value = mapsUrl;
            btn.innerHTML = "📡 GPS Location Retrieved!";
            btn.style.color = '#27ae60';
            btn.style.borderColor = '#2ecc71';
            btn.style.opacity = '1';
            btn.disabled = false;
            setTimeout(function() {
                btn.innerHTML = originalText;
                btn.style.color = '#2c3e50';
                btn.style.borderColor = '#bdc3c7';
            }, 3000);
        }, function(error) {
            btn.innerHTML = originalText;
            btn.style.opacity = '1';
            btn.disabled = false;
            var errMsg = "Unable to retrieve GPS location.";
            switch(error.code) {
                case error.PERMISSION_DENIED:
                    errMsg = "Permission denied. Please grant location access or copy/paste the link manually from Google Maps.";
                    break;
                case error.POSITION_UNAVAILABLE:
                    errMsg = "Location information is unavailable on this device.";
                    break;
                case error.TIMEOUT:
                    errMsg = "The request to get user location timed out.";
                    break;
            }
            alert(errMsg);
        }, {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 0
        });
    } else {
        alert("Geolocation is not supported by this browser.");
    }
}
</script>

<?php include 'templates/footer.php'; ?>
