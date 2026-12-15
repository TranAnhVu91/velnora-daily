# Admin Giai đoạn 8 — Staff & RBAC

Nhân viên, vai trò, ma trận phân quyền, tài khoản và hồ sơ cá nhân trong
`/admin`. Chỉ Giai đoạn 8; dừng chờ xác nhận trước Giai đoạn 9
(System Management). Không đổi schema, không thêm package/font,
không sửa storefront, không lộ mật khẩu/token.

## Phạm vi

- **Nhân viên** (`users.manage`): danh sách avatar/tên/email/phone/vai trò/
  trạng thái/đăng nhập gần nhất (suy ra từ audit `admin.login`, schema không
  có cột riêng), tab Đang hoạt động/Đã khóa, tìm tên/email/phone, lọc vai
  trò/đã xóa, sắp xếp, phân trang. Thêm nhân viên bằng mật khẩu tạm do người
  tạo nhập (≥8 ký tự, chữ + số, xác nhận) hoặc gửi liên kết đặt lại mật khẩu
  (mật khẩu ngẫu nhiên, không hiện token). Chi tiết kèm quyền hiệu lực;
  sửa thông tin/gán vai trò; khóa/mở khóa; xóa mềm/khôi phục; gửi reset.
  Chỉ tài khoản có vai trò nhân sự (khác `Customer`) — khách hàng trả 404,
  quản trị ở mục Khách hàng (Giai đoạn 7).
- **Vai trò** (`roles.manage`): danh sách số nhân viên/số quyền, thêm/sửa/xóa
  vai trò tùy chỉnh. Vai trò hệ thống (7 vai trò seed) không xóa/đổi tên,
  chỉ sửa mô tả + quyền; `Super Admin` và `Customer` bất biến hoàn toàn
  qua API. Xóa vai trò tùy chỉnh bị chặn khi còn nhân viên.
- **Phân quyền** (`roles.manage`): ma trận permission theo nhóm
  (dashboard/products/orders/…) × vai trò, bật/tắt nhiều ô, hoàn tác,
  lưu có xác nhận; cột Super Admin/Customer khóa. Lưu từng vai trò đã sửa
  qua `PUT /roles/{id}/permissions`.
- **Tài khoản** (`users.manage`): tổng quan nhân viên đang hoạt động/đã khóa,
  vai trò, số nhân viên theo vai trò, lối tắt sang Nhân viên/Vai trò/Phân quyền.
- **Hồ sơ cá nhân** (mọi nhân sự): xem vai trò/quyền hiệu lực, sửa tên/số
  điện thoại, tải avatar JPG/PNG/WebP ≤5MB (lưu `storage/app/public/avatars`,
  tên UUID, xóa avatar cũ), đổi mật khẩu qua `POST /api/v1/auth/change-password`
  hiện có — thu hồi mọi phiên khác, giữ phiên hiện tại.

## Quy tắc bảo mật (backend, `StaffRbacService`)

- Không tự nâng quyền: không tự sửa vai trò, tự khóa hay tự xóa chính mình (403).
- Chỉ Super Admin mới cấp vai trò Super Admin và mới sửa/khóa/xóa/gửi reset
  cho tài khoản Super Admin (403 với Admin thường).
- Không khóa/xóa/hạ quyền Super Admin **active cuối cùng** (422).
- Người không phải Super Admin không gán vai trò/quyền vượt quyền hiệu lực
  của chính mình — áp dụng khi tạo/sửa nhân viên, tạo vai trò và lưu ma trận
  (kể cả gỡ quyền mình không có khỏi một vai trò).
- Không gán vai trò `Customer` qua mục Nhân viên (422); role/permission ID
  không tồn tại bị 422, không tin frontend.
- Đổi vai trò nhân viên hoặc đổi quyền của vai trò: thu hồi mọi token liên
  quan để quyền mới áp dụng ngay. Khóa/xóa nhân viên cũng thu hồi token.
- Mọi thao tác ghi ghi audit `activity_logs` (`staff.*`, `roles.*`,
  `admin.profile_updated`, `admin.avatar_updated`), không ghi mật khẩu/token.
- Menu/nút theo permission thật (`users.manage`/`roles.manage`); backend
  kiểm tra độc lập bằng Policy. Danh sách vai trò/quyền cho phép cả
  `users.manage` (để gán vai trò khi quản lý nhân viên), ghi vẫn cần
  `roles.manage`.

Lưu ý vận hành: trong seed hiện tại chỉ Super Admin có `roles.manage`
(Admin có `users.manage` nhưng không có `roles.manage`), nên mặc định chỉ
Super Admin sửa được ma trận quyền; Admin quản lý nhân viên trong phạm vi
quyền của mình.

## API bổ sung (+20 route, tổng 227)

| Endpoint | Quyền | Chức năng |
|---|---|---|
| `GET/POST /api/v1/admin/staff` | `users.manage` | Danh sách (lọc/tìm/sắp xếp/phân trang, `meta.status_counts`) / tạo nhân viên |
| `GET/PUT/PATCH /api/v1/admin/staff/{id}` | `users.manage` | Chi tiết kèm quyền hiệu lực / sửa thông tin + vai trò |
| `POST /api/v1/admin/staff/{id}/lock` · `/unlock` | `users.manage` | Khóa thu hồi token / mở khóa |
| `DELETE /api/v1/admin/staff/{id}` · `POST …/restore` | `users.manage` | Xóa mềm / khôi phục |
| `POST /api/v1/admin/staff/{id}/password-reset` | `users.manage` | Gửi liên kết reset qua broker, không lộ token |
| `GET /api/v1/admin/roles` | `roles.manage` hoặc `users.manage` | Vai trò + số nhân viên/quyền + `permission_ids` |
| `POST /api/v1/admin/roles` | `roles.manage` | Tạo vai trò tùy chỉnh (kèm `permission_ids` tùy chọn) |
| `PUT/PATCH /api/v1/admin/roles/{id}` | `roles.manage` | Sửa tên (tùy chỉnh)/mô tả |
| `DELETE /api/v1/admin/roles/{id}` | `roles.manage` | Xóa vai trò tùy chỉnh không còn nhân viên |
| `PUT /api/v1/admin/roles/{id}/permissions` | `roles.manage` | Lưu ma trận quyền, thu hồi token nhân viên liên quan |
| `GET /api/v1/admin/permissions` | `roles.manage` hoặc `users.manage` | Danh mục quyền theo nhóm |
| `PUT/PATCH /api/v1/admin/profile` | nhân sự đã đăng nhập | Sửa tên/số điện thoại của mình |
| `POST /api/v1/admin/profile/avatar` | nhân sự đã đăng nhập | Tải avatar |

## Database

Không đổi schema, không thêm permission (giữ 33 permissions / 7 roles,
dùng lại `users.manage`/`roles.manage`). Đọc/ghi `users`,
`customer_profiles` (avatar), `roles`, `permissions`, `model_has_roles`,
`model_has_permissions`, `role_has_permissions`, `personal_access_tokens`
(thu hồi), `activity_logs` (audit + suy ra lần đăng nhập gần nhất).

## Kiểm chứng

- `AdminStaffRbacTest`: 5 test / 86 assertions — CRUD nhân viên, khóa thu hồi
  token + chặn phiên cũ, khách hàng ẩn khỏi mục nhân viên (404), tự nâng
  quyền bị chặn, Admin cấp Super Admin/gán quyền vượt phạm vi bị chặn,
  bảo vệ Super Admin active cuối cùng, đổi vai trò/quyền thu hồi token,
  vai trò hệ thống/bất biến, xóa vai trò đang có người bị chặn, RBAC thiếu
  quyền, hồ sơ cá nhân + đổi mật khẩu thu hồi phiên khác.
- Toàn bộ suite: **186 passed / 6.103 assertions**.
- Probe jsdom trên server dev bằng tài khoản tạm có `users.manage` +
  `roles.manage` (không phải Super Admin): menu đủ 4 mục không nhãn giai
  đoạn, danh sách nhân viên + tab counts, ô Super Admin bị khóa trên form,
  tạo nhân viên + chi tiết quyền hiệu lực, khóa/mở khóa qua modal, tạo vai
  trò tùy chỉnh, ma trận quyền bật ô + lưu có xác nhận, tổng quan Tài khoản,
  sửa hồ sơ cá nhân; console không lỗi JS. Lần tạo nhân viên đầu tiên gán
  vai trò có quyền vượt quyền người thao tác bị backend chặn 403 đúng quy
  tắc. Dữ liệu probe đã dọn về seed: 21 user (1 Super Admin, 20 khách),
  7 roles, 33 permissions.

## Giới hạn

- Email đặt lại mật khẩu: dev `MAIL_MAILER=log` chỉ ghi log, chưa gửi thật;
  production cần mailer thật + `APP_URL` đúng domain.
- Đăng nhập gần nhất suy ra từ audit `admin.login`, không phải cột riêng.
- Chưa kiểm chứng tràn ngang bằng Chromium thật (jsdom + breakpoint CSS,
  ma trận/bảng cuộn ngang).
- Token Admin localStorage có giới hạn XSS; production cân nhắc cookie
  HttpOnly, đổi/xóa tài khoản seed dev, `storage:link`/CDN cho avatar.
