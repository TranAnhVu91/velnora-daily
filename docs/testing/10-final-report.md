# Giai đoạn 10 – Final Report: Kiểm thử toàn diện VELNORA DAILY

> Ngày tổng hợp: 14/12/2026. Nguồn: `00-project-audit.md`, `01-test-plan.md`, `02-test-cases.md`, báo cáo Giai đoạn 3–9 (`03`–`09`) trong cùng thư mục.
>
> Giai đoạn này chỉ tổng hợp, kiểm đếm và đối chiếu tài liệu. Không sửa source/schema/cấu hình/thiết kế/tài liệu cũ, không chạy lại test phá dữ liệu, không gửi email và không thực hiện giao dịch thật.

## 1. Kết luận điều hành

**Đánh giá phát hành: NEEDS FIXES.**

Hệ thống không có bug P0/P1 xác nhận. Các luồng lõi có thể gây mất tiền, sai đơn, bán vượt tồn, rò rỉ dữ liệu hoặc leo quyền đã được kiểm chứng tốt trên database test: checkout/idempotency, tính tiền phía server, giữ/giải phóng tồn, tranh chấp tồn và coupon, snapshot, hoàn tiền thủ công, IDOR và RBAC thực tế.

Tuy vậy, hệ thống chưa đủ điều kiện `READY FOR UAT` theo nghĩa nghiệm thu vận hành đầy đủ, và chắc chắn chưa `READY FOR RELEASE`, vì:

- Còn 1 bug P2 và 5 bug P3 đang mở.
- 11/98 test case còn `BLOCKED`, gồm trình duyệt thật/E2E/XSS, webhook/cổng thanh toán, dependency audit, LCP/CLS và load test quy mô.
- Chưa có staging tương xứng production, Chromium/Playwright, k6, mailer thật, cổng thanh toán/vận chuyển thật, domain/CORS chính thức và dữ liệu/chính sách vận hành đã phê duyệt.
- Chưa xác định 10.000 user là tổng tài khoản hay người dùng đồng thời; chưa có cơ sở kết luận khả năng chịu 500–10.000 user đồng thời.

Kết luận này không phải `CRITICAL ISSUES`: không phát hiện lỗi nghiêm trọng đang gây mất tiền, bán vượt tồn, mất dữ liệu hoặc truy cập trái phép trong phạm vi đã thực thi.

## 2. Mục tiêu, phạm vi, môi trường và giới hạn

### 2.1 Mục tiêu

Phát hiện và phân loại lỗi chức năng, nghiệp vụ, API, database, xác thực/phân quyền, thanh toán, đơn hàng, tồn kho, bảo mật, giao diện/responsive và hiệu năng; ưu tiên rủi ro mất tiền, thanh toán sai/trùng, đơn sai, trừ tồn sai, bán vượt tồn, mất/rò rỉ dữ liệu, truy cập trái phép và tự nâng quyền.

Kiểm thử được thực hiện xuyên suốt theo hướng Frontend/HTTP probe → API → Business Logic → Database test → Response, trong giới hạn công cụ hiện có.

### 2.2 Phạm vi đã bao phủ

- Storefront: Homepage, PLP, PDP, Search, Cart, Checkout, Payment thủ công, Orders, Inventory, Authentication, Customer Profile/Address, Wishlist.
- Admin: Dashboard, Products, Catalog, Inventory, Orders/Payments/Shipments/Coupons/Reviews, Customers, Staff, RBAC, Audit Logs, Notifications, Reports, Settings, Content.
- API: 251 API routes trong tổng 258 routes; contract, validation, pagination/sort/filter, rate limit, idempotency, upload và rò rỉ dữ liệu.
- Database: MySQL 56 bảng, 529 cột, 62 khóa ngoại, ràng buộc, chỉ mục, transaction/rollback, seed idempotent và tính nhất quán tiền/tồn/coupon/payment/refund.
- Security: injection, XSS một phần, mass assignment, IDOR/RBAC, authentication/session, upload, CSV/SSRF/redirect, information disclosure, rate limit, CORS/security headers.
- UI/UX & Responsive: audit tĩnh Blade/CSS, HTTP probe, typography/màu/spacing, accessibility tĩnh, trạng thái giao diện và nội dung dự kiến.
- Performance: baseline API/trang, tải đọc đồng thời có giới hạn 10/50/100, checkout đồng thời nhỏ, số query/N+1, payload/asset.

### 2.3 Môi trường và công cụ

| Hạng mục | Môi trường/công cụ đã dùng |
|---|---|
| Ứng dụng | Laravel 13.46.0, PHP 8.3.6, Sanctum, Blade + JavaScript thuần |
| Database | MySQL 8.0.46; database test riêng `fashion_store_test`, seed phát triển và dữ liệu tạm |
| Dữ liệu seed gốc | 21 user, 30 sản phẩm, 204 biến thể, 10 đơn, 4 collections; reseed/dọn dữ liệu tạm sau các giai đoạn ghi |
| API/DB | HTTP probe, PHPUnit Feature/Unit/Database, truy vấn SQL độc lập/`information_schema`, nhiều process cho tranh chấp đồng thời |
| Bảo mật | Payload vô hại, số request giới hạn, tài khoản/dữ liệu tạm; không brute force quy mô hoặc tấn công hệ thống thật |
| Hiệu năng | Server local PHP built-in 4 workers, curl/Python; không có k6/ab/wrk/hey |
| Email/thanh toán/vận chuyển | Mail array/log; COD và chuyển khoản chờ xác nhận/ghi nhận thủ công; không giao dịch, email/SMS hoặc webhook thật |

### 2.4 Giới hạn quan trọng

- Không có Chromium/Chrome/Firefox/Playwright/jsdom trong các giai đoạn cần trình duyệt thật; không đo được layout thật, console errors, chồng lấn, thao tác bấm, E2E, XSS thực thi trong trình duyệt, LCP/CLS/INP.
- Không có staging tương xứng production; server local một máy/CPU chia sẻ và dữ liệu seed nhỏ không đại diện năng lực production.
- Chưa chọn/tích hợp cổng thanh toán, đơn vị vận chuyển và mailer thật.
- `composer audit` không chạy được do nguồn advisory bị proxy trả 403; chưa kết luận dependency an toàn.
- Dữ liệu catalog, tài khoản, phí giao, coupon, liên hệ và chính sách vẫn là dữ liệu mẫu/dự kiến, chưa phải dữ liệu vận hành đã phê duyệt.
- Không kiểm thử trên production hoặc dữ liệu khách/thanh toán thật.

## 3. Kết quả theo giai đoạn

Giai đoạn 1–2 là audit và lập kế hoạch, không thực thi test case nghiệp vụ nên không đưa vào mẫu số pass rate.

| Giai đoạn | Nội dung | Case | PASS | FAIL | BLOCKED | NOT TESTED | Pass Rate | Bug mới |
|---|---|---:|---:|---:|---:|---:|---:|---|
| 1 | Project Audit | — | — | — | — | — | — | 0 |
| 2 | Test Plan + Test Cases | — | — | — | — | — | — | 0 |
| 3 | Customer Functional | 21 | 19 | 0 | 2 | 0 | 100% | 0 |
| 4 | E-commerce Transaction | 27 | 26 | 0 | 1 | 0 | 100% | 0 |
| 5 | Admin | 14 | 12 | 1 | 1 | 0 | 92,3% | 1 P3 |
| 6 | API & Database | 10 | 9 | 1 | 0 | 0 | 90% | 1 P3 |
| 7 | Security | 12 | 9 | 1 | 2 | 0 | 90% | 0 mới; FAIL là bug Giai đoạn 6 |
| 8 | UI/UX & Responsive | 7 | 3 | 2 | 2 | 0 | 60% | 2 P3 |
| 9 | Performance | 7 | 2 | 2 | 3 | 0 | 50% | 1 P2, 1 P3 |
| **Tổng Giai đoạn 3–9** |  | **98** | **80** | **7** | **11** | **0** | **92,0%** | **6 bug Open** |

## 4. Tổng hợp test case và đối chiếu số liệu

### 4.1 Kiểm đếm độc lập từ `02-test-cases.md`

| Trạng thái | Số case | Tỷ lệ trên 98 case |
|---|---:|---:|
| PASS | 80 | 81,6% |
| FAIL | 7 | 7,1% |
| BLOCKED | 11 | 11,2% |
| NOT TESTED | 0 | 0% |
| NOT APPLICABLE | 0 | 0% |
| **Tổng** | **98** | **100%** |

- Có đúng 98 Test Case ID và 98 ID duy nhất; không trùng ID.
- Tổng theo báo cáo Giai đoạn 3–9 khớp kiểm đếm trực tiếp: 21 + 27 + 14 + 10 + 12 + 7 + 7 = 98.
- Tổng PASS/FAIL/BLOCKED theo giai đoạn cũng khớp: 80/7/11.
- **Pass Rate = PASS / (PASS + FAIL) = 80 / (80 + 7) = 91,95% ≈ 92,0%.**
- Tỷ lệ case đã có kết luận PASS/FAIL là 87/98 = 88,8%; 11,2% còn BLOCKED không nằm trong mẫu số pass rate theo Test Plan.
- 7 case FAIL thuộc 6 bug vì `TC-API-004` và `TC-SEC-008` cùng phản ánh `BUG-QA6-001`; không cộng trùng bug này.
- `NOT APPLICABLE = 0` chỉ đúng trong danh sách 98 case. Một số chức năng ngoài phạm vi/chưa triển khai như app mobile, B2B/POS/điểm thưởng, import sản phẩm, 2FA và xác minh email/phone bắt buộc không có case riêng; không được hiểu là đã kiểm thử hoặc đã đạt.

### 4.2 Case FAIL

| Case | Bug liên quan |
|---|---|
| TC-RBAC-002 | BUG-QA5-001 |
| TC-API-004 | BUG-QA6-001 |
| TC-SEC-008 | BUG-QA6-001 |
| TC-RESP-003 | BUG-QA8-001 |
| TC-RESP-006 | BUG-QA8-002 |
| TC-PERF-001 | BUG-QA9-001 |
| TC-PERF-004 | BUG-QA9-002 |

### 4.3 Case BLOCKED

| Nhóm nguyên nhân | Case |
|---|---|
| Trình duyệt thật/E2E/responsive/XSS | TC-HOME-002, TC-HOME-003, TC-ADMIN-009, TC-SEC-002, TC-RESP-001, TC-RESP-002 |
| Webhook/cổng thanh toán thật | TC-PAYMENT-004 |
| Dependency audit | TC-SEC-012 |
| LCP/CLS, load staging/k6, quy mô 500–10.000 | TC-PERF-002, TC-PERF-003, TC-PERF-006 |

### 4.4 Sai lệch tài liệu phát hiện khi đối chiếu

Các sai lệch dưới đây được ghi nhận, không tự sửa tài liệu cũ trong Giai đoạn 10:

1. Tiêu đề/ghi chú đầu `02-test-cases.md` vẫn ghi cập nhật sau Giai đoạn 7 và tổng 78 case, trong khi nội dung thực tế đã có 98 case sau Giai đoạn 9.
2. Một số tài liệu cũ ghi database 57 bảng; metadata thực tế và Giai đoạn 6 xác nhận 56 bảng.
3. `01-test-plan.md` ghi jsdom là công cụ sẵn có, nhưng báo cáo Giai đoạn 3, 7 và 8 ghi môi trường không có jsdom. Kết luận BLOCKED của các giai đoạn sau được giữ vì đó là điều kiện thực thi thực tế.
4. Comment đầu `routes/web.php` vẫn mô tả prototype chưa có backend, trong khi storefront đã nối API thật.
5. Mô tả quyền xem Vai trò/Phân quyền trong tài liệu Admin lệch hành vi chỉ-đọc thực tế của `RolePolicy`; cần xác nhận chủ đích hoặc cập nhật tài liệu ở Giai đoạn 11.

## 5. Bao phủ theo module

| Nhóm module | Case | PASS | FAIL | BLOCKED | Nhận định |
|---|---:|---:|---:|---:|---|
| Homepage | 3 | 1 | 0 | 2 | API/HTML đạt; bấm thử và error state trình duyệt thật chưa kiểm chứng |
| PLP/PDP | 6 | 6 | 0 | 0 | Lọc, tìm kiếm, biến thể/SKU/giá/tồn đạt ở API/DB |
| Cart | 5 | 5 | 0 | 0 | Guest/customer, merge, coupon, giá server đạt |
| Checkout | 10 | 10 | 0 | 0 | Idempotency, rollback, chống thao túng, biên freeship đạt |
| Payment | 6 | 5 | 0 | 1 | COD/chuyển khoản thủ công/refund đạt; webhook/cổng thật BLOCKED |
| Inventory | 5 | 5 | 0 | 0 | Reserve/fulfill/release, đa kho, race, sổ cái đạt |
| Orders | 6 | 6 | 0 | 0 | Máy trạng thái, snapshot, hủy, tra cứu/IDOR đạt |
| Auth/Profile/Wishlist | 7 | 7 | 0 | 0 | Vòng đời tài khoản, địa chỉ, IDOR, merge wishlist đạt |
| Admin + RBAC | 14 | 12 | 1 | 1 | Nghiệp vụ/quyền thực tế đạt; 1 lỗi thứ tự 422/403, UI thật BLOCKED |
| API + Database | 10 | 9 | 1 | 0 | Contract/integrity đạt; CORS/security headers FAIL |
| Security | 12 | 9 | 1 | 2 | Injection/IDOR/upload/auth đạt; XSS trình duyệt và dependency audit BLOCKED |
| UI/UX/Responsive/Accessibility | 7 | 3 | 2 | 2 | Audit tĩnh đạt một phần; tương phản/nội dung dự kiến FAIL, layout thật BLOCKED |
| Performance | 7 | 2 | 2 | 3 | Baseline nhỏ ổn; N+1 PDP, payload và load quy mô là điểm yếu |
| **Tổng** | **98** | **80** | **7** | **11** |  |

## 6. Bao phủ rủi ro trọng yếu

| Rủi ro | Bằng chứng chính | Kết luận |
|---|---|---|
| Mất tiền/sai tổng tiền | Server tính lại giá, coupon, phí và tổng; client thao túng bị bỏ qua/chặn; biên freeship 1.499.999/1.500.000₫ đúng; refund một phần/toàn phần và chống hoàn vượt/trùng đạt | **Đạt trong phạm vi thủ công/COD/chuyển khoản** |
| Đơn trùng | Idempotency-Key cùng payload trả cùng đơn, khác payload 409, thiếu key 422; rollback không để đơn dở/mất giỏ/giữ tồn | **Đạt** |
| Bán vượt tồn/trừ tồn sai | Race 4 process mua tồn 1 chỉ 1 đơn thành công; reserve đa kho; hủy release một lần; giao fulfill một lần; sổ cái/reconcile khớp | **Đạt ở tải kiểm chứng nhỏ** |
| Coupon vượt giới hạn | Giới hạn tổng/theo khách, race coupon 1 lượt chỉ 1 thành công, hết hạn giữa checkout bị chặn, hủy hoàn lượt một lần | **Đạt** |
| Doanh thu sai | Chỉ đơn delivered/completed, không cộng phí giao/payment trùng, trừ refund completed; khớp SQL độc lập | **Đạt**, còn độ trễ cache 30 giây |
| Snapshot lịch sử | Sửa catalog sau mua không đổi snapshot đơn/địa chỉ | **Đạt** |
| Mất/rò rỉ dữ liệu | IDOR đơn/địa chỉ/review/cart/wishlist bị chặn; public API không lộ cost/reserved/kho; audit che dữ liệu nhạy cảm; file cấu hình/debug không truy cập được | **Đạt trong phạm vi đã test** |
| Truy cập trái phép/tự nâng quyền | Customer không vào Admin; thiếu quyền ghi bị chặn; không tự sửa vai trò/cấp Super Admin/xóa Super Admin cuối; token thu hồi khi khóa/đổi quyền/mật khẩu | **Đạt**, trừ lỗi P3 trả 422 trước 403 |
| Injection/upload/CSV | SQL injection không dump; upload độc hại/quá khổ/traversal bị chặn; CSV formula được escape | **Đạt** |
| XSS + token localStorage | HTML review bị loại bỏ, escape tĩnh rộng, nhưng chưa thực thi trong trình duyệt thật; token vẫn ở localStorage | **Chưa kết luận đầy đủ** |
| Giao diện/responsive | Audit tĩnh không thấy width cố định nguy hiểm, font/màu/spacing đúng chuẩn; nhưng chưa đo layout/console/bấm thử thật | **Chưa kết luận đầy đủ** |
| Hiệu năng/quy mô | Baseline seed nhỏ tốt, checkout đồng thời 10 đạt; PDP N+1 150 query, payload lớn, chưa staging/k6 | **Cần sửa và kiểm chứng thêm** |

## 7. Bug đang mở

Tất cả bug dưới đây có trạng thái **Open**, chưa sửa theo nguyên tắc kiểm thử. Không có P0/P1.

| Bug | Severity | Ảnh hưởng | Đề xuất sửa | Regression tối thiểu |
|---|---|---|---|---|
| **BUG-QA9-001** — N+1 API chi tiết sản phẩm, 150 query/request | **P2 Medium** | PDP là trang nóng; catalog/review lớn làm tăng latency và tải DB tuyến tính | Eager loading đầy đủ quan hệ, rà soát API Resource tránh lazy-load, thêm test trần số query | TC-PERF-001, TC-PRODUCT-001..006; đo lại query/latency PDP |
| **BUG-QA5-001** — Ngoài quyền + payload sai trả 422 thay vì 403 | P3 Low | Không ghi dữ liệu và payload hợp lệ vẫn 403; chỉ sai thứ tự lỗi, lộ chi tiết validation cho nhân viên ngoài quyền | Đưa kiểm tra quyền vào `authorize()` Form Request hoặc middleware permission trước validation cho endpoint Admin ghi | TC-RBAC-002, TC-ADMIN-002/004/005; Admin Product/Inventory/Order tests |
| **BUG-QA6-001** — Thiếu security headers, CORS `*` | P3 Low | Tăng rủi ro clickjacking/MIME sniffing và origin lạ gọi API khi production; chưa thấy rò rỉ dữ liệu trong test | Middleware `X-Content-Type-Options`, `X-Frame-Options`/frame-ancestors; `config/cors.php` giới hạn origin chính thức | TC-API-004, TC-SEC-008; kiểm tra API + trang chủ/Admin |
| **BUG-QA8-001** — Tương phản hover nút 3,03:1, heading footer 3,93:1 | P3 Low | Chữ thường dưới chuẩn WCAG 4,5:1; ảnh hưởng khả năng đọc, đặc biệt hover/footer | Điều chỉnh sắc độ/chữ nhưng phải được thương hiệu duyệt vì chạm palette đã chốt | TC-RESP-003; tính lại tương phản và kiểm tra trình duyệt thật |
| **BUG-QA8-002** — Menu mobile ghi freeship/đổi size 14 ngày như chính thức | P3 Low | Dễ gây hiểu nhầm chính sách chưa chốt thành cam kết vận hành | Thêm “dự kiến” đồng nhất hoặc thay bằng chính sách đã phê duyệt khi có quyết định chính thức | TC-RESP-006; rà soát toàn bộ nội dung phí/chính sách |
| **BUG-QA9-002** — Payload lớn, chưa nén/cache asset ở tầng phục vụ | P3 Low | HTML storefront khoảng 519KB, Admin 361KB, products 126KB trong đo local; tải trang/API nặng hơn khi production | Gzip/brotli, cache/CDN asset, payload list nhẹ/phân trang mặc định nhỏ, cân nhắc tách/minify CSS-JS | TC-PERF-004; đo lại size/header/latency |

Thứ tự sửa đề xuất: **BUG-QA9-001 (P2) trước**, sau đó nhóm P3 theo rủi ro vận hành: QA6-001, QA8-002, QA5-001, QA9-002, QA8-001. Riêng QA8-001 cần quyết định thương hiệu về màu trước khi sửa.

## 8. Quan sát nghiệp vụ và rủi ro chưa chốt

Các mục sau chưa được xếp bug xác nhận, nhưng cần quyết định hoặc xử lý trước UAT/production:

1. **Sản phẩm giá 0** vẫn có thể xuất bản/hiển thị public vì validation cho phép `price min:0`; cần xác nhận quà tặng/miễn phí là chủ đích hay phải chặn khi xuất bản.
2. **Làm tròn coupon:** coupon phần trăm trên giá lẻ tạo phần thập phân đồng, ví dụ giảm 33.333,30₫. Decimal đúng kỹ thuật nhưng cần chốt làm tròn về đồng nguyên khi hiển thị/thu COD.
3. **VAT/thuế:** `tax_total` hiện luôn 0; chưa có quy tắc VAT/hóa đơn được chốt để kiểm thử.
4. **Cache doanh thu:** Dashboard cache 30 giây, đối soát ngay sau hoàn tiền có thể chậm tối đa 30 giây theo thiết kế.
5. **Roles chỉ đọc:** Admin thiếu `roles.manage` vẫn xem roles/permissions chỉ-đọc để phục vụ gán vai trò; cần xác nhận chủ đích và đồng bộ tài liệu/menu.
6. **Token localStorage:** storefront/Admin phụ thuộc hoàn toàn vào việc không có XSS; production nên cân nhắc cookie HttpOnly + CSRF, đồng thời hoàn tất kiểm thử XSS trình duyệt thật.
7. **Seed development:** còn mật khẩu fallback dev trong source và `UserSeeder` chứa mật khẩu cứng không được gọi; seeder có guard production nhưng phải xóa/đổi, không chạy seed mẫu trên production và đổi/xóa tài khoản seed.
8. **Chính sách/dữ liệu mẫu:** catalog, giá/tồn/SKU, email/hotline/địa chỉ/mạng xã hội, phí giao/freeship, coupon, đổi trả/hoàn tiền/bảo mật/điều khoản và số đo size chưa phải dữ liệu/chính sách chính thức.
9. **Liệt kê tài khoản:** đăng ký trùng email/phone nêu rõ đã sử dụng; login có khả năng chênh lệch timing khi tài khoản không tồn tại; credential stuffing nhiều email cùng IP mới bị trần API chung.
10. **Bảo mật tài khoản:** chưa kiểm tra mật khẩu phổ biến/bị lộ, chưa 2FA cho vai trò nhạy cảm, chưa xác minh email/phone bắt buộc.
11. **Cơ chế thay thế khi chưa có bảng riêng:** idempotency, notifications, ghi chú khách, vote hữu ích và lý do kiểm duyệt đang dựa trên `activity_logs`/reference hash; quy mô lớn nên đánh giá lại unique index/bảng riêng, đặc biệt checkout đồng thời.
12. **Tài liệu lệch:** số bảng 56/57, header test cases, jsdom trong Test Plan, comment routes và mô tả roles cần được cập nhật có kiểm soát ở Giai đoạn 11.

## 9. Hạng mục BLOCKED và điều kiện gỡ

| Hạng mục BLOCKED | Điều kiện cần để kiểm thử | Mức cần thiết trước phát hành |
|---|---|---|
| Chromium/E2E/responsive/console/bấm thử | Bổ sung Chromium/Playwright hoặc môi trường trình duyệt thật; chạy storefront/Admin ở desktop/tablet/mobile, Quick View→PDP, menu/drawer/modal/form/error state | Bắt buộc trước UAT đầy đủ |
| XSS thực thi trong trình duyệt | Trình duyệt thật + payload vô hại qua review/hồ sơ/sản phẩm/ghi chú/search; kiểm tra token không bị đọc/thực thi script | Bắt buộc trước production |
| Webhook/cổng thanh toán | Chọn nhà cung cấp/sandbox, chữ ký webhook, callback trùng/sai thứ tự, thanh toán thất bại/hết hạn, refund qua cổng | Bắt buộc nếu bán online qua cổng; nếu chỉ COD/chuyển khoản thủ công phải ghi rõ phạm vi phát hành |
| Vận chuyển thật | Chọn đơn vị vận chuyển/API hoặc quy trình thủ công chính thức, mã vận đơn, trạng thái, giao thất bại/hoàn hàng | Bắt buộc theo mô hình vận hành đã chọn |
| Email thật | Mailer/domain/SPF-DKIM-DMARC, reset password, xác nhận đơn/thông báo; kiểm tra hộp thư thật/sandbox | Bắt buộc cho reset/thông báo vận hành |
| Dependency audit | Truy cập được nguồn advisory hoặc công cụ audit thay thế; xử lý lỗ hổng theo severity | Bắt buộc trước production |
| LCP/CLS/INP | Chromium/Lighthouse trên staging với dữ liệu/ảnh gần thật | Nên hoàn tất trước UAT hiệu năng |
| Load staging/k6/500–10.000 user | Staging tương xứng, chốt lưu lượng/đơn/đỉnh khuyến mãi, kịch bản 10/50/100/500 VU và mức mục tiêu; soak/race checkout-coupon | Bắt buộc trước khi cam kết quy mô |

## 10. Automated tests hiện có

- Audit ghi nhận **193 test method trong 32 file** PHPUnit Feature/Unit/Database.
- Báo cáo Admin Giai đoạn 10 trước chương trình QA này ghi toàn bộ suite **193 passed / 6.174 assertions, 0 failed**. Giai đoạn 10 QA không chạy lại toàn bộ suite theo phạm vi chỉ tổng hợp.
- Trong QA Giai đoạn 3–7, các tập hồi quy liên quan đã chạy và đạt:
  - Giai đoạn 3: 33 passed / 431 assertions.
  - Giai đoạn 4: 39 passed / 564 assertions.
  - Giai đoạn 5: 91 passed / 1.155 assertions.
  - Giai đoạn 6: 51 passed / 4.450 assertions.
  - Giai đoạn 7: 29 passed / 393 assertions.
- Các tập trên chồng lấp nhau, **không cộng** thành tổng test duy nhất.
- Chưa có line coverage report; bao phủ tốt API nghiệp vụ lõi, mỏng ở UI trình duyệt thật, hiệu năng tải, webhook cổng thật và vận hành production.
- Giai đoạn 11 cần chạy lại toàn bộ suite sau sửa, bổ sung test hồi quy cho từng bug và test trần query PDP; không chỉ chạy tập liên quan.

## 11. Đánh giá phát hành

### Kết luận duy nhất: **NEEDS FIXES**

Lý do không chọn các mức khác:

- Không phải `CRITICAL ISSUES`: không có P0/P1, không xác nhận mất tiền/bán vượt tồn/rò rỉ/leo quyền.
- Không phải `READY FOR RETEST`: chưa sửa bug nào trong chương trình QA này.
- Không phải `READY FOR UAT`: còn P2, nội dung chính sách mẫu gây hiểu nhầm, UI/E2E trình duyệt thật chưa kiểm chứng và dữ liệu/chính sách UAT chưa chốt.
- Không phải `READY FOR RELEASE`: còn bug Open, 11 case BLOCKED, chưa staging/load test, chưa mailer/thanh toán/vận chuyển/domain/CORS/dữ liệu vận hành chính thức.
- Không cần hạ xuống `NOT READY` theo nghĩa hệ thống không dùng được: lõi giao dịch/Admin/API/DB đã hoạt động và có bằng chứng kiểm thử mạnh trên DB test; vấn đề chính là sửa lỗi còn lại, gỡ BLOCKED và hoàn tất điều kiện vận hành.

## 12. Kế hoạch Giai đoạn 11 – Fix & Regression

Chỉ thực hiện khi người dùng phê duyệt từng bug/nhóm bug và các quyết định liên quan.

### 12.1 Thứ tự sửa

1. **P2 — BUG-QA9-001:** sửa N+1 PDP, thêm test trần query, đo lại latency/query với catalog/review lớn hơn seed.
2. **P3 bảo mật/vận hành — BUG-QA6-001:** security headers + CORS theo domain chính thức; nếu chưa chốt domain, cấu hình theo môi trường và không để `*` trên production.
3. **P3 nội dung — BUG-QA8-002:** ghi “dự kiến” đồng nhất hoặc thay bằng chính sách đã phê duyệt; rà soát toàn bộ phí/chính sách/liên hệ mẫu.
4. **P3 RBAC — BUG-QA5-001:** kiểm tra quyền trước validation ở endpoint Admin ghi.
5. **P3 hiệu năng — BUG-QA9-002:** nén/cache/CDN/payload nhẹ ở tầng production; đo lại trên staging.
6. **P3 accessibility — BUG-QA8-001:** chỉ sửa sau khi thương hiệu duyệt phương án màu/tương phản.

### 12.2 Regression bắt buộc sau sửa

- Chạy lại toàn bộ 7 case FAIL và các case liên quan nêu trong từng Bug Report.
- Chạy toàn bộ PHPUnit suite, ghi số test/assertions và thời gian; không chấp nhận hồi quy P0/P1.
- Kiểm chứng lại checkout, tồn kho, coupon, refund, RBAC/IDOR sau mọi thay đổi backend.
- Đo lại PDP query count/latency và payload/header sau tối ưu.
- Cập nhật trạng thái bug chỉ thành Fixed/Closed sau khi retest đạt; cập nhật test cases và tài liệu lệch đã nêu.
- Không sửa đồng thời các khu vực ngoài phạm vi được phê duyệt; mỗi nhóm sửa cần báo cáo và chờ xác nhận theo quy trình hiện hành.

### 12.3 Gỡ BLOCKED

1. Bổ sung Chromium/Playwright: E2E storefront/Admin, responsive 1440/1280/1024/768/390/375/360, console, Quick View→PDP, breadcrumb/dịch vụ, Account/Auth, cart/checkout, menu Admin theo quyền, XSS trình duyệt, LCP/CLS/INP.
2. Chạy dependency audit khi có nguồn advisory; xử lý lỗ hổng theo severity và regression.
3. Chọn nhà cung cấp thanh toán/vận chuyển/mailer hoặc chốt chính thức phạm vi chỉ COD/chuyển khoản/thủ công; kiểm thử sandbox/webhook/email/vận đơn tương ứng.
4. Dựng staging tương xứng production; dùng k6 kiểm thử 10/50/100/500 VU và mức mục tiêu đã chốt, gồm checkout/coupon race, soak và đỉnh khuyến mãi.
5. Chốt 10.000 user là tổng hay đồng thời, lưu lượng/ngày, đơn/ngày, tỷ lệ checkout và đỉnh khuyến mãi trước khi kết luận kiến trúc/chi phí.

### 12.4 Checklist UAT/production

- [ ] Dữ liệu sản phẩm/ảnh biến thể/giá/tồn/SKU thật; loại bỏ hoặc tách rõ dữ liệu seed.
- [ ] Email/hotline/địa chỉ/mạng xã hội/pháp nhân chính thức.
- [ ] Chính sách giao hàng, đổi trả/đổi size, hoàn tiền, bảo mật, điều khoản, VAT/hóa đơn và làm tròn tiền đã phê duyệt.
- [ ] Phí giao/freeship/coupon và quy tắc giá 0 đã chốt.
- [ ] Domain, HTTPS, CORS origin, security headers, canonical/SEO.
- [ ] Mailer thật, SPF/DKIM/DMARC, reset password và thông báo đơn.
- [ ] Cổng thanh toán/webhook hoặc phạm vi COD/chuyển khoản thủ công được phê duyệt; tài khoản nhận tiền/QR chính thức nếu dùng.
- [ ] Đơn vị vận chuyển/quy trình vận đơn, giao thất bại và hoàn hàng.
- [ ] Đổi/xóa tài khoản seed, xóa mật khẩu fallback/cứng, secret chỉ ở môi trường an toàn.
- [ ] Cân nhắc cookie HttpOnly/CSRF, 2FA vai trò nhạy cảm, xác minh email/phone và kiểm tra mật khẩu bị lộ.
- [ ] PHP-FPM/OPcache, nginx/CDN, Redis cache/session/queue, backup/restore, monitoring/log/alert.
- [ ] Dependency audit, toàn bộ automated suite, E2E/responsive/XSS và load test trên staging đạt tiêu chí.
- [ ] Kế hoạch rollback, vận hành sự cố, đối soát tiền/tồn và phân quyền nhân sự thật.

## 13. Việc cần người dùng quyết định/phê duyệt

1. Phê duyệt Giai đoạn 11 và phạm vi sửa: toàn bộ 6 bug hay theo từng nhóm P2 → P3.
2. Duyệt phương án màu/tương phản cho BUG-QA8-001.
3. Chốt giá 0, làm tròn coupon, VAT/hóa đơn, cache doanh thu và quyền xem roles chỉ-đọc.
4. Chốt chính sách/dữ liệu vận hành chính thức thay dữ liệu mẫu/dự kiến.
5. Chọn cổng thanh toán, đơn vị vận chuyển, mailer/domain hoặc xác nhận phạm vi phát hành thủ công.
6. Bổ sung Chromium/Playwright, staging và k6; phê duyệt mức tải kiểm thử.
7. Làm rõ 10.000 user là tổng tài khoản hay đồng thời, kèm lưu lượng/đơn/đỉnh khuyến mãi.
8. Quyết định token localStorage hay chuyển cookie HttpOnly + CSRF, 2FA và xác minh email/phone trước production.

**Dừng tại Giai đoạn 10, chờ phê duyệt Giai đoạn 11. Không tự sửa bug, quan sát hoặc tài liệu cũ.**
