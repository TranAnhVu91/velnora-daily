# Giai đoạn 1 – Project Audit (Kiểm thử toàn diện VELNORA DAILY)

> Ngày audit: 14/12/2026. Phạm vi: chỉ đọc source, metadata database và đếm routes/tests.
> Không sửa code, không migration, không thay đổi dữ liệu/quyền/cấu hình, không chạy test case nghiệp vụ.
> Mọi kết luận chức năng dưới đây là **hiện trạng theo source**, chưa phải PASS/FAIL kiểm thử.

## 1. Tổng quan hệ thống

| Hạng mục | Hiện trạng audit |
|---|---|
| Backend | Laravel Framework 13.46.0, PHP 8.3.6, Sanctum 4.5, MySQL 8.0.46 |
| Frontend storefront | 1 Blade view lớn `resources/views/velnora.blade.php` (~6.246 dòng, ~508 KB), JS thuần, hash routing, gọi `/api/v1/...`, token/guest token ở localStorage |
| Frontend Admin | 1 Blade view `resources/views/admin/app.blade.php` (~5.213 dòng, ~353 KB), JS thuần, hash routing nội bộ, gọi `/api/v1/admin/...` bằng Sanctum token lưu localStorage |
| Web routes | `/` (storefront), `/admin`, `/admin/login`, `/up` (health) — tổng 258 routes, trong đó 251 API routes |
| Database dev | `fashion_store`, 56 bảng thực tế (529 cột, 62 khóa ngoại), dữ liệu seed phát triển |
| RBAC | Tự triển khai, 7 roles / 34 permissions trong DB |
| Automated tests hiện có | 193 test method trong 32 file (chưa chạy lại trong giai đoạn audit này) |

Lưu ý sai lệch tài liệu: một số tài liệu cũ ghi 57 bảng; truy vấn metadata thực tế cho **56 bảng**. Cần đối chiếu lại tài liệu ở giai đoạn báo cáo (không tự sửa trong giai đoạn audit).

## 2. Frontend

### 2.1 Storefront (`velnora.blade.php`)
- Hash routing cho Homepage, PLP, PDP, Quick View, Search, Cart, Checkout, Account/Auth, Wishlist, Order lookup/success, trang dịch vụ.
- API services qua `fetch` (2 điểm gọi tập trung) tới products/categories/collections/colors/sizes/cart/wishlist/checkout/orders/auth/customer/reviews.
- Auth state: Sanctum token + guest token trong localStorage (20 điểm dùng localStorage) — rủi ro XSS cần kiểm chứng (SEC).
- UI states: có loading/empty/error + retry theo báo cáo các module trước; audit source thấy nhiều `innerHTML` (101 điểm) — cần kiểm chứng escape dữ liệu người dùng (XSS) khi chạy test.
- Forms: 11 form, 48 input; accessibility: 112 `aria-label`, 108 `role=`; responsive: 84 khối `@media`.
- Comment đầu `routes/web.php` đã lỗi thời (vẫn ghi "prototype, chưa có backend") trong khi storefront đã nối API thật — rủi ro tài liệu gây hiểu nhầm, không phải bug chức năng.

### 2.2 Admin (`admin/app.blade.php`)
- Hash routing nội bộ cho 28 mục menu; `fetch` tập trung (5 điểm), token Admin tách key localStorage.
- 18 form, 124 input, 79 `aria-label`, 53 điểm `innerHTML`, 5 khối `@media` (sidebar thu gọn ≤1024px, drawer ≤768px theo tài liệu giai đoạn 1/10).
- Menu/nút ẩn theo permission từ `/admin/me`; backend kiểm tra độc lập (cần kiểm chứng lại ở Giai đoạn 5/7).

## 3. Backend Laravel

| Thành phần | Số lượng / ghi chú |
|---|---|
| Controllers | 43 file (Admin 31 gồm trait, storefront/customer/auth 12) |
| Models | 44 |
| Services | 15 (Inventory/Order/Payment lõi + 12 service API) + `ApiResponse`, `CsvExport` |
| Form Requests | 84 |
| Middleware tùy chỉnh | 2 (`EnsureActiveUser`, `EnsureAdminAccess`) + throttle API + limiter riêng auth/checkout/review |
| Policies | 16 |
| API Resources | 24 |
| Exception handling | `bootstrap/app.php`: chuẩn lỗi `{success:false,message,errors}`, không lộ stack/SQL; 1 exception tùy chỉnh `IdempotencyConflictException` |
| Notifications | 1 (`ResetPasswordNotification`) |

Business logic trọng yếu theo source (chưa chạy kiểm chứng trong giai đoạn này):
- `InventoryService`: transaction + `lockForUpdate`, sổ cái bất biến, idempotency lưu qua reference hash (không có cột/bảng riêng).
- `OrderService`: tạo đơn trong transaction, reserve tồn đa kho, snapshot, idempotency checkout lưu `activity_logs` (không có unique index riêng).
- `PaymentService`: ghi nhận giao dịch cổng với unique `(gateway, gateway_transaction_id)` ở tầng model/bảng — nhưng **chưa có route webhook/cổng thật**.
- `StaffRbacService`: chống tự nâng quyền, bảo vệ Super Admin cuối cùng.
- Doanh thu Dashboard/Reports: chỉ đơn delivered/completed, không cộng phí giao, trừ refund completed.

## 4. Database (metadata chỉ đọc)

- 56 bảng: gồm domain (users, customer_profiles/addresses, roles/permissions/pivots, categories/brands/colors/sizes/collections, products/variants/images/promotions, warehouses/inventory/inventory_transactions, carts/items, wishlists/items, coupons/usages, payment/shipping methods, orders/items/addresses/notes/status_histories, payments/payment_transactions/refunds, shipments/histories, product_reviews/images, banners/pages/newsletters/settings, activity_logs) + hạ tầng Laravel (cache, jobs, sessions, personal_access_tokens, password_reset_tokens, migrations...).
- 62 khóa ngoại; soft delete ở 11 bảng (banners, brands, categories, collections, coupons, customer_addresses, pages, product_reviews, product_variants, products, users).
- **Tiền tệ: toàn bộ cột tiền là `decimal(14,2)`, không có cột float/double nào** — đạt yêu cầu tránh sai số nhị phân ở tầng schema.
- Unique đáng chú ý: slug (5 bảng), code (coupon/method), SKU biến thể, tổ hợp màu/size, `(gateway, gateway_transaction_id)`, email/phone user (kiểm chứng chi tiết ở Giai đoạn 6).
- Số dòng seed hiện tại: users 21, products 30, product_variants 204, inventory 204, orders 10, payments 10 — dữ liệu phát triển, không phải dữ liệu vận hành.
- Chưa có bảng: notifications riêng, idempotency riêng, ghi chú khách hàng riêng, vote hữu ích riêng, đổi trả/đa kênh.

## 5. API inventory (251 routes, theo nhóm)

| Nhóm | Routes | Auth |
|---|---|---|
| auth (register/login/forgot/reset/me/logout/password/tokens) | 9 | Public + throttle / Sanctum |
| products, categories, brands, collections, colors, sizes (public) | 16 | Public |
| cart / wishlist | 9 / 6 | Guest token hoặc Sanctum; merge cần Sanctum |
| checkout + guest order lookup/cancel | 4 | Public + throttle; Idempotency-Key |
| customer (overview/profile/addresses/orders/reviews) | 21 | Sanctum + active |
| reviews helpful | 2 | Sanctum |
| admin/auth + admin/me | 3 | Throttle / Sanctum + admin.access |
| admin/dashboard | 8 | Sanctum + admin.access + permission doanh thu |
| admin/products (gồm variants/images/bulk/export) | 27 | Sanctum + Policy/permission |
| admin/categories/brands/collections/colors/sizes/catalog | 37 | Sanctum + permission |
| admin/inventory | 27 | Sanctum + inventory permissions |
| admin/orders/payments/shipments/shipping-methods/coupons/reviews | 28 | Sanctum + permission |
| admin/customers | 12 | Sanctum + customers.* |
| admin/staff/roles/permissions/profile | 20 | Sanctum + users/roles.manage |
| admin/notifications/audit-logs/reports/settings/content | 26 | Sanctum + permission |

Phương thức: GET 97, POST 71, PATCH 29, PUT 28, DELETE 26.

## 6. Authentication & RBAC

- Roles: Super Admin, Admin, Product Manager, Order Manager, Inventory Manager, Customer Support, Customer.
- 34 permissions: dashboard.view/view_revenue, products.view/create/update/delete/restore/manage_variants/manage_images, categories/brands/collections/colors/sizes.manage, inventory.view/manage/adjust/transfer, orders.view/update/cancel, payments.view/refund, shipping.manage, coupons.manage, customers.view/update, reviews.moderate, users.manage, roles.manage, reports.view, settings.manage, content.manage, audit.view.
- Storefront: đăng ký/đăng nhập email-phone, remember 30 ngày, quên/đặt lại mật khẩu, đổi mật khẩu thu hồi phiên khác; email chưa xác minh vẫn mua được.
- Admin: chỉ nhân sự active có `dashboard.view` mới được cấp token; customer bị 403.
- Điểm cần kiểm chứng P0: tự nâng quyền, Admin cấp Super Admin, xóa/khóa Super Admin cuối cùng, IDOR đơn/địa chỉ/hồ sơ, token localStorage + XSS.

## 7. Môi trường kiểm thử hiện có

| Hạng mục | Hiện trạng |
|---|---|
| PHPUnit | Có, `phpunit.xml` ép DB test riêng `fashion_store_test` trên MySQL thật, mail array, queue sync, cache array |
| Seeders/Factories | 25 seeders, 42 factories; seed idempotent, guard production |
| Dữ liệu test | Seed phát triển (30 sản phẩm/204 biến thể/10 đơn/20 khách) — không dùng dữ liệu khách thật |
| Chromium/Playwright/Cypress | **Không có** trong môi trường — responsive/E2E trình duyệt thật BLOCKED cho tới khi bổ sung |
| k6/load tool | **Không có** — load test BLOCKED cho tới khi bổ sung công cụ + phê duyệt tải |
| Postman/Newman | Không có collection sẵn; API test bằng PHPUnit Feature + HTTP probe thủ công |
| Mailer | `MAIL_MAILER=log` (dev) — email thật BLOCKED |
| Cổng thanh toán / vận chuyển | Chưa tích hợp nhà cung cấp — webhook/callback thật BLOCKED, chỉ kiểm chứng logic ghi nhận thủ công/idempotent ở tầng service |
| Staging riêng | Chưa có; môi trường hiện tại là local dev trên máy làm việc, chưa phải production |

Biến môi trường: `.env` tồn tại với các nhóm APP/DB/SESSION/CACHE/QUEUE/MAIL/REDIS/AWS; `.env.example` có thêm `SEED_ADMIN_PASSWORD`, `SEED_CUSTOMER_PASSWORD`, `SEED_ALLOW_PRODUCTION`, `SANCTUM_EXPIRATION`. Không ghi giá trị nhạy cảm trong báo cáo này.

## 8. Automated tests hiện có (chưa chạy lại ở giai đoạn audit)

193 test method: Admin (foundation/dashboard/product/catalog/inventory/order/customer/staff/system/final), Auth/Customer, Cart, Order/Checkout, Product public, Review, Wishlist, Database (cart/order-inventory/payment-coupon/variant/RBAC-review/seeder/storefront), Unit (Inventory/Product service).
Độ bao phủ dòng lệnh (line coverage): **chưa đo** — không có báo cáo coverage trong repo; ước lượng trung thực: bao phủ tốt API nghiệp vụ lõi, mỏng ở UI trình duyệt thật, hiệu năng tải và webhook cổng thật (chưa tồn tại).

## 9. Chức năng đã có / chưa có / BLOCKED

Đã có theo source: storefront đầy đủ luồng mua COD/chuyển khoản chờ xác nhận, Admin 10 giai đoạn, RBAC, tồn 3 lớp + sổ cái, coupon DB, review kiểm duyệt, báo cáo/audit/settings/content.

Chưa có / BLOCKED kiểm thử:
- Cổng thanh toán trực tuyến + webhook ký số (BLOCKED — chưa chọn nhà cung cấp).
- Đơn vị vận chuyển thật/mã vận đơn tự động (BLOCKED — cập nhật thủ công).
- Gửi email thật (BLOCKED — mailer log).
- Import sản phẩm từ file (chưa triển khai).
- Bảng notifications/idempotency/ghi chú riêng (cơ chế thay thế qua activity_logs/reference hash).
- Xác minh email/phone bắt buộc, 2FA Admin, cookie HttpOnly (token localStorage).
- Load test 10.000 user (BLOCKED — chưa rõ tổng số hay đồng thời, chưa có công cụ/môi trường tải).

## 10. Rủi ro P0/P1 tiềm ẩn cần kiểm chứng (chưa kết luận bug)

1. P0: bán vượt tồn khi nhiều khách đặt SKU cuối cùng đồng thời; hủy/hoàn kho hai lần.
2. P0: checkout gửi lại/bấm đúp tạo đơn trùng; idempotency không có unique index riêng.
3. P0: tổng tiền bị client thao túng (giá/coupon/phí giao) nếu backend không tính lại mọi trường hợp.
4. P0: IDOR đơn/địa chỉ/hồ sơ; customer vào Admin; staff tự nâng quyền.
5. P0: XSS qua innerHTML + token localStorage dẫn tới chiếm phiên Admin/khách.
6. P1: doanh thu Dashboard/Báo cáo lệch khi refund một phần/nhiều payment một đơn.
7. P1: coupon dùng vượt giới hạn khi đặt đồng thời; hoàn lượt coupon khi hủy.
8. P1: snapshot đơn thay đổi khi sửa sản phẩm/địa chỉ sau mua.
9. P1: upload ảnh nguy hiểm, CSV formula injection, audit lộ dữ liệu nhạy cảm.
10. P1: hai Blade view rất lớn (508KB/353KB) — rủi ro trùng tên hàm global (đã từng xảy ra), hiệu năng tải trang.

## 11. Module kiểm thử được ngay sau phê duyệt

Giai đoạn 3–7 (khách hàng, giao dịch, Admin, API/DB, bảo mật) kiểm thử được trên DB test + seed. Giai đoạn 8 responsive chỉ kiểm chứng một phần (jsdom/CSS) cho tới khi có Chromium. Giai đoạn 9 hiệu năng đo API/DB được, load test BLOCKED. Thanh toán cổng/webhook và email thật BLOCKED.
