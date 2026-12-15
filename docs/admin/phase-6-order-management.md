# Admin Giai đoạn 6 — Order Management UI

Năm mục vận hành Kinh doanh trong `/admin`: **Đơn hàng, Thanh toán, Vận
chuyển, Mã giảm giá, Đánh giá** (kiểm duyệt). Tái sử dụng Admin Order API +
Review moderation API sẵn có; bổ sung Admin API payments/shipments/
shipping-methods/coupons tối thiểu an toàn. Không đổi schema, không thêm
package/font, không sửa storefront, không tích hợp cổng thanh toán/đơn vị
vận chuyển thật, không giả lập thanh toán. Tổng API: **195 routes** (+22).

## Giao diện

- **Đơn hàng**: tab đếm theo 9 trạng thái đơn thật (số đếm áp mọi bộ lọc
  trừ trạng thái), tìm mã/tên/điện thoại/email, lọc trạng thái thanh toán,
  trạng thái vận chuyển, phương thức thanh toán/giao hàng, khoảng ngày,
  khoảng tổng tiền, sắp xếp, phân trang. Bảng hiển thị mã đơn, khách,
  tổng tiền, ba trục trạng thái đơn/thanh toán/vận chuyển, phương thức,
  ngày đặt. Liên kết trạng thái trên Dashboard mở đúng tab đã lọc.
- **Chi tiết đơn**: snapshot sản phẩm/SKU/màu/size/giá, địa chỉ giao hàng
  snapshot, tạm tính/giảm giá/phí giao (dự kiến)/thuế/tổng, thanh toán,
  vận chuyển + lịch sử, lịch sử trạng thái, ghi chú nội bộ, **in phiếu
  đơn** (print stylesheet ẩn sidebar/header/nút thao tác).
- **Thao tác đơn** theo máy trạng thái thật, chỉ hiện nút hợp lệ với trạng
  thái + quyền: xác nhận, chuẩn bị hàng, bàn giao vận chuyển (mã vận đơn/
  đơn vị nhập tay), giao thành công, hoàn tất, giao thất bại, ghi nhận đã
  thanh toán, hủy đơn (**bắt buộc lý do**, xác nhận trước, giải phóng tồn
  giữ chỗ + hoàn lượt coupon qua `OrderService`).
- **Thanh toán**: tab đếm theo trạng thái giao dịch, lọc phương thức/khoảng
  ngày, tìm mã đơn/khách/mã giao dịch, sắp xếp số tiền. Chi tiết gắn đơn,
  lịch sử giao dịch cổng (không hiển thị `raw_response`/`raw_payload`),
  danh sách hoàn tiền. **Ghi nhận đã nhận tiền** chỉ cho COD/chuyển khoản
  đang chờ (qua `OrderService::markPaid`). **Ghi nhận hoàn tiền thủ công**
  chỉ khi có `payments.refund`, giao dịch đã `paid`, bắt buộc số tiền + lý
  do, tổng hoàn không vượt số đã thu, chống trùng mã tham chiếu; cập nhật
  `payment_status` của đơn thành `partially_refunded`/`refunded`. Hệ thống
  không tự chuyển tiền — chỉ ghi nhận sau khi đã hoàn thật ngoài hệ thống.
- **Vận chuyển**: tab Vận đơn (đếm theo trạng thái, lọc phương thức/ngày,
  tìm mã vận đơn/đơn/khách) + tab Phương thức giao hàng. Chi tiết vận đơn
  cập nhật thủ công mã vận đơn/đơn vị/trạng thái/vị trí/ghi chú; chuyển
  trạng thái đồng bộ máy trạng thái đơn qua `OrderService` (bàn giao, giao
  thành công fulfill tồn đúng một lần + COD tự ghi nhận đã thu, giao thất
  bại, hủy vận đơn chuẩn bị). Trạng thái kết thúc không quay lại được.
- **Phương thức giao hàng**: thêm/sửa/bật/tắt/xóa, phí giao + ngưỡng miễn
  phí + thời gian dự kiến ghi rõ **dự kiến**. Xóa hẳn chỉ khi chưa có
  đơn/vận đơn dùng; còn lại tắt hoạt động (phương thức tắt không hiện ở
  thanh toán storefront).
- **Mã giảm giá**: tìm/lọc trạng thái/loại/đã xóa, sắp xếp, thêm/sửa/bật/
  tắt/xóa mềm/khôi phục, chi tiết kèm lượt dùng gần nhất. Loại giảm theo
  schema: `percentage` (0–100%), `fixed_amount`, `free_shipping` (giá trị
  tự về 0, khoản giảm bằng phí giao). Điều kiện đơn tối thiểu, trần giảm,
  tổng lượt, giới hạn mỗi khách, thời hạn; lượt đã dùng thật từ
  `used_count` + `coupon_usages`. Mã đã dùng không xóa được và không hạ
  tổng lượt xuống dưới số đã dùng; `used_count` không nhận từ client.
- **Đánh giá**: tab chờ duyệt/đã duyệt/bị từ chối/đã ẩn kèm số đếm, lọc số
  sao, tìm nội dung/khách/sản phẩm. Chi tiết ảnh/sao/nội dung/sản phẩm/
  biến thể/khách/dòng đơn, duyệt/từ chối (bắt buộc lý do)/ẩn kèm xác nhận.
- Menu/nút ẩn theo permission thật; backend kiểm tra độc lập. Toast,
  skeleton loading, empty/error + thử lại, bảng cuộn ngang trên mobile.

## API bổ sung

| Endpoint | Quyền | Chức năng |
|---|---|---|
| `GET /api/v1/admin/orders` (mở rộng) | `orders.view` | Thêm lọc `shipping_status`, `payment_method`, `shipping_method`, `min_total`, `max_total`; `meta.status_counts`; danh sách kèm vận đơn mới nhất |
| `POST /api/v1/admin/orders/{id}/transition` | `orders.update`/`orders.cancel` | Hủy đơn bắt buộc `reason` |
| `GET /api/v1/admin/payments` | `payments.view` | Lọc trạng thái/phương thức/ngày/từ khóa, `meta.status_counts`, tổng đã hoàn |
| `GET /api/v1/admin/payments/methods` | `payments.view` | Phương thức thanh toán cho bộ lọc |
| `GET /api/v1/admin/payments/{id}` | `payments.view` | Chi tiết + giao dịch cổng (không raw payload) + hoàn tiền |
| `POST /api/v1/admin/payments/{id}/mark-paid` | `orders.update` | Ghi nhận đã nhận tiền COD/chuyển khoản đang chờ |
| `POST /api/v1/admin/payments/{id}/refund` | `payments.refund` | Ghi nhận hoàn tiền thủ công đã chuyển thật, chống hoàn vượt/trùng mã tham chiếu |
| `GET /api/v1/admin/shipments` | `shipping.manage` | Lọc trạng thái/phương thức/ngày/từ khóa, `meta.status_counts` |
| `GET/PATCH /api/v1/admin/shipments/{id}` | `shipping.manage` | Chi tiết + lịch sử; cập nhật thủ công đồng bộ máy trạng thái đơn |
| `GET/POST /api/v1/admin/shipping-methods` | xem: `shipping.manage`/`orders.view`; ghi: `shipping.manage` | Danh sách kèm số đơn/vận đơn, tạo mới |
| `GET/PUT/PATCH/DELETE /api/v1/admin/shipping-methods/{id}` | `shipping.manage` | Sửa/bật/tắt; xóa chặn khi đã dùng |
| `GET/POST /api/v1/admin/coupons` | `coupons.manage` | Lọc/tìm/sắp xếp, tạo mã |
| `GET/PUT/PATCH/DELETE /api/v1/admin/coupons/{id}` | `coupons.manage` | Chi tiết + lượt dùng; xóa mềm chặn khi đã dùng |
| `POST /api/v1/admin/coupons/{id}/restore` | `coupons.manage` | Khôi phục mã đã xóa mềm |
| `GET /api/v1/admin/reviews` (mở rộng) | `reviews.moderate` | Thêm `meta.status_counts` cho tab kiểm duyệt |

Mọi thao tác ghi đều ghi audit `activity_logs` (`payments.mark_paid`,
`payments.refunded`, `shipments.updated`, `shipping_methods.*`, `coupons.*`,
`order.transition.*`, `review.moderated`) kèm old/new values, IP, user
agent; không ghi mật khẩu/token/secret.

## Phân quyền

| Quyền | Giao diện |
|---|---|
| `orders.view` | Xem danh sách/chi tiết/in phiếu đơn |
| `orders.update` | Chuyển trạng thái đơn, ghi nhận đã thanh toán |
| `orders.cancel` | Hủy đơn (bắt buộc lý do) |
| `payments.view` | Xem giao dịch thanh toán |
| `payments.refund` | Ghi nhận hoàn tiền thủ công (Super Admin/Admin) |
| `shipping.manage` | Vận đơn + phương thức giao hàng |
| `coupons.manage` | Mã giảm giá (Product Manager, Super Admin/Admin) |
| `reviews.moderate` | Kiểm duyệt đánh giá |

Không thêm permission mới (giữ **33 permissions / 7 roles**); dùng lại
`payments.view`, `payments.refund`, `shipping.manage`, `coupons.manage` đã
có trong RBAC từ trước.

## Kiểm chứng

- Test mới `AdminOrderManagementTest` (**8 test / 143 assertions**): lọc +
  tab counts + snapshot chi tiết đơn; chuyển trạng thái hợp lệ/không hợp
  lệ, hủy thiếu lý do bị chặn, hủy giải phóng tồn + hoàn coupon; thanh
  toán không lộ raw response, mark-paid, hoàn tiền một phần/toàn phần,
  chặn hoàn vượt/trùng mã tham chiếu; cập nhật vận đơn đồng bộ đơn/tồn/
  COD paid; CRUD phương thức giao + chặn xóa khi đã dùng; CRUD mã giảm +
  validation + chặn xóa mã đã dùng + khôi phục; kiểm duyệt đánh giá +
  counts; RBAC chặn từng mục khi thiếu quyền, khách hàng 403, guest 401.
- Toàn bộ suite: **174 test / 5.907 assertions passed** (trước: 166 /
  5.764).
- Probe jsdom trên server dev thật bằng tài khoản tạm đủ quyền Giai đoạn
  6: menu đủ 5 mục không còn nhãn giai đoạn; đơn hàng 10 đơn + tab counts
  đúng seed (chờ 2/xác nhận 2/chuẩn bị 2/giao 1/đã giao 2/hủy 1), tìm mã
  đơn, chi tiết + nút in + thao tác, hủy thiếu lý do bị chặn ở giao diện;
  thanh toán 10 giao dịch + tab counts, chi tiết giao dịch đã thanh toán +
  form hoàn tiền; vận đơn 5 + tab counts, chi tiết + form cập nhật, tab
  phương thức giao; tạo + xóa mã giảm giá tạm qua giao diện; đánh giá tab
  counts, tìm + duyệt đánh giá tạm; console không lỗi JS.
- Dữ liệu probe dọn về đúng seed: 21 user, 10 đơn, 10 thanh toán, 5 vận
  đơn, 5 mã giảm giá, 24 đánh giá (4 chờ duyệt); server kiểm tra đã dừng.

## Giới hạn

- Chưa tích hợp cổng thanh toán/đơn vị vận chuyển thật: ghi nhận tiền và
  cập nhật vận đơn đều thủ công sau đối soát/bàn giao thật; phí giao, thời
  gian giao và tên đơn vị là dự kiến chờ thương hiệu chốt.
- Hoàn tiền là ghi nhận thủ công (không tự chuyển tiền, không webhook);
  khi tích hợp cổng thật cần đối soát qua gateway refund id.
- Chưa kiểm chứng tràn ngang bằng Chromium thật (jsdom + breakpoint CSS +
  bảng cuộn ngang như các giai đoạn trước).
- Token Admin localStorage có giới hạn XSS; production cân nhắc cookie
  HttpOnly và đổi/xóa tài khoản seed dev.
