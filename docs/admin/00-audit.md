# Audit trước Giai đoạn 1 – Admin Foundation (14/12/2026)

## 1. Công nghệ hiện tại
- Laravel Framework 13.46.0, PHP 8.3.6, MySQL 8 (dev `fashion_store`, test `fashion_store_test`), Eloquent ORM.
- API REST `/api/v1`, Laravel Sanctum 4.5 (personal access token, mặc định 7 ngày, remember 30 ngày).
- Frontend storefront: Blade một view lớn `resources/views/velnora.blade.php` + JavaScript thuần + hash routing, ảnh tĩnh `public/assets/`. Không React/Vue, không build step bắt buộc (Vite có sẵn nhưng storefront không phụ thuộc). Admin tiếp tục Blade + JS thuần, không thêm font/package.
- Font hiện có: Be Vietnam Pro + Playfair Display (Google Fonts). Admin dùng lại hai font này.
- Response API thống nhất `{success, message, data, meta}` / lỗi `{success:false, message, errors}`, exception handler chuẩn hóa trong `bootstrap/app.php`, rate limiter trong `AppServiceProvider`, middleware `active.user` chặn tài khoản khóa.

## 2. Cấu trúc Frontend
- Chỉ có storefront khách hàng; **chưa có giao diện Admin**, chưa có route `/admin`.
- Auth state storefront: token Sanctum lưu localStorage, `/auth/me` trả roles + permissions thật.
- Thành phần tái sử dụng: logo `public/assets/logo-*.png`, font, quy ước fetch API cùng origin, toast/loading/error pattern của storefront.

## 3. Cấu trúc Backend
- MVC + Service Layer (`app/Services`, `app/Services/Api`), Form Requests, API Resources, Policies (Product/Brand/Category/Collection/Inventory/Warehouse/Order/ProductReview), middleware `EnsureActiveUser`.
- Controllers Admin API đã có: Product, ProductVariant, ProductImage, Category, Brand, Collection, Inventory, InventoryTransaction, Warehouse, Order, Review.
- Audit: bảng `activity_logs` append-only đã dùng cho checkout idempotency, chuyển trạng thái đơn, kiểm duyệt review, lượt hữu ích.

## 4. Database hiện tại (57 bảng)
users, customer_profiles, customer_addresses, roles, permissions, role_has_permissions, model_has_roles, model_has_permissions, categories, brands, collections, collection_products, product_categories, colors, sizes, products, product_variants, product_images, warehouses, inventory, inventory_transactions, carts, cart_items, wishlists, wishlist_items, coupons, coupon_usages, payment_methods, shipping_methods, orders, order_items, order_addresses, order_notes, order_status_histories, payments, payment_transactions, refunds, shipments, shipment_histories, product_promotions, product_reviews, product_review_images, banners, pages, newsletters, settings, activity_logs, personal_access_tokens + bảng hệ thống Laravel.
- Tồn kho 3 lớp on_hand/reserved/available theo variant × warehouse, sổ cái bất biến.
- Đơn hàng có snapshot item/địa chỉ, trạng thái đơn/thanh toán/vận chuyển tách riêng.
- **Chưa có**: bảng notifications riêng, bảng idempotency_keys, cột lý do kiểm duyệt review (đang lưu activity_logs).

## 5. API đã có (147 routes, trong đó 82 route admin)
- Auth/Customer: register, login email/phone, me, logout, change/forgot/reset password, hồ sơ, địa chỉ, lịch sử/chi tiết/hủy đơn, đánh giá của khách.
- Public catalog: products/search/filter, categories, brands, collections, colors, sizes, reviews đã duyệt.
- Cart/Wishlist guest + customer + merge, coupon DB.
- Checkout/Order: đặt đơn idempotent, reserve đa kho, tra cứu/hủy guest.
- Admin: CRUD product/variant/image/category/brand/collection, inventory đầy đủ (nhập/xuất/hỏng/hoàn/điều chỉnh/chuyển kho/sổ cái/đối chiếu/kho), orders list/detail/transition, reviews moderation. Tất cả `auth:sanctum + active.user + Policy/RBAC`.

## 6. RBAC hiện tại
- Tự triển khai tương đương Spatie: 7 roles (Super Admin, Admin, Product Manager, Order Manager, Inventory Manager, Customer Support, Customer), **29 permissions** trước giai đoạn này. Super Admin có mọi quyền; Customer không có quyền admin nào.
- Kiểm tra quyền ở backend qua `User::hasPermissionTo()` + Policy từng module. **Chưa có** `dashboard.view`.

## 7. Chức năng còn thiếu (theo Master Prompt)
- Toàn bộ Admin UI (layout/sidebar/header/dashboard/quản lý), Admin login riêng, endpoint phiên admin.
- API: dashboard thống kê, customers admin, users/staff, roles/permissions quản trị, payments list, shipments quản trị, coupons CRUD, colors/sizes CRUD, notifications, audit-logs list, reports, settings.
- Cổng thanh toán/đơn vị vận chuyển thật chưa chốt nhà cung cấp; phí giao là dữ liệu dự kiến.

## 8. Vấn đề cần khắc phục / lưu ý
- Token lưu localStorage có giới hạn XSS (đã ghi trong docs auth); production cân nhắc cookie HttpOnly.
- Email reset dev ghi log, chưa có mailer thật.
- Chưa kiểm chứng responsive bằng Chromium thật (môi trường không có); kiểm chứng bằng jsdom + HTTP.
- Tài khoản seed development phải đổi/xóa trước production.

## 9. Kiến trúc Admin Dashboard đề xuất
- Route web `/admin` (+ `/admin/login`) trả Blade riêng `resources/views/admin/app.blade.php`, JS hash routing nội bộ, gọi API cùng origin `/api/v1/...` bằng Bearer token riêng key `velnora_admin_token` (tách khỏi token storefront).
- Backend bổ sung tối thiểu Giai đoạn 1: permission `dashboard.view` (seed, không đổi schema), `POST /api/v1/admin/auth/login` (chỉ staff có `dashboard.view` mới được cấp token admin), `GET /api/v1/admin/me`, `POST /api/v1/admin/auth/logout`, middleware `admin.access`, audit log `admin.login` / `admin.login_denied` / `admin.logout`.
- Menu hiển thị theo permission thật từ `/admin/me`; backend vẫn kiểm tra quyền từng API (ẩn menu không thay bảo mật).
- Các giai đoạn sau tái sử dụng Admin API sẵn có; chỉ tạo API mới khi thiếu (dashboard/customers/staff/roles/payments/shipments/coupons/colors/sizes/notifications/audit/reports).

## 10. File dự kiến Giai đoạn 1
- Tạo: `docs/admin/00-audit.md`, `docs/admin/phase-1-foundation.md`, `resources/views/admin/app.blade.php`, `app/Http/Controllers/Api/V1/Admin/AdminSessionController.php`, `app/Http/Middleware/EnsureAdminAccess.php`, `tests/Feature/Api/AdminFoundationTest.php`.
- Sửa: `routes/web.php`, `routes/api.php`, `bootstrap/app.php` (alias middleware), `database/seeders/RolePermissionSeeder.php` (+ test đếm permission), `README.md`.
- Không đổi schema, không cài package, không sửa storefront.
