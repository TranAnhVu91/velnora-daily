# Giai đoạn 1 – Admin Foundation

Trạng thái: đã triển khai + kiểm thử, chờ xác nhận trước Giai đoạn 2 (Dashboard dữ liệu thật).
Audit trước triển khai: `docs/admin/00-audit.md`.

## Truy cập
- Giao diện: `GET /admin` và `GET /admin/login` (Blade `resources/views/admin/app.blade.php`, JS hash routing nội bộ `#/dashboard`, `#/orders`, …).
- Đăng nhập bằng tài khoản nhân sự active có permission `dashboard.view` (Super Admin, Admin, Product/Order/Inventory Manager, Customer Support theo seed). Customer bị chặn ở cả giao diện lẫn API.
- Token admin lưu riêng key `velnora_admin_token`, tách khỏi token storefront.

## Design System Admin
- Premium Minimalist: Ivory `#F7F4EF`, Beige `#E5DDD2`, Taupe `#B6A697`, Charcoal `#393630`, Black `#171717`, White; trạng thái Success/Warning/Danger có tương phản rõ.
- Font Be Vietnam Pro (nội dung) + Playfair Display (tiêu đề) — dùng lại font hiện có, không thêm font/package.
- Layout: sidebar nhóm menu (Tổng quan / Kinh doanh / Sản phẩm / Quản lý / Báo cáo / Hệ thống), header breadcrumb + tìm chức năng + thông báo + avatar/tên/vai trò + dropdown tài khoản, toast, modal xác nhận, skeleton/loading, empty/error state.
- Responsive: desktop sidebar cố định 264px; tablet ≤1024px sidebar thu gọn icon; mobile ≤768px sidebar drawer + overlay + hamburger.
- Menu chỉ hiển thị mục người dùng có permission tương ứng (lấy từ `/admin/me`); mục chưa triển khai hiển thị trạng thái "Sẽ triển khai ở Giai đoạn X", không có số liệu giả. Dashboard số liệu thật ở Giai đoạn 2. Hồ sơ cá nhân hiển thị dữ liệu thật của phiên đăng nhập. Tìm kiếm lọc menu theo tên chức năng. Thông báo là empty state trung thực (hệ thống thông báo ở Giai đoạn 9).

## API bổ sung
Response chuẩn `{success, message, data, meta}`; lỗi `{success:false, message, errors}`.

### POST /api/v1/admin/auth/login
- Auth: công khai, rate limit 5/phút (limiter `login`).
- Body: `login` (email hoặc số điện thoại), `password`, `remember` (bool, token 30 ngày thay vì 7).
- 200: `{token, token_type:"Bearer", expires_at, user:{id,name,email,phone,status,roles,permissions,profile,...}}`.
- 401 sai thông tin đăng nhập (thông điệp chung), 403 tài khoản khóa hoặc không có `dashboard.view` (không cấp token), 422 validation, 429 quá nhanh.
- Audit: `admin.login` khi thành công, `admin.login_denied` khi đúng mật khẩu nhưng thiếu quyền. Không ghi mật khẩu/token vào log.

### GET /api/v1/admin/me
- Auth: Bearer Sanctum + tài khoản active + middleware `admin.access` (`dashboard.view`).
- 200: user + roles + permissions hiệu lực. 401 chưa đăng nhập/token hết hạn/thu hồi, 403 thiếu quyền.

### POST /api/v1/admin/auth/logout
- Auth: Bearer Sanctum + active. Thu hồi token đang dùng, audit `admin.logout` (nếu có `dashboard.view`). 200.

## RBAC
- Thêm permission `dashboard.view` vào `RolePermissionSeeder` (tổng 30 permissions/7 roles), gán cho mọi role nhân sự, không gán Customer. Không đổi schema; seed lại idempotent:
  `php artisan db:seed --class=RolePermissionSeeder`
- Quyền luôn kiểm tra ở backend từ DB; frontend chỉ ẩn/hiện menu. API module cũ giữ nguyên Policy riêng (nhân viên có quyền module nhưng thiếu `dashboard.view` vẫn gọi được API module của mình, nhưng không vào được giao diện Admin).

## Kiểm thử
- `tests/Feature/Api/AdminFoundationTest.php`: 8 test — trang /admin + storefront không vỡ, guest 401, customer đúng mật khẩu 403 không cấp token + audit, nhân viên thiếu quyền 403 nhưng API module riêng vẫn chạy, đăng nhập/me/đăng xuất + audit + token thu hồi 401, sai mật khẩu/tài khoản khóa, token hết hạn 401, seed roles có/không `dashboard.view`.
- Probe HTTP + jsdom trên server dev: đăng nhập Order Manager → menu ẩn đúng mục ngoài quyền (không thấy Sản phẩm/Nhân viên), tìm chức năng lọc menu, placeholder đúng giai đoạn, hồ sơ dữ liệu thật, modal đăng xuất → về login + token bị xóa, console không lỗi JS. Dữ liệu probe đã dọn.
- Sửa kèm: API guest thiếu header `Accept: application/json` trước đây trả 500, nay trả 401 chuẩn (`redirectGuestsTo` trong `bootstrap/app.php`).

## Giới hạn còn tồn tại
- Chưa có Dashboard số liệu (Giai đoạn 2), chưa có UI quản lý từng module (Giai đoạn 3–9), thông báo chưa có dữ liệu thật.
- Token localStorage có giới hạn XSS; production cân nhắc cookie HttpOnly.
- Chưa kiểm chứng tràn ngang bằng Chromium thật (môi trường không có); đã kiểm chứng jsdom + CSS responsive theo breakpoint.
- Tài khoản seed development phải đổi/xóa trước production.
