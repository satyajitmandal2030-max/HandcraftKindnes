<?php
// =========================================================================
// PRODUCT DETAIL PAGE
// =========================================================================
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Ensure DB Connection
if (!file_exists('db_connect.php')) {
    die("Error: db_connect.php not found.");
}
include 'db_connect.php';

// 1. SMART LOGO FINDER (Matches Index.php)
$logo_candidates = [
    "logo.png",                                   // Priority 1: logo.png in Root
    "uploads/logo.png",                           // Priority 2: logo.png in Uploads
    "logo.jpg",                                   // Priority 3: logo.jpg
    "Untitled_design-removebg-preview.png",       // Priority 4: Old Name
    "uploads/Untitled_design-removebg-preview.png"
];

$logo_src = "https://placehold.co/150x50/ff8fa3/white?text=HKC"; // Default fallback

foreach ($logo_candidates as $file) {
    if (file_exists($file)) {
        $logo_src = $file; // Found the correct file!
        break;
    }
}

// 2. IMAGE PATH HELPER
function getSafePath($path) {
    if (empty($path)) return '';
    if (strpos($path, 'http') === 0) return $path;
    if (strpos($path, 'uploads/') === 0) return $path;
    return 'uploads/' . $path;
}

// 3. GET PRODUCT ID & DETAILS
$product_id = isset($_GET['id']) ? $_GET['id'] : '';
$product = null;

if ($product_id) {
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("s", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $product = $result->fetch_assoc();
        
        // FIX: Define fallback if missing
        if (!isset($product['fallback']) || empty($product['fallback'])) {
            $product['fallback'] = 'https://placehold.co/400x400?text=' . urlencode($product['title']);
        }
        
        // Ensure description is not empty
        if (empty($product['description'])) {
            $product['description'] = "Handcrafted with premium materials. This unique item offers warmth, style, and a personal touch.";
        }
    }
    $stmt->close();
}

// 4. FETCH SUGGESTED PRODUCTS (Same Category)
$suggested_products = [];
if ($product) {
    $cat_id = $product['category_id'];
    $s_stmt = $conn->prepare("SELECT * FROM products WHERE category_id = ? AND id != ? LIMIT 4");
    $s_stmt->bind_param("ss", $cat_id, $product_id);
    $s_stmt->execute();
    $s_result = $s_stmt->get_result();
    
    while($row = $s_result->fetch_assoc()) {
        if (!isset($row['fallback']) || empty($row['fallback'])) {
            $row['fallback'] = 'https://placehold.co/150?text=' . urlencode($row['title']);
        }
        $suggested_products[] = $row;
    }
    $s_stmt->close();
}

// Handle Missing Product
if (!$product) {
    $page_title = "Product Not Found";
} else {
    $page_title = $product['title'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title><?php echo $page_title; ?> - Handcraft Kindness Creation</title>
    
    <!-- External Icons & Fonts -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&family=Great+Vibes&display=swap" rel="stylesheet">

    <style>
        /* ========================================= */
        /* GLOBAL STYLES (Matching Index.php)        */
        /* ========================================= */
        :root {
            --header-bg: #C38DEB;
            --primary: #C38DEB;
            --middle-bg-start: #F5D8F6;
            --middle-bg-end: #B4DDFB;
            --page-bg: #f9f9f9;
            --footer-bg: #222;
            --footer-text: #ddd;
            --text-dark: #333;
        }

        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0; padding: 0;
            padding-top: calc(70px + env(safe-area-inset-top));
            background: linear-gradient(180deg, var(--middle-bg-start) 0%, var(--middle-bg-end) 100%); 
            color: var(--text-dark);
            min-height: 100vh;
            -webkit-overflow-scrolling: touch;
        }

        /* HEADER */
        header {
            background: var(--header-bg);
            color: white; 
            height: calc(70px + env(safe-area-inset-top)); 
            padding-top: env(safe-area-inset-top);
            padding-left: calc(15px + env(safe-area-inset-left));
            padding-right: calc(15px + env(safe-area-inset-right));
            display: flex; align-items: center; justify-content: space-between;
            position: fixed; top: 0; left: 0; right: 0; z-index: 1000;
            box-shadow: 0 4px 15px rgba(195, 141, 235, 0.4);
            transition: all 0.4s ease;
        }
        
        header.scrolled {
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        header.scrolled .icon-btn, 
        header.scrolled .logo { color: #333 !important; }
        header.scrolled .cart-badge { background: var(--primary); color: white; }

        .header-left, .header-right { display: flex; align-items: center; gap: 10px; }
        .icon-btn { background: transparent; border: none; color: white; font-size: 20px; cursor: pointer; text-decoration: none; padding: 5px; display: flex; align-items: center; justify-content: center; transition: color 0.3s; }
        .logo { font-size: 24px; font-family: 'Great Vibes', cursive; color: white; text-decoration: none; display: flex; align-items: center; transition: color 0.3s; }
        .logo-img { height: 50px; width: auto; object-fit: contain; }

        /* Cart Badge */
        .cart-btn { position: relative; }
        .cart-badge { position: absolute; top: -5px; right: -8px; background: white; color: var(--primary); font-size: 10px; font-weight: bold; width: 16px; height: 16px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }

        /* ========================================= */
        /* PRODUCT DETAIL CONTAINER                  */
        /* ========================================= */
        .product-container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
            display: flex;
            gap: 40px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.05);
            overflow: hidden;
            min-height: 500px;
        }

        /* Left Side: Image */
        .product-gallery {
            flex: 1;
            padding: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #fffafa;
        }
        .main-image {
            width: 100%;
            max-width: 500px;
            height: auto;
            object-fit: contain;
            border-radius: 15px;
            transition: transform 0.3s;
        }
        .main-image:hover { transform: scale(1.02); }

        /* Right Side: Info */
        .product-info-section {
            flex: 1;
            padding: 40px 20px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .breadcrumb { font-size: 14px; color: #777; margin-bottom: 15px; }
        .breadcrumb a { color: #777; text-decoration: none; }
        .breadcrumb a:hover { color: var(--primary); }

        h1.product-title { font-size: 36px; margin: 0 0 10px 0; color: #222; }
        .product-price { font-size: 28px; color: var(--primary); font-weight: 700; margin-bottom: 20px; }
        
        .product-desc { line-height: 1.8; color: #555; margin-bottom: 30px; font-size: 16px; }

        /* Quantity Selector */
        .quantity-wrapper { display: flex; align-items: center; gap: 15px; margin-bottom: 30px; }
        .qty-label { font-weight: 600; }
        .qty-input-group { display: flex; align-items: center; border: 1px solid #ddd; border-radius: 25px; overflow: hidden; }
        .qty-btn { background: #f0f0f0; border: none; padding: 10px 15px; cursor: pointer; font-size: 16px; transition: 0.2s; }
        .qty-btn:hover { background: #e0e0e0; }
        #qty-display { width: 40px; text-align: center; border: none; font-weight: bold; background: transparent; }

        /* Action Buttons */
        .action-buttons { display: flex; gap: 15px; }
        .btn { 
            flex: 1; padding: 15px; border-radius: 30px; font-size: 16px; font-weight: 600; 
            cursor: pointer; transition: 0.3s; border: none; text-transform: uppercase; letter-spacing: 1px;
        }
        .btn-cart { background: white; color: var(--primary); border: 2px solid var(--primary); }
        .btn-cart:hover { background: #fff0f5; }
        .btn-buy { background: var(--primary); color: white; box-shadow: 0 4px 15px rgba(195, 141, 235, 0.4); }
        .btn-buy:hover { transform: translateY(-3px); box-shadow: 0 6px 20px rgba(195, 141, 235, 0.6); }

        /* ========================================= */
        /* SUGGESTED PRODUCTS SECTION                */
        /* ========================================= */
        .suggested-section {
            max-width: 1200px;
            margin: 50px auto;
            padding: 0 20px;
        }
        .suggested-title {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 20px;
            color: #333;
            border-left: 5px solid var(--primary);
            padding-left: 15px;
        }
        .suggested-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 20px;
        }
        .suggested-card {
            background: white;
            padding: 10px;
            border-radius: 15px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.05);
            text-align: center;
            cursor: pointer;
            transition: transform 0.2s;
            border: 1px solid transparent;
        }
        .suggested-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary);
        }
        .suggested-card img {
            width: 100%;
            height: 150px;
            object-fit: contain;
            border-radius: 10px;
            margin-bottom: 10px;
        }
        .suggested-card h3 {
            font-size: 14px;
            margin: 5px 0;
            color: #333;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .suggested-price {
            color: var(--primary);
            font-weight: 700;
            font-size: 16px;
        }

        /* Error State */
        .error-container { text-align: center; padding: 100px 20px; }
        .error-icon { font-size: 50px; color: #ccc; margin-bottom: 20px; }

        /* ========================================= */
        /* FOOTER (Same as Cart/Index)               */
        /* ========================================= */
        .main-footer { background-color: var(--footer-bg); color: var(--footer-text); padding: 60px 0 20px 0; margin-top: 60px; font-size: 14px; }
        .footer-container { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 1.5fr 1fr 1fr 1.2fr; gap: 30px; padding: 0 20px; }
        .footer-col h4 { color: white; margin-bottom: 20px; font-size: 16px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; }
        .footer-logo { font-family: 'Great Vibes', cursive; font-size: 32px; color: white; text-decoration: none; display: block; margin-bottom: 10px; }
        .brand-desc { line-height: 1.6; margin-bottom: 20px; opacity: 0.8; }
        .footer-socials { display: flex; gap: 15px; }
        .footer-socials a { color: white; background: rgba(255,255,255,0.1); width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: 0.3s; font-size: 24px; }
        .footer-socials a:hover { background: var(--primary); transform: translateY(-3px); }
        .footer-links { list-style: none; padding: 0; }
        .footer-links li { margin-bottom: 10px; }
        .footer-links a { color: var(--footer-text); text-decoration: none; transition: 0.3s; }
        .footer-links a:hover { color: var(--primary); padding-left: 5px; }
        .newsletter-text { margin-bottom: 15px; opacity: 0.8; }
        .newsletter-form { display: flex; background: rgba(255,255,255,0.1); border-radius: 50px; overflow: hidden; }
        .newsletter-form input { background: transparent; border: none; padding: 10px 15px; color: white; width: 100%; outline: none; }
        .newsletter-form button { background: var(--primary); border: none; color: white; padding: 0 20px; cursor: pointer; transition: 0.3s; }
        .newsletter-form button:hover { background: white; color: var(--primary); }
        .footer-bottom { border-top: 1px solid rgba(255,255,255,0.1); margin-top: 40px; padding-top: 20px; text-align: center; padding-bottom: calc(20px + env(safe-area-inset-bottom)); }

        /* Toast & Mobile */
        .toast { visibility: hidden; min-width: 250px; background-color: #333; color: #fff; text-align: center; border-radius: 25px; padding: 16px; position: fixed; z-index: 2000; left: 50%; bottom: 30px; transform: translateX(-50%); font-size: 14px; opacity: 0; transition: opacity 0.5s, bottom 0.5s; }
        .toast.show { visibility: visible; opacity: 1; bottom: 50px; }

        @media (max-width: 768px) {
            .product-container { flex-direction: column; gap: 0; margin: 0; border-radius: 0; width: 100%; box-shadow: none; }
            .product-gallery { padding: 20px; background: white; }
            .product-info-section { padding: 20px; padding-top: 0; }
            .product-title { font-size: 28px; }
            .product-price { font-size: 24px; }
            .action-buttons { flex-direction: column; gap: 10px; position: fixed; bottom: 0; left: 0; right: 0; background: white; padding: 15px; box-shadow: 0 -4px 10px rgba(0,0,0,0.1); padding-bottom: calc(15px + env(safe-area-inset-bottom)); z-index: 900; }
            
            /* Suggested Grid Mobile */
            .suggested-grid { grid-template-columns: repeat(2, 1fr); gap: 15px; }
            
            body { padding-bottom: 100px; /* Space for fixed buttons */ }
            .footer-container { grid-template-columns: 1fr; text-align: center; gap: 40px; }
            .footer-socials { justify-content: center; }
            .footer-links a:hover { padding-left: 0; color: var(--primary); }
        }

        /* Sidebar Menu */
         .side-menu-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 2000; opacity: 0; pointer-events: none; transition: 0.3s; }
         .side-menu-overlay.active { opacity: 1; pointer-events: auto; }
         .side-menu { position: fixed; top: 0; left: -300px; width: 280px; height: 100%; background: white; z-index: 2001; transition: 0.3s; padding-top: env(safe-area-inset-top); box-shadow: 2px 0 10px rgba(0,0,0,0.1); display: flex; flex-direction: column; }
         .side-menu.active { left: 0; }
         .side-menu-header { background: var(--header-bg); color: white; padding: 20px; display: flex; justify-content: space-between; height: 70px; align-items: center; }
         .side-menu-title { margin: 0; font-family: 'Great Vibes', cursive; font-size: 28px; }
         .side-menu-links { list-style: none; padding: 20px; }
         .side-menu-links a { text-decoration: none; color: #333; display: flex; gap: 15px; padding: 15px 0; border-bottom: 1px solid #eee; }
         .side-menu-links a:hover { color: var(--primary); padding-left: 5px; }
         .side-menu-links i { width: 25px; text-align: center; color: var(--primary); }
         .side-menu-footer { padding: 20px; text-align: center; background: #f9f9f9; border-top: 1px solid #eee; }
    </style>
</head>
<body>

    <!-- HEADER -->
    <header>
        <div class="header-left">
            <button class="icon-btn menu-btn" onclick="toggleMenu()"><i class="fa-solid fa-bars"></i></button>
            <a href="index.php" class="logo">
                <!-- UPDATED: Using Smart Logo Finder Src -->
                <img src="<?php echo $logo_src; ?>" onerror="this.src='https://placehold.co/100x50/ff8fa3/white?text=HKC'" alt="HKC" class="logo-img">
            </a>
        </div>
        <div class="header-right">
            <!-- PHP AUTH BUTTON -->
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="account.php" class="icon-btn login-btn" style="width:auto; font-size:14px; font-weight:600; padding:5px 10px;">
                    <i class="fa-solid fa-circle-user" style="margin-right:5px; font-size:18px;"></i> Hi, <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                </a>
            <?php else: ?>
                <a href="login.php" class="icon-btn login-btn" id="auth-btn"><i class="fa-solid fa-user"></i></a>
            <?php endif; ?>
            <a href="cart.php" class="icon-btn cart-btn">
                <i class="fa-solid fa-cart-shopping"></i><span id="cart-count" class="cart-badge">0</span>
            </a>
        </div>
    </header>

    <?php if ($product): ?>
        <!-- PRODUCT CONTENT -->
        <div class="product-container">
            <div class="product-gallery">
                <img src="<?php echo getSafePath($product['image_url']); ?>" 
                     onerror="this.src='<?php echo $product['fallback']; ?>'" 
                     alt="<?php echo htmlspecialchars($product['title']); ?>" 
                     class="main-image">
            </div>
            
            <div class="product-info-section">
                <div class="breadcrumb">
                    <a href="index.php">Home</a> / <a href="all_products.php">Shop</a> / <?php echo htmlspecialchars($product['title']); ?>
                </div>
                
                <h1 class="product-title"><?php echo htmlspecialchars($product['title']); ?></h1>
                <div class="product-price">₹<?php echo number_format($product['price']); ?></div>
                
                <p class="product-desc"><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
                
                <div class="quantity-wrapper">
                    <span class="qty-label">Quantity:</span>
                    <div class="qty-input-group">
                        <button class="qty-btn" onclick="updateQty(-1)">-</button>
                        <span id="qty-display">1</span>
                        <button class="qty-btn" onclick="updateQty(1)">+</button>
                    </div>
                </div>
                
                <div class="action-buttons">
                    <button class="btn btn-cart" onclick="addToCart(false)">Add to Cart</button>
                    <button class="btn btn-buy" onclick="addToCart(true)">Buy Now</button>
                </div>
            </div>
        </div>

        <!-- SUGGESTED PRODUCTS SECTION -->
        <?php if (!empty($suggested_products)): ?>
        <div class="suggested-section">
            <h3 class="suggested-title">You Might Also Like</h3>
            <div class="suggested-grid">
                <?php foreach ($suggested_products as $sp): ?>
                    <div class="suggested-card" onclick="window.location.href='product_detail.php?id=<?php echo $sp['id']; ?>'">
                        <img src="<?php echo getSafePath($sp['image_url']); ?>" 
                             onerror="this.src='https://placehold.co/150?text=<?php echo urlencode($sp['title']); ?>'" 
                             alt="<?php echo htmlspecialchars($sp['title']); ?>">
                        <h3><?php echo htmlspecialchars($sp['title']); ?></h3>
                        <div class="suggested-price">₹<?php echo number_format($sp['price']); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

    <?php else: ?>
        <!-- ERROR STATE -->
        <div class="error-container">
            <div class="error-icon"><i class="fa-regular fa-face-frown"></i></div>
            <h2>Product Not Found</h2>
            <p>We couldn't find the product you are looking for.</p>
            <br>
            <a href="all_products.php" class="btn btn-buy" style="text-decoration: none; padding: 10px 30px;">Go to Shop</a>
        </div>
    <?php endif; ?>

    <!-- FOOTER -->
    <footer class="main-footer">
        <div class="footer-container">
            <div class="footer-col brand-col">
                <a href="index.php" class="footer-logo">Handcraft Kindness Creation</a>
                <p class="brand-desc">Handcrafted with premium materials, sustainability, and endless love. Making the world softer, one stitch at a time.</p>
                <div class="footer-socials">
                    <a href="https://www.instagram.com/handcraft25_kindness?igsh=MXNzYnNiZzAzbjg1aw==" target="_blank"><i class="fa-brands fa-instagram"></i></a>
                    <a href="https://www.facebook.com/share/1Bwh2juEim/" target="_blank"><i class="fa-brands fa-facebook-f"></i></a>
                </div>
            </div>
            <div class="footer-col">
                <h4>Shop</h4>
                <ul class="footer-links">
                    <li><a href="all_products.php">Best Sales</a></li>
                    <li><a href="custom_order.php">Custom Orders</a></li>
                    <li><a href="all_products.php">Accessories</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Customer Care</h4>
                <ul class="footer-links">
                    <li><a href="shipping.php">Shipping Policy</a></li>
                    <li><a href="returns.php">Returns & Exchanges</a></li>
                    <li><a href="privacy.php">Privacy Policy</a></li>
                    <li><a href="admin_login.php" style="color: #666; font-size: 12px;">Admin Login</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Stay in the Loop</h4>
                <p class="newsletter-text">Subscribe for exclusive updates & discounts.</p>
                <form class="newsletter-form" action="subscribe.php" method="POST">
                    <input type="email" name="email" placeholder="Your email address" required>
                    <button type="submit"><i class="fa-solid fa-paper-plane"></i></button>
                </form>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date("Y"); ?> Handcraft Kindness Creation. All rights reserved.</p>
        </div>
    </footer>

    <!-- SIDEBAR MENU -->
    <div class="side-menu-overlay" onclick="toggleMenu()"></div>
    <div class="side-menu" id="sideMenu">
        <div class="side-menu-header">
            <h2 class="side-menu-title">Menu</h2>
            <button class="icon-btn close-menu-btn" onclick="toggleMenu()"><i class="fa-solid fa-times"></i></button>
        </div>
        <ul class="side-menu-links">
            <li><a href="index.php"><i class="fa-solid fa-home"></i> Home</a></li>
            <li><a href="all_products.php"><i class="fa-solid fa-shop"></i> Shop All</a></li>
            <li><a href="custom_order.php"><i class="fa-solid fa-gift"></i> Custom Orders</a></li>
            <li><a href="account.php"><i class="fa-solid fa-user"></i> My Account</a></li>
            <li><a href="about.php"><i class="fa-solid fa-info-circle"></i> About Us</a></li>
            <?php if (isset($_SESSION['user_id'])): ?>
                <li><a href="#" onclick="handleLogout()"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a></li>
            <?php else: ?>
                <li><a href="login.php"><i class="fa-solid fa-right-to-bracket"></i> Sign In</a></li>
            <?php endif; ?>
        </ul>
        <div class="side-menu-footer">
            <p>Follow Us</p>
            <div class="footer-socials" style="justify-content: center; margin-top: 10px;">
                 <a href="https://www.instagram.com/handcraft25_kindness?igsh=MXNzYnNiZzAzbjg1aw==" target="_blank" style="background:#ddd; color:#333;"><i class="fa-brands fa-instagram"></i></a>
                 <a href="https://www.facebook.com/share/1Bwh2juEim/" target="_blank" style="background:#ddd; color:#333;"><i class="fa-brands fa-facebook-f"></i></a>
            </div>
        </div>
    </div>

    <div id="toast" class="toast">Added to cart!</div>

    <script>
        let currentQty = 1;
        const productId = "<?php echo $product ? $product['id'] : ''; ?>";
        const productTitle = "<?php echo $product ? $product['title'] : ''; ?>";
        const productPrice = <?php echo $product ? $product['price'] : 0; ?>;
        const productImg = "<?php echo $product ? getSafePath($product['image_url']) : ''; ?>";

        function updateQty(change) {
            currentQty += change;
            if (currentQty < 1) currentQty = 1;
            document.getElementById('qty-display').innerText = currentQty;
        }

        function addToCart(redirect) {
            if (!productId) return;

            const newItem = {
                id: productId,
                title: productTitle,
                price: productPrice,
                img: productImg,
                qty: currentQty
            };

            const CART_KEY = 'myCrochetCart';
            const stored = localStorage.getItem(CART_KEY);
            const cartItems = stored ? JSON.parse(stored) : [];
            
            const existingIndex = cartItems.findIndex(item => item.id === newItem.id);
            if(existingIndex > -1) {
                cartItems[existingIndex].qty += currentQty;
            } else {
                cartItems.push(newItem);
            }
            
            localStorage.setItem(CART_KEY, JSON.stringify(cartItems));
            updateCartCount();

            if (redirect) {
                window.location.href = 'cart.php';
            } else {
                showToast("Added " + currentQty + " to cart!");
            }
        }

        function updateCartCount() {
            const stored = localStorage.getItem('myCrochetCart');
            const cartItems = stored ? JSON.parse(stored) : [];
            const total = cartItems.reduce((acc, item) => acc + item.qty, 0);
            const badge = document.getElementById('cart-count');
            if(badge) badge.innerText = total;
        }

        function showToast(msg) {
            const t = document.getElementById("toast");
            t.innerText = msg;
            t.className = "toast show";
            setTimeout(() => t.className = t.className.replace("show", ""), 3000);
        }

        function toggleMenu() {
            const menu = document.getElementById('sideMenu');
            const overlay = document.querySelector('.side-menu-overlay');
            menu.classList.toggle('active');
            overlay.classList.toggle('active');
        }
        
        function handleLogout() {
             if(confirm("Are you sure you want to log out?")) {
                localStorage.removeItem('isLoggedIn');
                localStorage.removeItem('userName');
                window.location.href = 'logout.php';
            }
        }
        
        window.addEventListener('scroll', () => {
            const header = document.querySelector('header');
            if(window.scrollY > 50) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        });

        document.addEventListener('DOMContentLoaded', updateCartCount);
    </script>
</body>
</html>