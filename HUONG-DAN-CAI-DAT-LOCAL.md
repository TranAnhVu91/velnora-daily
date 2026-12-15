# VELNORA DAILY — Hướng dẫn cài đặt chạy local

Bản source này đã gồm các cập nhật mới nhất: chuyển khoản VietQR VPBank, sửa nút Quick View, Hero tiếng Việt, thông tin liên hệ chính thức (không hotline), section Câu chuyện, tên bộ sưu tập tiếng Việt và hover preview mega menu.

## 1. Yêu cầu

- PHP 8.3 trở lên (kèm các extension mặc định của Laravel: mbstring, xml, curl, zip, gd, intl, pdo_mysql…)
- Composer 2.x
- MySQL 8.x

## 2. Giải nén

Nếu tải các file `VELNORA-FINAL-01-...zip`, `02`, `03`…: giải nén **tất cả vào cùng một thư mục**. Các phần sẽ tự ghép thành một thư mục `velnora-daily` hoàn chỉnh (phần 01 là source code + hướng dẫn này, các phần sau là hình ảnh).

## 3. Tạo database

Tạo database tên `fashion_store`, charset `utf8mb4`, collation `utf8mb4_unicode_ci`. Ví dụ trong MySQL:

```sql
CREATE DATABASE fashion_store CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

## 4. Cấu hình .env

Trong thư mục `velnora-daily`, chép `.env.example` thành `.env` rồi điền:

```env
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=fashion_store
DB_USERNAME=root
DB_PASSWORD=<mật khẩu MySQL của bạn>
CORS_ALLOWED_ORIGINS=http://127.0.0.1:8000,http://localhost:8000
SEED_ADMIN_PASSWORD=<tự đặt mật khẩu Admin>
SEED_CUSTOMER_PASSWORD=<tự đặt mật khẩu khách mẫu>
```

Thông tin chuyển khoản VPBank của shop đã có sẵn trong `.env.example` (biến `BANK_TRANSFER_*`), không cần sửa để chạy local.

## 5. Cài đặt và chạy

Chạy lần lượt trong thư mục `velnora-daily`:

```bash
composer install
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000
```

Sau đó mở:

- Storefront: http://127.0.0.1:8000/
- Admin: http://127.0.0.1:8000/admin/login — email `admin@example.com`, mật khẩu là `SEED_ADMIN_PASSWORD` bạn đã đặt ở bước 4.

## 6. Nếu đã có bản local cũ và muốn giữ dữ liệu

Chỉ chép đè code mới lên thư mục cũ, **không chép đè `.env`**, rồi chạy:

```bash
php artisan config:clear
php artisan view:clear
```

Không chạy lại `migrate --seed` (sẽ không cần thiết và tránh đụng dữ liệu hiện có). Khởi động lại `php artisan serve` và tải lại trang.

## 7. Lưu ý quan trọng

- Dữ liệu seed (sản phẩm, giá, tồn kho, coupon, khách hàng, đơn hàng) là **dữ liệu mẫu** để chạy thử, chưa phải dữ liệu vận hành thật.
- Tài khoản seed (`admin@example.com` và khách mẫu) phải **đổi mật khẩu hoặc xóa trước khi đưa lên production**.
- Chuyển khoản VietQR: khách chuyển khoản theo QR/nội dung của từng đơn, shop **đối soát thủ công** trong Admin rồi ghi nhận đã thanh toán; chưa có webhook tự động.
- Gói source không chứa `.env` thật hay mật khẩu vận hành; bạn tự điền ở bước 4.
