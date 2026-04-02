<?php
// =========================================================================
// 0. SETUP
// =========================================================================
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include mock/db file to prevent errors if you use shared components later
if (file_exists('db_mock.php')) {
    include 'db_mock.php';
}

$page_title = "About Us";

// 1. SMART LOGO FINDER (Matches Index.php & other pages)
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

// Helper for story image
function findBestPath($candidates) {
    foreach ($candidates as $file) {
        if (file_exists($file)) {
            return $file; 
        }
    }
    return $candidates[0]; 
}

// RESOLVE STORY IMAGE PATH
$story_image_src = findBestPath([
    "image.png",             
    "Image.png",             
    "uploads/image.png",     
    "uploads/Image.png",     
    "uploads/IMAGE.png"      
]);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>About Us - Handcraft Kindness Creation</title>
    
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

        /* IOS RESET */
        input, button, textarea, select {
            -webkit-appearance: none;
            -moz-appearance: none;
            appearance: none;
            border-radius: 0; 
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
        .header-left, .header-right { display: flex; align-items: center; gap: 10px; }
        .icon-btn { background: transparent; border: none; color: white; font-size: 20px; cursor: pointer; text-decoration: none; padding: 5px; }
        
        /* LOGO STYLES */
        .logo { text-decoration: none; display: flex; align-items: center; }
        .logo-img { height: 50px; width: auto; object-fit: contain; }

        /* Cart Badge */
        .cart-btn { position: relative; }
        .cart-badge { position: absolute; top: -5px; right: -8px; background: white; color: var(--primary); font-size: 10px; font-weight: bold; width: 16px; height: 16px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }

        /* ========================================= */
        /* SIDEBAR MENU (Standard)                   */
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
        .side-menu-links i { width: 25px; text-align: center; color: var(--primary); }
        .side-menu-footer { padding: 20px; text-align: center; background: #f9f9f9; border-top: 1px solid #eee; }
        .side-menu-footer p { margin: 0 0 10px 0; color: #666; font-size: 12px; font-weight: bold; text-transform: uppercase; }

        /* ========================================= */
        /* ABOUT CONTENT                             */
        /* ========================================= */
        .about-container {
            max-width: 1000px;
            margin: 40px auto;
            padding: 0 20px;
        }

        /* Hero Section */
        .about-hero {
            text-align: center;
            padding: 40px 20px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 40px;
        }
        .modern-title { font-family: 'Poppins', sans-serif; font-size: 36px; font-weight: 800; color: #222; margin: 0 0 15px 0; }
        .highlight-text { color: var(--primary); font-style: italic; }
        .hero-text { font-size: 16px; color: #666; line-height: 1.8; max-width: 700px; margin: 0 auto; }

        /* Two Column Section */
        .story-section {
            display: flex;
            align-items: center;
            gap: 40px;
            margin-bottom: 50px;
        }
        .story-image { 
            flex: 1; 
            display: flex; 
            justify-content: center; 
            align-items: center;
        }
        .story-image img { 
            width: 100%; 
            max-width: 500px; /* Prevent overly large images */
            height: auto; /* Natural height maintenance */
            border-radius: 20px; 
            box-shadow: 0 10px 25px rgba(0,0,0,0.1); 
            transition: 0.3s;
            object-fit: cover;
        }
        .story-image img:hover { transform: scale(1.02); }
        
        .story-content { flex: 1; }
        .story-content h3 { font-size: 28px; margin-bottom: 20px; font-family: 'Great Vibes', cursive; color: var(--primary); }
        .story-content p { color: #555; line-height: 1.8; margin-bottom: 15px; font-size: 15px; }

        /* Values Grid */
        .values-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 40px;
        }
        .value-card {
            background: white;
            padding: 30px 20px;
            text-align: center;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.03);
            transition: 0.3s;
        }
        .value-card:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(195, 141, 235, 0.2); }
        .value-icon { font-size: 40px; color: var(--primary); margin-bottom: 15px; }
        .value-title { font-weight: 700; margin-bottom: 10px; color: #333; }
        .value-desc { font-size: 13px; color: #777; line-height: 1.5; }

        /* CTA */
        .cta-section { text-align: center; margin-top: 50px; }
        .cta-btn {
            background: #222; color: white; padding: 15px 40px; border-radius: 30px;
            text-decoration: none; font-weight: 600; text-transform: uppercase;
            letter-spacing: 1px; transition: 0.3s; display: inline-block;
        }
        .cta-btn:hover { background: var(--primary); transform: translateY(-3px); }

        /* ========================================= */
        /* FOOTER (Same as Cart/Index)               */
        /* ========================================= */
        .main-footer { background-color: var(--footer-bg); color: var(--footer-text); padding: 60px 0 20px 0; margin-top: auto; font-size: 14px; }
        .footer-container { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 1.5fr 1fr 1fr 1.2fr; gap: 30px; padding: 0 20px; }
        .footer-col h4 { color: white; margin-bottom: 20px; font-size: 16px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; }
        .footer-logo { font-family: 'Great Vibes', cursive; font-size: 32px; color: white; text-decoration: none; display: block; margin-bottom: 10px; }
        .brand-desc { line-height: 1.6; margin-bottom: 20px; opacity: 0.8; }
        
        .footer-socials { display: flex; gap: 15px; }
        .footer-socials a { 
            color: white; background: rgba(255,255,255,0.1); width: 50px; height: 50px; 
            display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: 0.3s; font-size: 24px;
        }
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

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .story-section { flex-direction: column; gap: 20px; }
            .story-image img { width: 100%; max-width: 400px; margin: 0 auto; display: block; height: auto; }
            .values-grid { grid-template-columns: 1fr; }
            .modern-title { font-size: 28px; }
            .footer-container { grid-template-columns: 1fr; text-align: center; gap: 40px; }
            .footer-socials { justify-content: center; }
            .footer-links a:hover { padding-left: 0; color: var(--primary); }
        }
    </style>
</head>
<body>

    <!-- HEADER -->
    <header>
        <div class="header-left">
            <button class="icon-btn menu-btn" onclick="toggleMenu()"><i class="fa-solid fa-bars"></i></button>
            <a href="index.php" class="logo">
                <!-- UPDATED: Logo Only (using smart finder path) -->
                <img src="<?php echo $logo_src; ?>" onerror="this.src='https://placehold.co/100x50/ff8fa3/white?text=HKC'" alt="HKC" class="logo-img">
            </a>
        </div>
        <div class="header-right">
            <!-- Auth Link -->
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="account.php" class="icon-btn login-btn" style="width:auto; font-size:14px; font-weight:600; padding:5px 10px;">
                    <i class="fa-solid fa-circle-user" style="font-size:20px;"></i>
                </a>
            <?php else: ?>
                <a href="login.php" class="icon-btn"><i class="fa-solid fa-user"></i></a>
            <?php endif; ?>
            <a href="cart.php" class="icon-btn"><i class="fa-solid fa-cart-shopping"></i></a>
        </div>
    </header>

    <!-- CONTENT -->
    <div class="about-container">
        
        <!-- Hero -->
        <div class="about-hero">
            <h1 class="modern-title">Weaving Dreams into <span class="highlight-text">Reality</span></h1>
            <p class="hero-text">At Handcraft Kindness Creation, we believe every stitch tells a story. We transform simple threads into cherished memories, one loop at a time.</p>
        </div>

        <!-- Story Section -->
        <div class="story-section">
            <div class="story-image">
                <!-- Smart Story Image -->
                <img src="<?php echo $story_image_src; ?>" 
                     onerror="this.src='https://images.unsplash.com/photo-1619234733403-ead30740685e?auto=format&fit=crop&w=600&q=80'" 
                     alt="Crafting Hands">
            </div>
            <div class="story-content">
                <h3>Our Story</h3>
                <p>It all started with a single hook and a ball of yarn. What began as a hobby to create warm gifts for family quickly blossomed into a passion for sharing handmade joy with the world.</p>
                <p>We are a small, independent brand focused on quality over quantity. Unlike mass-produced items, our creations carry the personal touch of the artisan. We specialize in Amigurumi toys, cozy wearables, and unique home decor that adds warmth to any space.</p>
                <p>Our mission is simple: To spread kindness through the art of crochet.</p>
            </div>
        </div>

        <!-- Values -->
        <div class="values-grid">
            <div class="value-card">
                <div class="value-icon"><i class="fa-solid fa-hand-holding-heart"></i></div>
                <div class="value-title">100% Handmade</div>
                <div class="value-desc">Every item is crafted by hand, ensuring unique character and attention to detail.</div>
            </div>
            <div class="value-card">
                <div class="value-icon"><i class="fa-solid fa-leaf"></i></div>
                <div class="value-title">Sustainable</div>
                <div class="value-desc">We use premium, eco-friendly yarns and minimal waste packaging practices.</div>
            </div>
            <div class="value-card">
                <div class="value-icon"><i class="fa-solid fa-wand-magic-sparkles"></i></div>
                <div class="value-title">Customizable</div>
                <div class="value-desc">Have a specific color or design in mind? We love bringing your custom ideas to life.</div>
            </div>
        </div>

        <!-- CTA -->
        <div class="cta-section">
            <a href="all_products.php" class="cta-btn">Explore Our Collection</a>
        </div>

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

    <script>
        function toggleMenu() {
            const menu = document.getElementById('sideMenu');
            const overlay = document.querySelector('.side-menu-overlay');
            menu.classList.toggle('active');
            overlay.classList.toggle('active');
        }

        // Auth Logic check
        function checkAuthStatus() {
            const isLogged = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;
            const authBtn = document.getElementById('auth-btn');
        }
        
        function handleLogout() {
             if(confirm("Are you sure you want to log out?")) {
                localStorage.removeItem('isLoggedIn');
                localStorage.removeItem('userName');
                window.location.href = 'logout.php';
            }
        }
        
        document.addEventListener('DOMContentLoaded', checkAuthStatus);
    </script>
</body>
</html>