# Admin Giai đoạn 9 — System Management

Thông báo, nhật ký kiểm toán, báo cáo, cài đặt và nội dung trong `/admin`.
Chỉ Giai đoạn 9; dừng chờ xác nhận trước Giai đoạn 10 (Final Testing).
Không đổi schema, không thêm package/font, không sửa storefront, không bịa
thông tin thương hiệu/liên hệ/chính sách, không lộ secret/mật khẩu/token.

## Phạm vi

- **Thông báo** (chuông header + trang Thông báo): đơn `pending` chờ xác
  nhận, thanh toán `pending` chờ đối soát, đánh giá `pending` chờ duyệt,
  SKU sắp hết/hết hàng — suy ra trực tiếp từ dữ liệu thật, lọc theo quyền
  module của người xem (`orders.view`/`payments.view`/`reviews.moderate`/
  `inventory.view`). Schema không có bảng `notifications` nên trạng thái
  đã đọc lưu theo từng người dùng trong `activity_logs`
  (`action=admin.notification_read`, khóa thông báo trong `new_values`);
  giao diện ghi rõ cơ chế này. Đánh dấu từng mục/tất cả đã đọc, bấm mở
  chuyển tới module liên quan. Tối đa 200 thông báo/loại.
- **Nhật ký kiểm toán** (`audit.view` — permission mới, gán Super Admin +
  Admin qua seeder; tổng **34 permissions / 7 roles**): danh sách thời
  gian/người dùng/hành động/đối tượng/IP, tìm kiếm, lọc hành động/khoảng
  ngày, chi tiết giá trị cũ/mới với dữ liệu nhạy cảm (mật khẩu, token,
  secret, raw response…) luôn che `[ĐÃ CHE]`, xuất CSV tối đa 5.000 dòng
  (UTF-8 BOM, chống formula injection, vẫn che nhạy cảm).
- **Báo cáo** (`reports.view`; doanh thu cần thêm `dashboard.view_revenue`):
  doanh thu/đơn hàng/sản phẩm/tồn kho theo kỳ chọn (preset như Dashboard),
  thẻ tổng hợp + biểu đồ SVG + bảng + xuất CSV.
  - Doanh thu dùng đúng định nghĩa Dashboard: chỉ đơn
    `delivered`/`completed`, gộp = `subtotal − discount_total + tax_total`
    (không cộng phí giao), ròng trừ `refunds` `completed` của chính các
    đơn đó, kỳ theo `placed_at` múi giờ Việt Nam.
  - Sản phẩm bán chạy theo số lượng đã giao thành công thật (top 20).
  - Tồn kho là ảnh chụp hiện tại theo SKU gộp mọi kho (200 SKU tồn thấp
    nhất trên giao diện/CSV); giá trị vốn = tồn vật lý × giá vốn biến thể,
    chỉ hiện khi có `inventory.view`.
- **Cài đặt** (`settings.manage`): allowlist 15 khóa công khai/không bí mật
  trong bảng `settings` (tên cửa hàng, email/hotline/địa chỉ, Facebook/
  Instagram, SEO, thanh thông báo, tiền tệ/ngôn ngữ, phí giao dự kiến, hệ
  size). Khóa ngoài allowlist (kể cả khóa bí mật) bị 422; validation
  email/URL/số nguyên/boolean; trường liên hệ/mạng xã hội/phí giao ghi rõ
  chưa xác nhận/dự kiến. Thay đổi ghi audit `settings.updated`.
- **Nội dung** (`content.manage`, tab trong Cài đặt + menu Nội dung riêng):
  banner (thêm/sửa/xóa mềm), trang nội dung (thêm/sửa/xóa mềm, slug tự
  sinh, nháp/xuất bản — chính sách chưa phê duyệt giữ bản dự thảo),
  đăng ký nhận tin (danh sách/lọc/bật-tắt đăng ký/xuất CSV). Mọi thao tác
  ghi audit `content.*`.

Menu/nút theo permission thật; backend kiểm tra độc lập từng endpoint.
Toast/skeleton/empty/error + thử lại, bảng cuộn ngang trên mobile.

## API bổ sung (+24 route, tổng 251)

| Endpoint | Quyền | Chức năng |
|---|---|---|
| `GET /api/v1/admin/notifications` | nhân sự + quyền module | Thông báo suy ra từ dữ liệu thật + counts chưa đọc |
| `POST /api/v1/admin/notifications/read` | nhân sự | Đánh dấu đã đọc theo người dùng (`keys` hoặc `all`) |
| `GET /api/v1/admin/audit-logs` · `/export` · `/{id}` | `audit.view` | Danh sách/lọc/chi tiết che nhạy cảm/xuất CSV |
| `GET /api/v1/admin/reports/{revenue\|orders\|products\|inventory}` | `reports.view` (+`dashboard.view_revenue` cho revenue) | Báo cáo theo kỳ |
| `GET /api/v1/admin/reports/{type}/export` | như trên | Xuất CSV báo cáo |
| `GET/PUT/PATCH /api/v1/admin/settings` | `settings.manage` | Đọc/lưu cài đặt allowlist |
| `GET/POST/PUT/PATCH/DELETE /api/v1/admin/content/banners[/{id}]` | `content.manage` | Banner |
| `GET/POST/PUT/PATCH/DELETE /api/v1/admin/content/pages[/{id}]` | `content.manage` | Trang nội dung |
| `GET /api/v1/admin/content/newsletters` · `/export` · `PUT/PATCH /{id}` | `content.manage` | Đăng ký nhận tin |

## Database

Không migration. Thêm permission `audit.view` qua `RolePermissionSeeder`
(idempotent, đã seed DB dev; tổng 34 permissions / 7 roles). Đọc/ghi
`orders`, `payments`, `product_reviews`, `inventory`, `activity_logs`
(audit + đã đọc thông báo), `settings`, `banners`, `pages`, `newsletters`.

## Kiểm chứng

- `AdminSystemManagementTest`: 4 test / 63 assertions — thông báo đúng dữ
  liệu + lọc theo quyền + đã đọc theo người dùng; audit lọc/che nhạy
  cảm/CSV/RBAC; báo cáo khớp định nghĩa doanh thu (gộp 900.000, hoàn
  200.000, ròng 700.000) + đơn/sản phẩm/tồn kho/giá trị vốn + CSV + RBAC
  doanh thu; settings allowlist/validation/audit + banner/trang/newsletter
  CRUD + RBAC.
- Probe jsdom trên server dev bằng tài khoản tạm đủ quyền Giai đoạn 9:
  menu đủ 8 mục báo cáo/hệ thống không còn nhãn giai đoạn, chuông header
  hiện số chưa đọc + dropdown, trang thông báo + đánh dấu tất cả, nhật ký
  20 dòng + chi tiết che nhạy cảm, 4 báo cáo (doanh thu/đơn có biểu đồ
  SVG), cài đặt 15 trường + lưu thành công, tab banner/trang/newsletter;
  console không lỗi JS. Dữ liệu probe đã dọn về seed (21 user, 6 settings,
  34 permissions), server kiểm tra đã dừng.
- Toàn bộ suite: xem báo cáo nghiệm thu.

## Giới hạn

- Thông báo suy ra từ trạng thái hiện tại (không phải hộp thư sự kiện lịch
  sử); mục đã xử lý tự biến mất, tối đa 200/loại. Quy mô lớn nên tách
  bảng notifications + hàng đợi.
- Báo cáo tồn kho/CSV hiển thị 200 SKU tồn thấp nhất; chưa có báo cáo
  theo kho riêng.
- Cài đặt trong `settings` chưa tự đồng bộ sang storefront (header/footer/
  announcement vẫn đọc dữ liệu hiện có) — nối storefront thuộc phạm vi
  riêng khi thương hiệu chốt thông tin chính thức.
- Chưa kiểm chứng tràn ngang bằng Chromium thật (jsdom + breakpoint CSS).
- Token Admin localStorage có giới hạn XSS; production cân nhắc cookie
  HttpOnly, đổi/xóa tài khoản seed dev.
