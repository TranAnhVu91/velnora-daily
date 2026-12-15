# Module Order / Checkout — API

Tạo đơn thật từ giỏ hàng hiện tại cho khách vãng lai (guest token) và khách
đăng nhập (Sanctum), không bắt buộc tài khoản. Không tích hợp cổng thanh
toán thẻ/đơn vị vận chuyển thật, không giả lập thanh toán thành công.
Chuyển khoản dùng VietQR chính thức của shop (VPBank), chờ Admin đối soát. Không đổi schema.

Tổng API sau module này: **128 routes** (+8). Response chuẩn
`{success, message, data, meta}`, lỗi `{success, message, errors}`.

## Endpoint phía khách

| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/api/v1/checkout/methods` | Phương thức giao hàng active + thanh toán storefront (chỉ `cod`, `bank_transfer`) từ DB; phí giao kèm `is_estimate=true`; kèm `bank_transfer` công khai (ngân hàng/chủ tài khoản/số tài khoản/ảnh QR tĩnh) |
| POST | `/api/v1/checkout` | Tạo đơn từ giỏ hiện tại. Header `X-Guest-Token` (guest) hoặc `Authorization: Bearer` (customer) + **`Idempotency-Key` bắt buộc** (16–128 ký tự). Rate limit 10/phút |
| POST | `/api/v1/orders/lookup` | Tra cứu đơn guest: `order_number` + `contact` (phone hoặc email khi đặt). Sai bất kỳ thông tin nào cũng 404 cùng thông điệp. Rate limit 10/phút theo IP + mã đơn |
| POST | `/api/v1/orders/{orderNumber}/cancel` | Guest hủy đơn: body `contact` xác thực như tra cứu + `reason` tùy chọn |
| POST | `/api/v1/customer/orders/{order}/cancel` | Khách đăng nhập tự hủy đơn của mình (đơn khách khác → 404) |

### Tạo đơn — body

```json
{
  "customer_name": "Nguyễn Thanh Hà",
  "customer_phone": "0901234567",
  "customer_email": "ha@example.com",
  "payment_method_code": "cod",
  "shipping_method_code": "standard",
  "customer_note": null,
  "terms_accepted": true,
  "expected_grand_total": 1235000,
  "shipping_address": {
    "recipient_name": "Nguyễn Thanh Hà", "phone": "0901234567",
    "email": "ha@example.com", "province": "Hà Nội",
    "district": "Hoàn Kiếm", "ward": "Hàng Trống",
    "address_line": "24 Tràng Tiền", "country_code": "VN"
  }
}
```

- Giá, mã giảm (lấy từ giỏ), phí giao và tổng tiền **luôn tính lại ở server**;
  client không gửi giá/tổng. `expected_grand_total` tùy chọn: nếu tổng server
  tính khác (giá/phí/mã đổi giữa chừng) → 422 `expected_grand_total`, rollback
  toàn bộ, giỏ giữ nguyên để client tải lại và xác nhận lại.
- Một transaction khóa giỏ → biến thể → tồn → coupon: kiểm tra trạng thái bán
  (variant/product active + đã published), reserve tồn qua `InventoryService`
  phân bổ đa kho (ưu tiên kho mặc định), snapshot sản phẩm/biến thể/SKU/giá/
  địa chỉ, ghi `coupon_usages` + tăng `used_count` đúng một lần, tạo payment
  `pending`, status history, xóa giỏ. Thất bại giữa chừng rollback toàn bộ:
  không giữ tồn, không mất giỏ, không ghi coupon usage.
- Giới hạn mã theo khách: customer tính theo `user_id`, guest tính theo số
  điện thoại trên đơn đã dùng mã.
- Mã đơn duy nhất dạng `VDN-YYYYMMDD-XXXXXX`. Response 201 kèm chi tiết đơn,
  `payment_instruction`, `can_cancel` và `bank_transfer` (chỉ đơn
  `bank_transfer` chưa thanh toán: ngân hàng, chủ tài khoản, số tài khoản,
  `amount` = grand_total nguyên VND, `transfer_content` = `VELNORA {mã đơn}`,
  `qr_payload` VietQR EMVCo động + `qr_svg` render sẵn; COD/đã thanh toán/
  đã hủy trả `null`). Chi tiết đơn khách hàng và tra cứu guest đúng liên hệ
  cũng kèm `bank_transfer`; danh sách đơn và người không phải chủ đơn không
  nhận thông tin này.
- **Idempotency**: bản ghi `activity_logs` (`checkout.placed`, key_hash +
  owner + payload_hash) ghi trong cùng transaction với đơn. Gửi lại cùng key +
  cùng payload → 200 trả đơn cũ (`replayed=true`), không tạo trùng/không
  reserve thêm. Cùng key khác payload → 409. Transaction retry 3 lần khi
  deadlock tranh tồn.

### Hủy đơn phía khách

Chỉ khi `pending`/`confirmed` (trước đóng gói). Giải phóng tồn giữ chỗ đúng
một lần, hoàn lượt coupon (xóa usage + giảm `used_count`), payment pending →
`cancelled`, ghi history. Đơn đã thanh toán chuyển `refund_pending` (hoàn tiền
thật thuộc module Payment sau). Hủy lần hai → 422.

## Endpoint quản trị (RBAC `orders.view` / `orders.update` / `orders.cancel`)

| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/api/v1/admin/orders` | Danh sách: lọc `order_status`/`payment_status`/`fulfillment_status`, tìm `keyword` (mã/tên/phone/email), `date_from`/`date_to`, sort whitelist, `per_page` ≤ 50 |
| GET | `/api/v1/admin/orders/{id\|order_number}` | Chi tiết: items/addresses/payments/shipments/histories/notes/user (không lộ `raw_response`) |
| POST | `/api/v1/admin/orders/{id\|order_number}/transition` | `action`: `confirm`, `process`, `ship` (kèm `tracking_number`/`carrier` tùy chọn), `deliver`, `complete`, `delivery_failed`, `cancel`, `mark_paid` |

Máy trạng thái: `pending → confirmed → processing → shipping → delivered →
completed`; `shipping → delivery_failed → shipping` (giao lại) hoặc `cancel`;
hủy được từ `pending/confirmed/processing/delivery_failed`. Chuyển vô lý hoặc
lặp lại → 422. `deliver` fulfill tồn đúng một lần và với COD tự ghi nhận
`payment_status=paid` + payment `paid`. `cancel` giải phóng tồn + hoàn coupon.
Mọi transition ghi `order_status_histories` + audit `activity_logs`
(`order.transition.{action}`, old/new values, IP/user agent).

## Storefront

- Checkout nạp phương thức từ `/checkout/methods` (radio giao hàng gồm
  standard/express/economy theo DB, phí dự kiến; thanh toán COD/chuyển khoản
  VietQR VPBank — chọn chuyển khoản hiện khối ngân hàng + ảnh QR tĩnh của
  shop), tổng tiền cập nhật theo phương thức.
- Đặt Hàng: khóa nút chống bấm đúp + `Idempotency-Key` mỗi lần đặt; lỗi
  tồn/giá/mã giảm hiển thị rõ và tải lại giỏ; thành công xóa nháp + giỏ trống,
  chuyển trang xác nhận `#/order-success` với mã đơn thật/tổng/phương thức/
  hướng dẫn thanh toán; đơn chuyển khoản hiện QR VietQR động đúng số tiền +
  nội dung chứa mã đơn kèm nút sao chép số tài khoản/số tiền/nội dung (tra
  cứu guest và chi tiết đơn trong Account cũng vậy). Đơn xuất hiện trong Account nếu đăng nhập (kèm nút
  hủy khi còn chờ/đã xác nhận).
- Tra cứu guest tại `#/order-lookup` (liên kết ở footer): mã đơn + phone/email,
  hủy đơn ngay tại kết quả tra cứu khi còn trạng thái cho phép.

## Kiểm chứng

- `OrderCheckoutApiTest`: 12 test / 132 assertions (methods, guest COD,
  customer chuyển khoản + account, idempotency replay/409/thiếu key, giỏ
  trống/hết hàng/tổng đổi rollback, coupon đúng một lần + hết lượt, tra cứu
  sai thông tin, hủy giải phóng một lần, IDOR, admin máy trạng thái + RBAC +
  fulfill + COD paid, admin hủy hoàn coupon, reserve đa kho, thẻ bị từ chối).
- Tranh chấp thật 2 process checkout biến thể tồn 1: đúng 1 đơn thành công,
  1 bị từ chối "đã hết hàng", reserved = 1 (chạy 2 lần).
- jsdom trên server dev thật: thêm giỏ → checkout (methods standard/express/
  economy, cod/bank_transfer) → bấm đúp Đặt Hàng → trang xác nhận mã đơn →
  giỏ trống → tra cứu → hủy; console không lỗi JS. Dữ liệu tạm đã dọn về seed.
- Toàn bộ suite: **124 passed, 5.356 assertions**.
- Chưa kiểm chứng tràn ngang mobile bằng trình duyệt thật (môi trường không có
  Chromium); layout checkout giữ nguyên, chỉ thêm radio từ API.

## Giới hạn

- Phí giao/thời gian giao là dữ liệu seed **dự kiến**, chờ thương hiệu chốt;
  chưa có đơn vị vận chuyển/mã vận đơn thật.
- Chuyển khoản VietQR tới VPBank (BIN 970432) theo `config/bank_transfer.php`
  / biến `BANK_TRANSFER_*`; QR động tạo ở backend (`BankTransferService` +
  `App\Support\QrCodeSvg`, không package mới). Admin vẫn xác nhận thủ công
  bằng `mark_paid` sau đối soát tiền vào; chưa có webhook tự động xác nhận.
  Cổng thanh toán thẻ/hoàn tiền tự động thuộc module Payment sau.
- Email xác nhận đơn tự động chưa gửi (chưa cấu hình mailer thật); khách lưu
  mã đơn để tra cứu.
- Idempotency lưu ở `activity_logs` (không unique index riêng): an toàn nhờ
  khóa giỏ + transaction + retry; nếu cần bảo đảm cứng ở quy mô lớn nên thêm
  bảng `idempotency_keys` với unique key ở module hạ tầng sau.
