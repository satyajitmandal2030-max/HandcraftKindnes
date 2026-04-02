<?php
// =========================================================================
// SEARCH PAGE
// =========================================================================
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Ensure DB Connection
if (!file_exists('db_connect.php')) {
    die("Error: db_connect.php not found.");
}
include 'db_connect.php';

// 1. IMAGE PATH HELPER
function getSafePath($path) {
    if (empty($path)) return '';
    if (strpos($path, 'http') === 0) return $path;
    if (strpos($path, 'uploads/') === 0) return $path;
    return 'uploads/' . $path;
}

// 2. HANDLE SEARCH QUERY
$query = isset($_GET['q']) ? trim($_GET['q']) : '';
$search_results = [];

if ($query !== '') {
    // Search in Title, Category, or Description
    // We use prepared statements for security (though LIKE requires wildcards added to the var)
    $sql = "SELECT * FROM products WHERE title LIKE ? OR category_id LIKE ? OR description LIKE ?";
    $stmt = $conn->prepare($sql);
    $searchTerm = "%" . $query . "%";
    $stmt->bind_param("sss", $searchTerm, $searchTerm, $searchTerm);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        while($row = $result->fetch_assoc()) {
            // Add fallback logic similar to other pages
            if (empty($row['image_url'])) {
                $row['image_url'] = 'https://placehold.co/400x400?text=' . urlencode($row['title']);
            }
            $row['fallback'] = 'https://placehold.co/400x400?text=' . urlencode($row['title']);
            $search_results[] = $row;
        }
    }
    $stmt->close();
}

$page_title = "Results for \"" . htmlspecialchars($query) . "\"";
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
            --card-bg: #FFFFFF;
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
        header.scrolled .icon-btn, header.scrolled .logo { color: #333 !important; }
        header.scrolled .search-wrapper { background: rgba(0,0,0,0.05); }
        header.scrolled .search-input { color: #333; }
        header.scrolled .cart-badge { background: var(--primary); color: white; }

        .header-left, .header-right { display: flex; align-items: center; gap: 10px; }
        .icon-btn { background: transparent; border: none; color: white; font-size: 20px; cursor: pointer; text-decoration: none; padding: 5px; display: flex; align-items: center; justify-content: center; transition: color 0.3s; }
        .logo { font-size: 24px; font-family: 'Great Vibes', cursive; color: white; text-decoration: none; display: flex; align-items: center; transition: color 0.3s; }
        .logo-img { height: 50px; width: auto; object-fit: contain; }

        /* Search Bar */
        .search-wrapper { display: flex; align-items: center; background: rgba(255,255,255,0.25); border-radius: 30px; padding: 0 5px; transition: all 0.3s ease; }
        .search-input { border: none; outline: none; background: transparent; color: white; padding: 5px 10px; font-size: 16px; width: 200px; transition: width 0.3s ease; }
        .search-input::placeholder { color: rgba(255,255,255,0.9); }
        .search-close { display: none; }
        
        /* Cart Badge */
        .cart-btn { position: relative; }
        .cart-badge { position: absolute; top: -5px; right: -8px; background: white; color: var(--primary); font-size: 10px; font-weight: bold; width: 16px; height: 16px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }

        /* ========================================= */
        /* SEARCH CONTENT                            */
        /* ========================================= */
        .page-header { text-align: center; padding: 30px 20px 10px 20px; }
        .modern-title { font-family: 'Poppins', sans-serif; font-size: 32px; font-weight: 800; color: #222; margin: 0; }
        .highlight-text { color: var(--primary); font-style: italic; }
        .search-meta { font-size: 14px; color: #666; margin-top: 5px; }

        .search-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 0 20px;
            min-height: 50vh;
        }

        /* Product Grid */
        .product-grid { 
            display: grid; 
            grid-template-columns: repeat(4, 1fr); 
            gap: 20px; 
        }
        
        .product-card { 
            background: var(--card-bg); padding: 10px; text-align: center; border-radius: 20px; 
            box-shadow: 0 4px 10px rgba(0,0,0,0.05); overflow: hidden; 
            border: 2px solid transparent; transition: all 0.2s ease; cursor: pointer; 
            display: flex; flex-direction: column; height: 100%;
        }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); border-color: var(--primary); }
        .product-card img { width: 100%; height: 160px; object-fit: contain; border-radius: 15px; }
        .product-info { flex: 1; display: flex; flex-direction: column; }
        .product-info h3 { margin: 10px 0 5px; font-size: 16px; color: #333; }
        .price { color: var(--primary); font-weight: bold; font-size: 18px; margin: 0 0 10px 0; }
        
        .btn-add { background: black; color: white; border: none; padding: 8px 20px; border-radius: 20px; margin-top: auto; cursor: pointer; width: 100%; transition: 0.3s; }
        .btn-add:hover { background: var(--primary); }

        /* No Results */
        .no-results {
            text-align: center;
            padding: 50px 20px;
            background: rgba(255,255,255,0.6);
            border-radius: 20px;
            margin-top: 20px;
        }
        .no-results i { font-size: 50px; color: #ccc; margin-bottom: 20px; }
        .no-results h3 { margin: 0 0 10px 0; color: #333; }
        .back-btn { display: inline-block; margin-top: 20px; background: var(--primary); color: white; padding: 10px 25px; border-radius: 25px; text-decoration: none; font-weight: 600; }

        /* ========================================= */
        /* FOOTER (Same as Index)                    */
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

        /* SIDEBAR */
        .side-menu-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 2000; opacity: 0; pointer-events: none; transition: opacity 0.3s; }
        .side-menu-overlay.active { opacity: 1; pointer-events: auto; }
        .side-menu { position: fixed; top: 0; left: -300px; width: 280px; height: 100%; background: white; z-index: 2001; transition: left 0.3s ease-in-out; box-shadow: 2px 0 10px rgba(0,0,0,0.1); display: flex; flex-direction: column; border-top-right-radius: 30px; border-bottom-right-radius: 30px; overflow: hidden; padding-top: env(safe-area-inset-top); }
        .side-menu.active { left: 0; }
        .side-menu-header { background: var(--header-bg); color: white; padding: 20px; display: flex; align-items: center; justify-content: space-between; height: 70px; }
        .side-menu-title { margin: 0; font-family: 'Great Vibes', cursive; font-size: 28px; }
        .side-menu-links { list-style: none; padding: 20px; margin: 0; flex: 1; overflow-y: auto; }
        .side-menu-links li { margin-bottom: 0; border-bottom: 1px solid #eee; }
        .side-menu-links a { text-decoration: none; color: #333; font-size: 16px; font-weight: 500; display: flex; align-items: center; gap: 15px; padding: 15px 0; transition: color 0.2s; }
        .side-menu-links a:hover { color: var(--primary); padding-left: 5px; }
        .side-menu-links i { width: 25px; text-align: center; color: var(--primary); }
        .side-menu-footer { padding: 20px; text-align: center; background: #f9f9f9; border-top: 1px solid #eee; }

        /* TOAST */
        .toast { visibility: hidden; min-width: 250px; background-color: #333; color: #fff; text-align: center; border-radius: 25px; padding: 16px; position: fixed; z-index: 2000; left: 50%; bottom: 30px; transform: translateX(-50%); opacity: 0; transition: opacity 0.5s, bottom 0.5s; }
        .toast.show { visibility: visible; opacity: 1; bottom: 50px; }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .footer-container { grid-template-columns: 1fr; text-align: center; gap: 40px; }
            .product-grid { grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .product-card { padding: 8px; }
            .product-card img { height: 140px; }
            .modern-title { font-size: 28px; }
            
            /* Header Search mobile fix */
            .search-wrapper.active { position: absolute; top: 0; left: 0; width: 100%; padding-top: env(safe-area-inset-top); height: calc(70px + env(safe-area-inset-top)); z-index: 1001; background: white; display: flex; align-items: center; padding-left: 15px; padding-right: 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
            .search-wrapper { background: transparent; padding: 0; } .search-input { display: none; }
            .search-wrapper.active .search-input { display: block; width: 100%; color: #333; font-size: 16px; background: #f5f5f5; border-radius: 20px; padding: 8px 15px; margin-right: 10px; border: none; }
            .search-wrapper.active .search-trigger { display: none; } .search-wrapper.active .search-close { display: block; color: #333; font-size: 20px; }
        }
    </style>
</head>
<body>

    <!-- HEADER -->
    <header>
        <div class="header-left">
            <button class="icon-btn menu-btn" onclick="toggleMenu()"><i class="fa-solid fa-bars"></i></button>
            <a href="index.php" class="logo">
                <img src="Untitled_design-removebg-preview.png" onerror="this.src='https://placehold.co/100x50/ff8fa3/white?text=HKC'" alt="Handcraft Kindness Creation" class="logo-img">
            </a>
        </div>
        <div class="header-right">
            <div class="search-wrapper" id="searchWrapper">
                <input type="text" class="search-input" id="searchInput" placeholder="Search items...">
                <button class="icon-btn search-trigger" onclick="toggleSearch()"><i class="fa-solid fa-magnifying-glass"></i></button>
                <button class="icon-btn search-close" onclick="toggleSearch()"><i class="fa-solid fa-xmark"></i></button>
            </div>
            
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

    <!-- PAGE TITLE -->
    <div class="page-header">
        <h2 class="modern-title">Search <span class="highlight-text">Results</span></h2>
        <div class="search-meta">
            <?php if ($query): ?>
                Found <?php echo count($search_results); ?> items for "<?php echo htmlspecialchars($query); ?>"
            <?php else: ?>
                Please enter a search term
            <?php endif; ?>
        </div>
    </div>

    <!-- SEARCH RESULTS CONTENT -->
    <div class="search-container">
        <?php if (!empty($search_results)): ?>
            <div class="product-grid">
                <?php foreach ($search_results as $prod): ?>
                    <div class="product-card" onclick="viewProduct('<?php echo $prod['id']; ?>')">
                        <img src="<?php echo getSafePath($prod['image_url']); ?>" 
                             onerror="this.src='<?php echo $prod['fallback']; ?>'" 
                             alt="<?php echo $prod['title']; ?>">
                        <div class="product-info">
                            <h3><?php echo $prod['title']; ?></h3>
                            <p class="price">₹<?php echo number_format($prod['price']); ?></p>
                            <button class="add-btn" onclick="event.stopPropagation(); addToCart(this, '<?php echo $prod['id']; ?>', '<?php echo $prod['title']; ?>', <?php echo $prod['price']; ?>)">Add</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-results">
                <i class="fa-solid fa-magnifying-glass-minus"></i>
                <h3>No Matches Found</h3>
                <p>Try checking your spelling or use different keywords.</p>
                <a href="all_products.php" class="back-btn">Browse All Products</a>
            </div>
        <?php endif; ?>
    </div>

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
            
            <?php if (isset($_SESSION['user_id'])): ?>
                <li><a href="account.php"><i class="fa-solid fa-user"></i> My Account</a></li>
                <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Sign Out</a></li>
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
        function toggleMenu() {
            const menu = document.getElementById('sideMenu');
            const overlay = document.querySelector('.side-menu-overlay');
            menu.classList.toggle('active');
            overlay.classList.toggle('active');
        }

        function toggleSearch() {
            const wrap = document.getElementById('searchWrapper');
            const input = document.getElementById('searchInput');
            wrap.classList.toggle('active');
            if(wrap.classList.contains('active')) {
                input.focus();
            }
        }

        document.getElementById('searchInput').addEventListener('keypress', function (e) {
            if (e.key === 'Enter') {
                window.location.href = 'search.php?q=' + encodeURIComponent(this.value);
            }
        });

        function addToCart(btnElement, id, title, price) {
            const newItem = { id, title, price, img: btnElement.closest('.product-card').querySelector('img').src, qty: 1 };
            const stored = localStorage.getItem('myCrochetCart');
            const cartItems = stored ? JSON.parse(stored) : [];
            const idx = cartItems.findIndex(i => i.id === id);
            
            if(idx > -1) cartItems[idx].qty++;
            else cartItems.push(newItem);
            
            localStorage.setItem('myCrochetCart', JSON.stringify(cartItems));
            updateCartCount();
            
            const originalText = btnElement.innerText;
            btnElement.innerText = "✓";
            btnElement.style.background = "#4CAF50";
            btnElement.style.color = "white";
            setTimeout(() => {
                btnElement.innerText = originalText;
                btnElement.style.background = "";
                btnElement.style.color = "";
            }, 1000);
            
            showToast("Added to cart!");
        }

        function updateCartCount() {
            const stored = localStorage.getItem('myCrochetCart');
            const cartItems = stored ? JSON.parse(stored) : [];
            const total = cartItems.reduce((acc, item) => acc + item.qty, 0);
            const badge = document.getElementById('cart-count');
            if(badge) badge.innerText = total;
        }

        function viewProduct(id) {
            window.location.href = 'product_detail.php?id=' + id;
        }
        
        function buyNow(id) {
            const productCard = document.querySelector(`.product-card[onclick*="'${id}'"]`);
            if (productCard) {
                const title = productCard.querySelector('h3').innerText;
                const priceText = productCard.querySelector('.price').innerText.replace(/[^\d.]/g, '');
                const price = parseFloat(priceText);
                const img = productCard.querySelector('img').src;
                
                const newItem = { id, title, price, img, qty: 1 };
                const stored = localStorage.getItem('myCrochetCart');
                const cartItems = stored ? JSON.parse(stored) : [];
                const idx = cartItems.findIndex(i => i.id === id);
                if(idx > -1) cartItems[idx].qty++;
                else cartItems.push(newItem);
                localStorage.setItem('myCrochetCart', JSON.stringify(cartItems));
            }
            window.location.href = 'cart.php';
        }

        function showToast(msg) {
            const t = document.getElementById("toast");
            t.innerText = msg; t.className = "toast show";
            setTimeout(() => t.className = t.className.replace("show", ""), 2000);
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