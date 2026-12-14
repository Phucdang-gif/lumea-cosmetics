-- ============================================================
-- Lumea Cosmetics - Schema Refinement Migration (002)
-- Muc tieu:
--   1. Dong bo product_type giua categories va products (Composite FK)
--   2. Them ward (phuong/xa) cho user_addresses va orders
--   3. Them bang coupon_usages (chong dung trung ma giam gia)
--   4. Them rating_avg, review_count, sold_count (denormalize) cho products
--   5. Bo sung composite index phuc vu bo loc nang cao
-- ============================================================

USE cosmetics_db;
SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- 1. Dong bo product_type tren categories & Composite FK tu products
-- ------------------------------------------------------------
ALTER TABLE categories
    ADD COLUMN product_type ENUM('skincare', 'makeup', 'fragrance', 'hair', 'body', 'tools') NULL AFTER level;

-- Backfill du lieu categories neu DB da duoc seed tu truoc (L1 -> L2 -> L3)
UPDATE categories
SET product_type = CASE slug
    WHEN 'cham-soc-da-mat'   THEN 'skincare'
    WHEN 'trang-diem'        THEN 'makeup'
    WHEN 'cham-soc-co-the'   THEN 'body'
    WHEN 'cham-soc-toc'      THEN 'hair'
    WHEN 'nuoc-hoa'          THEN 'fragrance'
    WHEN 'dung-cu-phu-kien'  THEN 'tools'
    ELSE product_type
END
WHERE level = 1 AND product_type IS NULL;

UPDATE categories c2
INNER JOIN categories c1 ON c2.parent_id = c1.id
SET c2.product_type = c1.product_type
WHERE c2.level = 2 AND c2.product_type IS NULL;

UPDATE categories c3
INNER JOIN categories c2 ON c3.parent_id = c2.id
SET c3.product_type = c2.product_type
WHERE c3.level = 3 AND c3.product_type IS NULL;

ALTER TABLE categories
    MODIFY COLUMN product_type ENUM('skincare', 'makeup', 'fragrance', 'hair', 'body', 'tools') NOT NULL,
    ADD UNIQUE KEY uq_categories_id_type (id, product_type);

ALTER TABLE products
    DROP FOREIGN KEY fk_prod_cat,
    ADD INDEX idx_products_cat_type (category_id, product_type),
    ADD CONSTRAINT fk_prod_cat_type FOREIGN KEY (category_id, product_type)
        REFERENCES categories(id, product_type) ON DELETE RESTRICT ON UPDATE CASCADE;

-- ------------------------------------------------------------
-- 2. Them ward (phuong/xa) cho user_addresses va orders
-- ------------------------------------------------------------
ALTER TABLE user_addresses
    ADD COLUMN ward VARCHAR(100) NULL AFTER address_detail;

ALTER TABLE orders
    ADD COLUMN shipping_ward VARCHAR(100) NULL AFTER shipping_address;

-- ------------------------------------------------------------
-- 3. Them bang coupon_usages (1 user dung toi da 1 lan / ma)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS coupon_usages;

CREATE TABLE coupon_usages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    coupon_id INT NOT NULL,
    user_id INT NOT NULL,
    order_id INT NOT NULL,
    used_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_coupon_usage_user (coupon_id, user_id),
    UNIQUE KEY uq_coupon_usage_order (order_id),
    CONSTRAINT fk_cu_coupon FOREIGN KEY (coupon_id)
        REFERENCES coupons(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_cu_user FOREIGN KEY (user_id)
        REFERENCES users(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_cu_order FOREIGN KEY (order_id)
        REFERENCES orders(id) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_cu_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Backfill lich su dung ma giam gia tu cac don hang da co (neu co)
INSERT IGNORE INTO coupon_usages (coupon_id, user_id, order_id, used_at)
SELECT coupon_id, user_id, id, created_at
FROM orders
WHERE coupon_id IS NOT NULL;

-- ------------------------------------------------------------
-- 4. Denormalize rating_avg, review_count, sold_count tren products
-- ------------------------------------------------------------
ALTER TABLE products
    ADD COLUMN rating_avg DECIMAL(3,2) NOT NULL DEFAULT 0.00 AFTER is_hidden,
    ADD COLUMN review_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER rating_avg,
    ADD COLUMN sold_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER review_count;

-- Backfill thong ke danh gia tu reviews (neu co)
UPDATE products p
INNER JOIN (
    SELECT product_id, ROUND(AVG(rating), 2) AS avg_rating, COUNT(*) AS cnt
    FROM reviews
    GROUP BY product_id
) r ON r.product_id = p.id
SET p.rating_avg = r.avg_rating,
    p.review_count = r.cnt;

-- Backfill so luong da ban tu cac don da giao thanh cong (neu co)
UPDATE products p
INNER JOIN (
    SELECT oi.product_id, SUM(oi.quantity) AS total_sold
    FROM order_items oi
    INNER JOIN orders o ON o.id = oi.order_id
    WHERE o.order_status = 'delivered'
    GROUP BY oi.product_id
) s ON s.product_id = p.id
SET p.sold_count = s.total_sold;

-- ------------------------------------------------------------
-- 5. Bo sung composite index phuc vu bo loc nang cao
-- ------------------------------------------------------------
ALTER TABLE products
    ADD INDEX idx_products_cat_brand_hidden (category_id, brand_id, is_hidden);
