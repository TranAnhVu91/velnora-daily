# Module Cart — Backend/API + nối storefront (14/12/2026)

Giỏ hàng thật cho guest và customer, mã giảm giá từ database `coupons`,
tổng tiền tính phía server. Không đổi schema (dùng sẵn `carts.coupon_code`,
`carts.session_id`, `carts.expires_at`). Không tạo đơn, không thanh toán,
không giữ chỗ tồn kho ở giỏ (reserve chỉ khi đặt đơn — module Order sau).

## Nhận diện giỏ

- **Guest:** server cấp `guest_token` (64 ký tự ngẫu nhiên) ở lần gọi đầu;
  client gửi lại qua header `X-Guest-Token`. Database chỉ lưu
  `hash('sha256', token)` trong `carts.session_id` — token gốc không nằm ở DB.
  Giỏ guest hết hạn sau **30 ngày** (`expires_at`); token hết hạn/không tồn tại
  sẽ được cấp giỏ + token mới (giỏ cũ chuyển trạng thái `expired`).
- **Customer:** gửi `Authorization: Bearer <Sanctum token>`; giỏ gắn `user_id`,
  mỗi khách một giỏ `active`. Tài khoản không `active` bị chặn 403.
- Chống IDOR: item chỉ sửa/xoá được trong giỏ của chính token/tài khoản;
  item của giỏ khác trả 422 như không tồn tại.

## Endpoints (`/api/v1`, rate limit 120 req/phút)

| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/cart` | Xem giỏ (tự tạo nếu chưa có; trả `guest_token` khi mới cấp) |
| POST | `/cart/items` | Thêm biến thể `{product_variant_id\|variant_id, quantity?}` (1–99); trùng variant cộng dồn |
| PATCH/PUT | `/cart/items/{item}` | Cập nhật `{quantity?, product_variant_id?}`; đổi variant phải cùng sản phẩm, trùng dòng đích thì gộp |
| DELETE | `/cart/items/{item}` | Xoá một dòng (xoá dòng cuối thì gỡ luôn coupon) |
| DELETE | `/cart` | Xoá toàn bộ giỏ + coupon |
| POST | `/cart/coupon` | Áp mã `{code}` từ bảng `coupons` |
| DELETE | `/cart/coupon` | Gỡ mã |
| POST | `/cart/merge` | Gộp giỏ guest vào customer (bắt buộc đăng nhập); `{guest_token}` hoặc header `X-Guest-Token` |

Đăng nhập `POST /api/v1/auth/login` nhận thêm `guest_token` tuỳ chọn:
nếu có, giỏ guest được gộp vào tài khoản và response kèm `data.cart`
(+ `merge.merged_lines`, `merge.capped[]` các dòng bị cắt theo tồn).

## Quy tắc nghiệp vụ

- Giá luôn lấy tươi từ biến thể/sản phẩm (`unit_price`); `unit_price_snapshot`
  chỉ để tham chiếu, `price_changed` báo khi giá đã đổi từ lúc thêm vào giỏ.
  Giá/tổng tiền client gửi lên bị bỏ qua.
- Chỉ thêm được biến thể `active` của sản phẩm đã xuất bản, còn tồn khả dụng;
  số lượng mỗi dòng 1–99 và không vượt tồn tại thời điểm thao tác.
- Coupon kiểm tra: tồn tại, `active`, trong thời gian hiệu lực, đơn tối thiểu,
  `usage_limit`, `usage_limit_per_user` (với customer), trần giảm
  `max_discount_amount`; loại `percentage` / `fixed_amount` / `free_shipping`.
  **Không** ghi `coupon_usages` khi chưa đặt đơn. Mã không còn hợp lệ khi đọc
  giỏ được giữ lại với `coupon.valid=false` + thông điệp, giảm giá = 0.
- Tổng tiền server tính: `subtotal`, `discount_total`, `shipping_fee`,
  `shipping_discount`, `grand_total`. Phí giao lấy phương thức `standard`
  trong `shipping_methods` (dự kiến 35.000₫, miễn phí từ 1.500.000₫ sau giảm
  giá) và luôn kèm `shipping_is_estimate=true` + `shipping_note` — mức dự
  kiến, chưa phải chính sách chính thức.
- Mỗi dòng giỏ trả `quantity_available`, `in_stock`, `is_available`, `issue`
  (lý do không mua được, tiếng Việt) và `available_variants` cùng sản phẩm để
  storefront dựng chọn màu/size. Không lộ tồn theo kho/`on_hand`/`reserved`/giá vốn.
- Merge: cộng dồn theo variant, cắt theo tồn khả dụng + trần 99, bỏ biến thể
  ngừng bán/hết hàng, giữ coupon của customer (chưa có thì lấy của guest),
  giỏ guest chuyển `merged` và bị xoá dòng. Toàn bộ trong transaction + khoá dòng.
- Response chuẩn `{success, message, data, meta}` / lỗi
  `{success, message, errors}`; validation bằng Form Request, thông điệp tiếng Việt.

## Storefront (`resources/views/velnora.blade.php`)

- Cart drawer, trang giỏ, tóm tắt checkout đọc/ghi Cart API; localStorage chỉ
  giữ guest token (wishlist vẫn localStorage — module riêng sau).
- Giỏ/mã giảm localStorage cũ được migrate lên API một lần rồi xoá key cũ;
  mã mẫu cũ `VELNORA10` không có trong database sẽ báo không còn hiệu lực.
- Đổi màu/size, tăng/giảm số lượng, xoá + Hoàn tác, chuyển sang yêu thích,
  áp/gỡ mã đều qua API; lỗi hiển thị toast + tải lại giỏ từ server; giỏ lỗi
  tải có trạng thái lỗi + nút Thử Lại trong drawer.
- Checkout vẫn chưa tạo đơn/thanh toán thật và ghi rõ điều đó trên giao diện.

## Kiểm thử

- `tests/Feature/Api/CartApiTest.php`: 8 test / 84 assertions — guest tạo
  giỏ/thêm/cập nhật/đổi variant/xoá, IDOR guest + customer, hết hàng/ngừng
  bán/draft/vượt tồn, giá tươi, coupon hợp lệ/hết hạn/giới hạn/đơn tối
  thiểu/free-shipping/per-user/gỡ mã (không ghi `coupon_usages`), merge khi
  login bị cắt theo tồn, giỏ guest hết hạn.
- Toàn bộ suite: **101 passed, 5.066 assertions**. Tổng API: **103 routes**.
- HTTP/jsdom trên server thật: migrate giỏ cũ + mã `VELNORA10` bị từ chối,
  áp `WELCOME10` đúng tổng (1.080.000 − 108.000 + 35.000 = 1.007.000₫),
  tăng số lượng, reload giữ giỏ + coupon từ API, đổi size, gỡ mã, console sạch.
  Chưa kiểm chứng tràn ngang mobile bằng trình duyệt thật (môi trường không có
  Chromium; CSS/layout không thay đổi trong module này).

## Giới hạn / việc để module sau

- Auth UI trên storefront chưa nối backend nên merge khi đăng nhập mới có ở
  API; nối khi làm module Authentication/Customer.
- Phí giao + ngưỡng freeship là dữ liệu seed dự kiến, chờ thương hiệu chốt.
- Coupon chưa hỗ trợ điều kiện theo danh mục/sản phẩm (schema hiện tại không có).
- Giỏ guest hết hạn được đánh dấu khi token được dùng lại; chưa có job dọn định kỳ.
