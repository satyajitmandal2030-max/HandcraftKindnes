<?php
// =========================================================================
// HOME PAGE - HANDCRAFT KINDNESS CREATION
// =========================================================================

// Prevent "Session already started" errors
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

// ---------------------------------------------------------
// 1. HELPER FUNCTIONS
// ---------------------------------------------------------

if (!function_exists('findImage')) {
    function findImage($filename) {
        if (file_exists($filename)) return $filename;
        if (file_exists('uploads/' . $filename)) return 'uploads/' . $filename;
        return $filename;
    }
}

if (!function_exists('getSafePath')) {
    function getSafePath($path) {
        if (empty($path)) return '';
        if (strpos($path, 'http') === 0) return $path;
        if (file_exists($path)) return $path;
        if (file_exists('uploads/' . basename($path))) return 'uploads/' . basename($path);
        if (strpos($path, 'uploads/') === 0) return $path;
        return 'uploads/' . $path;
    }
}

// ---------------------------------------------------------
// 2. DATA LOADING
// ---------------------------------------------------------

if (file_exists('db_mock.php')) {
    include 'db_mock.php';
} else {
    $hero_slides = []; 
    $categories = []; 
    $products = [];
}

// Resolve Logo
$logo_candidates = ["logo.png", "uploads/logo.png", "Untitled_design-removebg-preview.png", "uploads/Untitled_design-removebg-preview.png", "logo.jpg"];
$logo_src = "https://placehold.co/150x50/ff8fa3/white?text=HKC"; 

foreach ($logo_candidates as $file) {
    if (file_exists($file)) {
        $logo_src = $file;
        break;
    }
}

// Resolve Poetry Image
$poetry_src = findImage("christmas.jpg");

// ---------------------------------------------------------
// 3. PRODUCT SPLIT LOGIC (First 4 vs Rest)
// ---------------------------------------------------------

// Use products from DB, or fallback mocks if empty
$all_items = !empty($products) ? $products : [];

if (empty($all_items)) {
    // Generate fallback data if DB is empty
    $all_items = [
        ['id'=>'c1', 'title'=>'Lavender Bliss', 'price'=>450, 'image_url'=>'https://images.unsplash.com/photo-1603006905003-be475563bc59', 'fallback'=>'https://placehold.co/400', 'category_id'=>'candles'],
        ['id'=>'c2', 'title'=>'Vanilla Bean', 'price'=>300, 'image_url'=>'https://images.unsplash.com/photo-1602826649176-0669c57d817f', 'fallback'=>'https://placehold.co/400', 'category_id'=>'candles'],
        ['id'=>'c3', 'title'=>'Rose Petal', 'price'=>500, 'image_url'=>'https://images.unsplash.com/photo-1598216503932-d1d78207d833', 'fallback'=>'https://placehold.co/400', 'category_id'=>'candles'],
        ['id'=>'c4', 'title'=>'Ocean Breeze', 'price'=>400, 'image_url'=>'https://images.unsplash.com/photo-1608643890289-53e70d473489', 'fallback'=>'https://placehold.co/400', 'category_id'=>'candles'],
        ['id'=>'p1', 'title'=>'Winter Scarf', 'price'=>100, 'image_url'=>'https://placehold.co/400?text=Scarf', 'fallback'=>'https://placehold.co/400', 'category_id'=>'winter'],
        ['id'=>'p2', 'title'=>'Hand Gloves', 'price'=>500, 'image_url'=>'https://placehold.co/400?text=Gloves', 'fallback'=>'https://placehold.co/400', 'category_id'=>'winter'],
        ['id'=>'p3', 'title'=>'Woolen Hat', 'price'=>350, 'image_url'=>'https://placehold.co/400?text=Hat', 'fallback'=>'https://placehold.co/400', 'category_id'=>'winter'],
        ['id'=>'p4', 'title'=>'Baby Socks', 'price'=>200, 'image_url'=>'https://placehold.co/400?text=Socks', 'fallback'=>'https://placehold.co/400', 'category_id'=>'toys']
    ];
}

// 1. Crochet Glow Section: First 4 Products
// These are typically the newest items if the DB query is ordered by created_at DESC
$glow_products = array_slice($all_items, 0, 4);

// 2. Our Collection Section: From 5th product onwards
// We limit this to 8 items to keep the homepage length reasonable
$collection_products = array_slice($all_items, 4, 8);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
    <title>Handcraft Kindness Creation</title>
    
    <!-- External Icons & Fonts -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&family=Great+Vibes&display=swap" rel="stylesheet">

    <style>
        /* ========================================= */
        /* 1. COLOR PLATE SETTINGS                   */
        /* ========================================= */
        :root {
            /* --- User Custom Plate --- */
            --header-bg: #C38DEB;          /* Header Color */
            --primary: #C38DEB;            /* Accent Color */
            --middle-bg-start: #F5D8F6;    /* Middle Gradient Start */
            --middle-bg-end: #B4DDFB;      /* Middle Gradient End */
            --section-bg: #FFFEFF;         
            --card-bg: #FFFFFF;            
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
        
        html { scroll-behavior: smooth; }
        
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0; padding: 0; 
            padding-top: calc(70px + env(safe-area-inset-top));
            background: linear-gradient(180deg, var(--middle-bg-start) 0%, var(--middle-bg-end) 100%); 
            color: #333;
            overflow-x: hidden;
            min-height: 100vh;
            -webkit-overflow-scrolling: touch;
        }

        /* ========================================= */
        /* 3. HEADER STYLES                          */
        /* ========================================= */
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
        
        header.scrolled {
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        header.scrolled .icon-btn, 
        header.scrolled .logo-text { color: #333 !important; }
        
        header.scrolled .search-wrapper { background: rgba(0,0,0,0.05); }
        header.scrolled .search-input { color: #333; }
        header.scrolled .search-input::placeholder { color: #777; }
        
        header.scrolled .cart-badge { 
            background: var(--primary); 
            color: white; 
        }

        .header-left, .header-right { display: flex; align-items: center; gap: 10px; }
        .icon-btn { background: transparent; border: none; color: white; font-size: 20px; cursor: pointer; padding: 5px; display: flex; align-items: center; justify-content: center; text-decoration: none; transition: color 0.3s; }
        
        /* LOGO STYLE */
        .logo { text-decoration: none; display: flex; align-items: center; gap: 10px; }
        .logo-img { height: 50px; width: auto; object-fit: contain; }

        /* Search Bar */
        .search-wrapper { display: flex; align-items: center; background: rgba(255,255,255,0.25); border-radius: 30px; padding: 0 5px; transition: all 0.3s ease; }
        .search-input { border: none; outline: none; background: transparent; color: white; padding: 5px 10px; font-size: 16px; width: 200px; transition: width 0.3s ease; }
        .search-input::placeholder { color: rgba(255,255,255,0.9); }
        .search-close { display: none; }
        
        /* Cart Badge */
        .cart-btn { position: relative; }
        .cart-badge { position: absolute; top: -5px; right: -8px; background: white; color: var(--primary); font-size: 10px; font-weight: bold; width: 16px; height: 16px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }

        /* ========================================= */
        /* 3.1 SIDEBAR MENU STYLES                   */
        /* ========================================= */
        .side-menu-overlay { position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 2000; opacity: 0; pointer-events: none; transition: opacity 0.3s; }
        .side-menu-overlay.active { opacity: 1; pointer-events: auto; }
        .side-menu {
            position: fixed; top: 0; left: -300px; width: 280px; height: 100%;
            background: white; z-index: 2001; transition: left 0.3s ease-in-out;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1); display: flex; flex-direction: column;
            border-top-right-radius: 30px; border-bottom-right-radius: 30px;
            overflow: hidden; padding-top: env(safe-area-inset-top);
        }
        .side-menu.active { left: 0; }
        .side-menu-header { background: var(--header-bg); color: white; padding: 20px; display: flex; align-items: center; justify-content: space-between; height: 70px; }
        .side-menu-title { margin: 0; font-family: 'Great Vibes', cursive; font-size: 28px; }
        .side-menu-links { list-style: none; padding: 20px; margin: 0; flex: 1; overflow-y: auto; }
        .side-menu-links li { margin-bottom: 0; border-bottom: 1px solid #eee; }
        .side-menu-links a { text-decoration: none; color: #333; font-size: 16px; font-weight: 500; display: flex; align-items: center; gap: 15px; padding: 15px 0; transition: color 0.2s; }
        .side-menu-links a:hover { color: var(--primary); padding-left: 5px; }
        .side-menu-links i { width: 25px; text-align: center; color: var(--primary); }
        .side-menu-footer { padding: 20px; text-align: center; background: #f9f9f9; border-top: 1px solid #eee; }
        .side-menu-footer p { margin: 0 0 10px 0; color: #666; font-size: 12px; font-weight: bold; text-transform: uppercase; }

        /* ========================================= */
        /* 4. HERO SLIDER & SECTIONS                 */
        /* ========================================= */
        .slider-container { width: 95%; max-width: 1400px; margin: 20px auto; border-radius: 20px; overflow: hidden; position: relative; box-shadow: 0 10px 25px rgba(0,0,0,0.1); height: 500px; }
        .slider-wrapper { display: flex; width: 100%; height: 100%; transition: transform 1s cubic-bezier(0.25, 1, 0.5, 1); }
        .slide { min-width: 100%; height: 100%; position: relative; }
        .slide img { width: 100%; height: 100%; object-fit: cover; filter: brightness(0.85); }
        .reveal { opacity: 0; transform: translateY(50px); transition: all 1s ease; }
        .reveal.active { opacity: 1; transform: translateY(0); }
        .all-products-section, .poetry-section, .categories-section { max-width: 1400px; width: 95%; margin: 0 auto 40px auto; background-color: var(--section-bg); padding: 20px; border-radius: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05); }
        .section-header h2 { text-align: center; color: var(--text-dark); margin-bottom: 20px; }
        .section-header-left { text-align: left; margin-bottom: 30px; padding-left: 20px; border-left: 5px solid var(--primary); }
        .small-tag { font-family: 'Poppins', sans-serif; font-size: 14px; text-transform: uppercase; letter-spacing: 3px; color: #666; font-weight: 600; display: block; margin-bottom: 5px; }
        .modern-title { font-family: 'Poppins', sans-serif; font-size: 42px; font-weight: 800; color: #222; margin: 0; line-height: 1.2; text-transform: capitalize; }
        .highlight-text { color: var(--primary); font-style: italic; }

        /* CATEGORIES & PRODUCTS */
        .category-grid { display: flex; justify-content: center; gap: 25px; overflow-x: auto; padding: 20px 0 30px 0; scrollbar-width: none; scroll-snap-type: x mandatory; }
        .category-grid::-webkit-scrollbar { display: none; }
        .category-card { position: relative; width: 150px; height: 150px; border-radius: 50%; overflow: hidden; cursor: pointer; flex-shrink: 0; box-shadow: 0 8px 20px rgba(0,0,0,0.1); transition: all 0.4s ease; border: 4px solid white; scroll-snap-align: start; }
        .category-card:hover { transform: translateY(-8px) scale(1.02); box-shadow: 0 12px 30px rgba(195, 141, 235, 0.3); border-color: var(--primary); }
        .category-card img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.6s ease; }
        .category-card:hover img { transform: scale(1.15); }
        .category-overlay { position: absolute; inset: 0; background: rgba(0,0,0,0.25); display: flex; align-items: center; justify-content: center; transition: background 0.3s; }
        .category-card:hover .category-overlay { background: rgba(0,0,0,0.4); }
        .category-title { color: white; font-size: 28px; font-weight: 400; text-shadow: 0 2px 5px rgba(0,0,0,0.7); font-family: 'Great Vibes', cursive; margin: 0; text-align: center; letter-spacing: 1px; }
        .more-card { background: #fff; display: flex; align-items: center; justify-content: center; border: 4px solid var(--primary); }
        .more-icon { font-size: 36px; color: var(--primary); transition: transform 0.3s; }
        .more-card:hover .more-icon { transform: translateX(10px); }

        .product-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; }
        .product-card { background: var(--card-bg); padding: 10px; text-align: center; border-radius: 20px; box-shadow: 0 4px 10px rgba(0,0,0,0.05); overflow: hidden; border: 2px solid transparent; transition: all 0.2s ease; cursor: pointer; }
        .product-card img { width: 100%; height: 160px; object-fit: contain; border-radius: 20px; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 10px 20px rgba(0,0,0,0.1); border-color: var(--primary); }
        .product-info h3 { margin: 10px 0 5px; font-size: 16px; }
        .price { color: var(--primary); font-weight: bold; font-size: 16px; }
        .add-btn { background: black; color: white; border: none; padding: 8px 20px; border-radius: 20px; margin-top: 5px; cursor: pointer; width: 100%; }
        .add-btn:hover { background: var(--primary); }
        
        /* SHOW MORE BUTTON STYLES (Added Back) */
        .show-more-container { text-align: center; margin-top: 35px; margin-bottom: 10px; }
        .show-more-btn { 
            display: inline-flex; align-items: center; gap: 10px;
            background: transparent; 
            color: #333; 
            border: 2px solid #333; 
            padding: 12px 40px; 
            border-radius: 50px; 
            font-size: 14px; 
            font-weight: 700; 
            text-transform: uppercase; 
            letter-spacing: 1.5px; 
            text-decoration: none; 
            transition: all 0.3s ease; 
        }
        .show-more-btn i { transition: transform 0.3s ease; }
        .show-more-btn:hover { 
            background: var(--primary); 
            border-color: var(--primary); 
            color: white; 
            transform: translateY(-3px); 
            box-shadow: 0 10px 20px rgba(195, 141, 235, 0.3); 
        }
        .show-more-btn:hover i { transform: translateX(5px); }

        /* BANNER & POETRY */
        .customize-banner { background: var(--header-bg); margin: 40px auto; width: 95%; border-radius: 20px; color: white; }
        .customize-content { display: flex; align-items: center; justify-content: space-between; padding: 40px 60px; }
        .customize-left { flex: 1; max-width: 50%; }
        .customize-left h2 { font-size: 32px; margin: 10px 0; }
        .upload-btn { background: white; color: var(--primary); padding: 12px 30px; border-radius: 50px; cursor: pointer; display: inline-block; margin-top: 15px; font-weight: bold; transition: transform 0.2s; }
        .upload-btn:hover { transform: scale(1.05); }
        .customize-right { flex: 1; display: flex; justify-content: flex-end; }
        .custom-image-wrapper { position: relative; width: 280px; height: 280px; transform: rotate(3deg); transition: transform 0.3s ease; }
        .custom-image-wrapper:hover { transform: rotate(0deg) scale(1.02); }
        .custom-image-wrapper img { width: 100%; height: 100%; object-fit: cover; border: 8px solid white; border-radius: 10px; box-shadow: 0 10px 20px rgba(0,0,0,0.2); }
        .image-badge { position: absolute; top: -10px; right: -10px; background: #fff; color: var(--primary); padding: 5px 15px; border-radius: 20px; font-weight: bold; font-size: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }

        .poetry-section { display: flex; align-items: center; overflow: hidden; padding: 0; }
        .poetry-content { flex: 1; padding: 60px; background: linear-gradient(to right, #ffffff, #fff0f3); }
        .poem-wrapper { margin-top: 20px; border-left: 3px solid var(--primary); padding-left: 20px; }
        .poem-text { font-family: 'Poppins', sans-serif; font-size: 18px; font-style: italic; color: #555; line-height: 1.8; }
        .poem-author { font-family: 'Great Vibes', cursive; font-size: 24px; color: var(--primary); margin-top: 15px; text-align: right; }
        .poetry-image { flex: 1; height: 450px; } 
        .poetry-image img { width: 100%; height: 100%; object-fit: cover; display: block; }

        /* FOOTER */
        .main-footer { background-color: var(--footer-bg); color: var(--footer-text); padding: 60px 0 20px 0; margin-top: 60px; font-size: 14px; }
        .footer-container { max-width: 1200px; margin: 0 auto; display: grid; grid-template-columns: 1.5fr 1fr 1fr 1.2fr; gap: 30px; padding: 0 20px; }
        .footer-col h4 { color: white; margin-bottom: 20px; font-size: 16px; font-weight: 600; text-transform: uppercase; letter-spacing: 1px; }
        .footer-logo { font-family: 'Great Vibes', cursive; font-size: 32px; color: white; text-decoration: none; display: block; margin-bottom: 10px; }
        .brand-desc { line-height: 1.6; margin-bottom: 20px; opacity: 0.8; }
        .footer-socials { display: flex; gap: 15px; }
        .footer-socials a { color: white; background: rgba(255,255,255,0.1); width: 50px; height: 50px; display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: 0.3s; font-size: 24px; }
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

        .toast { visibility: hidden; min-width: 250px; background-color: #333; color: #fff; text-align: center; border-radius: 25px; padding: 16px; position: fixed; z-index: 2000; left: 50%; bottom: 30px; transform: translateX(-50%); font-size: 14px; opacity: 0; transition: opacity 0.5s, bottom 0.5s; }
        .toast.show { visibility: visible; opacity: 1; bottom: 50px; }

        @media (max-width: 768px) {
            .search-wrapper.active { position: absolute; top: 0; left: 0; width: 100%; padding-top: env(safe-area-inset-top); height: calc(70px + env(safe-area-inset-top)); z-index: 1001; background: white; display: flex; align-items: center; padding-left: 15px; padding-right: 15px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
            .search-wrapper { background: transparent; padding: 0; } .search-input { display: none; }
            .search-wrapper.active .search-input { display: block; width: 100%; color: #333; font-size: 16px; background: #f5f5f5; border-radius: 20px; padding: 8px 15px; margin-right: 10px; border: none; }
            .search-wrapper.active .search-trigger { display: none; } .search-wrapper.active .search-close { display: block; color: #333; font-size: 20px; }
            .slider-container { width: 100%; height: 25vh; min-height: 180px; margin: 0 auto 10px auto; border-radius: 0 0 25px 25px; }
            .slide-content h2 { font-size: 24px; } .slide-content p { font-size: 12px; }
            .all-products-section, .poetry-section, .customize-banner, .categories-section { width: 100%; padding: 20px 0; border-radius: 0; }
            .categories-section { padding-top: 10px; padding-bottom: 10px; }
            .categories-section .section-header-left { margin-bottom: 10px !important; padding-left: 15px !important; }
            .categories-section .modern-title { font-size: 24px; } .categories-section .small-tag { font-size: 10px; margin-bottom: 2px; }
            .category-grid { justify-content: flex-start; padding: 5px 15px; gap: 12px; }
            .category-card { width: 75px; height: 75px; border-width: 2px; box-shadow: 0 3px 8px rgba(0,0,0,0.1); }
            .category-card:hover { transform: none; border-color: white; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
            .category-title { font-size: 11px; font-family: 'Poppins', sans-serif; font-weight: 600; }
            .more-card { border-width: 2px; } .more-icon { font-size: 18px; }
            .product-grid { width: 96%; margin: 0 auto; grid-template-columns: repeat(2, 1fr); gap: 12px; }
            .product-card { padding: 8px; border-radius: 20px; padding-bottom: 15px; }
            .product-card img { height: 140px; }
            .product-info h3 { font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            .modern-title { font-size: 28px; line-height: 1.3; }
            .poetry-section { flex-direction: column-reverse; margin-bottom: 20px; }
            .poetry-content { padding: 30px 20px; width: 100%; text-align: center; }
            .poem-wrapper { border-left: none; border-top: 3px solid var(--primary); padding-left: 0; padding-top: 20px; }
            .poem-author { text-align: center; } .poetry-image { width: 100%; height: 180px; }
            .customize-content { flex-direction: column; padding: 30px 20px; text-align: center; }
            .customize-left { max-width: 100%; margin-bottom: 30px; }
            .customize-right { justify-content: center; }
            .custom-image-wrapper { width: 220px; height: 220px; transform: rotate(0deg); }
            .footer-container { grid-template-columns: 1fr; text-align: center; gap: 40px; }
            .footer-socials { justify-content: center; }
            .footer-links a:hover { padding-left: 0; color: var(--primary); }
            .logo-text { font-size: 22px; }
        }
        
    </style>
</head>
<body>

   <header>
    <div class="header-left">
        <button class="icon-btn menu-btn" onclick="toggleMenu()"><i class="fa-solid fa-bars"></i></button>
        
        <a href="index.php" class="logo">
            <span class="brand-text">Handcraft Kindness Creation</span>
        </a>
        </div>
    <div class="header-right">
        <div class="search-wrapper" id="searchWrapper">
            <input type="text" class="search-input" id="searchInput" placeholder="Search items...">
            <button class="icon-btn search-trigger" onclick="toggleSearch()"><i class="fa-solid fa-magnifying-glass"></i></button>
            <button class="icon-btn search-close" onclick="toggleSearch()"><i class="fa-solid fa-xmark"></i></button>
        </div>
        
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

    <!-- === HERO SLIDER BANNER (DYNAMIC) === -->
    <div class="slider-container">
        <div class="slider-wrapper">
            <?php foreach ($hero_slides as $slide): ?>
                <div class="slide">
                    <!-- IMAGE FIX: Use getSafePath -->
                    <img src="<?php echo getSafePath($slide['image']); ?>" 
                         onerror="this.src='<?php echo $slide['fallback']; ?>'" 
                         alt="<?php echo $slide['title']; ?>">
                    <div class="slide-content"></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- === CATEGORIES SECTION (DYNAMIC) === -->
    <div class="categories-section reveal">
        <div class="section-header-left">
            <span class="small-tag">Find Your Style</span>
            <h2 class="modern-title"><span class="highlight-text">Category</span></h2>
        </div>
        <div class="category-grid">
            
            <?php foreach ($categories as $cat): ?>
                <div class="category-card" onclick="window.location.href='all_products.php?cat=<?php echo $cat['id']; ?>'">
                    <img src="<?php echo getSafePath($cat['image_url']); ?>" onerror="this.src='<?php echo $cat['fallback']; ?>'" alt="<?php echo $cat['name']; ?>">
                    <div class="category-overlay"><h3 class="category-title"><?php echo $cat['name']; ?></h3></div>
                </div>
            <?php endforeach; ?>
             <div class="category-card more-card" onclick="window.location.href='all_products.php'">
                <div class="more-icon"><i class="fa-solid fa-arrow-right"></i></div>
            </div>
        </div>
    </div>

    <!-- === NEW CANDLE COLLECTION SECTION (First 4) === -->
    <?php if(!empty($glow_products)): ?>
    <div class="all-products-section reveal">
        <div class="section-header-left">
            <span class="small-tag">Atmosphere</span>
            <h2 class="modern-title">Crochet <span class="highlight-text">Glow</span></h2>
        </div>
        <div class="product-grid">
            <?php foreach ($glow_products as $prod): ?>
                <div class="product-card" onclick="viewProduct('<?php echo $prod['id']; ?>')">
                    <img src="<?php echo getSafePath($prod['image_url']); ?>" onerror="this.src='<?php echo $prod['fallback']; ?>'" alt="<?php echo $prod['title']; ?>">
                    <div class="product-info">
                        <h3><?php echo $prod['title']; ?></h3>
                        <p class="price">₹<?php echo number_format($prod['price']); ?></p>
                        <button class="add-btn" onclick="event.stopPropagation(); addToCart(this, '<?php echo $prod['id']; ?>', '<?php echo $prod['title']; ?>', <?php echo $prod['price']; ?>)">Add</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- === CUSTOMIZE ORDER BANNER === -->
    <div class="customize-banner reveal">
        <div class="customize-content">
            <div class="customize-left">
                <span class="small-tag" style="color: white; border-color: white;">Custom Orders</span>
                <h2>Have a Dream Design?</h2>
                <p>Found a cute idea? Upload the photo and we'll create it!</p>
                <!-- Directs to custom_order.php -->
                <form action="custom_order.php" method="POST" enctype="multipart/form-data">
                    <label class="upload-btn">
                        <i class="fa-solid fa-cloud-arrow-up"></i> Upload Photo
                        <input type="file" name="custom_image" hidden accept="image/*" onchange="handleCustomUpload(this)">
                    </label>
                </form>
            </div>
            <div class="customize-right">
                <div class="custom-image-wrapper">
                    <!-- Example image (Static) -->
                    <img src="https://images.unsplash.com/photo-1618367588411-d9a90fefa881?auto=format&fit=crop&w=600&q=80" alt="Example">
                    <span class="image-badge">Example</span>
                </div>
            </div>
        </div>
    </div>

    <!-- === ALL COLLECTION SECTION (Rest of products) === -->
    <div class="all-products-section reveal">
        <div class="section-header-left">
            <span class="small-tag">Discover Everything</span>
            <h2 class="modern-title">Our <span class="highlight-text">Collection</span></h2>
        </div>

        <div class="product-grid">
            <?php foreach ($collection_products as $prod): ?>
                <div class="product-card" onclick="viewProduct('<?php echo $prod['id']; ?>')">
                    <!-- IMAGE FIX: Use getSafePath -->
                    <img src="<?php echo getSafePath($prod['image_url']); ?>" onerror="this.src='<?php echo $prod['fallback']; ?>'" alt="<?php echo $prod['title']; ?>">
                    <div class="product-info">
                        <h3><?php echo $prod['title']; ?></h3>
                        <p class="price">₹<?php echo number_format($prod['price']); ?></p>
                        <button class="add-btn" onclick="event.stopPropagation(); addToCart(this, '<?php echo $prod['id']; ?>', '<?php echo $prod['title']; ?>', <?php echo $prod['price']; ?>)">Add</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="show-more-container">
            <!-- UPDATED: Styled Show More Button with Icon -->
            <a href="all_products.php" class="show-more-btn">
                View All Collection <i class="fa-solid fa-arrow-right-long"></i>
            </a>
        </div>
    </div>

    <!-- === POETRY / STORY SECTION === -->
    <div class="poetry-section reveal">
        <div class="poetry-content">
            <span class="small-tag">The Soul of Craft</span>
            <h2 class="modern-title">Woven with <span class="highlight-text">Love</span></h2>
            <div class="poem-wrapper">
                <p class="poem-text">
                    "In loops of yarn, a story spins,<br>
                    Where patience ends and love begins.<br>
                    A hook, a thread, a gentle hand,<br>
                    Creating magic across the land."
                </p>
                <p class="poem-author">- The Artisan</p>
            </div>
        </div>
        <div class="poetry-image">
            <!-- UPDATED: Using Smart Logic for poetry image too -->
            <img src="<?php echo $poetry_src; ?>" 
                 onerror="this.src='https://images.unsplash.com/photo-1616699003808-3694f275e003?auto=format&fit=crop&w=600&q=80'" 
                 alt="Atmospheric Image">
        </div>
    </div>

    <!-- === FOOTER SECTION === -->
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

    <!-- === SIDEBAR MENU === -->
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

    <div id="toast" class="toast">Added to cart!</div>
  
    <script>
        // --- SLIDER LOGIC ---
        let currentSlide = 0;
        const slides = document.querySelectorAll('.slide');
        const sliderWrapper = document.querySelector('.slider-wrapper');
        const totalSlides = slides.length;

        function nextSlide() {
            if(slides.length > 0) {
                currentSlide = (currentSlide + 1) % totalSlides;
                updateSlider();
            }
        }

        function updateSlider() {
            if(sliderWrapper) {
                sliderWrapper.style.transform = `translateX(-${currentSlide * 100}%)`;
            }
        }
        setInterval(nextSlide, 5000);

        // --- SEARCH TOGGLE ---
        function toggleSearch() {
            const searchWrapper = document.getElementById('searchWrapper');
            const searchInput = document.getElementById('searchInput');
            searchWrapper.classList.toggle('active');
            if(searchWrapper.classList.contains('active')) {
                searchInput.focus();
            }
        }

        document.getElementById('searchInput').addEventListener('keypress', function (e) {
            if (e.key === 'Enter') {
                window.location.href = 'search.php?q=' + encodeURIComponent(this.value);
            }
        });

        // --- ADD TO CART ---
        function addToCart(btnElement, id, title, price) {
            const newItem = {
                id: id,
                title: title,
                price: price,
                img: btnElement.closest('.product-card').querySelector('img').src,
                qty: 1
            };
            const CART_KEY = 'myCrochetCart';
            const stored = localStorage.getItem(CART_KEY);
            const cartItems = stored ? JSON.parse(stored) : [];
            const existingIndex = cartItems.findIndex(item => item.id === newItem.id);
            if(existingIndex > -1) {
                cartItems[existingIndex].qty += 1;
            } else {
                cartItems.push(newItem);
            }
            localStorage.setItem(CART_KEY, JSON.stringify(cartItems));
            updateCartCount();
            const originalText = btnElement.innerText;
            btnElement.innerText = "Done!";
            btnElement.style.background = "#4CAF50";
            btnElement.style.color = "white";
            setTimeout(() => {
                btnElement.innerText = originalText;
                btnElement.style.background = "";
                btnElement.style.color = "";
            }, 1000);
            showToast("Added to cart!");
        }

        function updateCartCount() {
            const CART_KEY = 'myCrochetCart';
            const stored = localStorage.getItem(CART_KEY);
            const cartItems = stored ? JSON.parse(stored) : [];
            const badge = document.getElementById('cart-count');
            const totalCount = cartItems.reduce((acc, item) => acc + item.qty, 0);
            badge.innerText = totalCount;
            if(totalCount > 0) {
                  badge.style.transform = "scale(1.5)";
                  setTimeout(() => badge.style.transform = "scale(1)", 200);
            }
        }

        function viewProduct(id) {
            window.location.href = 'product_detail.php?id=' + id;
        }

        function handleCustomUpload(input) {
            if (input.files && input.files[0]) {
                const file = input.files[0];
                if (file.size > 3 * 1024 * 1024) {
                    showToast("Error: File size exceeds 3MB!");
                    input.value = ''; 
                    return;
                }
                showToast("Checking login status...");
                const isLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;
                setTimeout(() => {
                    if (isLoggedIn) {
                        input.form.submit();
                    } else {
                        window.location.href = 'login.php?redirect=custom_order';
                    }
                }, 1000);
            }
        }
        
        function handleLogout() {
             if(confirm("Are you sure you want to log out?")) {
                localStorage.removeItem('isLoggedIn');
                localStorage.removeItem('userName');
                window.location.href = 'logout.php';
            }
        }

        function showToast(message) {
            const toast = document.getElementById("toast");
            toast.innerText = message;
            toast.className = "toast show";
            setTimeout(function(){ toast.className = toast.className.replace("show", ""); }, 3000);
        }

        function toggleMenu() {
            const menu = document.getElementById('sideMenu');
            const overlay = document.querySelector('.side-menu-overlay');
            menu.classList.toggle('active');
            overlay.classList.toggle('active');
        }

        document.addEventListener('DOMContentLoaded', () => {
             updateCartCount();
             
             const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if(entry.isIntersecting){
                        entry.target.classList.add('active');
                    }
                });
             }, { threshold: 0.1 });
             document.querySelectorAll('.reveal').forEach(el => observer.observe(el));
             
             window.addEventListener('scroll', () => {
                const header = document.querySelector('header');
                if(window.scrollY > 50) {
                    header.classList.add('scrolled');
                } else {
                    header.classList.remove('scrolled');
                }
             });
        });
    </script>
</body>
</html>