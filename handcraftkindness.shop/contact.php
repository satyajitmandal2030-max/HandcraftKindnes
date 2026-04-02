<?php
// =========================================================================
// 0. SETUP
// =========================================================================
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Ensure DB Connection (Required for Header/Footer logic if included later)
if (file_exists('db_connect.php')) {
    include 'db_connect.php';
}

$page_title = "Contact Us";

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
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Contact Us - Handcraft Kindness Creation</title>
    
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
        .logo { text-decoration: none; display: flex; align-items: center; gap: 10px; }
        .logo-img { height: 50px; width: auto; object-fit: contain; }

        /* Cart Badge */
        .cart-btn { position: relative; }
        .cart-badge { position: absolute; top: -5px; right: -8px; background: white; color: var(--primary); font-size: 10px; font-weight: bold; width: 16px; height: 16px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }

        /* ========================================= */
        /* CONTACT CONTENT                           */
        /* ========================================= */
        .page-header { text-align: center; padding: 30px 20px 10px 20px; }
        .modern-title { font-family: 'Poppins', sans-serif; font-size: 36px; font-weight: 800; color: #222; margin: 0; }
        .highlight-text { color: var(--primary); font-style: italic; }
        .sub-text { font-size: 14px; color: #666; max-width: 600px; margin: 10px auto; line-height: 1.6; }

        .contact-wrapper {
            max-width: 1100px;
            margin: 30px auto;
            padding: 0 20px;
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 40px;
        }

        /* Left: Info Card */
        .info-card {
            background: var(--header-bg);
            color: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(195, 141, 235, 0.3);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }
        .info-item { margin-bottom: 30px; display: flex; gap: 15px; align-items: flex-start; }
        .info-icon { font-size: 24px; background: rgba(255,255,255,0.2); width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .info-content h4 { margin: 0 0 5px 0; font-size: 18px; }
        .info-content p { margin: 0; font-size: 14px; opacity: 0.9; line-height: 1.6; }

        .social-row { margin-top: auto; }
        .social-row h4 { font-size: 16px; margin-bottom: 15px; }
        .social-icons-contact { display: flex; gap: 15px; }
        .social-btn-c { width: 40px; height: 40px; background: white; color: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: 0.3s; }
        .social-btn-c:hover { transform: translateY(-3px); background: #f0f0f0; }

        /* Right: Form */
        .form-card {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        .form-group { margin-bottom: 20px; }
        .form-label { display: block; margin-bottom: 8px; font-weight: 600; color: #555; font-size: 14px; }
        .form-input, textarea {
            width: 100%; padding: 12px 15px; border: 1px solid #eee;
            border-radius: 10px; font-size: 15px; outline: none; transition: 0.3s;
            font-family: 'Poppins', sans-serif; background: #fdfdfd;
            -webkit-appearance: none;
        }
        .form-input:focus, textarea:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(195, 141, 235, 0.1); }
        
        .send-btn {
            background: #222; color: white; padding: 15px 30px; border: none;
            border-radius: 30px; font-size: 16px; font-weight: 600; cursor: pointer;
            transition: 0.3s; width: 100%; text-transform: uppercase; letter-spacing: 1px;
        }
        .send-btn:hover { background: var(--primary); box-shadow: 0 5px 15px rgba(195, 141, 235, 0.4); transform: translateY(-2px); }

        /* Map Section */
        .map-section {
            max-width: 1100px; margin: 50px auto; padding: 0 20px;
        }
        .map-frame {
            width: 100%; height: 300px; background: #e0e0e0; border-radius: 20px;
            display: flex; align-items: center; justify-content: center; color: #888;
            overflow: hidden;
        }
        .map-placeholder img { width: 100%; height: 100%; object-fit: cover; opacity: 0.7; }

        /* ========================================= */
        /* FOOTER (Same as Cart/Index)               */
        /* ========================================= */
        .main-footer { background-color: var(--footer-bg); color: var(--footer-text); padding: 60px 0 20px 0; margin-top: auto; font-size: 14px; }
        .footer-container { 
            max-width: 1200px; margin: 0 auto; display: grid; 
            grid-template-columns: 2fr 1fr 1fr 1.2fr; gap: 30px; padding: 0 20px; 
        }
        .footer-col h4 { color: white; margin-bottom: 20px; font-size: 16px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; }
        .footer-logo { font-family: 'Great Vibes', cursive; font-size: 32px; color: white; text-decoration: none; display: block; margin-bottom: 10px; }
        .brand-desc { line-height: 1.6; margin-bottom: 0; opacity: 0.8; }
        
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
        .footer-bottom { 
            border-top: 1px solid rgba(255,255,255,0.1); margin-top: 40px; padding-top: 20px; text-align: center; 
            padding-bottom: calc(20px + env(safe-area-inset-bottom));
        }

        /* SIDEBAR (Standard) */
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

        /* TOAST */
        .toast { visibility: hidden; min-width: 250px; background-color: #333; color: #fff; text-align: center; border-radius: 25px; padding: 16px; position: fixed; z-index: 2000; left: 50%; bottom: 30px; transform: translateX(-50%); font-size: 14px; opacity: 0; transition: opacity 0.5s, bottom 0.5s; }
        .toast.show { visibility: visible; opacity: 1; bottom: 50px; }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .contact-wrapper { grid-template-columns: 1fr; gap: 30px; }
            .footer-container { grid-template-columns: 1fr; text-align: center; gap: 40px; }
            .footer-socials { justify-content: center; }
            .modern-title { font-size: 28px; }
        }
    </style>
</head>
<body>

    <!-- HEADER -->
    <header>
        <div class="header-left">
            <button class="icon-btn menu-btn" onclick="toggleMenu()"><i class="fa-solid fa-bars"></i></button>
            <a href="index.php" class="logo">
                <!-- UPDATED: Using Smart Logo Finder Src (No Text) -->
                <img src="<?php echo $logo_src; ?>" onerror="this.src='https://placehold.co/100x50/ff8fa3/white?text=HKC'" alt="HKC" class="logo-img">
            </a>
        </div>
        <div class="header-right">
             <!-- PHP AUTH BUTTON -->
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="account.php" class="icon-btn login-btn" style="width:auto; font-size:14px; font-weight:600; padding:5px 10px;">
                    <i class="fa-solid fa-circle-user" style="font-size:18px;"></i>
                </a>
            <?php else: ?>
                <a href="login.php" class="icon-btn login-btn" id="auth-btn"><i class="fa-solid fa-user"></i></a>
            <?php endif; ?>

            <a href="cart.php" class="icon-btn"><i class="fa-solid fa-cart-shopping"></i></a>
        </div>
    </header>

    <!-- PAGE TITLE -->
    <div class="page-header">
        <h2 class="modern-title">Get in <span class="highlight-text">Touch</span></h2>
        <p class="sub-text">We'd love to hear from you! Whether you have a question about our products, a custom order request, or just want to say hello.</p>
    </div>

    <!-- CONTACT CONTENT -->
    <div class="contact-wrapper">
        
        <!-- Info Card -->
        <div class="info-card">
            <div>
                <div class="info-item">
                    <div class="info-icon"><i class="fa-solid fa-location-dot"></i></div>
                    <div class="info-content">
                        <h4>Our Location</h4>
                        <p>123, Craft Lane, Art City,<br>West Bengal, India - 734001</p>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-icon"><i class="fa-solid fa-envelope"></i></div>
                    <div class="info-content">
                        <h4>Email Us</h4>
                        <p>hello@hkc.com<br>support@hkc.com</p>
                    </div>
                </div>
                <div class="info-item">
                    <div class="info-icon"><i class="fa-solid fa-phone"></i></div>
                    <div class="info-content">
                        <h4>Call Us</h4>
                        <p>+91 98765 43210<br>Mon-Sat: 9am - 6pm</p>
                    </div>
                </div>
            </div>

            <div class="social-row">
                <h4>Follow Us</h4>
                <div class="social-icons-contact">
                    <a href="https://www.instagram.com/handcraft25_kindness?igsh=MXNzYnNiZzAzbjg1aw==" target="_blank" class="social-btn-c"><i class="fa-brands fa-instagram"></i></a>
                    <a href="https://www.facebook.com/share/1Bwh2juEim/" target="_blank" class="social-btn-c"><i class="fa-brands fa-facebook-f"></i></a>
                </div>
            </div>
        </div>

        <!-- Contact Form -->
        <div class="form-card">
            <form onsubmit="handleContactSubmit(event)">
                <div class="form-group">
                    <label class="form-label">Your Name</label>
                    <input type="text" class="form-input" placeholder="John Doe" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" class="form-input" placeholder="name@example.com" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Subject</label>
                    <input type="text" class="form-input" placeholder="How can we help?" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Message</label>
                    <textarea rows="5" class="form-input" placeholder="Write your message here..." required></textarea>
                </div>
                <button type="submit" class="send-btn">Send Message</button>
            </form>
        </div>

    </div>

    <!-- Map Section -->
    <div class="map-section">
        <div class="map-frame">
            <!-- Mock Map Image -->
            <div class="map-placeholder" style="width:100%; height:100%; background:#ddd; display:flex; align-items:center; justify-content:center;">
                <i class="fa-solid fa-map-location-dot" style="font-size:40px; margin-right:10px;"></i>
                <span>Google Map Placeholder</span>
            </div>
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

    <div id="toast" class="toast">Message Sent!</div>

    <script>
        function toggleMenu() {
            const menu = document.getElementById('sideMenu');
            const overlay = document.querySelector('.side-menu-overlay');
            menu.classList.toggle('active');
            overlay.classList.toggle('active');
        }

        // Cart Count Update logic
        function updateCartCount() {
            const stored = localStorage.getItem('myCrochetCart');
            const cartItems = stored ? JSON.parse(stored) : [];
            const badge = document.getElementById('cart-count');
            const total = cartItems.reduce((acc, item) => acc + item.qty, 0);
            if(badge) badge.innerText = total;
        }
        
        function handleContactSubmit(e) {
            e.preventDefault();
            const btn = document.querySelector('.send-btn');
            const originalText = btn.innerText;
            
            btn.innerText = "Sending...";
            btn.disabled = true;
            btn.style.background = "#777";

            setTimeout(() => {
                showToast("Message sent successfully!");
                e.target.reset();
                btn.innerText = originalText;
                btn.disabled = false;
                btn.style.background = "#222";
            }, 1500);
        }

        function handleLogout() {
             if(confirm("Are you sure you want to log out?")) {
                localStorage.removeItem('isLoggedIn');
                localStorage.removeItem('userName');
                window.location.href = 'logout.php';
            }
        }

        function showToast(msg) {
            const t = document.getElementById("toast");
            t.innerText = msg; t.className = "toast show";
            setTimeout(() => t.className = t.className.replace("show", ""), 2000);
        }

        document.addEventListener('DOMContentLoaded', updateCartCount);
    </script>
</body>
</html>