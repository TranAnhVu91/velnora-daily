# Giai đoạn 2 – Dashboard Admin (số liệu thật từ MySQL)

Trạng thái: đã triển khai + kiểm thử, chờ xác nhận trước Giai đoạn 3 (Product Management UI).
Nền tảng: `docs/admin/phase-1-foundation.md`. Không đổi schema, không thêm package/font,
biểu đồ vẽ SVG thuần trong Blade Admin. Không số liệu giả/hardcode.

## Định nghĩa chỉ số (thống nhất toàn hệ thống)

- **Doanh thu ghi nhận**: chỉ đơn `order_status` thuộc `delivered`/`completed`
  (đã giao thành công). Đơn hủy, giao thất bại, trả hàng, chưa giao — kể cả đã
  thanh toán — không tính.
- **Doanh thu gộp hàng hóa** = `subtotal - discount_total + tax_total`.
  **Không cộng `shipping_fee`** (phí giao là tiền thu hộ đơn vị vận chuyển).
- **Doanh thu ròng** = gộp − tổng `refunds.amount` có `status = completed` của
  chính các đơn ghi nhận (hoàn toàn phần/một phần đều trừ; refund
  `pending`/`failed` không trừ). Hoàn tiền được trừ vào kỳ đặt hàng của đơn gốc.
- Không cộng theo bảng `payments` nên nhiều giao dịch của một đơn không tính trùng.
- **Kỳ thống kê** theo `orders.placed_at`, múi giờ Việt Nam
  `Asia/Ho_Chi_Minh` (tên chuẩn của `Asia/Saigon` trong tzdb hiện tại; DB lưu UTC,
  biên kỳ được đổi sang UTC khi truy vấn, bucket biểu đồ theo giờ Việt Nam).
- **So sánh kỳ trước**: kỳ liền trước có cùng độ dài; `change_pct = null` khi
  kỳ trước bằng 0 và kỳ này lớn hơn 0 (giao diện ghi "kỳ trước: 0").
- **Đơn hàng kỳ**: mọi đơn đặt trong kỳ (mọi trạng thái). **Đang xử lý**:
  snapshot hiện tại `pending/confirmed/processing/shipping`.
- **Khách hàng**: user có role `Customer`. Khách mới theo `users.created_at`
  trong kỳ. Đã từng mua = có ≥1 đơn không hủy. Quay lại = có đơn không hủy
  trong kỳ và ≥1 đơn không hủy trước kỳ. Top chi tiêu = doanh thu ròng ghi
  nhận theo khách trong kỳ (khách vãng lai không xếp hạng).
- **Sản phẩm bán chạy**: tổng `order_items.quantity` của đơn
  `delivered/completed` trong kỳ, doanh thu dòng `line_total` (chưa phân bổ
  hoàn tiền theo dòng), tồn khả dụng hiện tại của sản phẩm.
- **Sắp hết hàng theo SKU**: gộp mọi kho của một variant;
  `available = Σ(on_hand - reserved)`, ngưỡng = `Σ reorder_point`;
  cảnh báo khi `available <= 0` hoặc `available <= ngưỡng` (ngưỡng > 0).
- **Sản phẩm**: tổng chưa xóa mềm; "đang bán" = `status=active` và đã tới
  `published_at`.

## API

Tất cả yêu cầu Bearer token + tài khoản active + `dashboard.view`
(middleware `admin.access`). Số liệu doanh thu yêu cầu thêm
`dashboard.view_revenue`: thiếu quyền thì trường doanh thu trả `null`,
endpoint `revenue` riêng trả 403. Response chuẩn `{success, message, data, meta}`.
Cache ngắn 30 giây theo bộ lọc + quyền doanh thu, hết hạn tự tính lại
(không cần invalidation thủ công; số liệu trễ tối đa 30 giây).

| Endpoint | Chức năng |
|---|---|
| `GET /api/v1/admin/dashboard` | Toàn bộ Dashboard một request (giao diện dùng) |
| `GET /api/v1/admin/dashboard/overview` | 6 thẻ thống kê + so sánh kỳ trước |
| `GET /api/v1/admin/dashboard/revenue` | Chuỗi doanh thu ròng theo ngày/tháng + tổng kỳ/kỳ trước |
| `GET /api/v1/admin/dashboard/orders` | Phân bố trạng thái đơn đúng trạng thái DB + tỷ lệ |
| `GET /api/v1/admin/dashboard/customers` | Tổng/mới/quay lại/đã mua/chưa mua/top chi tiêu |
| `GET /api/v1/admin/dashboard/top-products` | Top 5/10/20 theo số lượng đã bán thật |
| `GET /api/v1/admin/dashboard/low-stock` | SKU sắp hết/hết hàng gộp các kho |
| `GET /api/v1/admin/dashboard/recent-orders` | Đơn gần nhất trong kỳ |

Tham số chung: `preset` = `today|7d|30d|month|last_month|year|custom`
(mặc định `30d`); `custom` bắt buộc `from`/`to` dạng `Y-m-d`, `from <= to`,
tối đa 367 ngày, không ở tương lai; `top_limit` ∈ {5,10,20};
`low_stock_limit` 1–50; `recent_limit` 1–20. Sai tham số trả 422.
Chuỗi doanh thu theo ngày, kỳ dài hơn 62 ngày tự chuyển theo tháng,
kỳ trống lấp 0 (không tự tạo dữ liệu).

## RBAC

Thêm permission `dashboard.view_revenue` qua `RolePermissionSeeder`
(tổng 31 permissions/7 roles, không đổi schema, seed lại idempotent):
gán cho Super Admin, Admin, Order Manager; Product/Inventory Manager và
Customer Support vào được Dashboard nhưng không thấy doanh thu.
Đã seed vào DB dev: `php artisan db:seed --class=RolePermissionSeeder`.

## Giao diện `/admin` (Dashboard)

Thay placeholder Giai đoạn 1: bộ lọc Hôm nay/7/30 ngày/Tháng này/Tháng
trước/Năm nay/Tùy chọn cập nhật đồng bộ không tải lại trang; 6 thẻ thống kê;
biểu đồ doanh thu SVG chuyển đổi Đường/Cột; trạng thái đơn dạng thanh bấm
được (lọc sẵn cho giao diện đơn hàng Giai đoạn 6); panel khách hàng + top chi
tiêu; top sản phẩm chọn 5/10/20; sắp hết hàng theo SKU; đơn gần đây.
Có skeleton loading, empty state, error + Thử lại, thời gian cập nhật,
responsive desktop/tablet/mobile. Liên kết tới module chưa làm ghi rõ giai
đoạn tương lai, không có trang giả.

## Kiểm thử

`tests/Feature/Api/AdminDashboardTest.php`: 7 test — doanh thu loại đơn
hủy/chưa giao/giao thất bại/phí giao/giao dịch trùng và trừ hoàn tiền
completed; bộ lọc kỳ + validation; top sản phẩm không tính đơn hủy;
low-stock theo SKU gộp kho; thống kê khách hàng/top chi tiêu; phân bố trạng
thái/đơn gần đây; RBAC guest 401/customer 403/thiếu `dashboard.view` 403/
thiếu `dashboard.view_revenue` ẩn doanh thu + endpoint revenue 403.
Probe HTTP + jsdom trên server dev thật (xem báo cáo nghiệm thu).

## Giới hạn còn tồn tại

- Chưa có giao diện quản lý từng module (Giai đoạn 3–9); bấm trạng thái đơn/
  liên kết tồn kho chỉ dẫn tới trang chờ triển khai đúng giai đoạn.
- Cache 30 giây: số liệu có thể trễ tối đa 30 giây sau khi có đơn mới.
- Chưa kiểm chứng tràn ngang bằng Chromium thật (môi trường không có);
  đã kiểm chứng jsdom + breakpoint CSS.
- Token localStorage có giới hạn XSS; production cân nhắc cookie HttpOnly,
  đổi/xóa tài khoản seed dev.
