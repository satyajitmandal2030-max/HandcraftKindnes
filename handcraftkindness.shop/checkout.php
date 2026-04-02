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

// Check Login (Required for Checkout)
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php?redirect=cart");
    exit();
}

$user_id = $_SESSION['user_id'];
$page_title = "Checkout";
$error_msg = "";

// 1. SMART LOGO FINDER (Matches Index.php & Login.php)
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

// 2. FETCH SAVED ADDRESSES
$addr_stmt = $conn->prepare("SELECT * FROM user_addresses WHERE user_id = ? ORDER BY is_default DESC, id DESC");
$addr_stmt->bind_param("i", $user_id);
$addr_stmt->execute();
$saved_addresses = $addr_stmt->get_result();

// 3. HANDLE ORDER SUBMISSION
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $cart_json = isset($_POST['cart_data']) ? $_POST['cart_data'] : '[]';
    $cart_items = json_decode($cart_json, true);
    
    // Calculate Total
    $subtotal = 0;
    if (is_array($cart_items)) {
        foreach ($cart_items as $item) {
            $subtotal += ($item['price'] * $item['qty']);
        }
    }

    // Apply Coupon Logic Server-Side (Secure calculation)
    $coupon_code = isset($_POST['coupon_code']) ? trim($_POST['coupon_code']) : '';
    $final_total = $subtotal;
    
    if ($coupon_code === 'HANDCRAFT5%') {
        $discount = $subtotal * 0.05;
        $final_total = $subtotal - $discount;
    }

    if ($final_total > 0) {
        // Generate Order ID
        $order_id = "HKC-" . strtoupper(substr(md5(uniqid()), 0, 5));
        $payment_method = $_POST['payment_method']; // 'Cash on Delivery' or 'Online'
        $status = "Pending";
        
        // Capture Extended Shipping Address Snapshot
        $full_name = $_POST['full_name'];
        $phone = $_POST['phone'];
        $alt_phone = !empty($_POST['alt_phone']) ? " / " . $_POST['alt_phone'] : "";
        
        // Combine address parts
        // If selecting saved address, these might be hidden fields populated by JS
        $house = isset($_POST['house_name']) ? $_POST['house_name'] : '';
        $street = $_POST['address'];
        $type = isset($_POST['address_type']) ? ucfirst($_POST['address_type']) : 'Home';
        $city = $_POST['city'];
        $zip = $_POST['zip'];
        
        $shipping_address = "$full_name\nPhone: $phone$alt_phone\n$house, $street ($type)\n$city - $zip";

        // Insert Order
        $stmt = $conn->prepare("INSERT INTO orders (order_id, user_id, total_amount, payment_method, status, shipping_address_snapshot) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sissss", $order_id, $user_id, $final_total, $payment_method, $status, $shipping_address);

        if ($stmt->execute()) {
            // Success! Redirect to Success Page
            header("Location: order_success.php?order_id=" . $order_id);
            exit();
        } else {
            $error_msg = "Database Error: " . $stmt->error;
        }
        $stmt->close();
    } else {
        $error_msg = "Your cart appears to be empty.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Checkout - Handcraft Kindness Creation</title>
    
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
        /* CHECKOUT LAYOUT                           */
        /* ========================================= */
        .page-header { text-align: center; padding: 20px 20px 10px 20px; }
        .modern-title { font-family: 'Poppins', sans-serif; font-size: 32px; font-weight: 800; color: #222; margin: 0; }
        
        .checkout-container {
            max-width: 1100px;
            margin: 20px auto;
            padding: 0 20px;
            display: grid;
            grid-template-columns: 1.5fr 1fr;
            gap: 30px;
        }

        /* Card Styles */
        .checkout-card {
            background: white;
            padding: 25px;
            border-radius: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            height: fit-content;
        }
        .card-title { font-size: 20px; font-weight: 700; margin-bottom: 20px; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px; display: flex; align-items: center; gap: 10px; }
        .card-title i { color: var(--primary); }

        /* SAVED ADDRESS SELECTION */
        .saved-addresses-wrapper {
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 1px dashed #ddd;
        }
        .saved-address-card {
            border: 2px solid #eee;
            border-radius: 10px;
            padding: 15px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: 0.2s;
            position: relative;
        }
        .saved-address-card:hover { border-color: #ddd; background: #fdfdfd; }
        .saved-address-card.selected { border-color: var(--primary); background: #fdf0f5; }
        
        .sa-name { font-weight: bold; font-size: 14px; }
        .sa-details { font-size: 13px; color: #666; margin-top: 5px; line-height: 1.4; }
        .check-icon { position: absolute; top: 15px; right: 15px; color: var(--primary); display: none; }
        .saved-address-card.selected .check-icon { display: block; }

        .new-address-btn {
            background: #222; color: white; border: none; padding: 8px 15px;
            border-radius: 20px; font-size: 12px; cursor: pointer; margin-bottom: 15px; display: inline-block;
        }

        /* Form Elements */
        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
        .form-group { margin-bottom: 15px; }
        .form-label { display: block; margin-bottom: 5px; font-size: 13px; font-weight: 600; color: #555; }
        .form-input, select {
            width: 100%; padding: 12px; border: 1px solid #ddd;
            border-radius: 10px; font-size: 15px; outline: none; transition: 0.3s;
            background: #fdfdfd; -webkit-appearance: none;
        }
        .form-input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(195, 141, 235, 0.1); }

        /* Payment Options */
        .payment-option {
            border: 1px solid #ddd; padding: 15px; border-radius: 10px; margin-bottom: 10px;
            cursor: pointer; display: flex; align-items: center; gap: 10px; transition: 0.2s;
        }
        .payment-option.active { border-color: var(--primary); background: #fdf0f5; }
        .radio-circle {
            width: 20px; height: 20px; border: 2px solid #ccc; border-radius: 50%;
            position: relative;
        }
        .payment-option.active .radio-circle { border-color: var(--primary); }
        .payment-option.active .radio-circle::after {
            content: ''; position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%);
            width: 10px; height: 10px; background: var(--primary); border-radius: 50%;
        }

        /* Order Summary */
        .order-list { list-style: none; padding: 0; margin: 0; max-height: 300px; overflow-y: auto; }
        .order-item { display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px dashed #eee; }
        .order-item img { width: 50px; height: 50px; border-radius: 8px; object-fit: cover; margin-right: 10px; }
        .item-text h4 { margin: 0; font-size: 14px; color: #333; }
        .item-text span { font-size: 12px; color: #777; }
        .item-price { font-weight: bold; font-size: 14px; }

        .summary-row { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 14px; color: #666; }
        .total-row { display: flex; justify-content: space-between; margin-top: 15px; padding-top: 15px; border-top: 2px solid #eee; font-size: 18px; font-weight: 700; color: #333; }

        /* COUPON SECTION */
        .coupon-section { margin-top: 20px; padding-bottom: 20px; border-bottom: 1px dashed #eee; }
        .coupon-input-group { display: flex; gap: 10px; }
        .coupon-btn { background: #222; color: white; border: none; padding: 0 15px; border-radius: 10px; cursor: pointer; font-size: 13px; }
        .coupon-btn:hover { background: var(--primary); }
        .coupon-msg { font-size: 12px; margin-top: 5px; display: block; }

        .place-order-btn {
            width: 100%; background: #222; color: white; padding: 15px;
            border: none; border-radius: 30px; font-size: 16px; font-weight: 600;
            cursor: pointer; margin-top: 20px; transition: 0.3s;
            text-transform: uppercase; letter-spacing: 1px;
        }
        .place-order-btn:hover { background: var(--primary); transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .place-order-btn:disabled { background: #ccc; cursor: not-allowed; transform: none; box-shadow: none; }

        .error-alert { background: #ffebee; color: #c62828; padding: 15px; border-radius: 10px; margin-bottom: 20px; text-align: center; border: 1px solid #ffcdd2; }

        /* FOOTER (Same as Cart/Index) */
        .main-footer { background-color: var(--footer-bg); color: var(--footer-text); padding: 60px 0 30px 0; margin-top: auto; font-size: 14px; }
        .footer-container { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 2fr 1fr 1fr 1.2fr; gap: 40px; padding: 0 20px; }
        .footer-col h4 { color: white; margin-bottom: 20px; font-size: 16px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; }
        .footer-logo { font-family: 'Great Vibes', cursive; font-size: 32px; color: white; text-decoration: none; display: block; margin-bottom: 10px; }
        .brand-desc { line-height: 1.6; margin-bottom: 0; opacity: 0.8; }
        
        .footer-socials { display: flex; gap: 15px; }
        .footer-socials a { color: white; background: rgba(255,255,255,0.1); width: 35px; height: 35px; display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: 0.3s; font-size: 18px; }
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
            .checkout-container { grid-template-columns: 1fr; gap: 20px; }
            .form-row { grid-template-columns: 1fr; }
            .footer-container { grid-template-columns: 1fr; text-align: center; gap: 40px; }
            .footer-socials { justify-content: center; }
        }
    </style>
</head>
<body>

    <!-- HEADER -->
    <header>
        <div class="header-left">
            <a href="index.php" class="icon-btn"><i class="fa-solid fa-house"></i></a>
            <a href="index.php" class="logo">
                <!-- UPDATED: Smart Logo Finder -->
                <img src="<?php echo $logo_src; ?>" onerror="this.src='https://placehold.co/100x50/ff8fa3/white?text=HKC'" alt="HKC" class="logo-img">
            </a>
        </div>
        <div class="header-right">
            <a href="cart.php" class="icon-btn"><i class="fa-solid fa-cart-shopping"></i></a>
        </div>
    </header>

    <div class="page-header">
        <h1 class="modern-title">Secure Checkout</h1>
    </div>

    <?php if(!empty($error_msg)): ?>
        <div class="checkout-container">
            <div class="error-alert"><?php echo $error_msg; ?></div>
        </div>
    <?php endif; ?>

    <!-- MAIN CONTENT -->
    <form id="checkoutForm" method="POST" action="" class="checkout-container">
        
        <!-- HIDDEN INPUTS -->
        <input type="hidden" name="cart_data" id="cart_data_input">
        <input type="hidden" name="payment_method" id="payment_method_input" value="Cash on Delivery">
        <!-- New Hidden Input for Coupon Code -->
        <input type="hidden" name="coupon_code" id="coupon_code_input">
        
        <!-- LEFT: Shipping Info -->
        <div class="left-section">
            
            <div class="checkout-card">
                <div class="card-title"><i class="fa-solid fa-location-dot"></i> Shipping Address</div>
                
                <!-- SAVED ADDRESSES -->
                <?php if ($saved_addresses->num_rows > 0): ?>
                    <div class="saved-addresses-wrapper">
                        <label style="font-weight:600; font-size:14px; display:block; margin-bottom:10px;">Select a Saved Address:</label>
                        <?php while($addr = $saved_addresses->fetch_assoc()): ?>
                            <div class="saved-address-card" onclick="fillAddress(this)"
                                 data-name="<?php echo htmlspecialchars($addr['recipient_name']); ?>"
                                 data-phone="<?php echo htmlspecialchars($addr['phone_number']); ?>"
                                 data-street="<?php echo htmlspecialchars($addr['street_address']); ?>"
                                 data-city="<?php echo htmlspecialchars($addr['city']); ?>"
                                 data-zip="<?php echo htmlspecialchars($addr['zip_code']); ?>">
                                
                                <i class="fa-solid fa-circle-check check-icon"></i>
                                <div class="sa-name"><?php echo htmlspecialchars($addr['recipient_name']); ?></div>
                                <div class="sa-details">
                                    <?php echo htmlspecialchars($addr['street_address']); ?><br>
                                    <?php echo htmlspecialchars($addr['city']); ?> - <?php echo htmlspecialchars($addr['zip_code']); ?>
                                </div>
                            </div>
                        <?php endwhile; ?>
                        
                        <div style="text-align:right;">
                            <button type="button" class="new-address-btn" onclick="clearAddressForm()">+ Use New Address</button>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- FORM FIELDS -->
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Full Name</label>
                        <input type="text" name="full_name" id="f_name" class="form-input" placeholder="John Doe" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Phone Number</label>
                        <input type="tel" name="phone" id="f_phone" class="form-input" placeholder="+91 98765 43210" required>
                    </div>
                </div>

                <div class="form-group">
                     <label class="form-label">Alternate Phone (Optional)</label>
                     <input type="tel" name="alt_phone" id="f_alt_phone" class="form-input" placeholder="Secondary number">
                </div>

                <div class="form-group">
                    <label class="form-label">Address Type</label>
                    <div style="display:flex; gap:15px; margin-top:5px;">
                        <label style="display:flex; align-items:center; gap:5px; font-size:14px;">
                            <input type="radio" name="address_type" value="home" checked> Home
                        </label>
                        <label style="display:flex; align-items:center; gap:5px; font-size:14px;">
                            <input type="radio" name="address_type" value="office"> Office
                        </label>
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Home Name / House No.</label>
                    <input type="text" name="house_name" id="f_house" class="form-input" placeholder="e.g. Villa 24" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Street Address / Area</label>
                    <input type="text" name="address" id="f_address" class="form-input" placeholder="Street Name, Area" required>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">City</label>
                        <input type="text" name="city" id="f_city" class="form-input" placeholder="City" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Zip Code</label>
                        <input type="text" name="zip" id="f_zip" class="form-input" placeholder="Zip Code" required>
                    </div>
                </div>
            </div>

            <br>

            <!-- Payment -->
            <div class="checkout-card">
                <div class="card-title"><i class="fa-regular fa-credit-card"></i> Payment Method</div>
                
                <div class="payment-option active" onclick="selectPayment(this, 'Cash on Delivery')">
                    <div class="radio-circle"></div>
                    <div>
                        <strong>Cash on Delivery</strong>
                        <div style="font-size:12px; color:#666;">Pay when you receive the order</div>
                    </div>
                </div>

                <div class="payment-option" onclick="selectPayment(this, 'Online')">
                    <div class="radio-circle"></div>
                    <div>
                        <strong>UPI / Card / Netbanking</strong>
                        <div style="font-size:12px; color:#666;">Secure online payment</div>
                    </div>
                </div>
            </div>

        </div>

        <!-- RIGHT: Order Summary -->
        <div class="right-section">
            <div class="checkout-card">
                <div class="card-title"><i class="fa-solid fa-bag-shopping"></i> Your Order</div>
                
                <ul id="order-items" class="order-list">
                    <!-- Items injected by JS -->
                </ul>

                <!-- COUPON CODE SECTION -->
                <div class="coupon-section">
                    <label class="form-label" style="font-size:12px; margin-bottom:5px;">Have a Coupon?</label>
                    <div class="coupon-input-group">
                        <input type="text" id="coupon_input" class="form-input" placeholder="Enter Code" style="padding:8px;">
                        <button type="button" class="coupon-btn" onclick="applyCoupon()">Apply</button>
                    </div>
                    <small style="color: #888; font-size: 11px; margin-top: 4px; display: block;">Try code: <strong>HANDCRAFT5%</strong></small>
                    <small id="coupon_msg" class="coupon-msg"></small>
                </div>

                <div style="margin-top: 20px;">
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span id="subtotal">₹0</span>
                    </div>
                    
                    <!-- New Discount Row (Hidden by default) -->
                    <div class="summary-row" id="discount_row" style="display: none; color: green;">
                        <span>Discount (5%)</span>
                        <span id="discount_amount">-₹0</span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Shipping</span>
                        <span style="color:green;">Free</span>
                    </div>
                    <div class="total-row">
                        <span>Total</span>
                        <span id="grand-total">₹0</span>
                    </div>
                </div>

                <button type="submit" class="place-order-btn">Place Order</button>
            </div>
        </div>

    </form>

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

    <script>
        let currentTotal = 0; // Global store for calculating discount

        // Load Cart Data
        document.addEventListener('DOMContentLoaded', () => {
            const stored = localStorage.getItem('myCrochetCart');
            const cartItems = stored ? JSON.parse(stored) : [];
            const list = document.getElementById('order-items');
            
            document.getElementById('cart_data_input').value = JSON.stringify(cartItems);
            
            if (cartItems.length === 0) {
                list.innerHTML = '<li class="order-item">Your cart is empty.</li>';
                document.querySelector('.place-order-btn').disabled = true;
                return;
            }

            let total = 0;
            list.innerHTML = '';

            cartItems.forEach(item => {
                const itemTotal = item.price * item.qty;
                total += itemTotal;
                const li = document.createElement('li');
                li.className = 'order-item';
                li.innerHTML = `
                    <div style="display:flex; align-items:center;">
                        <img src="${item.img}" onerror="this.src='https://placehold.co/50'">
                        <div class="item-text"><h4>${item.title}</h4><span>Qty: ${item.qty}</span></div>
                    </div>
                    <div class="item-price">₹${itemTotal.toLocaleString()}</div>
                `;
                list.appendChild(li);
            });

            currentTotal = total; // Store base total
            document.getElementById('subtotal').innerText = '₹' + total.toLocaleString();
            document.getElementById('grand-total').innerText = '₹' + total.toLocaleString();
        });

        // COUPON LOGIC
        function applyCoupon() {
            const code = document.getElementById('coupon_input').value.trim();
            const msg = document.getElementById('coupon_msg');
            
            // Simple Client-Side Validation (Also checked on Server)
            if (code === 'HANDCRAFT5%') {
                const discount = currentTotal * 0.05;
                const finalTotal = currentTotal - discount;
                
                document.getElementById('discount_row').style.display = 'flex';
                document.getElementById('discount_amount').innerText = '-₹' + discount.toLocaleString(undefined, {minimumFractionDigits: 0, maximumFractionDigits: 0});
                document.getElementById('grand-total').innerText = '₹' + finalTotal.toLocaleString(undefined, {minimumFractionDigits: 0, maximumFractionDigits: 0});
                
                // Update hidden input for PHP
                document.getElementById('coupon_code_input').value = code;
                
                msg.style.color = 'green';
                msg.innerText = "Coupon Applied Successfully!";
            } else {
                msg.style.color = 'red';
                msg.innerText = "Invalid Coupon Code";
                
                // Reset if invalid
                document.getElementById('discount_row').style.display = 'none';
                document.getElementById('grand-total').innerText = '₹' + currentTotal.toLocaleString();
                document.getElementById('coupon_code_input').value = "";
            }
        }

        // --- ADDRESS LOGIC ---
        function fillAddress(card) {
            document.querySelectorAll('.saved-address-card').forEach(c => c.classList.remove('selected'));
            card.classList.add('selected');

            document.getElementById('f_name').value = card.getAttribute('data-name');
            document.getElementById('f_phone').value = card.getAttribute('data-phone');
            document.getElementById('f_address').value = card.getAttribute('data-street');
            document.getElementById('f_city').value = card.getAttribute('data-city');
            document.getElementById('f_zip').value = card.getAttribute('data-zip');
            document.getElementById('f_house').value = ""; 
        }

        function clearAddressForm() {
            document.querySelectorAll('.saved-address-card').forEach(c => c.classList.remove('selected'));
            document.getElementById('checkoutForm').reset();
            document.getElementById('f_name').focus();
            
            // Re-populate hidden inputs
            const stored = localStorage.getItem('myCrochetCart');
            const cartItems = stored ? JSON.parse(stored) : [];
            document.getElementById('cart_data_input').value = JSON.stringify(cartItems);
            document.getElementById('payment_method_input').value = "Cash on Delivery";
            
            // Reset totals visuals
            currentTotal = currentTotal; // Value remains
            document.getElementById('discount_row').style.display = 'none';
            document.getElementById('grand-total').innerText = '₹' + currentTotal.toLocaleString();
        }

        function selectPayment(el, method) {
            document.querySelectorAll('.payment-option').forEach(opt => opt.classList.remove('active'));
            el.classList.add('active');
            document.getElementById('payment_method_input').value = method;
        }
        
        document.getElementById('checkoutForm').addEventListener('submit', function(e) {
            const btn = document.querySelector('.place-order-btn');
            btn.innerText = "Processing...";
            btn.disabled = true;
            localStorage.removeItem('myCrochetCart');
        });
    </script>
</body>
</html>