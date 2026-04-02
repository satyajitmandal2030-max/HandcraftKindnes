<?php
// =========================================================================
// SHOP PAGE - HANDCRAFT KINDNESS CREATION
// =========================================================================
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 1. INCLUDE DATA SOURCE
if (file_exists('db_mock.php')) {
    include 'db_mock.php';
} else {
    $products = []; $categories = [];
}

// 2. SMART LOGO FINDER (Fixes logo.png not showing)
$logo_candidates = [
    "logo.png",                                   // Priority 1: logo.png in Root
    "uploads/logo.png",                           // Priority 2: logo.png in Uploads
    "logo.jpg",                                   // Priority 3: logo.jpg
    "Untitled_design-removebg-preview.png",       // Priority 4: Old Name
    "uploads/Untitled_design-removebg-preview.png"
];

$logo_src = "https://placehold.co/100x50/ff8fa3/white?text=HKC"; // Default fallback

foreach ($logo_candidates as $file) {
    if (file_exists($file)) {
        $logo_src = $file; // Found the correct file!
        break;
    }
}

// 3. FILTER LOGIC
$selected_cat = isset($_GET['cat']) ? htmlspecialchars($_GET['cat']) : 'all'; 
$filtered_products = [];
$page_title = "Handcrafted Collection";

if ($selected_cat === 'all') {
    $filtered_products = $products;
} else {
    foreach ($products as $p) {
        if (isset($p['category_id']) && $p['category_id'] === $selected_cat) {
            $filtered_products[] = $p;
        }
    }
    foreach($categories as $c) {
        if($c['id'] === $selected_cat) {
            $page_title = $c['name'] . " Collection";
            break;
        }
    }
}

// 4. IMAGE PATH HELPER
function getSafePath($path) {
    if (empty($path)) return '';
    if (strpos($path, 'http') === 0) return $path;
    if (file_exists($path)) return $path; // Check root
    if (strpos($path, 'uploads/') === 0) return $path;
    return 'uploads/' . $path;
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
         /* GLOBAL STYLES */
         :root { --header-bg: #C38DEB; --primary: #C38DEB; --middle-bg-start: #F5D8F6; --middle-bg-end: #B4DDFB; --section-bg: #FFFEFF; --card-bg: #FFFFFF; --footer-bg: #222; --footer-text: #ddd; --text-dark: #333; }
         * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
         input, button, textarea, select { -webkit-appearance: none; border-radius: 0; }
         body { font-family: 'Poppins', sans-serif; margin: 0; padding-top: calc(70px + env(safe-area-inset-top)); background: linear-gradient(180deg, var(--middle-bg-start) 0%, var(--middle-bg-end) 100%); color: #333; min-height: 100vh; }
         
         /* Header */
         header { background: var(--header-bg); color: white; height: calc(70px + env(safe-area-inset-top)); padding-top: env(safe-area-inset-top); padding-left: 15px; padding-right: 15px; display: flex; align-items: center; justify-content: space-between; position: fixed; top: 0; left: 0; right: 0; z-index: 1000; box-shadow: 0 4px 15px rgba(195, 141, 235, 0.4); transition: all 0.4s ease; }
         header.scrolled { background: rgba(255, 255, 255, 0.95); box-shadow: 0 4px 20px rgba(0,0,0,0.1); }
         header.scrolled .icon-btn, header.scrolled .logo { color: #333 !important; }
         header.scrolled .search-wrapper { background: rgba(0,0,0,0.05); }
         header.scrolled .search-input { color: #333; }
         header.scrolled .cart-badge { background: var(--primary); color: white; }
         .header-left, .header-right { display: flex; align-items: center; gap: 10px; }
         .icon-btn { background: transparent; border: none; color: white; font-size: 20px; cursor: pointer; padding: 5px; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: color 0.3s; }
         
         /* Logo Styles */
         .logo { text-decoration: none; display: flex; align-items: center; gap: 10px; }
         .logo-img { height: 50px; width: auto; object-fit: contain; }
         
         /* Search Bar & Cart */
         .search-wrapper { display: flex; align-items: center; background: rgba(255,255,255,0.25); border-radius: 30px; padding: 0 5px; transition: all 0.3s ease; }
         .search-input { border: none; outline: none; background: transparent; color: white; padding: 5px 10px; font-size: 16px; width: 200px; transition: width 0.3s ease; }
         .search-close { display: none; }
         .cart-btn { position: relative; }
         .cart-badge { position: absolute; top: -5px; right: -8px; background: white; color: var(--primary); font-size: 10px; font-weight: bold; width: 16px; height: 16px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }

         /* Shop Specific */
         .page-header { text-align: center; padding: 30px 20px 10px 20px; }
         .modern-title { font-family: 'Poppins', sans-serif; font-size: 36px; font-weight: 800; color: #222; }
         .highlight-text { color: var(--primary); font-style: italic; }
         .breadcrumb { font-size: 14px; color: #666; margin-top: 5px; }
         .breadcrumb a { color: #666; text-decoration: none; }
         .shop-container { max-width: 1300px; margin: 20px auto; padding: 0 20px; display: flex; gap: 30px; align-items: flex-start; }
         .shop-sidebar { width: 250px; flex-shrink: 0; background: var(--section-bg); padding: 20px; border-radius: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); position: sticky; top: 90px; }
         .shop-sidebar h3 { margin-top: 0; border-bottom: 2px solid var(--primary); padding-bottom: 10px; margin-bottom: 15px; color: #333; }
         .cat-list { list-style: none; padding: 0; margin: 0; }
         .cat-list li { margin-bottom: 8px; }
         .cat-list a { text-decoration: none; color: #555; display: block; padding: 10px; border-radius: 10px; transition: 0.2s; font-size: 15px; }
         .cat-list a:hover, .cat-list a.active { background: var(--primary); color: white; }
         .shop-main { flex: 1; }
         .product-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; }
         .product-card { background: var(--card-bg); padding: 10px; text-align: center; border-radius: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); cursor: pointer; transition: 0.2s; }
         .product-card:hover { transform: translateY(-5px); border-color: var(--primary); }
         .product-card img { width: 100%; height: 200px; object-fit: contain; border-radius: 15px; }
         .product-info h3 { margin: 5px 0; font-size: 16px; }
         .price { color: var(--primary); font-weight: bold; font-size: 18px; }
         .btn-group { display: flex; gap: 8px; margin-top: auto; }
         .btn-add, .btn-buy { flex: 1; padding: 10px 0; border-radius: 20px; font-size: 14px; font-weight: 600; cursor: pointer; border: none; }
         .btn-add { background: #f0f0f0; color: #333; } .btn-buy { background: #222; color: white; }
         .no-products { text-align: center; padding: 50px; background: rgba(255,255,255,0.5); border-radius: 20px; width: 100%; color: #666; }
         
         /* Footer */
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
        
         /* Mobile */
         @media (max-width: 768px) {
            .search-wrapper.active { position: absolute; top: 0; left: 0; width: 100%; padding-top: env(safe-area-inset-top); height: calc(70px + env(safe-area-inset-top)); z-index: 1001; background: white; display: flex; align-items: center; padding-left: 15px; padding-right: 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
            .search-wrapper { background: transparent; padding: 0; } .search-input { display: none; }
            .search-wrapper.active .search-input { display: block; width: 100%; color: #333; font-size: 16px; background: #f5f5f5; border-radius: 20px; padding: 8px 15px; margin-right: 10px; border: none; }
            .search-wrapper.active .search-trigger { display: none; } .search-wrapper.active .search-close { display: block; color: #333; font-size: 20px; }
             
            .shop-container { flex-direction: column; gap: 20px; }
            .shop-sidebar { width: 100%; padding: 10px; position: static; box-shadow: none; background: transparent; }
            .shop-sidebar h3 { display: none; }
            .cat-list { display: flex; gap: 10px; overflow-x: auto; scrollbar-width: none; padding-bottom: 5px; }
            .cat-list li { margin: 0; flex-shrink: 0; }
            .cat-list a { white-space: nowrap; background: white; border: 1px solid white; padding: 10px 20px; border-radius: 25px; font-size: 14px; }
            .cat-list a.active { background: var(--primary); color: white; }
            .product-grid { grid-template-columns: repeat(2, 1fr); gap: 10px; }
            .product-card { padding: 8px; }
            .product-card img { height: 140px; }
            .product-info h3 { font-size: 14px; }
            .price { font-size: 16px; }
            .btn-group { flex-direction: column; gap: 8px; }
            .footer-container { grid-template-columns: 1fr; text-align: center; gap: 40px; }
            .footer-socials { justify-content: center; }
         }
         /* Toast */
        .toast { visibility: hidden; min-width: 250px; background-color: #333; color: #fff; text-align: center; border-radius: 25px; padding: 16px; position: fixed; z-index: 2000; left: 50%; bottom: 30px; transform: translateX(-50%); opacity: 0; transition: 0.5s; }
        .toast.show { visibility: visible; opacity: 1; bottom: 50px; }
         /* Sidebar Menu */
         .side-menu-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 2000; opacity: 0; pointer-events: none; transition: 0.3s; }
         .side-menu-overlay.active { opacity: 1; pointer-events: auto; }
         .side-menu { position: fixed; top: 0; left: -300px; width: 280px; height: 100%; background: white; z-index: 2001; transition: 0.3s; padding-top: env(safe-area-inset-top); box-shadow: 2px 0 10px rgba(0,0,0,0.1); display: flex; flex-direction: column; }
         .side-menu.active { left: 0; }
         .side-menu-header { background: var(--header-bg); color: white; padding: 20px; display: flex; justify-content: space-between; height: 70px; align-items: center; }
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
                <!-- UPDATED: Logo Only, No Text -->
                <img src="<?php echo $logo_src; ?>" onerror="this.src='https://placehold.co/100x50/ff8fa3/white?text=HKC'" alt="Handcraft Kindness Creation" class="logo-img">
            </a>
        </div>
        <div class="header-right">
            <div class="search-wrapper" id="searchWrapper">
                <input type="text" class="search-input" id="searchInput" placeholder="Search items...">
                <button class="icon-btn search-trigger" onclick="toggleSearch()"><i class="fa-solid fa-magnifying-glass"></i></button>
                <button class="icon-btn search-close" onclick="toggleSearch()"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="account.php" class="icon-btn login-btn" style="width:auto; font-size:14px; font-weight:600; padding:5px 10px;"><i class="fa-solid fa-circle-user"></i> Hi, <?php echo htmlspecialchars($_SESSION['user_name']); ?></a>
            <?php else: ?>
                <a href="login.php" class="icon-btn login-btn"><i class="fa-solid fa-user"></i></a>
            <?php endif; ?>
            <a href="cart.php" class="icon-btn cart-btn"><i class="fa-solid fa-cart-shopping"></i><span id="cart-count" class="cart-badge">0</span></a>
        </div>
    </header>

    <!-- PAGE TITLE -->
    <div class="page-header">
        <h2 class="modern-title"><span class="highlight-text"><?php echo $page_title; ?></span></h2>
        <div class="breadcrumb">
            <a href="index.php">Home</a> &nbsp;/&nbsp; All Products
        </div>
    </div>

    <!-- SHOP CONTENT -->
    <div class="shop-container">
        
        <!-- Sidebar Filter -->
        <aside class="shop-sidebar">
            <h3>Categories</h3>
            <ul class="cat-list">
                <li><a href="all_products.php?cat=all" class="<?php echo $selected_cat == 'all' ? 'active' : ''; ?>"><i class="fa-solid fa-border-all" style="margin-right:8px;"></i> All Items</a></li>
                <?php foreach ($categories as $cat): ?>
                    <li><a href="all_products.php?cat=<?php echo $cat['id']; ?>" class="<?php echo $selected_cat == $cat['id'] ? 'active' : ''; ?>"><?php echo $cat['name']; ?></a></li>
                <?php endforeach; ?>
            </ul>
        </aside>

        <!-- Grid -->
        <main class="shop-main">
            <?php if (count($filtered_products) > 0): ?>
                <div class="product-grid">
                    <?php foreach ($filtered_products as $prod): ?>
                        <div class="product-card" onclick="viewProduct('<?php echo $prod['id']; ?>')">
                            <!-- Using getSafePath for products -->
                            <img src="<?php echo getSafePath($prod['image_url']); ?>" onerror="this.src='<?php echo $prod['fallback']; ?>'" alt="<?php echo $prod['title']; ?>">
                            <div class="product-info">
                                <h3><?php echo $prod['title']; ?></h3>
                                <p class="price">₹<?php echo number_format($prod['price']); ?></p>
                                <div class="btn-group">
                                    <button class="btn-add" onclick="event.stopPropagation(); addToCart(this, '<?php echo $prod['id']; ?>', '<?php echo $prod['title']; ?>', <?php echo $prod['price']; ?>)">Add</button>
                                    <button class="btn-buy" onclick="event.stopPropagation(); buyNow('<?php echo $prod['id']; ?>')">Buy</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="no-products">
                    <i class="fa-regular fa-folder-open" style="font-size: 40px; margin-bottom: 10px;"></i>
                    <p>No products found in this category yet.</p>
                    <a href="all_products.php?cat=all" style="color: var(--primary); font-weight:bold;">View all items</a>
                </div>
            <?php endif; ?>
        </main>
    </div>

    <!-- Footer -->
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
                    <li><a href="admin_login.php">Admin Login</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Stay in the Loop</h4>
                <p class="newsletter-text">Subscribe for exclusive updates.</p>
                <form class="newsletter-form" action="subscribe.php" method="POST"><input type="email" name="email" placeholder="Your email address"><button type="submit"><i class="fa-solid fa-paper-plane"></i></button></form>
            </div>
        </div>
        <div class="footer-bottom"><p>&copy; <?php echo date("Y"); ?> Handcraft Kindness Creation. All rights reserved.</p></div>
    </footer>

    <!-- Sidebar Menu -->
    <div class="side-menu-overlay" onclick="toggleMenu()"></div>
    <div class="side-menu" id="sideMenu">
        <div class="side-menu-header"><h2 class="side-menu-title">Menu</h2><button class="icon-btn" onclick="toggleMenu()"><i class="fa-solid fa-times"></i></button></div>
        <ul class="side-menu-links">
            <li><a href="index.php"><i class="fa-solid fa-home"></i> Home</a></li>
            <li><a href="all_products.php"><i class="fa-solid fa-shop"></i> Shop All</a></li>
            <li><a href="custom_order.php"><i class="fa-solid fa-gift"></i> Custom Orders</a></li>
            <?php if (isset($_SESSION['user_id'])): ?>
                <li><a href="account.php"><i class="fa-solid fa-user"></i> My Account</a></li>
                <li><a href="#" onclick="handleLogout()"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a></li>
            <?php else: ?>
                <li><a href="login.php"><i class="fa-solid fa-right-to-bracket"></i> Sign In</a></li>
            <?php endif; ?>
            <li><a href="about.php"><i class="fa-solid fa-info-circle"></i> About Us</a></li>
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
        function toggleMenu() { document.getElementById('sideMenu').classList.toggle('active'); document.querySelector('.side-menu-overlay').classList.toggle('active'); }
        function toggleSearch() {
            const wrap = document.getElementById('searchWrapper');
            const input = document.getElementById('searchInput');
            wrap.classList.toggle('active');
            if(wrap.classList.contains('active')) input.focus();
        }
        document.getElementById('searchInput').addEventListener('keypress', function (e) {
            if (e.key === 'Enter') window.location.href = 'search.php?q=' + encodeURIComponent(this.value);
        });
        function viewProduct(id) { window.location.href = 'product_detail.php?id=' + id; }
        function addToCart(btn, id, title, price) {
            // Logic similar to index.php
            const item = { id, title, price, img: btn.closest('.product-card').querySelector('img').src, qty: 1 };
            const cart = JSON.parse(localStorage.getItem('myCrochetCart') || '[]');
            const idx = cart.findIndex(i => i.id === id);
            if(idx > -1) cart[idx].qty++; else cart.push(item);
            localStorage.setItem('myCrochetCart', JSON.stringify(cart));
            // Update UI
            const t = document.getElementById("toast"); t.innerText="Added to cart!"; t.className="toast show"; setTimeout(()=>t.className="toast",3000);
            updateCartCount();
        }
        function buyNow(id) {
            // Add to cart then redirect
            // Reuse logic but redirect
             const card = document.querySelector(`.product-card[onclick*="'${id}'"]`);
             if(card) addToCart(card.querySelector('.add-btn'), id, card.querySelector('h3').innerText, parseFloat(card.querySelector('.price').innerText.replace(/[^\d.]/g, '')));
            setTimeout(() => window.location.href = 'cart.php', 100);
        }
        function updateCartCount() { const c=JSON.parse(localStorage.getItem('myCrochetCart')||'[]'); document.getElementById('cart-count').innerText=c.reduce((a,b)=>a+b.qty,0); }
        function handleLogout() {
             if(confirm("Are you sure you want to log out?")) {
                localStorage.removeItem('isLoggedIn');
                localStorage.removeItem('userName');
                window.location.href = 'logout.php';
            }
        }
        document.addEventListener('DOMContentLoaded', () => {
            updateCartCount();
            window.addEventListener('scroll', () => {
                const header = document.querySelector('header');
                if(window.scrollY > 50) header.classList.add('scrolled');
                else header.classList.remove('scrolled');
             });
        });
    </script>
</body>
</html>