# Admin Giai đoạn 7 — Customer Management

Mục **Khách hàng** trong `/admin`: danh sách, thống kê, chi tiết, sửa
thông tin, khóa/mở khóa, xóa mềm/khôi phục, gửi liên kết đặt lại mật
khẩu, ghi chú nội bộ và xuất CSV. Bổ sung Admin Customer API an toàn;
không đổi schema, không thêm package/font, không sửa storefront.
Tổng API: **207 routes** (+12).

Chỉ tài khoản có role **Customer** xuất hiện và thao tác được qua mục
này; nhân sự trả 404 (quản trị nhân sự thuộc Giai đoạn 8 —
`users.manage`). Không bao giờ trả mật khẩu/token qua API.

## Định nghĩa số liệu

- **Tổng chi tiêu (`total_spent`)**: chi tiêu ròng hàng hóa của đơn
  `delivered`/`completed` — `subtotal - discount_total + tax_total` —
  trừ hoàn tiền `completed` của chính các đơn đó. Cùng định nghĩa
  doanh thu ròng Dashboard, **không cộng phí giao**. Lưu ý khác tổng
  `grand_total` ở trang tài khoản của khách (có gồm phí giao).
- **Đã mua**: có ít nhất một đơn không hủy (như Dashboard).
- **Khách quay lại 30 ngày**: có đơn không hủy trong 30 ngày gần nhất
  và ít nhất một đơn không hủy trước đó; tỷ lệ quay lại =
  quay lại / đã mua (như Dashboard).
- **Top khách chi tiêu**: 5 khách chi tiêu ròng cao nhất toàn thời gian.

## Giao diện

- Thẻ thống kê: tổng khách (đang hoạt động/đã khóa), khách mới 30
  ngày, khách quay lại 30 ngày + tỷ lệ, đã mua/chưa mua + đã xác minh
  email; bảng top khách chi tiêu.
- Tab đếm Đang hoạt động / Đã khóa (số đếm áp mọi bộ lọc trừ trạng
  thái). Tìm tên/email/số điện thoại không dấu, lọc xác minh email,
  đã mua/chưa mua, khoảng ngày đăng ký, đã xóa, sắp xếp
  đăng ký/tên/chi tiêu/số đơn/đơn gần nhất, phân trang 10/20/50.
- Bảng: avatar (ảnh hồ sơ hoặc chữ viết tắt), tên/email/phone, ngày
  đăng ký + xác minh email, trạng thái, số đơn (kèm đã giao), tổng
  chi tiêu ròng, đơn gần nhất. **Xuất CSV** theo bộ lọc hiện tại
  (tối đa 5.000 dòng, chống formula injection, BOM tiếng Việt).
- Chi tiết: hồ sơ, sổ địa chỉ (mặc định trước), lịch sử đơn liên kết
  chi tiết đơn Giai đoạn 6, sản phẩm yêu thích, đánh giá của khách,
  ghi chú nội bộ.
- Thao tác (chỉ khi có `customers.update`, xác nhận trước thao tác
  nguy hiểm): sửa họ tên/email/phone/họ/tên/ngày sinh/giới tính —
  email/phone duy nhất toàn hệ thống, đổi email/phone đặt lại trạng
  thái xác minh tương ứng; **khóa** tài khoản (thu hồi mọi token,
  chặn đăng nhập) / **mở khóa**; **xóa mềm** — chặn khi khách còn đơn
  đang xử lý (`pending`/`confirmed`/`processing`/`shipping`) — và
  **khôi phục**; **gửi liên kết đặt lại mật khẩu** qua Password broker
  hiện có, không hiển thị token/mật khẩu.
- Ghi chú nội bộ lưu `activity_logs` (`customers.note`) vì schema
  không có bảng ghi chú khách hàng; chỉ nhân sự nhìn thấy.
- Menu/nút theo permission thật; backend kiểm tra độc lập. Toast,
  skeleton, empty/error + thử lại, bảng cuộn ngang trên mobile.

## API bổ sung

| Endpoint | Quyền | Chức năng |
|---|---|---|
| `GET /api/v1/admin/customers` | `customers.view` | Lọc/tìm/sắp xếp/phân trang, aggregate đơn/chi tiêu, `meta.status_counts` |
| `GET /api/v1/admin/customers/stats` | `customers.view` | Tổng/mới/quay lại/đã mua/top chi tiêu |
| `GET /api/v1/admin/customers/export` | `customers.view` | CSV theo bộ lọc, tối đa 5.000 dòng |
| `GET /api/v1/admin/customers/{id}` | `customers.view` | Hồ sơ/địa chỉ/đơn/wishlist/đánh giá/ghi chú |
| `PUT/PATCH /api/v1/admin/customers/{id}` | `customers.update` | Sửa liên hệ/hồ sơ, chống trùng email/phone |
| `POST /api/v1/admin/customers/{id}/lock` | `customers.update` | Khóa + thu hồi mọi token |
| `POST /api/v1/admin/customers/{id}/unlock` | `customers.update` | Mở khóa |
| `DELETE /api/v1/admin/customers/{id}` | `customers.update` | Xóa mềm, chặn khi còn đơn đang xử lý |
| `POST /api/v1/admin/customers/{id}/restore` | `customers.update` | Khôi phục tài khoản đã xóa mềm |
| `POST /api/v1/admin/customers/{id}/password-reset` | `customers.update` | Gửi liên kết reset qua broker, không lộ token |
| `POST /api/v1/admin/customers/{id}/notes` | `customers.update` | Thêm ghi chú nội bộ |

Mọi thao tác ghi ghi audit `activity_logs` (`customers.updated`,
`customers.locked`, `customers.unlocked`, `customers.deleted`,
`customers.restored`, `customers.password_reset_sent`,
`customers.note`) kèm old/new values, IP, user agent; không ghi mật
khẩu/token/secret.

## Phân quyền

| Quyền | Giao diện |
|---|---|
| `customers.view` | Xem danh sách/thống kê/chi tiết, xuất CSV (Super Admin/Admin/Order Manager/Customer Support) |
| `customers.update` | Sửa/khóa/mở khóa/xóa/khôi phục/reset/ghi chú (Super Admin/Admin/Customer Support) |

Không thêm permission mới (giữ **33 permissions / 7 roles**); dùng lại
`customers.view`, `customers.update` đã có trong RBAC từ trước.

## Kiểm chứng

- Test mới `AdminCustomerManagementTest` (**7 test / 110 assertions**):
  lọc/tìm không dấu/tab counts/chi tiêu ròng đúng định nghĩa (trừ hoàn
  tiền completed, không cộng phí giao, đơn hủy/pending không tính);
  chi tiết đủ hồ sơ/địa chỉ/đơn/wishlist/đánh giá/ghi chú, nhân sự
  404; sửa trùng email/phone bị chặn, đổi email/phone đặt lại xác
  minh; khóa thu hồi token + chặn đăng nhập, mở khóa đăng nhập lại;
  xóa chặn khi còn đơn đang xử lý, xóa mềm/khôi phục; reset gửi
  notification không lộ token trong response/audit; xuất CSV chống
  formula injection; RBAC từng thao tác, khách thường 403, guest 401.
- Toàn bộ suite: **181 test / 6.017 assertions passed** (trước:
  174 / 5.907).
- Probe jsdom trên server dev thật bằng tài khoản tạm đủ quyền Giai
  đoạn 7 + khách tạm: menu Khách hàng không còn nhãn giai đoạn, danh
  sách 21 khách (20 seed + 1 tạm) + tab counts + thẻ thống kê + top
  chi tiêu, tìm không dấu ra đúng 1, chi tiết đủ địa chỉ/đơn/chi tiêu,
  sửa tên, thêm ghi chú, khóa/mở khóa qua modal xác nhận, liên kết
  chi tiết đơn Giai đoạn 6, xóa mềm + lọc Đã xóa + khôi phục; console
  không lỗi JS. Probe phát hiện và đã sửa: quay lại menu Khách hàng
  từ chi tiết đơn vẫn kẹt trang chi tiết, và số đơn/chi tiêu về 0 sau
  sửa/khóa do refresh mất aggregate. Dữ liệu probe đã dọn về đúng seed
  (21 user, 20 khách, 10 đơn), server kiểm tra đã dừng.

## Giới hạn

- Email đặt lại mật khẩu: môi trường phát triển `MAIL_MAILER=log` chỉ
  ghi log, **chưa gửi thật**; giao diện và API đều ghi rõ. Production
  cần mailer thật + `APP_URL` đúng domain.
- Ghi chú nội bộ lưu `activity_logs`, chưa có sửa/xóa ghi chú; quy mô
  lớn nên tách bảng riêng.
- Chưa kiểm chứng tràn ngang bằng Chromium thật (jsdom + breakpoint
  CSS + bảng cuộn ngang như các giai đoạn trước).
- Token Admin localStorage có giới hạn XSS; production cân nhắc cookie
  HttpOnly, đổi/xóa tài khoản seed dev.
- Yêu cầu cài package setup trong repo tiếp tục không thực hiện vì
  ngoài phạm vi và trái ràng buộc không thêm package.

Chờ xác nhận của người dùng trước **Giai đoạn 8 — Staff & RBAC**.
