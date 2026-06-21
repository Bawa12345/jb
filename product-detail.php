<?php
require_once 'includes/db.php';

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
$stmt->execute([$id]);
$product = $stmt->fetch();

if (!$product) {
    header('Location: products.php');
    exit;
}

// Fetch variants
$vStmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id = ?");
$vStmt->execute([$id]);
$variants = $vStmt->fetchAll();

// Fetch secondary images
$imgStmt = $pdo->prepare("SELECT image_url FROM product_images WHERE product_id = ?");
$imgStmt->execute([$id]);
$sec_images = $imgStmt->fetchAll(PDO::FETCH_COLUMN);

// Combine primary, secondary, and variant images
$all_images = [];
if (!empty($product['image_url'])) {
    $all_images[] = $product['image_url'];
}
if (!empty($sec_images)) {
    $all_images = array_merge($all_images, $sec_images);
}
if (!empty($variants)) {
    foreach ($variants as $v) {
        if (!empty($v['image_url']) && !in_array($v['image_url'], $all_images)) {
            $all_images[] = $v['image_url'];
        }
    }
}

include 'templates/header.php';
?>
<style>
    .product-gallery {
        width: 100%;
    }
    .slider-container {
        position: relative;
        width: 100%;
        overflow: hidden;
        border-radius: 20px;
        box-shadow: var(--shadow);
        background: #fff;
    }
    .slider-wrapper {
        display: flex;
        transition: transform 0.4s cubic-bezier(0.25, 1, 0.5, 1);
        width: 100%;
        cursor: grab;
    }
    .slider-wrapper:active {
        cursor: grabbing;
    }
    .slide {
        min-width: 100%;
        width: 100%;
        aspect-ratio: 4/3;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #fdfdfd;
    }
    .slide img {
        max-width: 100%;
        max-height: 100%;
        width: 100%;
        height: 100%;
        object-fit: cover;
        user-select: none;
        -webkit-user-drag: none;
    }
    .slider-btn {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        background: rgba(255, 255, 255, 0.9);
        color: #333;
        border: none;
        width: 44px;
        height: 44px;
        border-radius: 50%;
        font-size: 1.25rem;
        font-weight: bold;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        transition: all 0.2s ease;
        z-index: 10;
    }
    .slider-btn:hover {
        background: #fff;
        transform: translateY(-50%) scale(1.05);
    }
    .prev-btn { left: 15px; }
    .next-btn { right: 15px; }
    
    .slider-thumbnails {
        display: flex;
        gap: 12px;
        margin-top: 15px;
        flex-wrap: wrap;
    }
    .thumbnail {
        width: 70px;
        height: 60px;
        border-radius: 8px;
        overflow: hidden;
        border: 2px solid #e0e0e0;
        cursor: pointer;
        transition: all 0.2s ease;
        opacity: 0.7;
    }
    .thumbnail:hover, .thumbnail.active {
        border-color: var(--accent-color, #f1c40f);
        opacity: 1;
        transform: translateY(-2px);
    }
    .thumbnail img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
</style>

<main class="container" style="padding-top: 50px;">
    <div style="display: flex; gap: 50px; align-items: flex-start;">
        <div style="flex: 1;">
            <div class="product-gallery">
                <?php if (count($all_images) > 1): ?>
                    <div class="slider-container">
                        <div class="slider-wrapper" id="slider-wrapper">
                            <?php foreach ($all_images as $img): ?>
                                <div class="slide">
                                    <img src="assets/images/<?php echo htmlspecialchars($img); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button type="button" class="slider-btn prev-btn" id="prev-btn">&lt;</button>
                        <button type="button" class="slider-btn next-btn" id="next-btn">&gt;</button>
                    </div>
                    <div class="slider-thumbnails">
                        <?php foreach ($all_images as $index => $img): ?>
                            <div class="thumbnail <?php echo $index === 0 ? 'active' : ''; ?>" data-slide="<?php echo $index; ?>">
                                <img src="assets/images/<?php echo htmlspecialchars($img); ?>" alt="Thumbnail">
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="single-image">
                        <img src="assets/images/<?php echo htmlspecialchars($all_images[0] ?? 'placeholder.png'); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" style="width: 100%; border-radius: 20px; box-shadow: var(--shadow);">
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div style="flex: 1;">
            <h1 style="font-size: 3rem; margin-bottom: 10px;"><?php echo htmlspecialchars($product['name']); ?></h1>
            <p style="font-size: 1.5rem; color: var(--accent-color); font-weight: 700; margin-bottom: 20px;" id="display-price">
                Rs. <?php echo number_format($product['base_price'], 2); ?>
            </p>
            <p style="margin-bottom: 30px; color: var(--text-light);"><?php echo htmlspecialchars($product['description']); ?></p>

            <form action="cart.php" method="POST">
                <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                
                <?php if ($variants): ?>
                    <div style="margin-bottom: 20px;">
                        <label style="display: block; font-weight: 600; margin-bottom: 10px;">Select Size / Variation:</label>
                        <select name="variant_id" id="variant-select" class="btn" style="width: 100%; border: 1px solid #ddd; background: white; text-align: left; padding: 10px 15px;" required>
                            <?php foreach ($variants as $variant): 
                                $img_index = 0; // default to first image (base product image)
                                if (!empty($variant['image_url'])) {
                                    $found_index = array_search($variant['image_url'], $all_images);
                                    if ($found_index !== false) {
                                        $img_index = $found_index;
                                    }
                                }
                            ?>
                                <option value="<?php echo $variant['id']; ?>" 
                                        data-price="<?php echo $variant['price']; ?>"
                                        data-image-index="<?php echo $img_index; ?>"
                                        data-image-url="assets/images/<?php echo htmlspecialchars($variant['image_url'] ? $variant['image_url'] : $product['image_url']); ?>">
                                    <?php echo htmlspecialchars($variant['size_name']); ?> - Rs. <?php echo number_format($variant['price'], 2); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endif; ?>

                <div style="margin-bottom: 30px; display: flex; gap: 15px;">
                    <div style="flex: 1;">
                        <label style="display: block; font-weight: 600; margin-bottom: 10px;">Quantity:</label>
                        <input type="number" name="quantity" value="1" min="1" class="btn" style="width: 100%; border: 1px solid #ddd; padding: 10px;">
                    </div>
                </div>

                <button type="submit" name="add_to_cart" class="btn btn-primary" style="width: 100%; padding: 15px; font-size: 1.1rem;">Add to Cart</button>
            </form>
        </div>
    </div>
</main>

<script>
    const variantSelect = document.getElementById('variant-select');
    const priceDisplay = document.getElementById('display-price');

    if (variantSelect) {
        variantSelect.addEventListener('change', function() {
            const selected = this.options[this.selectedIndex];
            const price = selected.getAttribute('data-price');
            priceDisplay.textContent = 'Rs. ' + parseFloat(price).toLocaleString('en-US', {minimumFractionDigits: 2});

            // Slide to the variant's image index if a slider is active
            const imgIndex = selected.getAttribute('data-image-index');
            if (imgIndex !== null && imgIndex !== "") {
                if (typeof window.goToSlide === 'function') {
                    window.goToSlide(parseInt(imgIndex));
                } else {
                    // Fallback for single image layout
                    const mainImg = document.querySelector('.single-image img');
                    const imgUrl = selected.getAttribute('data-image-url');
                    if (mainImg && imgUrl) {
                        mainImg.src = imgUrl;
                    }
                }
            }
        });
        // Trigger initial price update
        variantSelect.dispatchEvent(new Event('change'));
    }

    // Carousel Image Slider logic
    document.addEventListener('DOMContentLoaded', function() {
        const wrapper = document.getElementById('slider-wrapper');
        if (!wrapper) return;

        const slides = document.querySelectorAll('.slide');
        const thumbnails = document.querySelectorAll('.thumbnail');
        const prevBtn = document.getElementById('prev-btn');
        const nextBtn = document.getElementById('next-btn');

        let currentIndex = 0;
        const totalSlides = slides.length;

        function goToSlide(index) {
            if (index < 0) index = 0;
            if (index >= totalSlides) index = totalSlides - 1;
            currentIndex = index;

            // Slide wrapper
            wrapper.style.transform = `translateX(-${currentIndex * 100}%)`;

            // Active thumbnail highlight
            thumbnails.forEach((thumb, i) => {
                if (i === currentIndex) {
                    thumb.classList.add('active');
                } else {
                    thumb.classList.remove('active');
                }
            });
        }
        window.goToSlide = goToSlide;

        // Navigation Buttons
        if (prevBtn) {
            prevBtn.addEventListener('click', () => {
                if (currentIndex > 0) {
                    goToSlide(currentIndex - 1);
                } else {
                    goToSlide(totalSlides - 1);
                }
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', () => {
                if (currentIndex < totalSlides - 1) {
                    goToSlide(currentIndex + 1);
                } else {
                    goToSlide(0);
                }
            });
        }

        // Thumbnail Clicks
        thumbnails.forEach(thumb => {
            thumb.addEventListener('click', function() {
                const index = parseInt(this.getAttribute('data-slide'));
                goToSlide(index);
            });
        });

        // Touch & Drag Support
        let isDragging = false;
        let startX = 0;

        wrapper.addEventListener('touchstart', touchStart);
        wrapper.addEventListener('touchend', touchEnd);
        wrapper.addEventListener('touchmove', touchMove);

        wrapper.addEventListener('mousedown', dragStart);
        wrapper.addEventListener('mouseup', dragEnd);
        wrapper.addEventListener('mouseleave', dragEnd);
        wrapper.addEventListener('mousemove', dragMove);

        function dragStart(event) {
            isDragging = true;
            startX = event.clientX;
            wrapper.style.transition = 'none';
        }

        function dragMove(event) {
            if (!isDragging) return;
            const currentX = event.clientX;
            const diffX = currentX - startX;
            const translate = -currentIndex * wrapper.clientWidth + diffX;
            wrapper.style.transform = `translateX(${translate}px)`;
        }

        function dragEnd(event) {
            if (!isDragging) return;
            isDragging = false;
            wrapper.style.transition = 'transform 0.4s cubic-bezier(0.25, 1, 0.5, 1)';
            
            const endX = event.clientX;
            const diffX = endX - startX;
            
            if (diffX < -70 && currentIndex < totalSlides - 1) {
                goToSlide(currentIndex + 1);
            } else if (diffX > 70 && currentIndex > 0) {
                goToSlide(currentIndex - 1);
            } else {
                goToSlide(currentIndex);
            }
        }

        // Touch handlers (prevent default scrolling during swipe if dragging horizontal)
        function touchStart(event) {
            isDragging = true;
            startX = event.touches[0].clientX;
            wrapper.style.transition = 'none';
        }

        function touchMove(event) {
            if (!isDragging) return;
            const currentX = event.touches[0].clientX;
            const diffX = currentX - startX;
            
            // Only slide if moving mostly horizontally
            const translate = -currentIndex * wrapper.clientWidth + diffX;
            wrapper.style.transform = `translateX(${translate}px)`;
        }

        function touchEnd(event) {
            if (!isDragging) return;
            isDragging = false;
            wrapper.style.transition = 'transform 0.4s cubic-bezier(0.25, 1, 0.5, 1)';
            
            const endX = event.changedTouches[0].clientX;
            const diffX = endX - startX;

            if (diffX < -50 && currentIndex < totalSlides - 1) {
                goToSlide(currentIndex + 1);
            } else if (diffX > 50 && currentIndex > 0) {
                goToSlide(currentIndex - 1);
            } else {
                goToSlide(currentIndex);
            }
        }
    });
</script>

<?php include 'templates/footer.php'; ?>
