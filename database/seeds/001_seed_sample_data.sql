-- ============================================================
-- Lumea Cosmetics - Seed Sample Data
-- Mật khẩu mặc định của tất cả tài khoản mẫu: password
-- ============================================================

USE cosmetics_db;
SET NAMES utf8mb4;

-- 1. Loại da chuẩn
INSERT INTO skin_types (id, code, name) VALUES
(1, 'oily', 'Da dầu'),
(2, 'dry', 'Da khô'),
(3, 'sensitive', 'Da nhạy cảm'),
(4, 'combination', 'Da hỗn hợp'),
(5, 'normal', 'Da thường');

-- 2. Người dùng (1 Admin + 6 Khách hàng)
INSERT INTO users (id, username, email, password_hash, full_name, phone, role, status) VALUES
(1, 'admin', 'admin@lumea.vn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Quản Trị Viên Lumea', '0901000999', 'admin', 'active'),
(2, 'ngocanh', 'ngocanh@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Nguyễn Ngọc Anh', '0908111222', 'customer', 'active'),
(3, 'minhthu', 'minhthu@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Trần Minh Thư', '0912333444', 'customer', 'active'),
(4, 'hoangnam', 'hoangnam@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Lê Hoàng Nam', '0933555666', 'customer', 'active'),
(5, 'khanhlinh', 'khanhlinh@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Phạm Khánh Linh', '0977888999', 'customer', 'active'),
(6, 'thaovy', 'thaovy@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Võ Thảo Vy', '0988222111', 'customer', 'active'),
(7, 'baotran', 'baotran@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Đặng Bảo Trân', '0944666777', 'customer', 'active');

INSERT INTO admin_profiles (user_id, staff_code, department, admin_level) VALUES
(1, 'ADM-001', 'Quản trị hệ thống', 'super_admin');

INSERT INTO customer_profiles (user_id, skin_type_id, loyalty_points) VALUES
(2, 1, 0),
(3, 3, 0),
(4, 4, 0),
(5, 2, 0),
(6, 1, 0),
(7, 5, 0);

INSERT INTO user_addresses (id, user_id, recipient_name, recipient_phone, address_detail, district, province, is_default) VALUES
(1, 2, 'Nguyễn Ngọc Anh', '0908111222', '120 Nguyễn Trãi, Phường Bến Thành', 'Quận 1', 'TP. Hồ Chí Minh', 1),
(2, 2, 'Nguyễn Ngọc Anh (Công ty)', '0908111222', '273 An Dương Vương, Phường 3', 'Quận 5', 'TP. Hồ Chí Minh', 0),
(3, 3, 'Trần Minh Thư', '0912333444', '45 Lê Lợi, Phường 4', 'Quận Gò Vấp', 'TP. Hồ Chí Minh', 1),
(4, 4, 'Lê Hoàng Nam', '0933555666', '88 Cầu Giấy', 'Quận Cầu Giấy', 'Hà Nội', 1),
(5, 5, 'Phạm Khánh Linh', '0977888999', '19 Trần Phú', 'Quận Hải Châu', 'Đà Nẵng', 1),
(6, 6, 'Võ Thảo Vy', '0988222111', '312 Cách Mạng Tháng 8', 'Quận 3', 'TP. Hồ Chí Minh', 1),
(7, 7, 'Đặng Bảo Trân', '0944666777', '55 Hoàng Diệu', 'Quận Phú Nhuận', 'TP. Hồ Chí Minh', 1);

-- 3. Danh mục 2 cấp
INSERT INTO categories (id, name, slug, sort_order) VALUES
(1, 'Chăm sóc da', 'cham-soc-da', 1),
(2, 'Trang điểm', 'trang-diem', 2),
(3, 'Chăm sóc cơ thể & Tóc', 'cham-soc-co-the-toc', 3),
(4, 'Nước hoa', 'nuoc-hoa', 4);

INSERT INTO subcategories (id, category_id, name, slug, sort_order) VALUES
(1, 1, 'Sữa rửa mặt', 'sua-rua-mat', 1),
(2, 1, 'Nước hoa hồng (Toner)', 'toner', 2),
(3, 1, 'Tinh chất (Serum)', 'serum', 3),
(4, 1, 'Kem dưỡng ẩm', 'kem-duong-am', 4),
(5, 1, 'Kem chống nắng', 'kem-chong-nang', 5),
(6, 2, 'Son môi', 'son-moi', 1),
(7, 2, 'Kem nền & Cushion', 'kem-nen-cushion', 2),
(8, 2, 'Phấn phủ & Má hồng', 'phan-phu-ma-hong', 3),
(9, 2, 'Kẻ mắt & Mascara', 'ke-mat-mascara', 4),
(10, 3, 'Dầu gội & Dầu xả', 'dau-goi-dau-xa', 1),
(11, 3, 'Sữa tắm & Dưỡng thể', 'sua-tam-duong-the', 2),
(12, 3, 'Tẩy tế bào chết', 'tay-te-bao-chet', 3),
(13, 4, 'Nước hoa nữ', 'nuoc-hoa-nu', 1),
(14, 4, 'Nước hoa nam & Unisex', 'nuoc-hoa-nam-unisex', 2);

-- 4. Thương hiệu
INSERT INTO brands (id, name, slug, logo) VALUES
(1, 'La Roche-Posay', 'la-roche-posay', NULL),
(2, 'Skin1004', 'skin1004', NULL),
(3, 'The Ordinary', 'the-ordinary', NULL),
(4, 'CeraVe', 'cerave', NULL),
(5, 'Anessa', 'anessa', NULL),
(6, '3CE', '3ce', NULL),
(7, 'Laneige', 'laneige', NULL),
(8, 'Cocoon', 'cocoon', NULL),
(9, 'Dior', 'dior', NULL),
(10, 'Chanel', 'chanel', NULL);

-- 5. Sản phẩm (min_price = MIN(COALESCE(sale_price, price)) của variant active)
INSERT INTO products (id, subcategory_id, brand_id, name, product_type, min_price, description, ingredients, origin_country, pao_months, is_hidden) VALUES
(1, 1, 1, 'Gel Rửa Mặt Dịu Nhẹ Effaclar Purifying', 'skincare', 395000, 'Gel rửa mặt làm sạch sâu dịu nhẹ dành cho da dầu mụn và nhạy cảm, độ pH 5.5 cân bằng ẩm tự nhiên.', 'Aqua, Sodium Laureth Sulfate, Zinc PCA, Citric Acid', 'Pháp', 12, 0),
(2, 2, 2, 'Nước Cân Bằng Rau Má Centella Soothing Toner', 'skincare', 290000, 'Chiết xuất rau má Madagascar kết hợp PHA giúp làm dịu vùng da kích ứng và cân bằng độ ẩm.', 'Centella Asiatica Extract, Gluconolactone (PHA), Niacinamide', 'Hàn Quốc', 12, 0),
(3, 3, 3, 'Tinh Chất Sáng Da Niacinamide 10% + Zinc 1%', 'skincare', 245000, 'Hỗ trợ kiểm soát dầu thừa, làm mờ vết thâm sau mụn và cải thiện kết cấu bề mặt da.', 'Aqua, Niacinamide, Pentylene Glycol, Zinc PCA', 'Canada', 12, 0),
(4, 4, 4, 'Kem Dưỡng Ẩm Chuyên Sâu Ceramide Cream', 'skincare', 430000, 'Bổ sung 3 loại Ceramide thiết yếu và công nghệ MVE giữ ẩm suốt 24 giờ.', 'Aqua, Glycerin, Ceramide NP, Ceramide AP, Ceramide EOP, Hyaluronic Acid', 'Mỹ', 12, 0),
(5, 5, 5, 'Sữa Chống Nắng Perfect UV Sunscreen Mild Milk', 'skincare', 540000, 'Chống nắng phổ rộng kiềm dầu nhẹ mặt, phù hợp cả làn da nhạy cảm.', 'Zinc Oxide, Titanium Dioxide, Ethylhexyl Triazone, Glycerin', 'Nhật Bản', 12, 0),
(6, 6, 6, 'Son Kem Lì Velvet Lip Tint', 'makeup', 295000, 'Chất son kem lì mịn như nhung, lên màu chuẩn và không gây khô môi.', 'Dimethicone, Cyclopentasiloxane, Polyglyceryl-2 Triisostearate', 'Hàn Quốc', 12, 0),
(7, 7, 7, 'Phấn Nước Neo Cushion Matte', 'makeup', 690000, 'Che phủ mỏng nhẹ tự nhiên, kiềm dầu bền màu lên đến 24 giờ.', 'Aqua, Titanium Dioxide, Niacinamide, Panthenol', 'Hàn Quốc', 12, 0),
(8, 10, 8, 'Nước Dưỡng Tóc Tinh Dầu Bưởi Pomelo Hair Tonic', 'body_hair', 165000, 'Tinh dầu vỏ bưởi Việt Nam kết hợp Vitamin B5 giúp giảm gãy rụng và nuôi dưỡng chân tóc.', 'Citrus Grandis Peel Oil, Xylishine, Panthenol (B5)', 'Việt Nam', 12, 0),
(9, 12, 8, 'Tẩy Da Chết Cơ Thể Cà Phê Đắk Lắk', 'body_hair', 125000, 'Hạt cà phê Đắk Lắk xay mịn cùng bơ ca cao Tiền Giang giúp làm sạch tế bào chết và mịn da.', 'Coffea Arabica Seed Powder, Theobroma Cacao Seed Butter', 'Việt Nam', 6, 0),
(10, 13, 9, 'Nước Hoa Nữ Miss Dior Blooming Bouquet', 'fragrance', 2450000, 'Hương hoa mẫu đơn và hoa hồng Damascus tươi mát, thanh lịch và nữ tính.', 'Alcohol, Parfum, Aqua, Limonene, Linalool', 'Pháp', 36, 0),
(11, 14, 10, 'Nước Hoa Nam Bleu de Chanel Eau de Parfum', 'fragrance', 3150000, 'Hương gỗ thơm lịch lãm kết hợp cam chanh tươi mát và gỗ đàn hương ấm áp.', 'Alcohol, Parfum, Aqua, Limonene, Citronellol', 'Pháp', 36, 0);

-- 6. Biến thể sản phẩm (PRODUCT_VARIANTS)
INSERT INTO product_variants (id, product_id, sku, variant_name, shade_name, shade_hex, volume, price, sale_price, stock, batch_no, expiry_date, is_active) VALUES
(1, 1, 'LRP-EFF-200', 'Chai 200ml', NULL, NULL, '200ml', 420000, 395000, 40, 'B2501A', '2027-08-30', 1),
(2, 1, 'LRP-EFF-400', 'Chai 400ml', NULL, NULL, '400ml', 595000, NULL, 25, 'B2502A', '2027-10-15', 1),
(3, 2, 'S1004-TON-210', 'Chai 210ml', NULL, NULL, '210ml', 315000, 290000, 48, 'K2503', '2027-06-20', 1),
(4, 3, 'TO-NIA-30', 'Lọ 30ml', NULL, NULL, '30ml', 245000, NULL, 65, 'CA2511', '2027-12-01', 1),
(5, 4, 'CRV-CRM-177', 'Tuýp 177ml', NULL, NULL, '177ml', 430000, NULL, 35, 'US2504', '2028-01-15', 1),
(6, 5, 'ANE-MILK-60', 'Chai 60ml', NULL, NULL, '60ml', 580000, 540000, 30, 'JP2505', '2027-09-10', 1),
(7, 6, '3CE-VLT-DAFF', '#Daffodil (Đỏ đất)', 'Daffodil', '#A8383B', '4g', 330000, 295000, 32, 'KR2501', '2027-07-01', 1),
(8, 6, '3CE-VLT-TAUP', '#Taupe (Đỏ nâu gạch)', 'Taupe', '#7C2925', '4g', 330000, 295000, 28, 'KR2502', '2027-07-01', 1),
(9, 6, '3CE-VLT-NEWT', '#Near & Dear (Hồng đào đất)', 'Near & Dear', '#C96D68', '4g', 330000, NULL, 18, 'KR2503', '2027-07-01', 1),
(10, 7, 'LNG-NEO-21N', '21N1 Beige (Da sáng tự nhiên)', '21N1 Beige', '#F2D3B8', '15g', 690000, NULL, 20, 'KR2508', '2027-11-20', 1),
(11, 7, 'LNG-NEO-23N', '23N1 Sand (Da trung bình)', '23N1 Sand', '#E2BA98', '15g', 690000, NULL, 22, 'KR2508', '2027-11-20', 1),
(12, 8, 'CCN-HAIR-140', 'Chai 140ml', NULL, NULL, '140ml', 165000, NULL, 50, 'VN2509', '2027-05-30', 1),
(13, 9, 'CCN-SCRUB-200', 'Hũ 200ml', NULL, NULL, '200ml', 125000, NULL, 60, 'VN2510', '2027-04-15', 1),
(14, 10, 'DIOR-MBB-50', 'Chai 50ml', NULL, NULL, '50ml', 2450000, NULL, 12, 'FR2501', '2029-01-01', 1),
(15, 10, 'DIOR-MBB-100', 'Chai 100ml', NULL, NULL, '100ml', 3550000, NULL, 8, 'FR2502', '2029-01-01', 1),
(16, 11, 'CHN-BDC-50', 'Chai 50ml', NULL, NULL, '50ml', 3150000, NULL, 10, 'FR2505', '2029-03-01', 1),
(17, 11, 'CHN-BDC-100', 'Chai 100ml', NULL, NULL, '100ml', 4250000, NULL, 7, 'FR2506', '2029-03-01', 1);

-- 7. Ảnh sản phẩm (lưu đường dẫn tương đối để gắn vào UI khi code feature/catalog)
INSERT INTO product_images (id, product_id, variant_id, image_path, sort_order, is_primary) VALUES
(1, 1, NULL, 'uploads/products/prod_cleanser.svg', 1, 1),
(2, 2, NULL, 'uploads/products/prod_toner.svg', 1, 1),
(3, 3, NULL, 'uploads/products/prod_serum.svg', 1, 1),
(4, 4, NULL, 'uploads/products/prod_cream.svg', 1, 1),
(5, 5, NULL, 'uploads/products/prod_sunscreen.svg', 1, 1),
(6, 6, 7, 'uploads/products/prod_lipstick.svg', 1, 1),
(7, 6, 8, 'uploads/products/prod_lipstick.svg', 2, 0),
(8, 7, 10, 'uploads/products/prod_cushion.svg', 1, 1),
(9, 8, NULL, 'uploads/products/prod_hair.svg', 1, 1),
(10, 9, NULL, 'uploads/products/prod_cream.svg', 1, 1),
(11, 10, NULL, 'uploads/products/prod_perfume.svg', 1, 1),
(12, 11, NULL, 'uploads/products/prod_perfume.svg', 1, 1);

-- 8. Quan hệ N-N Sản phẩm - Loại da
INSERT INTO product_skin_types (product_id, skin_type_id) VALUES
(1, 1), (1, 3), (1, 4),
(2, 1), (2, 2), (2, 3), (2, 4), (2, 5),
(3, 1), (3, 4), (3, 5),
(4, 2), (4, 3), (4, 5),
(5, 1), (5, 3), (5, 4),
(7, 1), (7, 4),
(9, 1), (9, 2), (9, 4), (9, 5);

-- 9. Bảng EER Subtypes cho từng product_type
INSERT INTO product_skincare_specs (product_id, key_ingredients, spf_rating, usage_time) VALUES
(1, 'Zinc PCA, Nước khoáng La Roche-Posay', NULL, 'Sáng & Tối'),
(2, 'Rau má Madagascar 84%, PHA', NULL, 'Sáng & Tối'),
(3, 'Niacinamide 10%, Zinc PCA 1%', NULL, 'Sáng & Tối'),
(4, '3 Ceramides thiết yếu, Hyaluronic Acid', NULL, 'Sáng & Tối'),
(5, 'Zinc Oxide, Titanium Dioxide', 'SPF 50+ PA++++', 'Ban ngày');

INSERT INTO product_makeup_specs (product_id, finish_type, is_waterproof) VALUES
(6, 'Nhung lì (Velvet Matte)', 0),
(7, 'Bán lì (Semi-Matte)', 1);

INSERT INTO product_fragrance_specs (product_id, concentration, top_notes, heart_notes, base_notes, gender_target) VALUES
(10, 'EDT', 'Cam Bergamot Sicily', 'Hoa mẫu đơn, Hoa hồng Damascus', 'Xạ hương trắng', 'female'),
(11, 'EDP', 'Bưởi, Chanh vàng, Bạc hà', 'Gừng, Nhục đậu khấu, Hoa nhài', 'Gỗ đàn hương, Tuyết tùng, Hổ phách', 'male');

-- 10. Mã giảm giá mẫu
INSERT INTO coupons (id, code, discount_type, discount_value, min_order_amount, max_uses, used_count, starts_at, expires_at, is_active) VALUES
(1, 'LUMEA10', 'percent', 10.00, 300000, 100, 1, '2026-01-01 00:00:00', '2027-12-31 23:59:59', 1),
(2, 'FREESHIP30', 'fixed', 30000.00, 250000, 200, 0, '2026-01-01 00:00:00', '2027-12-31 23:59:59', 1);

-- 11. Đơn hàng mẫu (phục vụ kiểm thử lọc đơn & thống kê Top 5 khách hàng)
INSERT INTO orders (id, order_code, user_id, coupon_id, recipient_name, recipient_phone, shipping_address, shipping_district, shipping_province, payment_method, payment_status, order_status, subtotal_amount, shipping_fee, discount_amount, total_amount, note, created_at) VALUES
(1, 'ORD20261201001', 2, 1, 'Nguyễn Ngọc Anh', '0908111222', '120 Nguyễn Trãi, Phường Bến Thành', 'Quận 1', 'TP. Hồ Chí Minh', 'online', 'paid', 'delivered', 2745000, 0, 274500, 2470500, 'Giao giờ hành chính', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(2, 'ORD20261203002', 4, NULL, 'Lê Hoàng Nam', '0933555666', '88 Cầu Giấy', 'Quận Cầu Giấy', 'Hà Nội', 'cod', 'paid', 'delivered', 3150000, 0, 0, 3150000, NULL, DATE_SUB(NOW(), INTERVAL 8 DAY)),
(3, 'ORD20261205003', 3, NULL, 'Trần Minh Thư', '0912333444', '45 Lê Lợi, Phường 4', 'Quận Gò Vấp', 'TP. Hồ Chí Minh', 'cod', 'paid', 'delivered', 985000, 0, 0, 985000, NULL, DATE_SUB(NOW(), INTERVAL 6 DAY)),
(4, 'ORD20261207004', 5, NULL, 'Phạm Khánh Linh', '0977888999', '19 Trần Phú', 'Quận Hải Châu', 'Đà Nẵng', 'online', 'paid', 'delivered', 690000, 0, 0, 690000, NULL, DATE_SUB(NOW(), INTERVAL 4 DAY)),
(5, 'ORD20261209005', 6, NULL, 'Võ Thảo Vy', '0988222111', '312 Cách Mạng Tháng 8', 'Quận 3', 'TP. Hồ Chí Minh', 'cod', 'paid', 'delivered', 540000, 0, 0, 540000, NULL, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(6, 'ORD20261211006', 7, NULL, 'Đặng Bảo Trân', '0944666777', '55 Hoàng Diệu', 'Quận Phú Nhuận', 'TP. Hồ Chí Minh', 'cod', 'unpaid', 'pending', 295000, 20000, 0, 315000, 'Gọi trước khi giao', DATE_SUB(NOW(), INTERVAL 1 DAY));

INSERT INTO order_items (id, order_id, product_id, variant_id, product_name, variant_name, sku, unit_price, quantity, subtotal) VALUES
(1, 1, 10, 14, 'Nước Hoa Nữ Miss Dior Blooming Bouquet', 'Chai 50ml', 'DIOR-MBB-50', 2450000, 1, 2450000),
(2, 1, 6, 7, 'Son Kem Lì Velvet Lip Tint', '#Daffodil (Đỏ đất)', '3CE-VLT-DAFF', 295000, 1, 295000),
(3, 2, 11, 16, 'Nước Hoa Nam Bleu de Chanel Eau de Parfum', 'Chai 50ml', 'CHN-BDC-50', 3150000, 1, 3150000),
(4, 3, 1, 1, 'Gel Rửa Mặt Dịu Nhẹ Effaclar Purifying', 'Chai 200ml', 'LRP-EFF-200', 395000, 1, 395000),
(5, 3, 6, 8, 'Son Kem Lì Velvet Lip Tint', '#Taupe (Đỏ nâu gạch)', '3CE-VLT-TAUP', 295000, 2, 590000),
(6, 4, 7, 10, 'Phấn Nước Neo Cushion Matte', '21N1 Beige (Da sáng tự nhiên)', 'LNG-NEO-21N', 690000, 1, 690000),
(7, 5, 5, 6, 'Sữa Chống Nắng Perfect UV Sunscreen Mild Milk', 'Chai 60ml', 'ANE-MILK-60', 540000, 1, 540000),
(8, 6, 6, 7, 'Son Kem Lì Velvet Lip Tint', '#Daffodil (Đỏ đất)', '3CE-VLT-DAFF', 295000, 1, 295000);

INSERT INTO order_status_history (order_id, from_status, to_status, changed_by, note) VALUES
(1, NULL, 'pending', 2, 'Khách đặt hàng'),
(1, 'pending', 'confirmed', 1, 'Xác nhận đơn'),
(1, 'confirmed', 'shipping', 1, 'Bàn giao đơn vị vận chuyển'),
(1, 'shipping', 'delivered', 1, 'Giao thành công'),
(2, NULL, 'pending', 4, 'Khách đặt hàng'),
(2, 'pending', 'delivered', 1, 'Hoàn tất giao hàng'),
(6, NULL, 'pending', 7, 'Khách đặt hàng');

INSERT INTO inventory_logs (variant_id, order_id, change_qty, reason, created_by) VALUES
(14, 1, -1, 'order', 2),
(7, 1, -1, 'order', 2),
(16, 2, -1, 'order', 4),
(1, 3, -1, 'order', 3),
(8, 3, -2, 'order', 3),
(10, 4, -1, 'order', 5),
(6, 5, -1, 'order', 6),
(7, 6, -1, 'order', 7);

INSERT INTO reviews (user_id, product_id, order_item_id, rating, comment) VALUES
(2, 10, 1, 5, 'Mùi hương nhẹ nhàng, lưu hương tốt cả ngày.'),
(3, 1, 4, 5, 'Rửa mặt sạch dịu nhẹ, không bị căng da.');
