<?php
// =========================================================================
// 0. SETUP & DATABASE CONNECTION
// =========================================================================
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Ensure DB Connection
if (!file_exists('db_connect.php')) {
    die("Error: db_connect.php not found. Please create it.");
}
include 'db_connect.php';

// Check Login Status
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$msg = "";
$msg_type = "";

// 1. SMART LOGO FINDER (Matches Index.php)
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

// 2. HANDLE FORM SUBMISSIONS (Add Address)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_address') {
    // Sanitize Inputs
    $r_name = htmlspecialchars($_POST['recipient_name']);
    $r_phone = htmlspecialchars($_POST['phone']);
    $alt_phone = htmlspecialchars($_POST['alt_phone']); 
    
    // Address Composition
    $house_name = htmlspecialchars($_POST['house_name']);
    $street_part = htmlspecialchars($_POST['street']);
    $addr_type = htmlspecialchars($_POST['address_type']);
    
    // Combine for storage
    $street_combined = $house_name . ", " . $street_part . " (" . ucfirst($addr_type) . ")";
    
    $phone_combined = $r_phone;
    if (!empty($alt_phone)) {
        $phone_combined .= " / " . $alt_phone;
    }

    $city = htmlspecialchars($_POST['city']);
    $state = htmlspecialchars($_POST['state']);
    $zip = htmlspecialchars($_POST['zip']);

    // Insert into database
    $stmt = $conn->prepare("INSERT INTO user_addresses (user_id, recipient_name, phone_number, street_address, city, state, zip_code) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issssss", $user_id, $r_name, $phone_combined, $street_combined, $city, $state, $zip);
    
    if ($stmt->execute()) {
        header("Location: account.php?success=1");
        exit();
    } else {
        $msg = "Error adding address: " . $conn->error;
        $msg_type = "error";
    }
    $stmt->close();
}

// 3. FETCH DATA

// Fetch User Info
$u_stmt = $conn->prepare("SELECT full_name, email, phone_number FROM users WHERE id = ?");
$u_stmt->bind_param("i", $user_id);
$u_stmt->execute();
$user_info = $u_stmt->get_result()->fetch_assoc();
$u_stmt->close();

// Fetch Addresses (Prioritize Default)
$a_stmt = $conn->prepare("SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC");
$a_stmt->bind_param("i", $user_id);
$a_stmt->execute();
$res = $a_stmt->get_result();
$address_list = [];
while ($row = $res->fetch_assoc()) {
    $address_list[] = $row;
}
$a_stmt->close();

// Fetch Orders
$o_stmt = $conn->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$o_stmt->bind_param("i", $user_id);
$o_stmt->execute();
$orders = $o_stmt->get_result();

$page_title = "My Account";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>My Account - Handcraft Kindness Creation</title>
    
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
        .icon-btn { background: transparent; border: none; color: white; font-size: 20px; cursor: pointer; text-decoration: none; padding: 5px; }
        
        /* LOGO STYLES */
        .logo { text-decoration: none; display: flex; align-items: center; gap: 10px; }
        .logo-img { height: 50px; width: auto; object-fit: contain; }

        /* Cart Badge */
        .cart-btn { position: relative; }
        .cart-badge { position: absolute; top: -5px; right: -8px; background: white; color: var(--primary); font-size: 10px; font-weight: bold; width: 16px; height: 16px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }

        /* ========================================= */
        /* ACCOUNT DASHBOARD                         */
        /* ========================================= */
        .account-container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
        }

        /* Profile Card (Left) */
        .profile-card {
            background: white;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            text-align: center;
            height: fit-content;
        }
        .avatar {
            width: 100px; height: 100px; border-radius: 50%;
            background: #f0f0f0; margin: 0 auto 15px auto;
            display: flex; align-items: center; justify-content: center;
            font-size: 40px; color: var(--primary);
        }
        .user-name { font-size: 22px; font-weight: 700; margin: 0; color: #333; }
        .user-email { color: #777; font-size: 14px; margin-bottom: 5px; }
        .user-phone { color: #999; font-size: 13px; margin-bottom: 20px; }
        
        .current-address-box {
            margin: 20px 0;
            text-align: left;
            font-size: 13px;
            color: #555;
            background: #f8f9fa;
            padding: 15px;
            border-radius: 12px;
            border: 1px dashed #ddd;
        }
        .current-address-box strong { display: block; color: var(--primary); margin-bottom: 5px; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; }

        .logout-btn {
            background: #ff6b6b; color: white; border: none; padding: 12px 25px;
            border-radius: 25px; cursor: pointer; font-size: 14px; font-weight: 600;
            transition: 0.3s; width: 100%; display: block; text-decoration: none;
        }
        .logout-btn:hover { background: #ff4c4c; }

        /* Dashboard Content (Right) */
        .dashboard-section {
            background: white;
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        
        .section-header-row {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 20px; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px;
        }
        .section-title { font-size: 20px; font-weight: 700; margin: 0; }
        
        /* Buttons */
        .add-address-btn {
            background: var(--primary); color: white; border: none; padding: 10px 20px;
            border-radius: 20px; font-size: 13px; cursor: pointer; transition: 0.3s;
        }
        .add-address-btn:hover { opacity: 0.9; }

        /* Order List */
        .order-item {
            display: flex; justify-content: space-between; align-items: center;
            padding: 15px 0; border-bottom: 1px solid #eee;
        }
        .order-item:last-child { border-bottom: none; }
        
        .order-info h4 { margin: 0 0 5px 0; font-size: 16px; }
        .order-meta { font-size: 13px; color: #777; }
        .order-status {
            padding: 5px 12px; border-radius: 15px; font-size: 12px; font-weight: 600;
            text-transform: capitalize;
        }
        .status-Pending { background: #fff3cd; color: #856404; }
        .status-Processing { background: #e2e3e5; color: #383d41; }
        .status-Shipped { background: #cce5ff; color: #004085; }
        .status-Delivered { background: #d4edda; color: #155724; }
        .status-Cancelled { background: #f8d7da; color: #721c24; }
        .order-price { font-weight: bold; color: var(--primary); font-size: 16px; }

        /* Address Card */
        .address-card {
            background: #f9f9f9; padding: 15px; border-radius: 15px; position: relative;
            border: 1px solid #eee; margin-bottom: 15px;
        }
        .edit-address-btn {
            position: absolute; top: 15px; right: 15px; border: none; 
            background: white; width: 35px; height: 35px; border-radius: 50%;
            color: #777; cursor: pointer; box-shadow: 0 2px 5px rgba(0,0,0,0.1);
            display: flex; align-items: center; justify-content: center; transition: 0.2s;
        }
        .edit-address-btn:hover { color: var(--primary); transform: scale(1.1); }
        .address-header { font-weight: bold; margin-bottom: 5px; color: #333; }
        .address-body { font-size: 14px; color: #555; line-height: 1.6; }
        
        /* Empty State */
        .empty-state { text-align: center; color: #999; padding: 20px; font-style: italic; }

        /* Modal Styles */
        .modal {
            display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center;
        }
        .modal.active { display: flex; }
        .modal-content {
            background: white; padding: 30px; border-radius: 20px; width: 90%; max-width: 500px;
            position: relative; animation: slideUp 0.3s;
            max-height: 90vh; overflow-y: auto;
        }
        @keyframes slideUp { from { transform: translateY(50px); opacity: 0; } to { transform: translateY(0); opacity: 1; } }
        .close-modal { position: absolute; top: 20px; right: 20px; font-size: 28px; cursor: pointer; color: #aaa; z-index: 10; }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-size: 13px; font-weight: 600; }
        .form-input, select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 10px; font-size: 15px; }
        .save-btn { width: 100%; background: var(--primary); color: white; padding: 14px; border: none; border-radius: 25px; cursor: pointer; font-weight: 600; font-size: 16px; }

        .radio-group { display: flex; gap: 20px; margin-top: 5px; }
        .radio-label { display: flex; align-items: center; gap: 5px; font-size: 14px; font-weight: normal; cursor: pointer; }
        
        /* FOOTER & SIDEBAR (Inherited) */
        .main-footer { background-color: var(--footer-bg); color: var(--footer-text); padding: 60px 0 30px 0; margin-top: auto; font-size: 14px; }
        .footer-container { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 1.5fr 1fr 1fr 1.2fr; gap: 40px; padding: 0 20px; }
        .footer-col h4 { color: white; margin-bottom: 20px; }
        .footer-logo { font-family: 'Great Vibes', cursive; font-size: 32px; color: white; text-decoration: none; }
        .footer-socials { display: flex; gap: 15px; margin-top: 20px; }
        .footer-socials a { color: white; background: rgba(255,255,255,0.1); width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: 0.3s; }
        .footer-socials a:hover { background: var(--primary); }
        .footer-links { list-style: none; padding: 0; }
        .footer-links li { margin-bottom: 10px; }
        .footer-links a { color: var(--footer-text); text-decoration: none; }
        .footer-bottom { border-top: 1px solid rgba(255,255,255,0.1); margin-top: 40px; padding-top: 20px; text-align: center; padding-bottom: calc(20px + env(safe-area-inset-bottom)); }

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

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .account-container { grid-template-columns: 1fr; gap: 20px; margin-top: 20px; }
            .profile-card, .dashboard-section { padding: 20px; }
            
            /* Stack Order Items for Mobile */
            .order-item { flex-direction: column; align-items: flex-start; gap: 10px; }
            .order-status-wrapper { text-align: left !important; width: 100%; display: flex; justify-content: space-between; align-items: center; }
            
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
                <!-- UPDATED: Using Smart Logo Finder Src (No Text) -->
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
                <a href="login.php" class="icon-btn login-btn"><i class="fa-solid fa-user"></i></a>
            <?php endif; ?>
            <a href="cart.php" class="icon-btn cart-btn">
                <i class="fa-solid fa-cart-shopping"></i><span id="cart-count">0</span>
            </a>
        </div>
    </header>

    <!-- CONTENT -->
    <div class="account-container">
        
        <!-- Left: Profile -->
        <div class="profile-card">
            <div class="avatar"><i class="fa-solid fa-user"></i></div>
            <h2 class="user-name"><?php echo htmlspecialchars($user_info['full_name'] ?? ''); ?></h2>
            <p class="user-email"><?php echo htmlspecialchars($user_info['email'] ?? ''); ?></p>
            <p class="user-phone"><?php echo htmlspecialchars($user_info['phone_number'] ?? ''); ?></p>
            
            <!-- CURRENT ADDRESS BOX -->
            <?php if (!empty($address_list)): ?>
                <?php $curr = $address_list[0]; ?>
                <div class="current-address-box">
                    <strong><i class="fa-solid fa-location-dot"></i> Current Address</strong>
                    <?php echo htmlspecialchars($curr['street_address'] ?? ''); ?><br>
                    <?php echo htmlspecialchars($curr['city'] ?? '') . ', ' . htmlspecialchars($curr['state'] ?? '') . ' - ' . htmlspecialchars($curr['zip_code'] ?? ''); ?>
                </div>
            <?php endif; ?>

            <button class="logout-btn" onclick="handleLogout()">Sign Out</button>
        </div>

        <!-- Right: Content -->
        <div class="dashboard-content">
            
            <!-- ORDERS -->
            <div class="dashboard-section">
                <div class="section-header-row">
                    <h3 class="section-title">Order History</h3>
                </div>
                
                <?php if ($orders->num_rows > 0): ?>
                    <?php while($order = $orders->fetch_assoc()): ?>
                        <div class="order-item">
                            <div class="order-info">
                                <h4>Order #<?php echo htmlspecialchars($order['order_id'] ?? ''); ?></h4>
                                <span class="order-meta"><?php echo date("M d, Y", strtotime($order['created_at'])); ?></span>
                            </div>
                            <div class="order-status-wrapper" style="text-align:right;">
                                <span class="order-status status-<?php echo htmlspecialchars($order['status'] ?? ''); ?>"><?php echo htmlspecialchars($order['status'] ?? ''); ?></span>
                                <div class="order-price">₹<?php echo number_format($order['total_amount']); ?></div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="empty-state">No orders yet. Start shopping!</div>
                <?php endif; ?>
            </div>

            <!-- ADDRESSES -->
            <div class="dashboard-section">
                <div class="section-header-row">
                    <h3 class="section-title">Saved Addresses</h3>
                    <button class="add-address-btn" onclick="openModal()">+ Add New</button>
                </div>
                
                <?php if (count($address_list) > 0): ?>
                    <?php foreach($address_list as $addr): ?>
                        <div class="address-card">
                            <button class="edit-address-btn" onclick="editAddress()"><i class="fa-solid fa-pen-to-square"></i></button>
                            <div class="address-header"><?php echo htmlspecialchars($addr['recipient_name'] ?? ''); ?></div>
                            <div class="address-body">
                                <?php echo htmlspecialchars($addr['street_address'] ?? ''); ?><br>
                                <?php echo htmlspecialchars($addr['city'] ?? '') . ', ' . htmlspecialchars($addr['state'] ?? '') . ' - ' . htmlspecialchars($addr['zip_code'] ?? ''); ?><br>
                                Phone: <?php echo htmlspecialchars($addr['phone_number'] ?? ''); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        No addresses found.<br>Please add an address for faster checkout.
                    </div>
                <?php endif; ?>
            </div>

        </div>
    </div>

    <!-- ADD ADDRESS MODAL -->
    <div id="addressModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal()">&times;</span>
            <h3 style="margin-top:0;">Add New Address</h3>
            <form method="POST">
                <input type="hidden" name="action" value="add_address">
                
                <div class="form-group">
                    <label>Name</label>
                    <input type="text" name="recipient_name" class="form-input" required>
                </div>
                
                <div class="form-group" style="display:flex; gap:10px;">
                    <div style="flex:1;">
                        <label>Phone Number</label>
                        <input type="tel" name="phone" class="form-input" required>
                    </div>
                    <div style="flex:1;">
                        <label>Alt. Phone (Optional)</label>
                        <input type="tel" name="alt_phone" class="form-input">
                    </div>
                </div>

                <div class="form-group">
                    <label>Address Type</label>
                    <div class="radio-group">
                        <label class="radio-label">
                            <input type="radio" name="address_type" value="home" checked> Home
                        </label>
                        <label class="radio-label">
                            <input type="radio" name="address_type" value="office"> Office
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label>Home Name / House No.</label>
                    <input type="text" name="house_name" class="form-input" required placeholder="e.g. Villa 24 or Flat 101">
                </div>

                <div class="form-group">
                    <label>Street Address / Area</label>
                    <input type="text" name="street" class="form-input" required>
                </div>

                <div class="form-group" style="display:flex; gap:10px;">
                    <div style="flex:1;">
                        <label>City</label>
                        <input type="text" name="city" class="form-input" required>
                    </div>
                    <div style="flex:1;">
                        <label>Zip Code</label>
                        <input type="text" name="zip" class="form-input" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>State</label>
                    <input type="text" name="state" class="form-input" required>
                </div>

                <button type="submit" class="save-btn">Save Address</button>
            </form>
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

    <!-- SIDEBAR -->
    <div class="side-menu-overlay" onclick="toggleMenu()"></div>
    <div class="side-menu" id="sideMenu">
        <div class="side-menu-header"><h2 class="side-menu-title">Menu</h2><button class="icon-btn close-menu-btn" onclick="toggleMenu()"><i class="fa-solid fa-times"></i></button></div>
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
        
        function handleLogout() {
            if(confirm("Are you sure you want to log out?")) {
                localStorage.removeItem('isLoggedIn');
                localStorage.removeItem('userName');
                window.location.href = 'logout.php';
            }
        }

        // Cart Count Update logic (from local storage)
        function updateCartCount() {
            const stored = localStorage.getItem('myCrochetCart');
            const cartItems = stored ? JSON.parse(stored) : [];
            const badge = document.getElementById('cart-count');
            if(badge) {
                const total = cartItems.reduce((acc, item) => acc + item.qty, 0);
                badge.innerText = total;
            }
        }

        function openModal() { document.getElementById('addressModal').classList.add('active'); }
        function closeModal() { document.getElementById('addressModal').classList.remove('active'); }
        function editAddress() { alert("Edit Address Feature coming soon!"); }

        <?php if(isset($_GET['success'])): ?>
            alert("Address saved successfully!");
        <?php endif; ?>

        document.addEventListener('DOMContentLoaded', updateCartCount);
    </script>
</body>
</html>