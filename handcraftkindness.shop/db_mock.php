<?php
// =========================================================================
// CENTRAL DATA FETCHING FILE (DATABASE PRIORITY)
// =========================================================================

// 1. CONNECT TO DATABASE
if (file_exists('db_connect.php')) {
    include_once 'db_connect.php';
} else {
    $conn = null;
}

// =========================================================================
// 2. FETCH BANNERS (Admin Control)
// =========================================================================
$hero_slides = [];

if ($conn && !$conn->connect_error) {
    // Check if banners table exists
    $checkB = $conn->query("SHOW TABLES LIKE 'banners'");
    if ($checkB && $checkB->num_rows > 0) {
        // Fetch banners, newest uploaded first
        $sql = "SELECT * FROM banners ORDER BY id DESC"; 
        $result = $conn->query($sql);
        
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                $image_path = $row['image_url'];
                
                // Fix: If DB has 'all photo/', replace with 'uploads/'
                if (strpos($image_path, 'all photo/') !== false) {
                    $image_path = str_replace('all photo/', 'uploads/', $image_path);
                }

                $hero_slides[] = [
                    'image' => $image_path, 
                    'title' => $row['title'],
                    'subtitle' => $row['subtitle'],
                    'fallback' => 'https://placehold.co/1200x500?text=Banner'
                ];
            }
        }
    }
}

// FALLBACK: If Database has NO banners, use these defaults
if (empty($hero_slides)) {
    $hero_slides = [
        [
            'image' => 'uploads/banner1.png', 
            'title' => 'Handcrafted with Love', 
            'subtitle' => 'Every stitch tells a story',
            'fallback' => 'https://placehold.co/1200x500'
        ],
        [
            'image' => 'uploads/banner2.png', 
            'title' => 'Cozy Winter Collection', 
            'subtitle' => 'Warmth in every thread',
            'fallback' => 'https://placehold.co/1200x500'
        ],
        [
            'image' => 'uploads/banner3.png', 
            'title' => 'Perfect Gifts', 
            'subtitle' => 'For the little ones',
            'fallback' => 'https://placehold.co/1200x500'
        ]
    ];
}

// =========================================================================
// 3. CATEGORIES (Static List)
// =========================================================================
$categories = [
    ['id' => 'home', 'name' => 'Home', 'image_url' => 'uploads/banner1.png', 'fallback' => 'https://placehold.co/150'],
    ['id' => 'toys', 'name' => 'Cute Toys', 'image_url' => 'uploads/banner3.png', 'fallback' => 'https://placehold.co/150'],
    ['id' => 'winter', 'name' => 'Winter', 'image_url' => 'uploads/banner2.png', 'fallback' => 'https://placehold.co/150'],
    ['id' => 'gifts', 'name' => 'Gift', 'image_url' => 'uploads/banner1.png', 'fallback' => 'https://placehold.co/150'],
    ['id' => 'bags', 'name' => 'Bags', 'image_url' => 'uploads/banner2.png', 'fallback' => 'https://placehold.co/150']
];

// =========================================================================
// 4. FETCH PRODUCTS FROM DATABASE
// =========================================================================
$products = [];

if ($conn && !$conn->connect_error) {
    $checkP = $conn->query("SHOW TABLES LIKE 'products'");
    if ($checkP && $checkP->num_rows > 0) {
        $sql = "SELECT * FROM products ORDER BY created_at DESC";
        $result = $conn->query($sql);
        
        if ($result && $result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                // Image Path Fixer
                if (strpos($row['image_url'], 'all photo/') !== false) {
                    $row['image_url'] = str_replace('all photo/', 'uploads/', $row['image_url']);
                }
                
                $row['fallback'] = 'https://placehold.co/400x400?text=' . urlencode($row['title']);
                $products[] = $row;
            }
        }
    }
}

// FALLBACK PRODUCTS (If Database is empty)
if (empty($products)) {
    $products = [
        [
            'id' => 'prod_001',
            'title' => 'Winter Scarf',
            'price' => 100,
            'image_url' => 'uploads/banner1.png',
            'category_id' => 'winter',
            'description' => 'Handmade wool scarf.'
        ],
        [
            'id' => 'prod_002',
            'title' => 'Hand Glaps',
            'price' => 500,
            'image_url' => 'uploads/banner2.png',
            'category_id' => 'winter',
            'description' => 'Soft woolen gloves.'
        ]
    ];
}

// Helper to prevent PHP warnings
foreach ($products as &$p) {
    if (!isset($p['fallback'])) $p['fallback'] = 'https://placehold.co/400x400?text=Product';
    if (!isset($p['image_url'])) $p['image_url'] = '';
    if (!isset($p['description'])) $p['description'] = "Handcrafted with premium wool.";
}
unset($p); 
?>