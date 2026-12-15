# Báo cáo Giai đoạn 7 – Security Testing (14/12/2026)

Môi trường: DB test riêng `fashion_store_test`, mail array, tài khoản/dữ liệu tạm QA7, payload vô hại, mỗi nhóm lặp tối đa 7–12 request. Không sửa source/schema/cấu hình, không cài package, không tấn công hệ thống thật, không brute force quy mô, không trích xuất secret, không chạm DB dev. Sau kiểm thử đã reseed DB test về gốc và dọn file upload tạm.

## Kết quả

| Chỉ số | Kết quả |
|---|---|
| Test cases Giai đoạn 7 | 12 (TC-SEC-001..012; bổ sung SEC-006..012; tổng danh sách 90) |
| PASS | 9 |
| FAIL | 1 (TC-SEC-008 — BUG-QA6-001 đã biết, không phải bug mới) |
| BLOCKED | 2 (TC-SEC-002 phần trình duyệt thật; TC-SEC-012 composer audit) |
| NOT TESTED trong giai đoạn | 0 |
| Pass Rate = PASS/(PASS+FAIL) | 90% |
| Bug mới xác nhận | 0 (P0/P1/P2/P3 mới: 0; BUG-QA5-001 + BUG-QA6-001 P3 vẫn Open) |
| Probe bảo mật | 76 kiểm tra: 72 PASS, 4 FAIL (cùng BUG-QA6-001) |
| Hồi quy liên quan | Auth/AuthCustomer/StaffRBAC/Review: 29 passed, 393 assertions |

## Bằng chứng chính (OWASP)

- **Injection (TC-SEC-001 PASS):** keyword injection 200 không dump dữ liệu, sort injection 422 (whitelist), filter category 200, login injection 422; bảng products nguyên 30 dòng; không SQLSTATE/stack trong response.
- **XSS (TC-SEC-002 BLOCKED một phần):** review HTML bị `strip_tags` khi lưu; `avatar_path` dạng `javascript:`/http nội bộ 422; search reflected trả JSON; Blade `esc()` tại 185 điểm storefront/401 điểm Admin. Chưa thực thi payload trong trình duyệt thật (không Chromium/jsdom) nên không ghi PASS. Token storefront/Admin lưu localStorage là rủi ro thiết kế đã ghi nhận: nếu có XSS thì token bị đọc; production cân nhắc cookie HttpOnly.
- **Mass assignment (TC-SEC-003 PASS):** register kèm role/is_admin/id/email_verified_at giả bị bỏ qua (role Customer, id tự tăng); profile status/email giả bị bỏ qua; admin product id giả bị bỏ qua; settings khóa bí mật ngoài allowlist 422.
- **Upload (TC-SEC-004 PASS):** PHP đội lốt JPG 422, double-extension nội dung PHP 422, file >5MB 422; PNG thật tên traversal lưu UUID `products/31/<uuid>.png`; catalog image không nhận URL (422).
- **Authentication (TC-SEC-005/006 PASS):** login sai 5×401 rồi 429; đổi mật khẩu thu hồi token khác (401), token hiện tại còn dùng; token hết hạn 401; khóa tài khoản: token cũ 403 và login 403; logout thu hồi token. Forgot email tồn tại/không tồn tại cùng 200 + message giống hệt; login sai/không tồn tại cùng 401 + message giống hệt; mật khẩu chỉ chữ/chỉ số 422 (chính sách ≥8 ký tự gồm chữ+số); hash bcrypt. Credential stuffing 7 email khác nhau cùng IP đều 401 (limiter login theo định danh+IP; trần chung API 120/phút/IP) — quan sát, xem dưới.
- **IDOR/RBAC (TC-SEC-007 PASS):** xem/hủy đơn người khác 404; địa chỉ GET/PUT/DELETE/default của người khác 404; sửa review, sửa/xóa dòng giỏ, xóa wishlist người khác 422 thông điệp "không thuộc về tài khoản/giỏ" và dữ liệu nguyên vẹn. BUG-QA5-001 (422 trước 403 ở Admin ghi ngoài quyền + payload sai) vẫn Open, không tái kiểm chứng thêm ở giai đoạn này ngoài hồi quy RBAC.
- **CSRF/CORS/Headers (TC-SEC-008 FAIL — bug cũ):** POST cross-origin không Bearer token 401 (API token không phụ thuộc cookie nên CSRF cổ điển không áp dụng). Nhưng CORS `Access-Control-Allow-Origin: *` với origin lạ, thiếu `X-Content-Type-Options` và `X-Frame-Options`/frame-ancestors ở cả API lẫn trang chủ (clickjacking chưa được chặn bằng header) — đúng BUG-QA6-001 P3, phạm vi mở rộng thêm trang chủ.
- **Info disclosure (TC-SEC-009 PASS):** `/.env`, `/.env.example`, `/composer.json`, `/composer.lock`, `/phpinfo`, `/telescope`, `/horizon`, `/debugbar`, `/.git/config`, `/backup.sql`, `/storage/`, `/vendor/` đều 404; `/storage/logs/laravel.log` 403; không `X-Powered-By`; lỗi API không lộ stack/SQL/đường dẫn; audit export che password/token/api_key (kiểm chứng bằng marker mẫu, không lộ giá trị).
- **Rate limit/enumeration (TC-SEC-010 PASS):** forgot 5×200 rồi 429; order lookup và checkout 10 lần rồi 429; review 4×200 rồi 429 (một lượt sửa trước đó trong cùng phút); coupon đoán sai 422, mã đúng áp được 200. Mã đơn tra cứu sai thông tin trả 404 chung (đã chứng minh Giai đoạn 4).
- **CSV/SSRF/Redirect (TC-SEC-011 PASS):** sản phẩm tên bắt đầu `=` xuất CSV được prefix dấu nháy đơn; catalog image gửi URL nội bộ 422; avatar http nội bộ 422; `returnTo` chỉ được gán nội bộ dạng hash route, không đọc từ URL/query (rà soát tĩnh) nên không có open redirect qua tham số.
- **Dependency/Seed/File (TC-SEC-012 BLOCKED):** `composer audit --locked` không chạy được vì Packagist bị proxy trả 403, cache advisory cũ — không kết luận dependency an toàn. Seeder mẫu có guard chặn production; mật khẩu seed lấy từ env nhưng còn fallback dev ghi trong source và `UserSeeder` chứa mật khẩu cứng (không được `DatabaseSeeder` gọi) — rủi ro checklist production. Quyền file: `.env` 660, `storage` 770, symlink `public/storage` 777 (symlink, quyền thực theo đích 770).

## Bug Reports

Không có bug mới. Hai bug P3 cũ vẫn Open, chờ Giai đoạn 11 sau phê duyệt:

- **BUG-QA5-001 (P3):** Admin API ghi ngoài quyền + payload không hợp lệ trả 422 thay vì 403; không ghi dữ liệu, payload hợp lệ vẫn 403.
- **BUG-QA6-001 (P3):** Thiếu security headers, CORS `*`; Giai đoạn 7 xác nhận thêm trang chủ cũng thiếu `X-Content-Type-Options`/`X-Frame-Options`. Proposed fix giữ nguyên: middleware headers (kèm frame-ancestors/XFO cho trang HTML) + `config/cors.php` giới hạn origin thật khi chốt domain; regression TC-API-004, TC-SEC-008.

## Quan sát / rủi ro thiết kế (chưa phải bug xác nhận)

1. Register trùng email/phone trả 422 nêu rõ đã sử dụng — liệt kê tài khoản qua validation, đổi lại UX rõ ràng; cân nhắc thông điệp chung + xác minh email nếu muốn chống liệt kê triệt để.
2. Login: tài khoản không tồn tại bỏ qua `Hash::check` (short-circuit) nên thời gian phản hồi có thể khác tài khoản tồn tại — side channel liệt kê theo timing; đề xuất kiểm tra hash giả khi không có user.
3. Limiter login theo định danh+IP: credential stuffing nhiều email từ một IP chỉ bị trần API chung 120/phút; cân nhắc thêm limiter theo IP cho login.
4. Token Bearer lưu localStorage (storefront + Admin): phụ thuộc hoàn toàn vào không có XSS; production cân nhắc cookie HttpOnly + CSRF token.
5. Mật khẩu fallback seed dev trong source và `UserSeeder` mật khẩu cứng không được gọi: xóa/đổi trước production, không chạy seeder mẫu trên production (đã có guard).
6. Chính sách mật khẩu hiện ≥8 ký tự gồm chữ+số, chưa có kiểm tra mật khẩu phổ biến/bị lộ (uncompromised) và chưa 2FA cho vai trò nhạy cảm theo PRD.

## Đề xuất

Phê duyệt **Giai đoạn 8 – UI/UX & Responsive** (cần Chromium để gỡ các case BLOCKED trình duyệt thật gồm TC-SEC-002). BUG-QA5-001/BUG-QA6-001 chỉ sửa ở Giai đoạn 11 sau phê duyệt. Dừng chờ phê duyệt, không tự sửa.
