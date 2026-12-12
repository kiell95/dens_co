
-- =====================================================
-- DATABASE: DENS CO.
-- E-COMMERCE DENIM STORE
-- =====================================================

CREATE DATABASE IF NOT EXISTS dens_co
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE dens_co;


-- =====================================================
-- RESET TABEL
-- PERHATIAN: BAGIAN INI MENGHAPUS DATA LAMA!
-- =====================================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS variants;
DROP TABLE IF EXISTS vouchers;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;


-- =====================================================
-- 1. TABEL USERS
-- Menyimpan data pelanggan dan admin
-- =====================================================

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    phone VARCHAR(30),
    password VARCHAR(255) NOT NULL,

    role ENUM(
        'customer',
        'admin'
    ) NOT NULL DEFAULT 'customer',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- =====================================================
-- 2. TABEL PRODUCTS
-- Menyimpan data produk toko
-- =====================================================

CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(180) NOT NULL,

    category ENUM(
        'Jeans',
        'Jackets',
        'Shirts',
        'Accessories'
    ) NOT NULL,

    price INT UNSIGNED NOT NULL,
    description TEXT,
    image_url VARCHAR(500),
    is_active TINYINT(1) NOT NULL DEFAULT 1,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;


-- =====================================================
-- 3. TABEL VARIANTS
-- Menyimpan ukuran, model, dan stok produk
-- =====================================================

CREATE TABLE variants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    size VARCHAR(20) NOT NULL,
    fit VARCHAR(40) NOT NULL DEFAULT 'Regular',
    stock INT NOT NULL DEFAULT 0,

    CONSTRAINT fk_variants_products
        FOREIGN KEY (product_id)
        REFERENCES products(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;


-- =====================================================
-- 4. TABEL VOUCHERS
-- Menyimpan kode promo dan diskon
-- =====================================================

CREATE TABLE vouchers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) NOT NULL UNIQUE,

    type ENUM(
        'percent',
        'fixed'
    ) NOT NULL,

    value DECIMAL(10,2) NOT NULL,
    min_purchase INT NOT NULL DEFAULT 0,
    max_discount INT NOT NULL DEFAULT 0,
    usage_limit INT NOT NULL DEFAULT 0,   -- 0 = tanpa batas pemakaian
    used_count INT NOT NULL DEFAULT 0,
    expires_at DATE NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;


-- =====================================================
-- 5. TABEL ORDERS
-- Menyimpan transaksi pemesanan pelanggan
-- =====================================================

CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    order_number VARCHAR(40) NOT NULL UNIQUE,

    recipient VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    address TEXT NOT NULL,
    city VARCHAR(100) NOT NULL,
    postal_code VARCHAR(12),

    subtotal INT NOT NULL,
    discount INT NOT NULL DEFAULT 0,
    shipping INT NOT NULL DEFAULT 0,
    total INT NOT NULL,

    status ENUM(
        'pending',
        'waiting_payment',
        'processing',
        'shipped',
        'completed',
        'cancelled'
    ) NOT NULL DEFAULT 'pending',

    payment_status ENUM(
        'unpaid',
        'submitted',
        'verified',
        'rejected'
    ) NOT NULL DEFAULT 'unpaid',

    payment_proof VARCHAR(255),

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_orders_users
        FOREIGN KEY (user_id)
        REFERENCES users(id)
) ENGINE=InnoDB;


-- =====================================================
-- 6. TABEL ORDER_ITEMS
-- Menyimpan rincian produk dalam setiap pesanan
-- =====================================================

CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    variant_id INT NOT NULL,

    product_name VARCHAR(180) NOT NULL,
    size VARCHAR(20),
    fit VARCHAR(40),

    price INT NOT NULL,
    qty INT NOT NULL,

    CONSTRAINT fk_order_items_orders
        FOREIGN KEY (order_id)
        REFERENCES orders(id)
        ON DELETE CASCADE,

    CONSTRAINT fk_order_items_products
        FOREIGN KEY (product_id)
        REFERENCES products(id),

    CONSTRAINT fk_order_items_variants
        FOREIGN KEY (variant_id)
        REFERENCES variants(id)
) ENGINE=InnoDB;


-- =====================================================
-- 7. DATA AKUN ADMIN DEFAULT
-- Email : admin@densco.test
-- Password: password
-- =====================================================

INSERT INTO users (
    name,
    email,
    phone,
    password,
    role
) VALUES (
    'DENS CO. Admin',
    'admin@densco.test',
    '',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uglW8N7jK',
    'admin'
);


-- =====================================================
-- 8. DATA PRODUK DEFAULT
-- =====================================================

INSERT INTO products (
    name,
    category,
    price,
    description,
    image_url
) VALUES

(
    'Selvedge Straight Jeans',
    'Jeans',
    689000,
    'A timeless straight fit denim crafted for everyday wear. Structured texture with a considered finish.',
    'https://images.unsplash.com/photo-1542272604-787c3835535d?auto=format&fit=crop&w=900&q=85'
),

(
    'Classic Trucker Jacket',
    'Jackets',
    829000,
    'An iconic denim layer with a clean silhouette and durable construction.',
    'https://images.unsplash.com/photo-1543076447-215ad9ba6923?auto=format&fit=crop&w=900&q=85'
),

(
    'Relaxed Tapered Denim',
    'Jeans',
    729000,
    'Relaxed through the top with a refined taper. Made to move with you.',
    'https://images.unsplash.com/photo-1541099649105-f69ad21f3246?auto=format&fit=crop&w=900&q=85'
),

(
    'Essential Denim Shirt',
    'Shirts',
    579000,
    'A versatile denim shirt designed for effortless daily styling.',
    'https://images.unsplash.com/photo-1598033129183-c4f50c736f10?auto=format&fit=crop&w=900&q=85'
);


-- =====================================================
-- 9. DATA VARIAN DAN STOK PRODUK
-- =====================================================

INSERT INTO variants (
    product_id,
    size,
    fit,
    stock
) VALUES

-- Selvedge Straight Jeans
(1, '28', 'Straight', 5),
(1, '30', 'Straight', 8),
(1, '32', 'Straight', 7),
(1, '34', 'Straight', 4),

-- Classic Trucker Jacket
(2, 'S', 'Regular', 3),
(2, 'M', 'Regular', 6),
(2, 'L', 'Regular', 5),
(2, 'XL', 'Regular', 2),

-- Relaxed Tapered Denim
(3, '28', 'Tapered', 4),
(3, '30', 'Tapered', 6),
(3, '32', 'Tapered', 5),
(3, '34', 'Tapered', 3),

-- Essential Denim Shirt
(4, 'S', 'Regular', 5),
(4, 'M', 'Regular', 7),
(4, 'L', 'Regular', 4);


-- =====================================================
-- 10. DATA VOUCHER DEFAULT
-- =====================================================

INSERT INTO vouchers (
    code,
    type,
    value,
    min_purchase,
    max_discount,
    expires_at
) VALUES (
    'DENS10',
    'percent',
    10,
    500000,
    100000,
    '2027-12-31'
);


-- =====================================================
-- SELESAI
-- DATABASE DENS CO. BERHASIL DIBUAT
-- =====================================================
