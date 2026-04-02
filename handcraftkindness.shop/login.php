<?php
// =========================================================================
// USER LOGIN & SIGNUP PAGE
// =========================================================================
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Ensure DB Connection
if (!file_exists('db_connect.php')) {
    die("Error: db_connect.php not found.");
}
include 'db_connect.php';

// Determine redirect URL
$redirect_to = isset($_GET['redirect']) ? $_GET['redirect'] : 'index'; 
$target_url = ($redirect_to === 'cart') ? 'cart.php' : 'index.php';
$target_url = ($redirect_to === 'custom_order') ? 'custom_order.php' : $target_url;

$error_msg = "";
$success_msg = "";
$js_redirect = false;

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

// 2. HANDLE FORM SUBMISSION
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // --- LOGIN LOGIC ---
    if (isset($_POST['action']) && $_POST['action'] === 'login') {
        $mobile = trim($_POST['mobile_number']);
        $password = $_POST['password'];

        if (empty($mobile) || empty($password)) {
            $error_msg = "Please enter both mobile number and password.";
        } else {
            // Check Database
            $stmt = $conn->prepare("SELECT id, full_name, password, role FROM users WHERE phone_number = ?");
            $stmt->bind_param("s", $mobile);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                
                // Verify Password (supports both hashed and plain text for legacy/admin)
                if (password_verify($password, $user['password']) || $password === $user['password']) {
                    // Success
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['full_name'];
                    $_SESSION['role'] = $user['role'];
                    
                    // Admin Redirect Check
                    if($user['role'] === 'admin') {
                        $_SESSION['isAdminLoggedIn'] = 'true';
                        $target_url = 'admin_dashboard.php';
                    }

                    $success_msg = "Login Successful!";
                    $js_redirect = true;
                } else {
                    $error_msg = "Incorrect password.";
                }
            } else {
                $error_msg = "No account found with this mobile number.";
            }
            $stmt->close();
        }
    }

    // --- SIGN UP LOGIC ---
    if (isset($_POST['action']) && $_POST['action'] === 'signup') {
        $name = trim($_POST['full_name']);
        $mobile = trim($_POST['mobile_number']);
        $email = trim($_POST['email']);
        $password = $_POST['password'];

        if (empty($name) || empty($mobile) || empty($password)) {
            $error_msg = "Please fill in all required fields.";
        } else {
            // Check if Mobile exists
            $check = $conn->prepare("SELECT id FROM users WHERE phone_number = ?");
            $check->bind_param("s", $mobile);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {
                $error_msg = "This mobile number is already registered.";
            } else {
                // Hash Password
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                if(empty($email)) $email = null;

                $insert = $conn->prepare("INSERT INTO users (full_name, email, phone_number, password, role) VALUES (?, ?, ?, ?, 'customer')");
                $insert->bind_param("ssss", $name, $email, $mobile, $hashed_password);

                if ($insert->execute()) {
                    // Auto Login
                    $_SESSION['user_id'] = $conn->insert_id;
                    $_SESSION['user_name'] = $name;
                    $success_msg = "Account created successfully!";
                    $js_redirect = true;
                } else {
                    $error_msg = "Error: " . $conn->error;
                }
                $insert->close();
            }
            $check->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Login - Handcraft Kindness Creation</title>
    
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
        .icon-btn { background: transparent; border: none; color: white; font-size: 20px; cursor: pointer; text-decoration: none; padding: 5px; display: flex; align-items: center; justify-content: center; transition: 0.3s; }
        .logo { font-size: 24px; font-family: 'Great Vibes', cursive; color: white; text-decoration: none; display: flex; align-items: center; }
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
            position: relative;
            overflow: hidden;
            border-top: 5px solid var(--primary);
        }

        .login-header h2 { margin: 0 0 10px 0; color: #333; font-size: 28px; }
        .login-header p { margin: 0 0 30px 0; color: #777; font-size: 14px; }

        .input-group { margin-bottom: 20px; text-align: left; }
        .input-group label { display: block; margin-bottom: 8px; font-weight: 600; font-size: 14px; color: #555; }
        .input-group input { 
            width: 100%; padding: 12px 15px; border: 1px solid #ddd; 
            border-radius: 10px; font-size: 16px; outline: none; transition: 0.3s; 
            background: #fdfdfd;
        }
        .input-group input:focus { border-color: var(--primary); box-shadow: 0 0 0 3px rgba(195, 141, 235, 0.2); }

        /* Primary Button (Sign In / Sign Up) */
        .login-btn {
            width: 100%; background: #222; color: white; padding: 12px; 
            border: none; border-radius: 25px; font-size: 16px; font-weight: 600; 
            cursor: pointer; transition: 0.3s; margin-top: 10px;
        }
        .login-btn:hover { background: var(--primary); transform: translateY(-2px); box-shadow: 0 5px 15px rgba(195, 141, 235, 0.4); }

        /* Divider */
        .divider {
            margin: 20px 0;
            display: flex;
            align-items: center;
            color: #aaa;
            font-size: 12px;
            text-transform: uppercase;
        }
        .divider::before, .divider::after { content: ""; flex: 1; height: 1px; background: #eee; }
        .divider span { margin: 0 10px; }

        /* Secondary Button (Toggle Form) */
        .toggle-btn {
            width: 100%; background: white; color: #333; padding: 12px; 
            border: 1px solid #ccc; border-radius: 25px; font-size: 16px; font-weight: 600; 
            cursor: pointer; transition: 0.3s;
        }
        .toggle-btn:hover { background: #f9f9f9; border-color: #333; }

        /* Toggle Animation Classes */
        .form-section { transition: opacity 0.3s ease; }
        .hidden { display: none; opacity: 0; }

        /* Error/Success Messages */
        .alert { padding: 10px; border-radius: 10px; margin-bottom: 20px; font-size: 14px; }
        .alert-error { background: #ffebee; color: #c62828; border: 1px solid #ffcdd2; }
        .alert-success { background: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }

        /* ========================================= */
        /* FOOTER (Simplified)                       */
        /* ========================================= */
        .main-footer { background-color: var(--footer-bg); color: var(--footer-text); padding: 40px 0 20px 0; margin-top: auto; }
        .footer-content { text-align: center; font-size: 14px; }
        .footer-content a { color: #ddd; text-decoration: none; margin: 0 10px; }
    </style>
</head>
<body>

    <!-- HEADER -->
    <header>
        <div class="header-left">
            <a href="index.php" class="icon-btn"><i class="fa-solid fa-house"></i></a>
            <a href="index.php" class="logo">
                <!-- UPDATED: Logo Only -->
                <img src="<?php echo $logo_src; ?>" onerror="this.src='https://placehold.co/100x50/ff8fa3/white?text=HKC'" alt="HKC" class="logo-img">
            </a>
        </div>
        <div class="header-right">
            <!-- No links here to keep login focused -->
        </div>
    </header>

    <div class="login-wrapper">
        
        <!-- LOGIN FORM -->
        <div id="login-form" class="login-card form-section">
            <div class="login-header">
                <h2>Welcome Back</h2>
                <p>Please sign in to continue</p>
            </div>

            <?php if (!empty($error_msg) && isset($_POST['action']) && $_POST['action'] == 'login'): ?>
                <div class="alert alert-error"><?php echo $error_msg; ?></div>
            <?php endif; ?>
            
            <!-- Login Form Submission -->
            <form method="POST" action="">
                <input type="hidden" name="action" value="login">
                
                <div class="input-group">
                    <label>Mobile Number</label>
                    <input type="tel" name="mobile_number" placeholder="+91 98765 43210" pattern="[0-9+\s-]{10,15}" required>
                </div>
                <div class="input-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>
                
                <button type="submit" class="login-btn">Sign In</button>
            </form>

            <div class="divider"><span>OR</span></div>

            <button type="button" class="toggle-btn" onclick="toggleForms()">Create New Account</button>
        </div>

        <!-- SIGN UP FORM (Initially Hidden) -->
        <div id="signup-form" class="login-card form-section hidden">
            <div class="login-header">
                <h2>Create Account</h2>
                <p>Join our handcrafted community</p>
            </div>

            <?php if (!empty($error_msg) && isset($_POST['action']) && $_POST['action'] == 'signup'): ?>
                <div class="alert alert-error"><?php echo $error_msg; ?></div>
            <?php endif; ?>
            
            <!-- Signup Form Submission -->
            <form method="POST" action="">
                <input type="hidden" name="action" value="signup">

                <div class="input-group">
                    <label>Full Name</label>
                    <input type="text" name="full_name" placeholder="John Doe" required>
                </div>

                <div class="input-group">
                    <label>Mobile Number</label>
                    <input type="tel" name="mobile_number" placeholder="+91 98765 43210" pattern="[0-9+\s-]{10,15}" required>
                </div>

                <div class="input-group">
                    <!-- Email made Optional -->
                    <label>Email Address (Optional)</label>
                    <input type="email" name="email" placeholder="name@example.com">
                </div>
                <div class="input-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="••••••••" required>
                </div>
                
                <button type="submit" class="login-btn">Sign Up</button>
            </form>

            <div class="divider"><span>OR</span></div>

            <button type="button" class="toggle-btn" onclick="toggleForms()">Log In to Existing Account</button>
        </div>

    </div>

    <!-- FOOTER -->
    <footer class="main-footer">
        <div class="footer-content">
            <p>&copy; <?php echo date("Y"); ?> Handcraft Kindness Creation.</p>
            <br>
            <a href="#">Privacy</a> | <a href="#">Terms</a> | <a href="#">Help</a>
        </div>
    </footer>

    <script>
        function toggleForms() {
            const loginForm = document.getElementById('login-form');
            const signupForm = document.getElementById('signup-form');
            const errorMsgs = document.querySelectorAll('.alert');
            
            // Clear visible errors when switching
            errorMsgs.forEach(msg => msg.style.display = 'none');

            if (loginForm.classList.contains('hidden')) {
                // Show Login
                signupForm.classList.add('hidden');
                setTimeout(() => {
                    signupForm.style.display = 'none';
                    loginForm.style.display = 'block';
                    setTimeout(() => loginForm.classList.remove('hidden'), 50);
                }, 300);
            } else {
                // Show Signup
                loginForm.classList.add('hidden');
                setTimeout(() => {
                    loginForm.style.display = 'none';
                    signupForm.style.display = 'block';
                    setTimeout(() => signupForm.classList.remove('hidden'), 50);
                }, 300);
            }
        }

        // Logic to update localStorage for frontend consistency and Redirect
        <?php if ($js_redirect): ?>
            localStorage.setItem('isLoggedIn', 'true');
            localStorage.setItem('userName', '<?php echo $_SESSION['user_name']; ?>');
            alert("<?php echo $success_msg; ?>");
            window.location.href = "<?php echo $target_url; ?>";
        <?php endif; ?>
    </script>
</body>
</html>