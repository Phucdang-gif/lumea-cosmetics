# Lumea Cosmetics — Website Bán Mỹ Phẩm Trực Tuyến (PHP Thuần + MySQL)

Đồ án học phần **Lập trình web và ứng dụng nâng cao** (Khoa CNTT - ĐH Sài Gòn).

## 1. Hướng dẫn cài đặt trên XAMPP (Windows)

1. Đặt thư mục dự án tại `E:\xampp\htdocs\phpweb` (hoặc `C:\xampp\htdocs\phpweb`).
2. Sao chép `.env.example` thành `.env` và chỉnh thông tin kết nối MySQL nếu cần (`config/database.php` tự động nạp từ `.env`).
3. Mở **XAMPP Control Panel**, khởi động **Apache** và **MySQL**.
4. Truy cập `http://localhost/phpweb/index.php`.

## 2. Cấu trúc thư mục

- `config/` — Cấu hình `.env`, `app.php` (autoload `App\`), `database.php` (PDO)
- `src/` — Tầng `Services/` và `Helpers/` (OOP)
- `database/` — `migrations/` và `seeds/`
- `includes/`, `admin/`, `api/`, `assets/`, `uploads/`, `docs/`

## 3. Quy trình nhánh Git

- `main`: Bộ khung khởi tạo (setup) sạch
- `feature/*`: Phát triển từng tính năng/service trên nhánh riêng rồi merge vào `main`
