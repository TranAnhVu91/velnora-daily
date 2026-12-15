# Giai đoạn 5 – Admin Testing: Báo cáo

> Thực thi 14/12/2026 trên DB test riêng `fashion_store_test` (seed phát triển + nhân viên/dữ liệu tạm QA5 tạo qua Admin API), mail array — không email/giao dịch thật, không sửa source/schema/cấu hình/quyền thật, không cài package. Sau kiểm thử đã `migrate:fresh --seed` lại DB test về seed gốc (21 user, 30 sản phẩm, 204 biến thể, 10 đơn, 4 collections, 1 kho) và kiểm chứng số dòng. DB dev gốc không bị chạm.

## 1. Phạm vi và phương pháp

Dashboard / Products / Categories-Brands-Colors-Sizes-Collections / Inventory / Orders-Payments-Shipments-Coupons-Reviews / Customers / Staff / RBAC / Audit Logs / Notifications / Reports / Settings / Content, kiểm chứng xuyên Admin API thật → Business Logic → DB test (đối chiếu trực tiếp bảng users/products/inventory/orders/activity_logs và SQL độc lập cho doanh thu/chi tiêu). Seed chỉ có 1 Super Admin + 20 khách nên 5 vai trò còn lại (Admin, Product Manager, Order Manager, Inventory Manager, Customer Support) được tạo thành nhân viên tạm qua chính Staff API. **Giới hạn:** môi trường không có Chromium nên bấm thử UI Admin/menu theo quyền trên trình duyệt thật ghi BLOCKED (TC-ADMIN-009, thuộc Giai đoạn 8), không ghi PASS quá mức; mới kiểm chứng HTTP `/admin`, `/admin/login` 200 và phân quyền ở API. Bổ sung 2 case còn thiếu: TC-ADMIN-008 (Staff CRUD), TC-ADMIN-009 (UI trình duyệt thật); tổng danh sách nay 80 case.

## 2. Kết quả tổng hợp

| Chỉ số | Kết quả |
|---|---|
| Test cases Giai đoạn 5 | 14 |
| PASS | 12 |
| FAIL | 1 (TC-RBAC-002, một phần — xem BUG-QA5-001) |
| BLOCKED | 1 (TC-ADMIN-009 UI trình duyệt thật) |
| NOT TESTED (trong giai đoạn) | 0 |
| Pass Rate = PASS/(PASS+FAIL) | 92,3% |
| Bug xác nhận | 1 (P0: 0, P1: 0, P2: 0, P3: 1) |
| Probe Admin | 154/158 kiểm tra PASS (4 FAIL cùng một bug P3) |
| Automated hồi quy Admin | 91 passed, 1.155 assertions |

Chi tiết Actual/Evidence từng case: `02-test-cases.md`.

## 3. Bằng chứng chính theo module

- **Đăng nhập/RBAC nền (TC-RBAC-001):** 6 vai trò nhân sự đăng nhập Admin 200, `/admin/me` trả permissions lấy từ DB theo vai trò; customer đăng nhập Admin 403 và không được cấp token, token storefront của customer gọi `/admin/me` 401, guest gọi Admin API 401; logout thu hồi token (dùng lại 401).
- **Ngoài quyền (TC-RBAC-002):** 14 thao tác đọc/ghi ngoài quyền (CS/PM/OM/IM) đều 403; ghi với payload hợp lệ cũng 403 đúng ở tạo sản phẩm/điều chỉnh tồn/hoàn tiền. Admin (thiếu `roles.manage`) xem roles/permissions chỉ-đọc 200 theo `RolePolicy` (cần để gán vai trò khi quản lý nhân viên), sửa ma trận quyền 403. **FAIL một phần:** payload không hợp lệ trả 422 validation trước 403 phân quyền — BUG-QA5-001.
- **Chống tự nâng quyền (TC-RBAC-003/004/005):** Admin thường tạo/gán Super Admin, tự sửa vai trò mình, sửa Super Admin, sửa ma trận quyền đều bị chặn; tự khóa/xóa/hạ quyền Super Admin cuối cùng 403 và vai trò còn nguyên trong DB; đổi tên vai trò hệ thống, xóa vai trò còn nhân viên, cấp quyền Admin cho Customer role đều 422; đổi vai trò/khóa nhân viên thu hồi token cũ (401); tạo/xóa vai trò tùy chỉnh trống đúng.
- **Dashboard (TC-ADMIN-001):** overview 30 ngày doanh thu ròng 6.550.000₫ khớp SQL độc lập theo định nghĩa đã chốt (chỉ delivered/completed, trừ refund completed, không cộng phí giao); Customer Support thiếu `dashboard.view_revenue` bị ẩn doanh thu (`revenue_visible=false`) và endpoint revenue 403; bộ lọc 7d/30d/hôm nay/tháng này/tháng trước/năm nay 200; phân bố 9 trạng thái tổng đúng 10 đơn; low-stock theo SKU và top-products 200.
- **Sản phẩm (TC-ADMIN-002):** tạo sản phẩm + biến thể 201, sửa giá đúng DB, trùng SKU sản phẩm/slug/tổ hợp biến thể 422, upload PNG thật 201, file PHP đội lốt JPG 422, bulk đổi trạng thái, export CSV chống formula injection (tên bắt đầu `=` được prefix `'`), xóa mềm/khôi phục đúng.
- **Catalog (TC-ADMIN-003):** danh mục cha/con, vòng lặp cha-con 422, chặn xóa danh mục còn con/sản phẩm, thương hiệu/màu/size đang được dùng; mã HEX sai 422; gắn/gỡ sản phẩm khỏi collection đúng pivot; đúng 4 collections thương hiệu.
- **Tồn kho (TC-ADMIN-004):** dashboard/cảnh báo tồn 200; nhập kho +10, gửi lại cùng idempotency key không cộng đôi, xuất vượt tồn 422, kiểm kê set về 8, tạo kho phụ và chuyển kho 2 (kho chính 6, kho phụ 2), reconcile sổ cái khớp.
- **Đơn/thanh toán/vận chuyển/coupon/review (TC-ADMIN-005):** nhảy cóc trạng thái pending→deliver 422, confirm 200 đúng DB; danh sách payments/shipments, cập nhật mã vận đơn thủ công, mark-paid ghi nhận đã nhận tiền 200; tạo/tắt coupon; từ chối review thiếu lý do/quyền bị chặn, duyệt review pending→approved.
- **Khách hàng (TC-ADMIN-006):** danh sách/thống kê 200, chi tiêu ròng một khách 3.370.000₫ khớp SQL độc lập, export CSV chống formula injection, sửa email trùng 422, ghi chú nội bộ, khóa khách → đăng nhập storefront bị chặn, mở khóa, chặn xóa khách có đơn đang xử lý, xóa mềm/khôi phục, nhân viên truy cập qua mục khách trả 404.
- **Nhân viên (TC-ADMIN-008):** Super Admin tạo nhân viên 5 vai trò 201 và đăng nhập được, trùng email 422, khóa thu hồi token, mở khóa/xóa mềm/khôi phục đúng.
- **Hệ thống (TC-ADMIN-007):** thông báo lọc theo quyền + đánh dấu đã đọc; audit logs xem/export CSV, quét nội dung không lộ mật khẩu/token, có 37 dòng audit sau chuỗi thao tác nhạy cảm; báo cáo revenue/orders/products/inventory 200, doanh thu ròng báo cáo 6.550.000₫ khớp Dashboard, Customer Support xem báo cáo doanh thu 403; settings allowlist 15 khóa, khóa bí mật ngoài allowlist 422, email sai định dạng 422, cập nhật hợp lệ 200; banner tạo nháp, trang nội dung nháp→published, newsletter export CSV.

## 4. Bug reports

### BUG-QA5-001 — Phân quyền chạy sau validation: ngoài quyền + payload sai trả 422 thay vì 403

| Trường | Nội dung |
|---|---|
| Bug ID | BUG-QA5-001 |
| Title | Admin API ghi: nhân viên ngoài quyền gửi payload không hợp lệ nhận 422 validation thay vì 403 |
| Module | RBAC / Admin API (Products, Inventory, Payments) |
| Environment | DB test `fashion_store_test`, Laravel 13.46/PHP 8.3.6, API nội bộ |
| Browser/Device | Không áp dụng (API); chưa kiểm chứng UI |
| Severity / Priority | P3 Low / P3 |
| Status | Open — chờ phê duyệt sửa |
| Description | 4/158 kiểm tra FAIL cùng một nguyên nhân: CS/OM tạo sản phẩm, PM điều chỉnh tồn, IM hoàn tiền với payload thiếu/sai trường đều trả 422; cùng thao tác với payload hợp lệ trả 403 đúng. Không có dữ liệu nào bị ghi/sửa trong cả hai trường hợp. |
| Preconditions | Nhân viên đăng nhập Admin nhưng thiếu quyền ghi của module |
| Steps | 1) Đăng nhập Customer Support. 2) `POST /api/v1/admin/products` với payload `{"name":"X"}` (thiếu SKU/giá). 3) Quan sát HTTP status. Lặp lại với payload hợp lệ đầy đủ. |
| Expected | 403 ở cả hai trường hợp (kiểm tra quyền trước validation) |
| Actual | Payload sai → 422 kèm chi tiết lỗi validation; payload đúng → 403 |
| Evidence | Probe Giai đoạn 5: 4 FAIL `HTTP 422` tại TC-RBAC-002; kiểm tra bổ sung payload hợp lệ cùng endpoint đều 403 PASS |
| Root cause | Đã xác định: Form Request (`ProductRequest`, `StockAdjustmentRequest`, …) để `authorize()` trả `true`, Gate/Policy kiểm tra ở controller nên validation chạy trước phân quyền |
| Proposed fix | Đưa kiểm tra quyền vào `authorize()` của Form Request ghi (hoặc middleware permission trước validation) cho các endpoint Admin ghi; giữ nguyên rule validation và thông điệp lỗi cho người có quyền |
| Regression | TC-RBAC-002, TC-ADMIN-002, TC-ADMIN-004, TC-ADMIN-005 + AdminProduct/AdminInventory/AdminOrder tests |

**Quan sát (chưa phải bug):**

1. Admin thiếu `roles.manage` vẫn xem được danh sách vai trò/permission chỉ-đọc (theo `RolePolicy`: cần để gán vai trò khi quản lý nhân viên), trong khi tài liệu Giai đoạn 8 ghi mục Vai trò/Phân quyền thuộc `roles.manage` và menu bị ẩn. Hành vi nhất quán với policy, chỉ lệch mô tả tài liệu — cần xác nhận chủ đích hoặc cập nhật tài liệu.
2. Doanh thu Dashboard cache 30 giây (đã ghi nhận Giai đoạn 4): probe lần này flush cache giữa các request nên số liệu khớp tức thời; đối soát thật vẫn có độ trễ tối đa 30 giây theo thiết kế.

## 5. Rủi ro/giới hạn còn lại

- TC-ADMIN-009 BLOCKED: chưa bấm thử UI Admin/menu theo quyền/responsive trên Chromium thật (Giai đoạn 8).
- BUG-QA5-001 P3 chưa sửa theo nguyên tắc kiểm thử; không ảnh hưởng dữ liệu/tiền/quyền thực tế vì thao tác vẫn bị chặn, chỉ sai thứ tự mã lỗi và lộ chi tiết validation cho nhân viên ngoài quyền.
- In phiếu đơn, avatar/hồ sơ cá nhân Admin và gửi reset mật khẩu (mail thật) chưa kiểm thử sâu trong giai đoạn này; mail vẫn array/log, chưa có mailer thật.

## 6. Đề xuất bước tiếp theo

Phê duyệt **Giai đoạn 6 – API & Database Testing**. BUG-QA5-001 chỉ sửa khi được phê duyệt riêng (Giai đoạn 11 Fix & Regression). Dừng tại đây chờ phê duyệt.
