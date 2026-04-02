-- =======================================================
-- SETUP DATABASE TABLES
-- Note: Import this file INTO your database using phpMyAdmin.
-- =======================================================

-- 1. USERS TABLE
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    phone_number VARCHAR(20) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer', 'admin') DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. USER ADDRESSES TABLE
CREATE TABLE IF NOT EXISTS user_addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    recipient_name VARCHAR(100) NOT NULL,
    phone_number VARCHAR(50) NOT NULL,
    street_address TEXT NOT NULL,
    city VARCHAR(100) NOT NULL,
    state VARCHAR(100) NOT NULL,
    zip_code VARCHAR(20) NOT NULL,
    is_default BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3. PRODUCTS TABLE
CREATE TABLE IF NOT EXISTS products (
    id VARCHAR(50) PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    category_id VARCHAR(50) NOT NULL,
    image_url VARCHAR(255) NOT NULL,
    description TEXT,
    stock_quantity INT DEFAULT 10,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 4. BANNERS TABLE (For Admin Control)
CREATE TABLE IF NOT EXISTS banners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    image_url VARCHAR(255) NOT NULL,
    title VARCHAR(100) DEFAULT 'Welcome',
    subtitle VARCHAR(100) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 5. ORDERS TABLE
CREATE TABLE IF NOT EXISTS orders (
    order_id VARCHAR(20) PRIMARY KEY,
    user_id INT NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    payment_method VARCHAR(50) DEFAULT 'Cash on Delivery',
    status ENUM('Pending', 'Processing', 'Shipped', 'Delivered', 'Cancelled') DEFAULT 'Pending',
    shipping_address_snapshot TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB;

-- 6. ORDER ITEMS TABLE
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id VARCHAR(20) NOT NULL,
    product_id VARCHAR(50),  -- Nullable to keep history if product deleted
    quantity INT NOT NULL,
    price_at_purchase DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 7. CUSTOM REQUESTS TABLE
CREATE TABLE IF NOT EXISTS custom_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    customer_name VARCHAR(100),
    email VARCHAR(100),
    contact_number VARCHAR(20),
    category VARCHAR(50),
    description TEXT,
    reference_image_path VARCHAR(255),
    status ENUM('New', 'Reviewing', 'Quote Sent', 'Completed') DEFAULT 'New',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =======================================================
-- INSERT DEFAULT DATA
-- =======================================================

-- 1. Admin User
-- ID: Satyajit / Pass: 108
INSERT IGNORE INTO users (full_name, phone_number, email, password, role) VALUES 
('Satyajit', '9999999999', 'admin@hkc.com', '108', 'admin'),
('John Doe', '9876543210', 'john@example.com', 'password123', 'customer');

-- 2. General Products
INSERT IGNORE INTO products (id, title, price, category_id, image_url, description) VALUES 
('prod_001', 'Winter Scarf', 100.00, 'winter', 'uploads/banner1.png', 'Cozy warm scarf.'),
('prod_002', 'Hand Glaps', 500.00, 'winter', 'uploads/banner2.png', 'Soft woolen gloves.'),
('prod_003', 'Children Shoo', 400.00, 'toys', 'uploads/banner3.png', 'Cute shoes for toddlers.'),
('prod_004', 'Flower Degine', 1600.00, 'home', 'uploads/banner1.png', 'Handcrafted flowers.'),
('prod_005', 'Single Heart', 600.00, 'gifts', 'uploads/banner2.png', 'Perfect gift.'),
('prod_006', 'Two Heart', 900.00, 'gifts', 'uploads/banner3.png', 'Double heart design.');

-- 3. Candle Products (Specific Section)
INSERT IGNORE INTO products (id, title, price, category_id, image_url, description) VALUES 
('candle_01', 'Lavender Bliss', 450.00, 'candles', 'https://images.unsplash.com/photo-1603006905003-be475563bc59?q=80&w=400', 'A soothing lavender scent to relax your mind.'),
('candle_02', 'Vanilla Bean', 300.00, 'candles', 'https://images.unsplash.com/photo-1602826649176-0669c57d817f?q=80&w=400', 'Warm and sweet vanilla aroma for a cozy atmosphere.'),
('candle_03', 'Rose Petal', 500.00, 'candles', 'https://images.unsplash.com/photo-1598216503932-d1d78207d833?q=80&w=400', 'Elegant rose fragrance perfect for special occasions.'),
('candle_04', 'Ocean Breeze', 400.00, 'candles', 'https://images.unsplash.com/photo-1608643890289-53e70d473489?q=80&w=400', 'Fresh and crisp scent reminiscent of the sea.');

-- 4. Sample Banners (Assuming images uploaded to uploads folder)
INSERT IGNORE INTO banners (image_url, title, subtitle) VALUES 
('uploads/banner1.png', 'Handcrafted with Love', 'Every stitch tells a story'),
('uploads/banner2.png', 'Cozy Winter Collection', 'Warmth in every thread'),
('uploads/banner3.png', 'Perfect Gifts', 'For the little ones');

-- 5. Sample Address
INSERT IGNORE INTO user_addresses (user_id, recipient_name, phone_number, street_address, city, state, zip_code, is_default) VALUES
(2, 'John Doe', '9876543210', 'Villa 24, Craft Lane (Home)', 'Siliguri', 'West Bengal', '734001', 1);

-- 6. Sample Order
INSERT IGNORE INTO orders (order_id, user_id, total_amount, status, created_at) VALUES
('HKC-9088', 2, 1200.00, 'Processing', NOW());