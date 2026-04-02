<?php
// =========================================================================
// 0. SETUP & AUTH
// =========================================================================
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if (!file_exists('db_connect.php')) die("Error: db_connect.php not found.");
include 'db_connect.php';

// Check Admin Login
if (!isset($_SESSION['isAdminLoggedIn']) || $_SESSION['isAdminLoggedIn'] !== 'true') {
    header("Location: admin_login.php"); 
    exit();
}

// Ensure tables exist (Safety check)
$conn->query("CREATE TABLE IF NOT EXISTS banners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    image_url VARCHAR(255) NOT NULL,
    title VARCHAR(100),
    subtitle VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// =========================================================================
// 1. HANDLE ACTIONS (CRUD)
// =========================================================================

// --- DELETE ACTIONS ---
if (isset($_GET['delete_product'])) {
    $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
    $stmt->bind_param("s", $_GET['delete_product']);
    $stmt->execute();
    $stmt->close();
    header("Location: admin_dashboard.php");
    exit();
}

if (isset($_GET['delete_banner'])) {
    $stmt = $conn->prepare("DELETE FROM banners WHERE id = ?");
    $stmt->bind_param("i", $_GET['delete_banner']);
    $stmt->execute();
    $stmt->close();
    header("Location: admin_dashboard.php#banners");
    exit();
}

if (isset($_GET['delete_request'])) {
    $stmt = $conn->prepare("DELETE FROM custom_requests WHERE id = ?");
    $stmt->bind_param("i", $_GET['delete_request']);
    $stmt->execute();
    $stmt->close();
    header("Location: admin_dashboard.php#requests");
    exit();
}

// --- UPDATE ORDER STATUS ---
if (isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $status = $_POST['status'];
    $oid = $_POST['order_id'];
    $stmt = $conn->prepare("UPDATE orders SET status = ? WHERE order_id = ?");
    $stmt->bind_param("ss", $status, $oid);
    $stmt->execute();
    $stmt->close();
    header("Location: admin_dashboard.php#orders");
    exit();
}

// --- SAVE PRODUCT (ADD OR EDIT) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_product') {
    
    $title = $_POST['pName'];
    $price = $_POST['pPrice'];
    $cat = $_POST['pCat'];
    $desc = $_POST['pDesc'];
    $img = $_POST['pImgRaw']; // Default to existing value

    // Handle File Upload
    if (isset($_FILES['pImgFile']) && $_FILES['pImgFile']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $file_ext = strtolower(pathinfo($_FILES["pImgFile"]["name"], PATHINFO_EXTENSION));
        $new_filename = "prod_" . time() . "_" . rand(100,999) . "." . $file_ext;
        
        if (move_uploaded_file($_FILES["pImgFile"]["tmp_name"], $target_dir . $new_filename)) {
            $img = $target_dir . $new_filename;
        }
    }
    
    if (!empty($_POST['pId'])) {
        // UPDATE EXISTING
        $stmt = $conn->prepare("UPDATE products SET title=?, price=?, category_id=?, image_url=?, description=? WHERE id=?");
        $stmt->bind_param("sdssss", $title, $price, $cat, $img, $desc, $_POST['pId']);
    } else {
        // INSERT NEW
        $id = "prod_" . time();
        $stmt = $conn->prepare("INSERT INTO products (id, title, price, category_id, image_url, description) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssdsss", $id, $title, $price, $cat, $img, $desc);
    }
    
    if($stmt->execute()) {
        $stmt->close();
        header("Location: admin_dashboard.php");
        exit();
    }
}

// --- SAVE BANNER (ADD OR EDIT) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_banner') {
    $title = $_POST['bTitle'];
    $sub = $_POST['bSub'];
    $img = $_POST['bImgRaw']; // Default to existing value

    // Handle File Upload
    if (isset($_FILES['bImgFile']) && $_FILES['bImgFile']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $file_ext = strtolower(pathinfo($_FILES["bImgFile"]["name"], PATHINFO_EXTENSION));
        $new_filename = "banner_" . time() . "_" . rand(100,999) . "." . $file_ext;
        
        if (move_uploaded_file($_FILES["bImgFile"]["tmp_name"], $target_dir . $new_filename)) {
            $img = $target_dir . $new_filename;
        }
    }

    if (!empty($_POST['bId'])) {
        // UPDATE EXISTING
        $stmt = $conn->prepare("UPDATE banners SET image_url=?, title=?, subtitle=? WHERE id=?");
        $stmt->bind_param("sssi", $img, $title, $sub, $_POST['bId']);
    } else {
        // INSERT NEW
        if ($img) {
            $stmt = $conn->prepare("INSERT INTO banners (image_url, title, subtitle) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $img, $title, $sub);
        }
    }

    if (isset($stmt)) {
        $stmt->execute();
        $stmt->close();
    }
    header("Location: admin_dashboard.php#banners");
    exit();
}

// =========================================================================
// 2. FETCH DATA
// =========================================================================

$p_result = $conn->query("SELECT * FROM products ORDER BY created_at DESC");
$b_result = $conn->query("SELECT * FROM banners ORDER BY id DESC");
$req_result = $conn->query("SELECT * FROM custom_requests ORDER BY created_at DESC");
$o_result = $conn->query("SELECT orders.*, users.email, users.phone_number FROM orders LEFT JOIN users ON orders.user_id = users.id ORDER BY orders.created_at DESC");
$u_result = $conn->query("SELECT * FROM users WHERE role='customer' ORDER BY created_at DESC");

// Counts
$prod_count = $p_result->num_rows;
$ban_count = $b_result->num_rows;
$req_count = $req_result->num_rows;
$user_count = $u_result->num_rows;
$order_count = $o_result->num_rows;

// Categories
$categories = [
    'home' => 'Home',
    'toys' => 'Cute Toys',
    'winter' => 'Winter',
    'gifts' => 'Gift',
    'bags' => 'Bags',
    'candles' => 'Candles'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #C38DEB; --dark: #333; --light: #f4f7f6; --sidebar-width: 250px; --danger: #ff6b6b; --success: #4CAF50; }
        * { box-sizing: border-box; }
        body { font-family: 'Poppins', sans-serif; margin: 0; background: var(--light); display: flex; }
        
        .sidebar { width: var(--sidebar-width); background: white; height: 100vh; position: fixed; border-right: 1px solid #eee; z-index: 100; }
        .brand { height: 70px; display: flex; align-items: center; justify-content: center; font-size: 24px; color: var(--primary); font-weight: bold; border-bottom: 1px solid #eee; }
        .nav-links { list-style: none; padding: 20px 0; }
        .nav-links a { display: flex; gap: 15px; padding: 12px 25px; color: #666; text-decoration: none; align-items: center; cursor: pointer; }
        .nav-links a:hover, .nav-links a.active { background: #f9f9f9; color: var(--primary); border-right: 4px solid var(--primary); }
        
        .main-content { margin-left: var(--sidebar-width); padding: 30px; width: calc(100% - var(--sidebar-width)); }
        .top-bar { display: flex; justify-content: space-between; margin-bottom: 30px; }
        
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 20px; }
        .stat-icon { font-size: 24px; color: var(--primary); background: #f3e5f5; width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; border-radius: 10px; }
        
        .content-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: none; } 
        .content-card.active { display: block; }
        .card-header { display: flex; justify-content: space-between; margin-bottom: 20px; }
        
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 15px; text-align: left; border-bottom: 1px solid #eee; font-size: 14px; vertical-align: middle; }
        th { font-weight: 600; color: #555; background: #f9f9f9; }
        .product-img { width: 40px; height: 40px; border-radius: 5px; object-fit: cover; }
        .banner-img { width: 100px; height: 40px; border-radius: 5px; object-fit: cover; }
        
        .add-btn { background: var(--primary); color: white; border: none; padding: 10px 20px; border-radius: 20px; cursor: pointer; }
        .action-btn { border: none; background: none; cursor: pointer; font-size: 16px; margin-right: 5px; }
        .edit-btn { color: #2196F3; } .delete-btn { color: var(--danger); } .view-btn { color: var(--success); }
        .status-badge { padding: 5px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .status-Pending { background: #fff3cd; color: #856404; }
        
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); align-items: center; justify-content: center; z-index: 1000; }
        .modal.active { display: flex; }
        .modal-content { background: white; padding: 30px; border-radius: 15px; width: 450px; max-height: 90vh; overflow-y: auto; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-size: 13px; font-weight: 600; }
        .form-input, select { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; }
        .save-btn { width: 100%; padding: 12px; background: var(--dark); color: white; border: none; border-radius: 5px; cursor: pointer; }
        
        @media (max-width: 768px) { .sidebar { display: none; } .main-content { margin-left: 0; width: 100%; } }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="brand">HKC Admin</div>
        <ul class="nav-links">
            <li><a onclick="showSection('products')" id="nav-products" class="active"><i class="fa-solid fa-box"></i> Products</a></li>
            <li><a onclick="showSection('banners')" id="nav-banners"><i class="fa-solid fa-image"></i> Banners</a></li>
            <li><a onclick="showSection('orders')" id="nav-orders"><i class="fa-solid fa-cart-shopping"></i> Orders</a></li>
            <li><a onclick="showSection('customers')" id="nav-customers"><i class="fa-solid fa-users"></i> Customers</a></li>
            <li><a onclick="showSection('requests')" id="nav-requests"><i class="fa-solid fa-file-contract"></i> Requests</a></li>
            <li><a href="index.php"><i class="fa-solid fa-house"></i> View Website</a></li>
            <li><a href="admin_login.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a></li>
        </ul>
    </aside>

    <div class="main-content">
        <div class="top-bar">
            <h2 id="pageTitle">Product Management</h2>
            <span>Admin</span>
        </div>

        <div class="stats-grid">
            <div class="stat-card"><div class="stat-icon"><i class="fa-solid fa-box"></i></div><div><h3><?php echo $prod_count; ?></h3><p>Products</p></div></div>
            <div class="stat-card"><div class="stat-icon"><i class="fa-solid fa-image"></i></div><div><h3><?php echo $ban_count; ?></h3><p>Banners</p></div></div>
            <div class="stat-card"><div class="stat-icon"><i class="fa-solid fa-cart-shopping"></i></div><div><h3><?php echo $order_count; ?></h3><p>Orders</p></div></div>
            <div class="stat-card"><div class="stat-icon"><i class="fa-solid fa-users"></i></div><div><h3><?php echo $user_count; ?></h3><p>Customers</p></div></div>
        </div>

        <!-- PRODUCTS SECTION -->
        <div id="section-products" class="content-card active">
            <div class="card-header">
                <h3>All Products</h3>
                <button class="add-btn" onclick="openModal('product')">+ Add Product</button>
            </div>
            <table>
                <thead><tr><th>Image</th><th>Name</th><th>Category</th><th>Price</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php while($prod = $p_result->fetch_assoc()): ?>
                    <tr id="row-<?php echo $prod['id']; ?>">
                        <td><img src="<?php echo $prod['image_url']; ?>" class="product-img" onerror="this.src='https://placehold.co/50'"></td>
                        <td class="p-name"><?php echo $prod['title']; ?></td>
                        <td><?php echo isset($categories[$prod['category_id']]) ? $categories[$prod['category_id']] : $prod['category_id']; ?></td>
                        <td class="p-price">₹<?php echo $prod['price']; ?></td>
                        
                        <!-- Hidden Data for Edit -->
                        <input type="hidden" class="p-cat-val" value="<?php echo $prod['category_id']; ?>">
                        <input type="hidden" class="p-img-val" value="<?php echo $prod['image_url']; ?>">
                        <input type="hidden" class="p-desc-val" value="<?php echo htmlspecialchars($prod['description']); ?>">
                        
                        <td>
                            <button class="action-btn edit-btn" onclick="editProduct('<?php echo $prod['id']; ?>', this)"><i class="fa-solid fa-pen"></i></button>
                            <a href="?delete_product=<?php echo $prod['id']; ?>" onclick="return confirm('Delete?')" class="action-btn delete-btn"><i class="fa-solid fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- BANNERS SECTION -->
        <div id="section-banners" class="content-card">
            <div class="card-header">
                <h3>Home Banners</h3>
                <button class="add-btn" onclick="openModal('banner')">+ Add Banner</button>
            </div>
            <table>
                <thead><tr><th>Image</th><th>Title</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php while($ban = $b_result->fetch_assoc()): ?>
                    <tr id="brow-<?php echo $ban['id']; ?>">
                        <td><img src="<?php echo $ban['image_url']; ?>" class="banner-img" onerror="this.src='https://placehold.co/100'"></td>
                        <td class="b-title"><?php echo $ban['title']; ?></td>
                        
                        <!-- Hidden Data for Edit -->
                        <input type="hidden" class="b-sub-val" value="<?php echo htmlspecialchars($ban['subtitle']); ?>">
                        <input type="hidden" class="b-img-val" value="<?php echo $ban['image_url']; ?>">

                        <td>
                            <button class="action-btn edit-btn" onclick="editBanner('<?php echo $ban['id']; ?>', this)"><i class="fa-solid fa-pen"></i></button>
                            <a href="?delete_banner=<?php echo $ban['id']; ?>" onclick="return confirm('Delete?')" class="action-btn delete-btn"><i class="fa-solid fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- ORDERS SECTION -->
        <div id="section-orders" class="content-card">
            <div class="card-header"><h3>Order Management</h3></div>
            <table>
                <thead><tr><th>ID</th><th>Customer</th><th>Amount</th><th>Status</th><th>Details</th></tr></thead>
                <tbody>
                    <?php while($order = $o_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $order['order_id']; ?></td>
                        <td><?php echo $order['email'] . "<br><small>" . $order['phone_number'] . "</small>"; ?></td>
                        <td>₹<?php echo number_format($order['total_amount']); ?></td>
                        <td><span class="status-badge status-<?php echo $order['status']; ?>"><?php echo $order['status']; ?></span></td>
                        <td>
                            <button class="action-btn view-btn" onclick='viewOrder(<?php echo json_encode($order); ?>)'><i class="fa-solid fa-eye"></i></button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- CUSTOMERS SECTION -->
        <div id="section-customers" class="content-card">
            <div class="card-header"><h3>Registered Customers</h3></div>
            <table>
                <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Joined</th></tr></thead>
                <tbody>
                    <?php while($user = $u_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $user['full_name']; ?></td>
                        <td><?php echo $user['email']; ?></td>
                        <td><?php echo $user['phone_number']; ?></td>
                        <td><?php echo date("M d, Y", strtotime($user['created_at'])); ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- REQUESTS SECTION -->
        <div id="section-requests" class="content-card">
            <div class="card-header"><h3>Custom Requests</h3></div>
            <table>
                <thead><tr><th>Customer</th><th>Category</th><th>Image</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php while($req = $req_result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $req['customer_name']; ?></td>
                        <td><?php echo $req['category']; ?></td>
                        <td><?php if($req['reference_image_path']) echo "<a href='".$req['reference_image_path']."' target='_blank'>View</a>"; else echo "-"; ?></td>
                        <td><a href="?delete_request=<?php echo $req['id']; ?>" onclick="return confirm('Delete?')" class="action-btn delete-btn"><i class="fa-solid fa-trash"></i></a></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    </div>

    <!-- PRODUCT MODAL -->
    <div id="productModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal('productModal')">&times;</span>
            <h3 id="pModalTitle">Add Product</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="save_product">
                <input type="hidden" name="pId" id="pId">
                <div class="form-group"><label>Name</label><input type="text" name="pName" id="pName" class="form-input" required></div>
                <div class="form-group"><label>Price</label><input type="number" name="pPrice" id="pPrice" class="form-input" required></div>
                <div class="form-group"><label>Category</label><select name="pCat" id="pCat" class="form-input" required><?php foreach ($categories as $key => $name): ?><option value="<?php echo $key; ?>"><?php echo $name; ?></option><?php endforeach; ?></select></div>
                <div class="form-group"><label>Image</label><input type="file" name="pImgFile" class="form-input"><input type="text" name="pImgRaw" id="pImgRaw" class="form-input" placeholder="Or URL"></div>
                <div class="form-group"><label>Description</label><textarea name="pDesc" id="pDesc" class="form-input" rows="3"></textarea></div>
                <button type="submit" class="save-btn">Save</button>
            </form>
        </div>
    </div>

    <!-- BANNER MODAL -->
    <div id="bannerModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal('bannerModal')">&times;</span>
            <h3 id="bModalTitle">Add Banner</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="save_banner">
                <input type="hidden" name="bId" id="bId">
                <label>Title</label><input type="text" name="bTitle" id="bTitle" class="form-input" placeholder="e.g. Summer Sale">
                <label>Subtitle</label><input type="text" name="bSub" id="bSub" class="form-input" placeholder="e.g. 50% Off">
                <label>Image File (Optional if editing)</label><input type="file" name="bImgFile" class="form-input">
                <input type="hidden" name="bImgRaw" id="bImgRaw">
                <button type="submit" class="save-btn">Save Banner</button>
            </form>
        </div>
    </div>

    <!-- ORDER DETAILS MODAL -->
    <div id="orderModal" class="modal">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal('orderModal')">&times;</span>
            <h3>Order Details</h3>
            <div id="orderDetailsContent" style="font-size:14px; line-height:1.6;"></div>
            <hr style="margin:20px 0; border:0; border-top:1px solid #eee;">
            <form method="POST">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="order_id" id="updateOrderId">
                <label>Update Status:</label>
                <select name="status" class="form-input">
                    <option value="Pending">Pending</option>
                    <option value="Processing">Processing</option>
                    <option value="Shipped">Shipped</option>
                    <option value="Delivered">Delivered</option>
                    <option value="Cancelled">Cancelled</option>
                </select>
                <button type="submit" class="save-btn">Update Status</button>
            </form>
        </div>
    </div>

    <script>
        function showSection(id) {
            const titles = { 'products': 'Product Management', 'banners': 'Banner Management', 'orders': 'Order Management', 'customers': 'Customer List', 'requests': 'Custom Requests' };
            document.getElementById('pageTitle').innerText = titles[id];
            
            document.querySelectorAll('.content-card').forEach(el => el.classList.remove('active'));
            document.getElementById('section-' + id).classList.add('active');
            
            document.querySelectorAll('.nav-links a').forEach(el => el.classList.remove('active'));
            document.getElementById('nav-' + id).classList.add('active');
        }

        function openModal(type) {
            if(type === 'product') {
                document.getElementById('pModalTitle').innerText = "Add New Product";
                document.getElementById('pId').value = "";
                document.querySelector('#productModal form').reset();
                document.getElementById('productModal').classList.add('active');
            }
            if(type === 'banner') {
                document.getElementById('bModalTitle').innerText = "Add New Banner";
                document.getElementById('bId').value = "";
                document.querySelector('#bannerModal form').reset();
                document.getElementById('bannerModal').classList.add('active');
            }
        }

        function editProduct(id, btn) {
            const row = btn.closest('tr');
            document.getElementById('pModalTitle').innerText = "Edit Product";
            document.getElementById('pId').value = id;
            document.getElementById('pName').value = row.querySelector('.p-name').innerText;
            document.getElementById('pPrice').value = row.querySelector('.p-price').innerText.replace('₹','');
            document.getElementById('pCat').value = row.querySelector('.p-cat-val').value;
            document.getElementById('pImgRaw').value = row.querySelector('.p-img-val').value;
            document.getElementById('pDesc').value = row.querySelector('.p-desc-val').value;
            document.getElementById('productModal').classList.add('active');
        }

        function editBanner(id, btn) {
            const row = btn.closest('tr');
            document.getElementById('bModalTitle').innerText = "Edit Banner";
            document.getElementById('bId').value = id;
            document.getElementById('bTitle').value = row.querySelector('.b-title').innerText;
            document.getElementById('bSub').value = row.querySelector('.b-sub-val').value;
            document.getElementById('bImgRaw').value = row.querySelector('.b-img-val').value;
            document.getElementById('bannerModal').classList.add('active');
        }

        function viewOrder(order) {
            const content = `
                <p><strong>Order ID:</strong> ${order.order_id}</p>
                <p><strong>Total:</strong> ₹${order.total_amount}</p>
                <p><strong>Payment Method:</strong> ${order.payment_method}</p>
                <p><strong>Date:</strong> ${order.created_at}</p>
                <div style="background:#f9f9f9; padding:10px; border-radius:5px; margin-top:10px;">
                    <strong>Shipping Address:</strong><br>
                    ${order.shipping_address_snapshot.replace(/\n/g, '<br>')}
                </div>
            `;
            document.getElementById('orderDetailsContent').innerHTML = content;
            document.getElementById('updateOrderId').value = order.order_id;
            document.getElementById('orderModal').classList.add('active');
        }

        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }
        
        if(window.location.hash === '#banners') showSection('banners');
        if(window.location.hash === '#requests') showSection('requests');
        if(window.location.hash === '#orders') showSection('orders');
        if(window.location.hash === '#customers') showSection('customers');
    </script>

</body>
</html>