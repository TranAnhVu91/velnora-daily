<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## VELNORA DAILY Storefront (đã chuyển vào Laravel)

Giao diện storefront VELNORA DAILY hiện tại được phục vụ tại route `/`:

- `routes/web.php` — route `/` trả về Blade view `velnora`.
- `resources/views/velnora.blade.php` — toàn bộ giao diện/chức năng frontend
  (hash routing `#/...`). Catalog đã nối Product API thật (`/api/v1`):
  Homepage/PLP/PDP/quick view/search/menu đọc sản phẩm, danh mục, bộ sưu tập,
  màu/size từ API; PDP tải chi tiết theo slug (SKU/giá/tồn theo biến thể,
  đánh giá đã duyệt, sản phẩm liên quan, meta/JSON-LD theo sản phẩm thật).
  Giỏ hàng đã nối Cart API thật (guest token server cấp, mã giảm từ bảng
  `coupons`, tổng tiền server tính — xem `docs/api/cart-module.md`);
  localStorage chỉ giữ guest token + token đăng nhập. Wishlist đã nối
  Wishlist API thật (guest dùng chung token với giỏ, đăng nhập gộp vào tài
  khoản, đồng bộ mọi thiết bị — xem `docs/api/wishlist-module.md`).
  Giỏ/mã giảm/wishlist localStorage cũ được migrate lên API một lần rồi xoá. API lỗi hiển thị error state + nút thử
  lại, không dùng mock thay thế. Authentication + Customer đã nối API thật
  (đăng ký/đăng nhập email hoặc số điện thoại, quên/đặt lại/đổi mật khẩu,
  hồ sơ, sổ địa chỉ, lịch sử đơn, merge giỏ + wishlist guest khi đăng
  nhập/đăng ký — xem `docs/api/auth-customer-module.md`); chưa bắt buộc
  xác minh email để mua hàng. Order/Checkout đã nối API thật: đặt hàng
  guest/customer từ giỏ (reserve tồn, snapshot, coupon đúng một lần,
  idempotency chống đặt trùng), COD/chuyển khoản VietQR VPBank chờ Admin
  đối soát (không cổng thanh toán thẻ), tra cứu + hủy đơn guest, admin chuyển trạng
  thái theo RBAC — xem `docs/api/order-checkout-module.md`. Đánh giá sản
  phẩm đã nối Review API thật: chỉ khách đã mua và nhận hàng mới viết được,
  chờ kiểm duyệt mới hiển thị, PDP có tổng hợp/phân bố sao + hữu ích,
  Account có tab Đánh giá của tôi — xem `docs/api/review-module.md`.
  Admin tại `/admin`: đăng nhập quản trị riêng (chỉ nhân sự có
  `dashboard.view`), layout/sidebar theo quyền, audit đăng nhập/đăng xuất
  (Giai đoạn 1); Dashboard Giai đoạn 2 thống kê số liệu thật từ MySQL
  (doanh thu ròng chỉ ghi nhận đơn đã giao/hoàn tất, trừ hoàn tiền completed,
  không cộng phí giao; quyền riêng `dashboard.view_revenue`), biểu đồ SVG,
  bộ lọc thời gian Asia/Ho_Chi_Minh — xem `docs/admin/phase-1-foundation.md`,
  `docs/admin/phase-2-dashboard.md`, quản lý sản phẩm Giai đoạn 3 (danh sách/lọc/bulk/xuất CSV,
  form biến thể + hình ảnh) `docs/admin/phase-3-product-management.md`, quản lý catalog Giai đoạn 4
  (danh mục cây/thương hiệu/màu/size/bộ sưu tập, chặn xóa khi đang dùng)
  `docs/admin/phase-4-catalog-management.md`, quản lý tồn kho Giai đoạn 5
  (tổng quan/cảnh báo/chi tiết SKU/sổ cái/nhập-xuất-điều chỉnh-chuyển kho/kho hàng)
  `docs/admin/phase-5-inventory-management.md`, quản lý đơn hàng Giai đoạn 6
  (đơn hàng/thanh toán/vận chuyển/mã giảm giá/kiểm duyệt đánh giá, ghi nhận
  tiền + hoàn tiền thủ công, cập nhật vận đơn đồng bộ máy trạng thái đơn)
  `docs/admin/phase-6-order-management.md`, quản lý khách hàng Giai đoạn 7
  (danh sách/thống kê/chi tiêu ròng/chi tiết/sửa/khóa/xóa mềm/reset mật khẩu/
  ghi chú nội bộ/xuất CSV) `docs/admin/phase-7-customer-management.md`,
  nhân viên & phân quyền Giai đoạn 8 (nhân viên/vai trò/ma trận quyền/tài
  khoản/hồ sơ cá nhân, chống tự nâng quyền, bảo vệ Super Admin cuối cùng)
  `docs/admin/phase-8-staff-rbac.md`, quản lý hệ thống Giai đoạn 9
  (thông báo suy ra từ dữ liệu thật/nhật ký kiểm toán che nhạy cảm/báo cáo
  doanh thu-đơn-sản phẩm-tồn kho/cài đặt allowlist/banner-trang-newsletter)
  `docs/admin/phase-9-system-management.md`, kiểm thử cuối Giai đoạn 10
  (tích hợp end-to-end, bảo mật, responsive/accessibility, hiệu năng;
  sửa lỗi trùng tên hàm `fieldErr` làm sập form thêm sản phẩm và N+1
  danh sách sản phẩm; 193 test PASS, checklist production)
  `docs/admin/phase-10-final-testing.md` và audit `docs/admin/00-audit.md`.
  **Admin hoàn chỉnh 10 giai đoạn**: 251 API routes, RBAC 34 permissions/
  7 roles, mọi số liệu lấy thật từ MySQL qua API, menu/nút theo quyền và
  backend kiểm tra độc lập, audit thao tác nhạy cảm. Trước production cần
  mailer thật, cổng thanh toán/đơn vị vận chuyển thật, storage/CDN, cân
  nhắc cookie HttpOnly, đổi/xóa tài khoản seed dev, CORS/HTTPS/backup và
  chốt thông tin chính thức — checklist đầy đủ ở
  `docs/admin/phase-10-final-testing.md` mục 7.
- `public/assets/` — ảnh sản phẩm, bộ sưu tập và logo.
- `docs-velnora-prototype.md` — tài liệu kiến trúc của bản prototype gốc.

Chạy local:

```sh
php artisan serve
# mở http://127.0.0.1:8000
```

Lưu ý: checkout tạo đơn thật (COD khi nhận hàng hoặc chuyển khoản
VietQR VPBank — QR động đúng số tiền + mã đơn ở trang xác nhận, Admin
đối soát rồi ghi nhận đã thanh toán; chưa kết nối cổng thanh toán thẻ,
email xác nhận tự động chưa gửi); mã giảm lấy từ
database (`WELCOME10`…), mã mẫu cũ `VELNORA10` không còn hiệu lực. Phí giao
là mức dự kiến từ `shipping_methods`, chưa phải chính sách chính thức. 4 bộ sưu tập seed đã đồng bộ
với thương hiệu đã chốt (Everyday Essentials, Minimalist Office, Casual
Elegance, Timeless Collection); `CollectionSeeder` tự chuyển đổi database
dev cũ từ 5 collections seed trước đây (ánh xạ pivot, gỡ "Bộ Sưu Tập
Mới") mà không xóa sản phẩm/đơn/giỏ. "New Arrivals" lấy theo
`published_at` mới nhất; "Best Sellers"/sắp xếp bán chạy dùng
`is_featured` + đánh giá thật làm tiêu chí thay thế vì API chưa có số đã bán.

## Database

Thiết kế cơ sở dữ liệu MySQL 8 cho VELNORA DAILY (47 bảng, 13 module:
tài khoản, catalog, biến thể màu/size, tồn kho 3 lớp, giỏ hàng/wishlist,
đơn hàng, thanh toán, vận chuyển, khuyến mãi, RBAC, đánh giá, nội dung,
audit) được tài liệu hoá tại
[`docs/database/README.md`](docs/database/README.md), gồm phân tích nghiệp
vụ, kiến trúc, ERD Mermaid, data dictionary, quan hệ khóa ngoại,
index/hiệu năng, migrations/models/services
(`07-migrations-models.md`), seeders/kiểm thử (`08-seeders-testing.md`) và
hướng dẫn triển khai (tạo database/user, `.env` mẫu, migration, seed,
kiểm thử, rollback). Đã triển khai thật: 14 migration domain (47 bảng),
44 models, `InventoryService`/`OrderService`/`PaymentService`.

## Seed dữ liệu (Models + Services + Seeders)

Chạy trên MySQL đã cấu hình trong `.env`:

```sh
php artisan migrate:fresh --seed
php artisan db:seed   # chạy lại được: seeders idempotent, không trùng dữ liệu chính
```

Seed gồm: RBAC (7 roles/23 permissions), đúng 1 Super Admin
(`admin@example.com`) + 20 khách tiếng Việt, 10 danh mục, 3 thương hiệu
(VELNORA DAILY + 2 thương hiệu hư cấu), 10 màu, 5 size XS–XL,
4 bộ sưu tập thương hiệu, 30 sản phẩm nữ (204 biến thể SKU dạng
`[MÃ SP]-[MÃ MÀU]-[SIZE]`, 120 ảnh asset thật trong `public/assets`),
tồn kho qua `InventoryService` (cao/thấp/hết/giữ chỗ + sổ cái),
4 phương thức thanh toán + 3 vận chuyển dự kiến (chưa tích hợp thật),
5 mã giảm (`WELCOME10`, `NEWUSER50`, `FASHION15`, `SUMMER20`,
`FREESHIP` — thay bộ mã cũ gồm `VELNORA10`; storefront áp mã qua Cart
API từ database), 10 đơn `ORD-202612-0001..0010` đủ trạng thái
pending/confirmed/processing/shipping/delivered/cancelled tạo qua
`OrderService`, 24 đánh giá, giỏ hàng/wishlist mẫu, 4 banner, 5 trang
dự thảo chờ phê duyệt, newsletter và settings không bí mật.

Seeder idempotent (seed lại không tạo thêm/ghi đè giao dịch hay mật
khẩu admin) và bị chặn khi `APP_ENV=production` trừ khi đặt cờ xác
nhận `SEED_ALLOW_PRODUCTION=true`. Chi tiết từng seeder, số lượng
kiểm chứng và truy vấn kiểm tra: `docs/database/08-seeders-testing.md`.

### Tài khoản seed dev (chỉ dùng local)

| Vai trò | Email |
|---|---|
| Super Admin | admin@example.com |
| Khách mẫu | khach01@example.com … khach20@example.com |

Mật khẩu lấy từ biến môi trường `SEED_ADMIN_PASSWORD` /
`SEED_CUSTOMER_PASSWORD` (xem placeholder dev trong `.env.example`),
lưu dạng hash, không ghi đè khi seed lại. Bắt buộc đổi/xóa tài khoản
mẫu trước khi lên production.

## Kiểm thử

Test tự động chạy trên MySQL thật trong database riêng
`fashion_store_test` (cấu hình ở `phpunit.xml`; host/user/password kế thừa
`.env`, không hardcode secret), không đụng dữ liệu seed dev ở
`fashion_store`. Tạo DB test một lần và cấp quyền cho user ứng dụng
(xem `docs/database/README.md` mục K.2), sau đó:

```sh
php artisan test
```

Kết quả gần nhất: **174 test passed (5907 assertions)** — seed
chính xác/idempotent/guard production/factories, biến thể/SKU, giỏ hàng,
snapshot đơn, tồn kho 3 lớp + sổ cái, webhook idempotent, coupon, RBAC,
Product/Inventory/Cart/Auth-Customer/Order-Checkout/Wishlist/Review/Admin-Foundation/Admin-Dashboard/Admin-Product-Management/Admin-Catalog-Management/Admin-Inventory-Management/Admin-Order-Management API,
`GET /` 200. Chi tiết
seed ở `docs/database/08-seeders-testing.md`, API ở `docs/api/`.
