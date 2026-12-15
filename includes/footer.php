<?php

declare(strict_types=1);

use App\Helpers\FormatHelper;
?>
    </main>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-brand">
                <a href="<?= FormatHelper::e(app_url('index.php')) ?>" class="brand-logo footer-logo">
                    <span class="brand-mark">L</span>
                    <span class="brand-text">
                        <strong>Lumea</strong>
                        <small>Cosmetics</small>
                    </span>
                </a>
                <p class="footer-desc">
                    Cửa hàng mỹ phẩm chính hãng chọn lọc theo từng tình trạng da, tóc, môi và cơ thể. Minh bạch bảng thành phần, số lô và hạn sử dụng trên từng biến thể.
                </p>
            </div>

            <div>
                <h3 class="footer-title">Ngành hàng</h3>
                <ul class="footer-links">
                    <li><a href="<?= FormatHelper::e(app_url('category.php?category_id=1')) ?>">Chăm sóc da mặt</a></li>
                    <li><a href="<?= FormatHelper::e(app_url('category.php?category_id=2')) ?>">Trang điểm</a></li>
                    <li><a href="<?= FormatHelper::e(app_url('category.php?category_id=3')) ?>">Chăm sóc cơ thể</a></li>
                    <li><a href="<?= FormatHelper::e(app_url('category.php?category_id=4')) ?>">Chăm sóc tóc</a></li>
                    <li><a href="<?= FormatHelper::e(app_url('category.php?category_id=5')) ?>">Nước hoa</a></li>
                    <li><a href="<?= FormatHelper::e(app_url('category.php?category_id=6')) ?>">Dụng cụ &amp; Phụ kiện</a></li>
                </ul>
            </div>

            <div>
                <h3 class="footer-title">Khám phá</h3>
                <ul class="footer-links">
                    <li><a href="<?= FormatHelper::e(app_url('category.php?sort=bestseller')) ?>">Sản phẩm bán chạy</a></li>
                    <li><a href="<?= FormatHelper::e(app_url('category.php?sort=rating')) ?>">Đánh giá cao nhất</a></li>
                    <li><a href="<?= FormatHelper::e(app_url('routine_quiz.php')) ?>">Tư vấn chọn mỹ phẩm</a></li>
                </ul>
            </div>

            <div>
                <h3 class="footer-title">Hỗ trợ khách hàng</h3>
                <ul class="footer-links footer-meta">
                    <li>Hotline: 1900 6868 (08:30 – 21:30)</li>
                    <li>Email: care@lumea.vn</li>
                    <li>273 An Dương Vương, Quận 5, TP.HCM</li>
                </ul>
            </div>
        </div>
        <div class="container footer-bottom">
            <span>&copy; <?= date('Y') ?> <?= FormatHelper::e(APP_NAME) ?>. Đồ án Lập trình Web &amp; Ứng dụng nâng cao.</span>
            <span>PHP OOP &amp; MySQL UTF-8</span>
        </div>
    </footer>

    <script src="<?= FormatHelper::e(app_url('assets/js/catalog.js')) ?>" defer></script>
    <script src="<?= FormatHelper::e(app_url('assets/js/cart.js')) ?>" defer></script>
</body>
</html>
