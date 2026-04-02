<?php
// =========================================================================
// 0. SETUP & DATABASE
// =========================================================================
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Ensure DB Connection
if (!file_exists('db_connect.php')) {
    die("Error: db_connect.php not found.");
}
include 'db_connect.php';

$page_title = "Custom Orders";
$msg = "";
$msg_type = "";
$pre_uploaded_image = "";

// Check if user is logged in
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : NULL;

// =========================================================================
// 1. SMART LOGO FINDER (Matches Index.php & Shop)
// =========================================================================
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

// =========================================================================
// 2. HANDLE INCOMING FILE FROM INDEX.PHP (Banner Upload)
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES['custom_image'])) {
    $file = $_FILES['custom_image'];
    if ($file['error'] == 0) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        
        $file_ext = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
        $unique_name = "temp_" . time() . "_" . rand(100,999) . "." . $file_ext;
        $target_file = $target_dir . $unique_name;
        
        if (move_uploaded_file($file["tmp_name"], $target_file)) {
            $pre_uploaded_image = $target_file;
            $msg = "Photo received! Please fill in the details below to complete your request.";
            $msg_type = "success";
        }
    }
}

// =========================================================================
// 3. HANDLE FINAL FORM SUBMISSION
// =========================================================================
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] == 'submit_order') {
    
    $name = htmlspecialchars($_POST['customer_name']);
    $email = htmlspecialchars($_POST['email']);
    $phone = htmlspecialchars($_POST['contact_number']);
    $category = htmlspecialchars($_POST['category']);
    $desc = htmlspecialchars($_POST['description']);
    
    // Check if using pre-uploaded image or new one
    $image_path = isset($_POST['pre_uploaded_path']) ? $_POST['pre_uploaded_path'] : "";

    // Handle New File Upload if provided (Overrides pre-uploaded)
    if (isset($_FILES['reference_image']) && $_FILES['reference_image']['error'] == 0) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        
        $file_ext = strtolower(pathinfo($_FILES["reference_image"]["name"], PATHINFO_EXTENSION));
        $unique_name = "custom_" . time() . "_" . rand(100,999) . "." . $file_ext;
        $target_file = $target_dir . $unique_name;
        
        if (move_uploaded_file($_FILES["reference_image"]["tmp_name"], $target_file)) {
            $image_path = $target_file;
        }
    }

    // Insert into DB
    $stmt = $conn->prepare("INSERT INTO custom_requests (user_id, customer_name, email, contact_number, category, description, reference_image_path) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssss", $user_id, $name, $email, $phone, $category, $desc, $image_path);

    if ($stmt->execute()) {
        $msg = "Request submitted successfully! We will contact you soon.";
        $msg_type = "success";
        $pre_uploaded_image = ""; // Clear pre-upload
    } else {
        $msg = "Database Error: " . $stmt->error;
        $msg_type = "error";
    }
    $stmt->close();
}

// Helper to fix image paths for display
function getSafePath($path) {
    if (empty($path)) return '';
    if (strpos($path, 'http') === 0) return $path;
    if (strpos($path, 'uploads/') === 0) return $path;
    return 'uploads/' . $path;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Custom Orders - Handcraft Kindness Creation</title>
    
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
        .icon-btn { background: transparent; border: none; color: white; font-size: 20px; cursor: pointer; text-decoration: none; padding: 5px; display: flex; align-items: center; justify-content: center; transition: color 0.3s; }
        
        /* LOGO STYLES */
        .logo { font-size: 24px; font-family: 'Great Vibes', cursive; color: white; text-decoration: none; display: flex; align-items: center; transition: color 0.3s; }
        .logo-img { height: 50px; width: auto; object-fit: contain; }

        /* Cart Badge */
        .cart-btn { position: relative; }
        .cart-badge { position: absolute; top: -5px; right: -8px; background: white; color: var(--primary); font-size: 10px; font-weight: bold; width: 16px; height: 16px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }

        /* ========================================= */
        /* PAGE CONTENT                              */
        /* ========================================= */
        .page-header { text-align: center; padding: 30px 20px 10px 20px; }
        .modern-title { font-family: 'Poppins', sans-serif; font-size: 36px; font-weight: 800; color: #222; margin: 0; }
        .highlight-text { color: var(--primary); font-style: italic; }
        .sub-text { font-size: 14px; color: #666; max-width: 600px; margin: 10px auto; line-height: 1.6; }

        .form-container {
            max-width: 800px;
            margin: 20px auto 50px auto;
            background: white;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            width: 90%;
        }

        .alert-box { padding: 15px; margin-bottom: 20px; border-radius: 10px; font-size: 14px; text-align: center; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }
        .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ffcdd2; }

        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #444; font-size: 14px; }
        
        .form-control, select, textarea {
            width: 100%; padding: 12px 15px; border: 1px solid #ddd;
            border-radius: 12px; font-size: 16px; outline: none; transition: 0.3s;
            background: #fdfdfd; font-family: 'Poppins', sans-serif;
            -webkit-appearance: none;
        }
        .form-control:focus, select:focus, textarea:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(195, 141, 235, 0.2); }
        
        .file-upload-wrapper {
            border: 2px dashed #ddd; border-radius: 15px;
            padding: 30px; text-align: center; cursor: pointer;
            transition: 0.3s; background: #fdfdfd; position: relative;
        }
        .file-upload-wrapper:hover { border-color: var(--primary); background: #fffcfc; }
        .upload-icon { font-size: 32px; color: var(--primary); margin-bottom: 10px; }
        .upload-text { color: #666; font-size: 14px; }
        
        #image-preview {
            max-width: 100%; max-height: 200px; margin-top: 15px;
            border-radius: 10px; display: none; object-fit: contain; margin-left: auto; margin-right: auto;
        }

        .submit-btn {
            width: 100%; background: #222; color: white; padding: 15px;
            border: none; border-radius: 30px; font-size: 16px; font-weight: 600;
            cursor: pointer; text-transform: uppercase; letter-spacing: 1px; transition: 0.3s;
        }
        .submit-btn:hover { background: var(--primary); transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }

        /* FOOTER (Same as Cart/Index) */
        .main-footer { background-color: var(--footer-bg); color: var(--footer-text); padding: 60px 0 30px 0; margin-top: auto; font-size: 14px; }
        .footer-container { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 2fr 1fr 1fr 1.2fr; gap: 40px; padding: 0 20px; }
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
        .newsletter-text { margin-bottom: 15px; opacity: 0.8; }
        .newsletter-form { display: flex; background: rgba(255,255,255,0.1); border-radius: 50px; overflow: hidden; }
        .newsletter-form input { background: transparent; border: none; padding: 10px 15px; color: white; width: 100%; outline: none; }
        .newsletter-form button { background: var(--primary); border: none; color: white; padding: 0 20px; cursor: pointer; transition: 0.3s; }
        .newsletter-form button:hover { background: white; color: var(--primary); }
        .footer-bottom { border-top: 1px solid rgba(255,255,255,0.1); margin-top: 40px; padding-top: 20px; text-align: center; padding-bottom: calc(20px + env(safe-area-inset-bottom)); }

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
        .side-menu-footer { padding: 20px; text-align: center; background: #f9f9f9; border-top: 1px solid #eee; }

        /* TOAST */
        .toast { visibility: hidden; min-width: 250px; background-color: #333; color: #fff; text-align: center; border-radius: 25px; padding: 16px; position: fixed; z-index: 2000; left: 50%; bottom: 30px; transform: translateX(-50%); opacity: 0; transition: opacity 0.5s, bottom 0.5s; }
        .toast.show { visibility: visible; opacity: 1; bottom: 50px; }

        @media (max-width: 768px) {
            .footer-container { grid-template-columns: 1fr; text-align: center; gap: 40px; }
            .footer-socials { justify-content: center; }
            .modern-title { font-size: 28px; }
            .form-container { width: 95%; padding: 20px; }
        }
    </style>
</head>
<body>

    <!-- HEADER -->
    <header>
        <div class="header-left">
            <button class="icon-btn menu-btn" onclick="toggleMenu()"><i class="fa-solid fa-bars"></i></button>
            <a href="index.php" class="logo">
                <!-- UPDATED: Using Smart Logo Finder Src -->
                <img src="<?php echo $logo_src; ?>" onerror="this.src='https://placehold.co/100x50/ff8fa3/white?text=HKC'" alt="Handcraft Kindness Creation" class="logo-img">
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

    <!-- PAGE TITLE -->
    <div class="page-header">
        <h2 class="modern-title">Bring Your <span class="highlight-text">Idea</span> to Life</h2>
        <p class="sub-text">Have a specific design in mind? Fill out the form below, upload a reference picture, and we'll craft it just for you!</p>
    </div>

    <!-- FORM SECTION -->
    <div class="form-container">
        
        <!-- Display Success/Error Message -->
        <?php if (!empty($msg)): ?>
            <div class="alert-box <?php echo $msg_type == 'success' ? 'alert-success' : 'alert-error'; ?>">
                <?php echo $msg; ?>
            </div>
        <?php endif; ?>

        <!-- Form with POST and Multipart -->
        <form id="customOrderForm" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="submit_order">
            
            <!-- Hidden field to store image path if coming from Index -->
            <input type="hidden" name="pre_uploaded_path" value="<?php echo htmlspecialchars($pre_uploaded_image); ?>">

            <!-- Contact Info -->
            <div class="form-group">
                <label>Your Name</label>
                <input type="text" name="customer_name" placeholder="Enter your full name" required class="form-control">
            </div>
            
            <div class="form-group">
                <label>Email Address</label>
                <input type="email" name="email" placeholder="name@example.com" required class="form-control">
            </div>

            <div class="form-group">
                <label>Contact Number</label>
                <input type="tel" name="contact_number" placeholder="+91 98765 43210" pattern="[0-9+\s-]{10,15}" required class="form-control">
            </div>

            <!-- Product Details -->
            <div class="form-group">
                <label>Category</label>
                <select name="category" class="form-control" required>
                    <option value="" disabled selected>Select a category</option>
                    <option value="toy">Amigurumi / Toy</option>
                    <option value="wearable">Wearable (Hat, Scarf, etc)</option>
                    <option value="bag">Bag / Purse</option>
                    <option value="decor">Home Decor</option>
                    <option value="other">Other</option>
                </select>
            </div>

            <div class="form-group">
                <label>Description & Size</label>
                <textarea name="description" rows="4" placeholder="Describe colors, size preferences, and specific details..." class="form-control" required></textarea>
            </div>

            <!-- Image Upload -->
            <div class="form-group">
                <label>Reference Image (Optional)</label>
                <label class="file-upload-wrapper">
                    <input type="file" name="reference_image" hidden accept="image/*" onchange="previewImage(this)">
                    <div class="upload-icon"><i class="fa-solid fa-cloud-arrow-up"></i></div>
                    <div class="upload-text">Click to upload reference photo</div>
                    
                    <!-- Preview Image (Shows pre-uploaded or new preview) -->
                    <img id="image-preview" src="<?php echo $pre_uploaded_image ? $pre_uploaded_image : '#'; ?>" 
                         alt="Preview" style="display: <?php echo $pre_uploaded_image ? 'block' : 'none'; ?>;">
                </label>
            </div>

            <button type="submit" class="submit-btn">Submit Request</button>
        </form>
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

    <div id="toast" class="toast">Added to cart!</div>

    <script>
        function toggleMenu() {
            const menu = document.getElementById('sideMenu');
            const overlay = document.querySelector('.side-menu-overlay');
            menu.classList.toggle('active');
            overlay.classList.toggle('active');
        }

        // Cart Count for Badge
        function updateCartCount() {
            const CART_KEY = 'myCrochetCart';
            const stored = localStorage.getItem(CART_KEY);
            const cartItems = stored ? JSON.parse(stored) : [];
            const badge = document.getElementById('cart-count');
            const total = cartItems.reduce((acc, item) => acc + item.qty, 0);
            if(badge) badge.innerText = total;
        }

        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById('image-preview');
                    const text = document.querySelector('.upload-text');
                    const icon = document.querySelector('.upload-icon');
                    
                    preview.src = e.target.result;
                    preview.style.display = 'block';
                    if (text) text.style.display = 'none';
                    if (icon) icon.style.display = 'none';
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
        
        // Hide upload placeholder text if image is pre-loaded from Index
        document.addEventListener('DOMContentLoaded', () => {
            updateCartCount();
            
            const img = document.getElementById('image-preview');
            if (img.getAttribute('src') && img.getAttribute('src') !== '#') {
                const text = document.querySelector('.upload-text');
                const icon = document.querySelector('.upload-icon');
                if(text) text.style.display = 'none';
                if(icon) icon.style.display = 'none';
            }
        });

        function handleLogout() {
             if(confirm("Are you sure you want to log out?")) {
                localStorage.removeItem('isLoggedIn');
                localStorage.removeItem('userName');
                window.location.href = 'logout.php';
            }
        }
    </script>
</body>
</html>