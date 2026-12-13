-- ============================================================
-- Lumea Cosmetics - Initial Database Schema (25 Tables, ERD/EER/RDM)
-- Học phần: Lập trình web và ứng dụng nâng cao (SGU)
-- Môi trường: XAMPP (PHP 7+ & MySQL/MariaDB)
-- Charset: utf8mb4_unicode_ci
-- ============================================================

CREATE DATABASE IF NOT EXISTS cosmetics_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE cosmetics_db;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS reviews;
DROP TABLE IF EXISTS inventory_logs;
DROP TABLE IF EXISTS order_status_history;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS coupons;
DROP TABLE IF EXISTS cart_items;
DROP TABLE IF EXISTS carts;
DROP TABLE IF EXISTS product_tool_specs;
DROP TABLE IF EXISTS product_hair_specs;
DROP TABLE IF EXISTS product_fragrance_specs;
DROP TABLE IF EXISTS product_makeup_specs;
DROP TABLE IF EXISTS product_skincare_specs;
DROP TABLE IF EXISTS product_concerns;
DROP TABLE IF EXISTS product_images;
DROP TABLE IF EXISTS product_variants;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS brands;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS customer_concerns;
DROP TABLE IF EXISTS user_addresses;
DROP TABLE IF EXISTS admin_profiles;
DROP TABLE IF EXISTS customer_profiles;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS concerns;
-- Dọn các bảng từ phiên bản thiết kế cũ (nếu có)
DROP TABLE IF EXISTS subcategories;
DROP TABLE IF EXISTS product_skin_types;
DROP TABLE IF EXISTS skin_types;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Danh mục chuẩn Nhu cầu / Tình trạng (Da, Tóc, Môi, Cơ thể)
CREATE TABLE concerns (
    id INT AUTO_INCREMENT PRIMARY KEY,
    group_type ENUM('skin', 'hair', 'lip', 'body') NOT NULL,
    code VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Bảng cha Người dùng (EER Supertype)
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20) NOT NULL,
    role ENUM('customer', 'admin') NOT NULL DEFAULT 'customer',
    status ENUM('active', 'locked') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Hồ sơ Khách hàng (EER Subtype IS-A users)
CREATE TABLE customer_profiles (
    user_id INT PRIMARY KEY,
    loyalty_points INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_cust_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Hồ sơ Quản trị viên (EER Subtype IS-A users)
CREATE TABLE admin_profiles (
    user_id INT PRIMARY KEY,
    staff_code VARCHAR(30) NOT NULL UNIQUE,
    department VARCHAR(100) NOT NULL DEFAULT 'Vận hành',
    admin_level ENUM('super_admin', 'staff') NOT NULL DEFAULT 'staff',
    CONSTRAINT fk_admin_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Sổ địa chỉ giao hàng của người dùng
CREATE TABLE user_addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    recipient_name VARCHAR(100) NOT NULL,
    recipient_phone VARCHAR(20) NOT NULL,
    address_detail VARCHAR(255) NOT NULL,
    district VARCHAR(100) NOT NULL,
    province VARCHAR(100) NOT NULL,
    is_default TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_addr_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_addresses_user_default (user_id, is_default)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Bảng nối N-N: Tình trạng Da/Tóc/Môi/Cơ thể của Khách hàng
CREATE TABLE customer_concerns (
    user_id INT NOT NULL,
    concern_id INT NOT NULL,
    PRIMARY KEY (user_id, concern_id),
    CONSTRAINT fk_cc_cust FOREIGN KEY (user_id)
        REFERENCES customer_profiles(user_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_cc_concern FOREIGN KEY (concern_id)
        REFERENCES concerns(id) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_cc_concern_user (concern_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 7. Cây danh mục sản phẩm 3 tầng (tự tham chiếu parent_id)
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parent_id INT NULL,
    level TINYINT(1) NOT NULL DEFAULT 1,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    sort_order INT NOT NULL DEFAULT 0,
    CONSTRAINT fk_cat_parent FOREIGN KEY (parent_id)
        REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_categories_parent_sort (parent_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 8. Thương hiệu mỹ phẩm
CREATE TABLE brands (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    slug VARCHAR(120) NOT NULL UNIQUE,
    logo VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 9. Bảng cha Sản phẩm mỹ phẩm (EER Supertype)
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    brand_id INT NOT NULL,
    name VARCHAR(200) NOT NULL,
    product_type ENUM('skincare', 'makeup', 'fragrance', 'hair', 'body', 'tools') NOT NULL DEFAULT 'skincare',
    min_price DECIMAL(12,0) NOT NULL DEFAULT 0,
    description TEXT NULL,
    ingredients TEXT NULL,
    origin_country VARCHAR(100) NULL,
    pao_months INT NULL,
    is_hidden TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_prod_cat FOREIGN KEY (category_id)
        REFERENCES categories(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_prod_brand FOREIGN KEY (brand_id)
        REFERENCES brands(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_products_cat_hidden (category_id, is_hidden),
    INDEX idx_products_brand_hidden (brand_id, is_hidden),
    INDEX idx_products_min_price (is_hidden, min_price),
    FULLTEXT INDEX ft_products_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 10. Biến thể sản phẩm (Màu sắc / Dung tích / Giá / Tồn kho / Lô & HSD)
CREATE TABLE product_variants (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    sku VARCHAR(60) NOT NULL UNIQUE,
    variant_name VARCHAR(150) NOT NULL,
    shade_name VARCHAR(100) NULL,
    shade_hex VARCHAR(7) NULL,
    volume VARCHAR(50) NULL,
    price DECIMAL(12,0) NOT NULL,
    sale_price DECIMAL(12,0) NULL,
    stock INT NOT NULL DEFAULT 0,
    batch_no VARCHAR(60) NULL,
    expiry_date DATE NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    CONSTRAINT fk_variant_product FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_variants_product_active (product_id, is_active),
    INDEX idx_variants_price (price)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 11. Thư viện ảnh sản phẩm & biến thể (Single Source of Truth)
CREATE TABLE product_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    variant_id INT NULL,
    image_path VARCHAR(255) NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    is_primary TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_img_product FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_img_variant FOREIGN KEY (variant_id)
        REFERENCES product_variants(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_images_product_sort (product_id, is_primary, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 12. Bảng nối N-N: Sản phẩm phù hợp với các tình trạng (Da/Tóc/Môi/Cơ thể)
CREATE TABLE product_concerns (
    product_id INT NOT NULL,
    concern_id INT NOT NULL,
    PRIMARY KEY (product_id, concern_id),
    CONSTRAINT fk_pc_product FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_pc_concern FOREIGN KEY (concern_id)
        REFERENCES concerns(id) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_pc_concern_product (concern_id, product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 13. Thông số đặc thù Chăm sóc da (EER Subtype)
CREATE TABLE product_skincare_specs (
    product_id INT PRIMARY KEY,
    key_ingredients VARCHAR(255) NULL,
    spf_rating VARCHAR(30) NULL,
    usage_time VARCHAR(50) NULL,
    CONSTRAINT fk_skincare_prod FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14. Thông số đặc thù Trang điểm (EER Subtype)
CREATE TABLE product_makeup_specs (
    product_id INT PRIMARY KEY,
    finish_type VARCHAR(80) NULL,
    is_waterproof TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_makeup_prod FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 15. Thông số đặc thù Nước hoa (EER Subtype)
CREATE TABLE product_fragrance_specs (
    product_id INT PRIMARY KEY,
    concentration ENUM('EDT', 'EDP', 'Parfum', 'Cologne') NOT NULL DEFAULT 'EDP',
    top_notes VARCHAR(255) NULL,
    heart_notes VARCHAR(255) NULL,
    base_notes VARCHAR(255) NULL,
    gender_target ENUM('female', 'male', 'unisex') NOT NULL DEFAULT 'unisex',
    CONSTRAINT fk_fragrance_prod FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 16. Thông số đặc thù Chăm sóc tóc (EER Subtype)
CREATE TABLE product_hair_specs (
    product_id INT PRIMARY KEY,
    hair_type VARCHAR(120) NULL,
    is_sulfate_free TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_hair_prod FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 17. Thông số đặc thù Dụng cụ & Thiết bị làm đẹp (EER Subtype)
CREATE TABLE product_tool_specs (
    product_id INT PRIMARY KEY,
    material VARCHAR(120) NULL,
    power_source VARCHAR(80) NULL,
    warranty_months INT NULL,
    CONSTRAINT fk_tool_prod FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 18. Giỏ hàng lưu DB cho tài khoản đã đăng nhập
CREATE TABLE carts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL UNIQUE,
    CONSTRAINT fk_cart_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 19. Chi tiết giỏ hàng theo biến thể
CREATE TABLE cart_items (
    cart_id INT NOT NULL,
    variant_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    PRIMARY KEY (cart_id, variant_id),
    CONSTRAINT fk_ci_cart FOREIGN KEY (cart_id)
        REFERENCES carts(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_ci_variant FOREIGN KEY (variant_id)
        REFERENCES product_variants(id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 20. Mã giảm giá
CREATE TABLE coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(40) NOT NULL UNIQUE,
    discount_type ENUM('percent', 'fixed') NOT NULL DEFAULT 'fixed',
    discount_value DECIMAL(12,2) NOT NULL,
    min_order_amount DECIMAL(12,0) NOT NULL DEFAULT 0,
    max_uses INT NULL,
    used_count INT NOT NULL DEFAULT 0,
    starts_at DATETIME NOT NULL,
    expires_at DATETIME NOT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 21. Đơn hàng / Hoá đơn
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(30) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    coupon_id INT NULL,
    recipient_name VARCHAR(100) NOT NULL,
    recipient_phone VARCHAR(20) NOT NULL,
    shipping_address VARCHAR(255) NOT NULL,
    shipping_district VARCHAR(100) NOT NULL,
    shipping_province VARCHAR(100) NOT NULL,
    payment_method ENUM('cod', 'online') NOT NULL DEFAULT 'cod',
    payment_status ENUM('unpaid', 'paid', 'refunded') NOT NULL DEFAULT 'unpaid',
    order_status ENUM('pending', 'confirmed', 'shipping', 'delivered', 'cancelled') NOT NULL DEFAULT 'pending',
    subtotal_amount DECIMAL(12,0) NOT NULL,
    shipping_fee DECIMAL(12,0) NOT NULL DEFAULT 0,
    discount_amount DECIMAL(12,0) NOT NULL DEFAULT 0,
    total_amount DECIMAL(12,0) NOT NULL,
    note TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_orders_coupon FOREIGN KEY (coupon_id)
        REFERENCES coupons(id) ON DELETE SET NULL ON UPDATE CASCADE,
    INDEX idx_orders_user_created (user_id, created_at),
    INDEX idx_orders_status_created (order_status, created_at),
    INDEX idx_orders_location (shipping_province, shipping_district)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 22. Chi tiết đơn hàng (Snapshot biến thể lúc mua)
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    variant_id INT NOT NULL,
    product_name VARCHAR(200) NOT NULL,
    variant_name VARCHAR(150) NOT NULL,
    sku VARCHAR(60) NOT NULL,
    unit_price DECIMAL(12,0) NOT NULL,
    quantity INT NOT NULL,
    subtotal DECIMAL(12,0) NOT NULL,
    CONSTRAINT fk_items_order FOREIGN KEY (order_id)
        REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_items_product FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_items_variant FOREIGN KEY (variant_id)
        REFERENCES product_variants(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_order_items_order (order_id),
    INDEX idx_order_items_variant (variant_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 23. Lịch sử thay đổi trạng thái đơn hàng
CREATE TABLE order_status_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    from_status ENUM('pending', 'confirmed', 'shipping', 'delivered', 'cancelled') NULL,
    to_status ENUM('pending', 'confirmed', 'shipping', 'delivered', 'cancelled') NOT NULL,
    changed_by INT NOT NULL,
    note TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_osh_order FOREIGN KEY (order_id)
        REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_osh_user FOREIGN KEY (changed_by)
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_osh_order_created (order_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 24. Nhật ký biến động tồn kho theo biến thể
CREATE TABLE inventory_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    variant_id INT NOT NULL,
    order_id INT NULL,
    change_qty INT NOT NULL,
    reason ENUM('order', 'cancel', 'adjust', 'import') NOT NULL,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_invlog_variant FOREIGN KEY (variant_id)
        REFERENCES product_variants(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_invlog_order FOREIGN KEY (order_id)
        REFERENCES orders(id) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_invlog_user FOREIGN KEY (created_by)
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_invlogs_variant_created (variant_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 25. Đánh giá sản phẩm (1 lần / order_item đã delivered)
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    order_item_id INT NOT NULL UNIQUE,
    rating TINYINT UNSIGNED NOT NULL,
    comment TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_rev_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_rev_product FOREIGN KEY (product_id)
        REFERENCES products(id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_rev_order_item FOREIGN KEY (order_item_id)
        REFERENCES order_items(id) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_reviews_product_created (product_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
