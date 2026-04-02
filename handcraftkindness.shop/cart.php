<?php
// =========================================================================
// SHOPPING CART PAGE
// =========================================================================
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 1. INCLUDE DATA (For consistency)
if (file_exists('db_mock.php')) {
    include 'db_mock.php';
}

// 2. SMART LOGO FINDER (Matches Index.php & Custom Order)
$logo_candidates = [
    "logo.png",                                   // Priority 1: logo.png in Root
    "uploads/logo.png",                           // Priority 2: logo.png in Uploads
    "logo.jpg",                                   // Priority 3: logo.jpg
    "Untitled_design-removebg-preview.png",       // Priority 4: Old Name
    "uploads/Untitled_design-removebg-preview.png" // Uploads folder fallback
];

$logo_src = "https://placehold.co/100x50/ff8fa3/white?text=HKC"; // Default fallback

foreach ($logo_candidates as $file) {
    if (file_exists($file)) {
        $logo_src = $file; // Found the correct file!
        break;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Your Cart - Handcraft Kindness Creation</title>
    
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
        }
        .header-left, .header-right { display: flex; align-items: center; gap: 10px; }
        .icon-btn { background: transparent; border: none; color: white; font-size: 20px; cursor: pointer; text-decoration: none; padding: 5px; display: flex; align-items: center; justify-content: center; transition: color 0.3s; }
        .logo { font-size: 24px; font-family: 'Great Vibes', cursive; color: white; text-decoration: none; display: flex; align-items: center; transition: color 0.3s; }
        .logo-img { height: 50px; width: auto; object-fit: contain; }

        /* Cart Badge */
        .cart-btn { position: relative; }
        .cart-badge { position: absolute; top: -5px; right: -8px; background: white; color: var(--primary); font-size: 10px; font-weight: bold; width: 16px; height: 16px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }

        /* ========================================= */
        /* SIDEBAR MENU (From Index.php)             */
        /* ========================================= */
        .side-menu-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 2000; opacity: 0; pointer-events: none; transition: opacity 0.3s; }
        .side-menu-overlay.active { opacity: 1; pointer-events: auto; }
        .side-menu {
            position: fixed; top: 0; left: -300px; width: 280px; height: 100%;
            background: white; z-index: 2001; transition: left 0.3s ease-in-out;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1); display: flex; flex-direction: column;
            border-top-right-radius: 30px; border-bottom-right-radius: 30px; overflow: hidden; 
            padding-top: env(safe-area-inset-top);
        }
        .side-menu.active { left: 0; }
        .side-menu-header { background: var(--header-bg); color: white; padding: 20px; display: flex; align-items: center; justify-content: space-between; height: 70px; }
        .side-menu-title { margin: 0; font-family: 'Great Vibes', cursive; font-size: 28px; }
        .side-menu-links { list-style: none; padding: 20px; margin: 0; flex: 1; overflow-y: auto; }
        .side-menu-links li { border-bottom: 1px solid #eee; }
        .side-menu-links a { text-decoration: none; color: #333; font-size: 16px; font-weight: 500; display: flex; align-items: center; gap: 15px; padding: 15px 0; transition: color 0.2s; }
        .side-menu-links a:hover { color: var(--primary); padding-left: 5px; }
        .side-menu-footer { padding: 20px; text-align: center; background: #f9f9f9; border-top: 1px solid #eee; }

        /* ========================================= */
        /* CART CONTAINER                            */
        /* ========================================= */
        .cart-container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 0 20px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            min-height: 400px;
            overflow: hidden;
        }

        .cart-header {
            padding: 20px;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .cart-header h1 { margin: 0; font-size: 28px; color: #333; }
        .item-count { color: #777; font-size: 14px; }

        /* CART ITEMS LIST */
        .cart-items { padding: 0; margin: 0; list-style: none; }
        
        .cart-item {
            display: flex;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid #eee;
            transition: background 0.2s;
        }
        .cart-item:last-child { border-bottom: none; }
        
        .item-img { width: 80px; height: 80px; border-radius: 10px; object-fit: cover; margin-right: 20px; background: #f9f9f9; }
        
        .item-details { flex: 1; }
        .item-title { font-size: 16px; font-weight: 600; margin: 0 0 5px 0; color: #333; }
        .item-price { color: var(--primary); font-weight: bold; }
        
        .item-actions { display: flex; align-items: center; gap: 15px; }
        
        .qty-controls {
            display: flex; align-items: center; border: 1px solid #ddd; border-radius: 20px;
            overflow: hidden; height: 30px;
        }
        .qty-btn { width: 30px; height: 100%; border: none; background: #f9f9f9; cursor: pointer; color: #555; }
        .qty-val { width: 30px; text-align: center; font-size: 14px; font-weight: bold; line-height: 30px; }
        
        .remove-btn { color: #ff6b6b; cursor: pointer; font-size: 18px; border: none; background: none; padding: 5px; }
        .remove-btn:hover { color: #ff0000; }

        /* EMPTY STATE */
        .empty-cart { text-align: center; padding: 60px 20px; display: none; }
        .empty-cart i { font-size: 60px; color: #ddd; margin-bottom: 20px; }
        .shop-btn { 
            display: inline-block; background: var(--primary); color: white; 
            padding: 12px 30px; border-radius: 25px; text-decoration: none; 
            font-weight: 600; margin-top: 15px; box-shadow: 0 4px 10px rgba(195, 141, 235, 0.4);
        }

        /* CART FOOTER / CHECKOUT */
        .cart-footer {
            background: #fdfdfd;
            padding: 30px;
            border-top: 2px solid #f0f0f0;
        }
        .total-row { display: flex; justify-content: space-between; font-size: 20px; font-weight: 700; margin-bottom: 20px; color: #333; }
        .checkout-btn {
            width: 100%; background: #222; color: white; border: none; padding: 15px; 
            border-radius: 30px; font-size: 16px; font-weight: 600; cursor: pointer; 
            text-transform: uppercase; letter-spacing: 1px; transition: 0.3s;
        }
        .checkout-btn:hover { background: var(--primary); transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }

        /* FOOTER (Same as Cart/Index) */
        .main-footer { background-color: var(--footer-bg); color: var(--footer-text); padding: 60px 0 30px 0; margin-top: auto; font-size: 14px; }
        .footer-container { 
            max-width: 1200px; margin: 0 auto; display: grid; 
            grid-template-columns: 2fr 1fr; gap: 40px; padding: 0 20px; 
        }
        .footer-col h4 { color: white; margin-bottom: 20px; font-size: 16px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; }
        .footer-logo { font-family: 'Great Vibes', cursive; font-size: 32px; color: white; text-decoration: none; display: block; margin-bottom: 10px; }
        .brand-desc { line-height: 1.6; margin-bottom: 0; opacity: 0.8; }
        
        .footer-socials { display: flex; gap: 15px; }
        .footer-socials a { 
            color: white; background: rgba(255,255,255,0.1); width: 35px; height: 35px; 
            display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: 0.3s; 
        }
        .footer-socials a:hover { background: var(--primary); transform: translateY(-3px); }
        
        .footer-links { list-style: none; padding: 0; }
        .footer-links li { margin-bottom: 10px; }
        .footer-links a { color: var(--footer-text); text-decoration: none; transition: 0.3s; }
        .footer-links a:hover { color: var(--primary); padding-left: 5px; }
        .footer-bottom { 
            border-top: 1px solid rgba(255,255,255,0.1); margin-top: 40px; padding-top: 20px; text-align: center; 
            padding-bottom: calc(20px + env(safe-area-inset-bottom));
        }

        /* TOAST */
        .toast { visibility: hidden; min-width: 250px; background-color: #333; color: #fff; text-align: center; border-radius: 25px; padding: 16px; position: fixed; z-index: 2000; left: 50%; bottom: 30px; transform: translateX(-50%); opacity: 0; transition: opacity 0.5s, bottom 0.5s; }
        .toast.show { visibility: visible; opacity: 1; bottom: 50px; }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .cart-container { margin: 20px 10px; border-radius: 15px; }
            .item-img { width: 60px; height: 60px; margin-right: 15px; }
            .item-title { font-size: 14px; }
            .checkout-btn { position: sticky; bottom: 20px; }
            .footer-container { grid-template-columns: 1fr; text-align: center; gap: 40px; }
            .footer-socials { justify-content: center; }
        }
    </style>
</head>
<body>

    <!-- HEADER -->
    <header>
        <div class="header-left">
            <button class="icon-btn menu-btn" onclick="toggleMenu()"><i class="fa-solid fa-bars"></i></button>
            <a href="index.php" class="logo">
                <!-- UPDATED: Logo Path dynamically found -->
                <img src="<?php echo $logo_src; ?>" onerror="this.src='https://placehold.co/100x50/ff8fa3/white?text=HKC'" alt="Handcraft Kindness Creation" class="logo-img">
            </a>
        </div>
        <div class="header-right">
            <!-- Auth Link -->
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="account.php" class="icon-btn login-btn" style="width:auto; font-size:14px; font-weight:600; padding:5px 10px;">
                    <i class="fa-solid fa-circle-user" style="margin-right:5px; font-size:18px;"></i> Hi, <?php echo htmlspecialchars($_SESSION['user_name']); ?>
                </a>
            <?php else: ?>
                <a href="login.php" class="icon-btn login-btn"><i class="fa-solid fa-user"></i></a>
            <?php endif; ?>

            <!-- Link to Shop -->
            <a href="all_products.php" class="icon-btn"><i class="fa-solid fa-store"></i></a>
        </div>
    </header>

    <!-- CART CONTENT -->
    <div class="cart-container">
        <div class="cart-header">
            <h1>Shopping Cart</h1>
            <span class="item-count" id="header-count">0 Items</span>
        </div>

        <div id="empty-state" class="empty-cart">
            <i class="fa-solid fa-basket-shopping"></i>
            <h2>Your cart is empty</h2>
            <p>Looks like you haven't made your choice yet.</p>
            <a href="all_products.php" class="shop-btn">Start Shopping</a>
        </div>

        <ul id="cart-list" class="cart-items">
            <!-- Items injected by JS -->
        </ul>

        <div id="cart-footer" class="cart-footer">
            <div class="total-row">
                <span>Total</span>
                <span id="grand-total">₹0</span>
            </div>
            <button class="checkout-btn" onclick="checkout()">Proceed to Checkout</button>
        </div>
    </div>

    <!-- FOOTER -->
    <footer class="main-footer">
        <div class="footer-container">
            <div class="footer-col brand-col">
                <a href="index.php" class="footer-logo">Handcraft Kindness Creation</a>
                <p class="brand-desc">Handcrafted with premium materials.</p>
                <div class="footer-socials"><a href="https://www.instagram.com/handcraft25_kindness?igsh=MXNzYnNiZzAzbjg1aw==" target="_blank"><i class="fa-brands fa-instagram"></i></a><a href="https://www.facebook.com/share/1Bwh2juEim/" target="_blank"><i class="fa-brands fa-facebook-f"></i></a></div>
            </div>
            <div class="footer-col">
                <h4>Shop</h4>
                <ul class="footer-links"><li><a href="all_products.php">Best Sales</a></li><li><a href="custom_order.php">Custom Orders</a></li></ul>
            </div>
        </div>
        <div class="footer-bottom"><p>&copy; <?php echo date("Y"); ?> Handcraft Kindness Creation. All rights reserved.</p></div>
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

    <div id="toast" class="toast">Cart Updated</div>

    <script>
        // --- MENU LOGIC ---
        function toggleMenu() {
            const menu = document.getElementById('sideMenu');
            const overlay = document.querySelector('.side-menu-overlay');
            menu.classList.toggle('active');
            overlay.classList.toggle('active');
        }

        // --- 1. LOAD CART FROM STORAGE ---
        function loadCart() {
            const stored = localStorage.getItem('myCrochetCart');
            const cartItems = stored ? JSON.parse(stored) : [];
            const list = document.getElementById('cart-list');
            const emptyState = document.getElementById('empty-state');
            const footer = document.getElementById('cart-footer');
            const headerCount = document.getElementById('header-count');

            // Clear current list
            list.innerHTML = '';

            // Handle Empty
            if (cartItems.length === 0) {
                emptyState.style.display = 'block';
                footer.style.display = 'none';
                headerCount.innerText = "0 Items";
                return;
            }

            emptyState.style.display = 'none';
            footer.style.display = 'block';

            let grandTotal = 0;
            let totalQty = 0;

            // Generate HTML
            cartItems.forEach((item, index) => {
                const itemTotal = item.price * item.qty;
                grandTotal += itemTotal;
                totalQty += item.qty;

                const li = document.createElement('li');
                li.className = 'cart-item';
                li.innerHTML = `
                    <img src="${item.img}" class="item-img" onerror="this.src='https://placehold.co/100?text=Item'">
                    <div class="item-details">
                        <h3 class="item-title">${item.title}</h3>
                        <div class="item-price">₹${item.price}</div>
                    </div>
                    <div class="item-actions">
                        <div class="qty-controls">
                            <button class="qty-btn" onclick="changeQty(${index}, -1)">-</button>
                            <div class="qty-val">${item.qty}</div>
                            <button class="qty-btn" onclick="changeQty(${index}, 1)">+</button>
                        </div>
                        <button class="remove-btn" onclick="removeItem(${index})">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                `;
                list.appendChild(li);
            });

            // Update Totals
            document.getElementById('grand-total').innerText = '₹' + grandTotal.toLocaleString();
            headerCount.innerText = totalQty + (totalQty === 1 ? ' Item' : ' Items');
        }

        // --- 2. UPDATE QUANTITY ---
        function changeQty(index, change) {
            const stored = localStorage.getItem('myCrochetCart');
            let cartItems = stored ? JSON.parse(stored) : [];

            if (cartItems[index]) {
                cartItems[index].qty += change;
                if (cartItems[index].qty < 1) cartItems[index].qty = 1;
                
                localStorage.setItem('myCrochetCart', JSON.stringify(cartItems));
                loadCart();
            }
        }

        // --- 3. REMOVE ITEM ---
        function removeItem(index) {
            const stored = localStorage.getItem('myCrochetCart');
            let cartItems = stored ? JSON.parse(stored) : [];

            cartItems.splice(index, 1);
            localStorage.setItem('myCrochetCart', JSON.stringify(cartItems));
            
            loadCart();
            showToast('Item removed');
        }

        // --- 4. CHECKOUT ---
        function checkout() {
            // Check PHP session state via a hidden variable logic or simple redirect
            // Since this is JS, we can't check $_SESSION directly without an AJAX call or embedding it.
            // A simple way is to check the header button text, OR just try to go to checkout.php
            // checkout.php has a login check at the top, so it will redirect if not logged in.
            
            window.location.href = 'checkout.php';
        }

        function showToast(msg) {
            const t = document.getElementById("toast");
            t.innerText = msg; t.className = "toast show";
            setTimeout(() => t.className = t.className.replace("show", ""), 2000);
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', loadCart);
    </script>
</body>
</html>