# Module Authentication + Customer — Backend/API + nối storefront (14/12/2026)

Đăng ký/đăng nhập thật (Sanctum Bearer token), quên/đặt lại/đổi mật khẩu,
hồ sơ, sổ địa chỉ và lịch sử đơn hàng (chỉ đọc) cho khách hàng; storefront
Blade nối toàn bộ auth UI + trang tài khoản. **Không đổi schema** (dùng sẵn
`users`, `customer_profiles`, `customer_addresses`, `orders` + snapshot,
`password_reset_tokens`, RBAC). Không tạo đơn/thanh toán/wishlist API ở
module này. Không cài package mới.

## Chính sách tài khoản

- **Chưa bắt buộc xác minh email để mua hàng.** Sau đăng ký
  `email_verified_at = null`, token được cấp ngay, khách mua hàng bình
  thường; xác minh email bổ sung sau (giao diện ghi rõ trạng thái chưa
  xác minh trong trang tài khoản).
- Role khách hàng là **`Customer`** (guard `web`, đúng RolePermissionSeeder;
  đăng ký tự tạo role nếu chưa seed để không gãy luồng).
- Email/phone **duy nhất kể cả bản ghi soft-deleted** (unique ở tầng DB):
  tài khoản đã xoá mềm vẫn giữ email/phone, đăng ký lại trả 422 — tránh
  chiếm danh tính. Phone chuẩn hoá `+84`/`84`/khoảng trắng về dạng
  `0(3|5|7|8|9)xxxxxxxx` trước khi lưu/so khớp.
- Mật khẩu: tối thiểu 8 ký tự, gồm chữ và số, phải xác nhận khớp; lưu
  dạng hash. Không log mật khẩu/token ở bất cứ đâu.
- Token: mặc định **7 ngày**, `remember=true` **30 ngày** qua
  `expires_at` từng token; `config/sanctum.php` `expiration` là trần
  30 ngày (`SANCTUM_EXPIRATION=43200` phút trong `.env.example` — nếu
  `.env` thật đang đặt giá trị nhỏ hơn, token remember sẽ bị trần đó cắt).
- Tài khoản `status != active`: đăng nhập 403, token cũ bị middleware
  `active.user` chặn 403.

## Endpoints Auth (`/api/v1/auth`)

Response chuẩn `{success, message, data, meta}` / lỗi
`{success, message, errors}` (validation 422 tiếng Việt theo trường).

| Method | Đường dẫn | Quyền | Mô tả |
|---|---|---|---|
| POST | `/auth/register` | public, throttle 5/phút/IP | Đăng ký + cấp token ngay (201), merge giỏ guest |
| POST | `/auth/login` | public, throttle 5/phút/định danh+IP | Đăng nhập email **hoặc** phone, merge giỏ guest |
| POST | `/auth/forgot-password` | public, throttle 5/phút/email+IP | Gửi email reset qua Password broker, chống liệt kê email |
| POST | `/auth/reset-password` | public, throttle 5/phút/email+IP | Đặt lại mật khẩu bằng token trong email |
| GET | `/auth/me` | Bearer + active | User kèm `profile`, roles/permissions |
| POST | `/auth/logout` | Bearer + active | Thu hồi token hiện tại |
| POST | `/auth/change-password` | Bearer + active | Đổi mật khẩu, thu hồi token khác, giữ token hiện tại |
| POST | `/auth/revoke-all` | Bearer + active | Thu hồi mọi token của chính mình |
| DELETE | `/auth/tokens/{id}` | Bearer + active | Thu hồi 1 token của chính mình (của người khác: 404) |

### Register

Body: `name` (≥2), `email`, `phone`, `password` + `password_confirmation`,
`terms` (bắt buộc `accepted`), tuỳ chọn `guest_token`, `device_name`,
`remember`. Tạo user + role `Customer` + `customer_profiles` trong
transaction; tách họ/tên theo quy ước Việt Nam (từ đầu = `last_name`,
phần còn lại = `first_name`, như CustomerSeeder). Nếu có `guest_token`,
giỏ guest được gộp vào giỏ tài khoản (cắt theo tồn như Cart module).

Response 201 `data`: `{token, token_type:"Bearer", expires_at, user, cart}`
(`cart` null nếu không gửi `guest_token`; có merge thì kèm
`cart.merge.{merged_lines,capped[]}`).

### Login

Body: `login` (email hoặc phone) **hoặc** `email` cũ (tương thích ngược;
giá trị phone trong field `email` cũng được chấp nhận), `password`,
tuỳ chọn `remember`, `guest_token`, `device_name`.
Sai thông tin/không tồn tại: cùng **401** thông điệp chung
"Email/số điện thoại hoặc mật khẩu không đúng." (không liệt kê tài khoản).
Định danh sai định dạng: 422 (`errors.login`, hoặc `errors.email` nếu
client cũ chỉ gửi field `email`). Response như register (200).

### Forgot / Reset password

- `POST /auth/forgot-password {email}`: **luôn 200** cùng một thông điệp
  chung dù email có tồn tại hay không; không trả token trong response.
  Chỉ khi tài khoản tồn tại + `active` mới gọi Password broker
  (`Password::sendResetLink`); broker tự throttle 60 giây/email
  (`config/auth.php` `passwords.users.throttle`), token hết hạn
  **60 phút** (`expire`), lưu dạng hash ở `password_reset_tokens`.
- Email do `App\Notifications\ResetPasswordNotification` gửi (tiếng Việt),
  link: `{APP_URL}/#/reset-password?token=...&email=...`.
- **Dev:** `MAIL_MAILER=log` (mặc định `.env.example`) ghi email vào
  `storage/logs/laravel.log`, **không gửi email thật**. Production phải
  cấu hình mailer thật + `APP_URL` đúng domain trước khi công bố tính năng.
- `POST /auth/reset-password {token, email, password, password_confirmation}`:
  token sai/hết hạn/đã dùng/email không khớp → 422 `errors.token` thông
  điệp chung. Thành công: đổi mật khẩu, xoá token reset (dùng 1 lần),
  **thu hồi mọi Sanctum token** (mọi phiên bị đăng xuất), không tự cấp
  token mới — khách đăng nhập lại bằng mật khẩu mới.

### Change password

Body: `current_password`, `new_password` + `new_password_confirmation`
(chấp nhận alias `password`/`password_confirmation`). Mật khẩu mới phải
khác mật khẩu hiện tại và đạt quy tắc 8 ký tự chữ+số. Sai mật khẩu hiện
tại: 422 `errors.current_password`. Thành công thu hồi mọi token khác,
giữ token đang dùng.

## Endpoints Customer (`/api/v1/customer`, Bearer + active)

Chỉ dữ liệu của chính khách đang đăng nhập; tài nguyên của khách khác
trả **404** (chống IDOR). Đơn hàng **chỉ đọc**.

| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/customer/overview` | `user`, `profile`, `stats`, `default_address`, `recent_orders` (5 đơn mới nhất) |
| GET | `/customer/profile` | User kèm profile |
| PUT/PATCH | `/customer/profile` | Cập nhật hồ sơ |
| GET | `/customer/addresses` | Danh sách địa chỉ (mặc định lên đầu) |
| POST | `/customer/addresses` | Thêm địa chỉ (201) |
| GET | `/customer/addresses/{id}` | Chi tiết địa chỉ |
| PUT/PATCH | `/customer/addresses/{id}` | Cập nhật địa chỉ |
| DELETE | `/customer/addresses/{id}` | Xoá mềm địa chỉ |
| POST | `/customer/addresses/{id}/default` | Đặt làm mặc định |
| GET | `/customer/orders` | Lịch sử đơn: lọc/tìm/sắp xếp/phân trang |
| GET | `/customer/orders/{id\|order_number}` | Chi tiết đơn theo id hoặc mã đơn |

- **Overview stats:** `orders_count`, `processing_count`
  (pending/confirmed/processing/shipping), `delivered_count`
  (delivered/completed), `cancelled_count`, `total_spent` = tổng
  `grand_total` các đơn **đã giao/hoàn thành** (delivered/completed),
  `currency: "VND"`. Tiền trả dạng chuỗi thập phân `"1000000.00"`.
- **Profile update:** `name`, `phone` (duy nhất trừ chính mình, kể cả
  soft-deleted khác; đổi phone thì `phone_verified_at` về null),
  `first_name`, `last_name`, `date_of_birth` (không ở tương lai),
  `gender` (`female|male|other`), `avatar_path` (chỉ đường dẫn tương đối
  nội bộ hoặc URL https; chưa có upload ảnh ở module này). **Email không
  đổi được** ở module này (tránh chiếm tài khoản khi chưa có xác minh).
- **Addresses:** `label`, `recipient_name`, `phone`, `province`,
  `district`, `ward`, `address_line`, `postal_code`, `country_code`
  (chỉ `VN`), `is_default`. Quy tắc mặc định (transaction + khoá dòng
  user để serialize, tối đa 1 mặc định):
  - Địa chỉ đầu tiên tự thành mặc định.
  - Tạo/sửa với `is_default=true` gỡ mặc định của địa chỉ còn lại.
  - Không tự gỡ mặc định duy nhất qua update `is_default=false` (bị bỏ qua).
  - **Xoá địa chỉ mặc định: địa chỉ còn lại mới nhất (id lớn nhất) tự
    thành mặc định**; không còn địa chỉ nào thì không có mặc định.
- **Orders list:** query `order_status` (pending/confirmed/processing/
  shipping/delivered/completed/cancelled/returned; alias `status`),
  `payment_status` (unpaid/pending/processing/paid/failed/cancelled/
  refund_pending/refunded/partially_refunded), `keyword` tìm theo
  `order_number` (alias `q`/`search`), `sort` whitelist
  `newest|oldest|total_desc|total_asc|total`, `per_page` 1–50 (mặc định
  10), `page`. Ngoài whitelist: 422. Response kèm `meta` phân trang,
  mỗi đơn có `items_count`, `total_quantity`, phương thức thanh
  toán/giao hàng (code+name).
- **Order detail:** snapshot `items` (tên/SKU/màu/size/ảnh/giá/số lượng),
  `addresses` + `shipping_address`, `payments` (trạng thái/số tiền/
  phương thức/thời điểm — **không** `raw_response`, không
  `gateway_transaction_id`), `shipments` + `histories` (mã vận đơn,
  carrier, trạng thái), `status_histories` timeline 3 trục (không lộ
  `changed_by` nhân sự), tổng tiền + coupon snapshot.

## Storefront (`resources/views/velnora.blade.php`)

Giữ nguyên thiết kế/typography/hash routing; Account không chứa form auth.

- **AuthService JS:** token lưu `localStorage`
  (`velnora_daily_auth_token`), `apiFetch` gắn `Authorization: Bearer`
  cho cart/customer calls; boot khôi phục phiên qua `GET /auth/me`
  (401/403 → xoá token về guest; lỗi mạng giữ token thử lại lần sau);
  `isAuthed()` đọc phiên thật.
  - ⚠️ **Giới hạn XSS:** token trong `localStorage` đọc được bởi mọi
    script chạy trên trang. Đây là kiến trúc hiện tại của storefront
    (cùng origin, không cookie session); giảm rủi ro bằng không chèn
    script bên thứ ba chưa kiểm chứng, escape mọi dữ liệu hiển thị
    (`esc()`), token hết hạn 7/30 ngày và thu hồi được phía server.
    Nâng cấp tương lai: cookie `HttpOnly` + Sanctum stateful/CSRF.
- `#/login` (email/phone, remember 30 ngày, hiện/ẩn mật khẩu giữ nguyên),
  `#/register`, `#/forgot-password` gọi API thật; lỗi validation server
  hiển thị tại đúng trường + thông điệp tổng; thành công gửi kèm
  `guest_token` để merge giỏ, xoá guest token, tải lại giỏ, điều hướng
  `returnTo` (mặc định `#/account`).
- `#/reset-password?token=...&email=...` (route hash mới): form đặt lại
  mật khẩu, thành công về `#/login` kèm flash; thiếu token báo rõ +
  link yêu cầu liên kết mới.
- Icon người/menu mobile: đã đăng nhập → `#/account`, chưa → `#/login`
  với `returnTo=#/account`. `#/account/*` chặn khách chưa đăng nhập
  (kể cả chi tiết đơn, `returnTo` giữ đúng đích); đã đăng nhập vào trang
  auth → `#/account`.
- `#/account` tabs overview/profile/orders/addresses/wishlist/password
  dùng API thật: tổng quan + thống kê + địa chỉ mặc định + đơn gần đây;
  sửa hồ sơ (email khoá); CRUD địa chỉ + đặt mặc định + xoá có xác nhận;
  lịch sử đơn lọc trạng thái/tìm mã/sắp xếp/phân trang + chi tiết
  `#/account/orders/{id}` (sản phẩm, tổng tiền, địa chỉ, thanh toán,
  vận chuyển, timeline); đổi mật khẩu; **ĐĂNG XUẤT** cuối sidebar gọi
  `POST /auth/logout`, xoá token + dữ liệu tài khoản khỏi UI, giỏ quay
  về guest mới. Loading/error/retry cho từng tab; API lỗi không crash
  trang; phiên hết hạn (401/403) tự về `#/login` kèm `returnTo`.
- **Wishlist vẫn `localStorage`, chưa đồng bộ tài khoản** (ghi rõ trên
  giao diện + FAQ/chính sách đã cập nhật đúng thực tế này).
- Checkout: khách thấy link đăng nhập giữ `returnTo=#/checkout`; đã
  đăng nhập điền sẵn tên/email/phone + địa chỉ mặc định vào trường còn
  trống (không ghi đè nháp). Checkout vẫn **chưa tạo đơn/thanh toán
  thật** và ghi rõ điều đó.

## Kiểm thử

- `tests/Feature/Api/AuthCustomerApiTest.php`: 11 test / 158 assertions —
  register (role/profile/token 7 ngày/email chưa xác minh), trùng
  email/phone kể cả soft-deleted, terms, mật khẩu yếu; login
  email/phone/field cũ, remember 30 ngày, sai/không tồn tại cùng 401,
  inactive 403; merge giỏ khi register + login; change-password sai cũ +
  token khác bị thu hồi/giữ token hiện tại; forgot không liệt kê email +
  `Notification::fake` kiểm link `#/reset-password`; reset đúng/hết
  hạn/dùng lại + thu hồi mọi token; overview/profile (phone trùng);
  addresses CRUD/mặc định duy nhất/xoá mặc định/IDOR; orders
  list/filter/search/sort/pagination/detail theo id+mã/IDOR/không lộ
  raw payload; rate limit register/forgot/reset.
- Toàn bộ suite: **112 passed, 5.224 assertions**. Tổng API:
  **120 routes** (+17 so với 103 của module Cart).
- HTTP thật (`artisan serve` + script): guest cart → register merge →
  `me` → thêm địa chỉ mặc định → overview → forgot (200, không lộ token;
  email reset ghi vào mail log dev) → logout → `me` 401; khách seed
  `khach01@example.com` đăng nhập, xem 1 đơn `ORD-202612-0001` + chi
  tiết (2 items, payment, timeline, không raw payload), overview, logout.
- Storefront jsdom (server thật, viewport đặt 390px): register (merge
  giỏ badge=1, guest token bị xoá) → account/overview → thêm địa chỉ mặc
  định → checkout điền sẵn tên/email/phone/địa chỉ → logout (token xoá,
  giỏ guest mới trống) → vào `#/account/orders` bị chặn về login →
  đăng nhập bằng phone quay lại đúng `#/account/orders` → sửa profile
  trùng phone hiện lỗi server tại trường; forgot → lấy link từ mail log
  → `#/reset-password` đặt lại → về login kèm flash → đăng nhập mật khẩu
  mới vào account. Console sạch cả hai flow.
- Mobile 390px: jsdom không đo layout thật nên **chưa kiểm chứng tràn
  ngang bằng trình duyệt thật** (môi trường không có Chromium); CSS mới
  chỉ dùng grid `minmax(0,1fr)`, `flex-wrap`, `overflow-wrap` theo token
  hiện có, không thêm chiều rộng cố định.
- Dữ liệu tạm đã dọn: xoá 2 user kiểm tra + token + giỏ guest phát sinh;
  DB dev về đúng seed (21 user/20 khách Customer/10 đơn/6 giỏ seed,
  0 personal access token).

## Giới hạn / việc để module sau

- Chưa xác minh email/phone, chưa đổi email, chưa upload avatar, chưa
  đồng bộ wishlist, chưa có quản lý phiên/thiết bị trên UI (API
  revoke-all/revoke-token đã có).
- Email reset cần mailer thật + `APP_URL` production; hiện dev là log.
- Token `localStorage` (giới hạn XSS ở trên) — cân nhắc cookie HttpOnly
  khi chốt kiến trúc production.
- Module tiếp theo đề xuất: **Order/Checkout** (tạo đơn từ giỏ, reserve
  tồn, snapshot, COD/chuyển khoản QR) nối checkout hiện tại, sau đó
  Payment gateway/webhook.
