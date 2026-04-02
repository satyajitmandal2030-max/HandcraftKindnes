<?php
// =========================================================================
// ADMIN LOGIN PAGE
// =========================================================================
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Ensure DB Connection (Good practice to include, even if checking hardcoded creds initially)
if (file_exists('db_connect.php')) {
    include 'db_connect.php';
}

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

$error_msg = "";

// HANDLE LOGIN FORM SUBMISSION
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['admin_user']);
    $password = trim($_POST['admin_pass']);

    // Check against the specific credentials you requested
    // ID: Satyajit, Pass: 108
    if ($username === 'Satyajit' && $password === '108') {
        // Set Session Variable
        $_SESSION['isAdminLoggedIn'] = 'true';
        $_SESSION['adminName'] = $username;
        
        // Redirect to Dashboard
        header("Location: admin_dashboard.php");
        exit();
    } else {
        $error_msg = "Invalid Admin Credentials.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Admin Login - Handcraft Kindness Creation</title>
    
    <!-- External Icons & Fonts -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&family=Great+Vibes&display=swap" rel="stylesheet">

    <style>
        /* ========================================= */
        /* GLOBAL STYLES                             */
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
            display: flex;
            flex-direction: column;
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
        .icon-btn { background: transparent; border: none; color: white; font-size: 20px; cursor: pointer; text-decoration: none; padding: 5px; }
        
        /* LOGO STYLES */
        .logo { text-decoration: none; display: flex; align-items: center; gap: 10px; }
        .logo-img { height: 50px; width: auto; object-fit: contain; }

        /* ========================================= */
        /* LOGIN CARD STYLES                         */
        /* ========================================= */
        .login-wrapper {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-card {
            background: white;
            width: 100%;
            max-width: 400px;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            text-align: center;
            border-top: 5px solid var(--primary); /* Admin Accent */
        }

        .login-header i { font-size: 40px; color: var(--primary); margin-bottom: 15px; }
        .login-header h2 { margin: 0 0 10px 0; color: #333; font-size: 24px; }
        .login-header p { margin: 0 0 30px 0; color: #777; font-size: 14px; }

        .input-group { margin-bottom: 20px; text-align: left; }
        .input-group label { display: block; margin-bottom: 8px; font-weight: 600; font-size: 14px; color: #555; }
        .input-group input { 
            width: 100%; padding: 12px 15px; border: 1px solid #ddd; 
            border-radius: 10px; font-size: 16px; outline: none; transition: 0.3s; 
            background: #fdfdfd; -webkit-appearance: none;
        }
        .input-group input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(195, 141, 235, 0.2); }

        .login-btn {
            width: 100%; background: #222; color: white; padding: 12px; 
            border: none; border-radius: 25px; font-size: 16px; font-weight: 600; 
            cursor: pointer; transition: 0.3s; margin-top: 10px;
        }
        .login-btn:hover { background: var(--primary); transform: translateY(-2px); box-shadow: 0 5px 15px rgba(195, 141, 235, 0.4); }

        .back-link { margin-top: 20px; font-size: 14px; color: #666; display: block; text-decoration: none; }
        .back-link:hover { color: var(--primary); text-decoration: underline; }

        .error-alert {
            background: #ffebee; color: #c62828; padding: 10px; border-radius: 8px;
            margin-bottom: 20px; font-size: 14px; border: 1px solid #ffcdd2;
        }

        /* ========================================= */
        /* FOOTER (Same as Cart/Index)               */
        /* ========================================= */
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

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .footer-container { grid-template-columns: 1fr; text-align: left; gap: 30px; }
        }
        
        /* SIDEBAR (Standard) */
        .side-menu-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 2000; opacity: 0; pointer-events: none; transition: opacity 0.3s; }
        .side-menu-overlay.active { opacity: 1; pointer-events: auto; }
        .side-menu {
            position: fixed; top: 0; left: -300px; width: 280px; height: 100%;
            background: white; z-index: 2001; transition: left 0.3s ease-in-out;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1); display: flex; flex-direction: column;
            border-top-right-radius: 30px;
            border-bottom-right-radius: 30px;
            overflow: hidden; 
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
    </style>
</head>
<body>

    <!-- HEADER -->
    <header>
        <div class="header-left">
            <button class="icon-btn menu-btn" onclick="toggleMenu()"><i class="fa-solid fa-bars"></i></button>
            <a href="index.php" class="logo">
                <!-- UPDATED: Logo Only -->
                <img src="<?php echo $logo_src; ?>" onerror="this.src='https://placehold.co/100x50/ff8fa3/white?text=HKC'" alt="HKC" class="logo-img">
            </a>
        </div>
        <div class="header-right">
            <!-- No cart here for admin login -->
        </div>
    </header>

    <div class="login-wrapper">
        
        <!-- ADMIN LOGIN FORM -->
        <div class="login-card">
            <div class="login-header">
                <i class="fa-solid fa-user-shield"></i>
                <h2>Admin Portal</h2>
                <p>Authorized personnel only</p>
            </div>
            
            <?php if ($error_msg): ?>
                <div class="error-alert"><?php echo $error_msg; ?></div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="input-group">
                    <label>Admin ID</label>
                    <!-- Shows 'admin' placeholder, but expects 'Satyajit' -->
                    <input type="text" name="admin_user" placeholder="admin" required>
                </div>
                <div class="input-group">
                    <label>Password</label>
                    <input type="password" name="admin_pass" placeholder="........" required>
                </div>
                
                <button type="submit" class="login-btn">Secure Login</button>
            </form>

            <a href="index.php" class="back-link">Return to Shop</a>
        </div>

    </div>

    <!-- FOOTER -->
    <footer class="main-footer">
        <div class="footer-container">
            <div class="footer-col brand-col">
                <a href="index.php" class="footer-logo">Handcraft Kindness Creation</a>
                <p class="brand-desc">Handcrafted with premium materials, sustainability, and endless love. Making the world softer, one stitch at a time.</p>
                <h4 style="margin-top:20px; margin-bottom:10px; font-size:14px; opacity:0.8;">Follow Us</h4>
                <div class="footer-socials">
                    <a href="#"><i class="fa-brands fa-instagram"></i></a>
                    <a href="#"><i class="fa-brands fa-facebook-f"></i></a>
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
        </ul>
        <div class="side-menu-footer">
            <p>Follow Us</p>
            <div class="footer-socials" style="justify-content: center; margin-top: 10px;">
                 <a href="#" style="background:#ddd; color:#333;"><i class="fa-brands fa-instagram"></i></a>
                 <a href="#" style="background:#ddd; color:#333;"><i class="fa-brands fa-facebook-f"></i></a>
            </div>
        </div>
    </div>

    <div id="toast" class="toast">Login Successful!</div>

    <script>
        function toggleMenu() {
            const menu = document.getElementById('sideMenu');
            const overlay = document.querySelector('.side-menu-overlay');
            menu.classList.toggle('active');
            overlay.classList.toggle('active');
        }

        function handleAdminLogin(e) {
            e.preventDefault();
            
            const user = document.getElementById('admin_user').value;
            const pass = document.getElementById('admin_pass').value;
            const btn = e.target.querySelector('button');
            const originalText = btn.innerText;

            btn.innerText = "Verifying...";
            btn.disabled = true;

            setTimeout(() => {
                // FIXED CREDENTIALS FOR LOGIC
                if (user === 'Satyajit' && pass === '108') {
                    showToast("Welcome Admin!");
                    localStorage.setItem('isAdminLoggedIn', 'true');
                    setTimeout(() => {
                        window.location.href = 'admin_dashboard.php';
                    }, 1000);
                } else {
                    alert("Invalid Credentials.");
                    btn.innerText = originalText;
                    btn.disabled = false;
                }
            }, 1000);
        }

        function showToast(msg) {
            const t = document.getElementById("toast");
            t.innerText = msg;
            t.className = "toast show";
            setTimeout(() => t.className = t.className.replace("show", ""), 2000);
        }
    </script>
</body>
</html>