# Giai đoạn 2 – Test Plan (Kiểm thử toàn diện VELNORA DAILY)

> Lập ngày 14/12/2026 sau Project Audit (`00-project-audit.md`). Chưa chạy test case nào trong tài liệu này.

## 1. Mục tiêu
Phát hiện lỗi chức năng, nghiệp vụ, database, API, auth/RBAC, thanh toán, đơn hàng, tồn kho, bảo mật, hiệu năng, responsive — ưu tiên lỗi gây mất tiền, sai giá, đơn sai, trừ tồn sai, bán vượt tồn, mất/rò rỉ dữ liệu, truy cập trái phép, tự nâng quyền. Kiểm thử xuyên suốt Frontend → API → Business Logic → Database → Response → Frontend.

## 2. Phạm vi
Trong phạm vi: storefront (Homepage/PLP/PDP/Search/Cart/Checkout/Auth/Account/Wishlist/Review/Order lookup), Admin 28 mục menu, 251 API routes, MySQL 56 bảng, RBAC 7 roles/34 permissions, seed/factories, báo cáo/audit/settings/content.
Ngoài phạm vi (BLOCKED/NOT APPLICABLE hiện tại): cổng thanh toán thật + webhook nhà cung cấp, vận chuyển thật, email/SMS thật, app mobile, đa ngôn ngữ/tiền tệ, B2B/POS/điểm thưởng, load test quy mô lớn chưa phê duyệt, kiểm thử trên production/dữ liệu khách thật.

## 3. Module & loại kiểm thử
Module: Homepage, Product, Search, Cart, Checkout, Payment, Inventory, Orders, Customers, Admin, RBAC, Database, API, Security, Responsive, Performance.
Loại: Functional, Integration, End-to-End, Regression, Database, API, UI, Responsive, Security, Performance, Accessibility.

## 4. Môi trường & công cụ
- Môi trường: local dev hiện tại + DB test riêng `fashion_store_test` (phpunit.xml ép), mail array/log, queue sync. Không test phá hoại trên production; chưa có staging riêng.
- Công cụ sẵn có: PHPUnit 12 (Feature/Unit/Database), HTTP probe thủ công, truy vấn MySQL chỉ đọc/đối chiếu, jsdom cho UI logic.
- Thiếu (BLOCKED tương ứng): Chromium/Playwright (E2E/responsive thật), k6 (load test), Postman collection, coverage driver/báo cáo.
- Tài khoản kiểm thử: Super Admin seed + nhân viên tạm theo từng role + khách seed/tạm; mật khẩu lấy từ biến môi trường seed, không ghi vào tài liệu/báo cáo.
- Dữ liệu: seed phát triển + dữ liệu tạm tạo trong DB test, dọn sau kiểm thử; không dùng dữ liệu cá nhân/thanh toán thật.

## 5. Rủi ro chính
Bán vượt tồn/race condition; đơn trùng khi gửi lại; tổng tiền/coupon bị thao túng; IDOR/rò rỉ khách hàng; tự nâng quyền; XSS + token localStorage; doanh thu lệch do refund/nhiều payment; snapshot lịch sử bị sửa; upload/CSV injection; Blade view lớn trùng tên hàm/hiệu năng.

## 6. Tiêu chí hoàn thành & phân loại kết quả
Mỗi test case: PASS / FAIL / BLOCKED / NOT TESTED / NOT APPLICABLE, chỉ ghi PASS khi đã chạy thật kèm bằng chứng. Pass Rate = PASS / (PASS+FAIL) × 100%.
Kết luận cuối theo thang NOT READY → READY FOR RELEASE; không kết luận READY FOR RELEASE khi còn P0/P1 chưa xử lý hoặc hạng mục quan trọng chưa kiểm thử.
Severity: P0 Critical, P1 High, P2 Medium, P3 Low (theo Phần 14 yêu cầu).

## 7. Lịch 11 giai đoạn
1. Project Audit — **hoàn thành, chờ phê duyệt** (`00-project-audit.md`).
2. Test Plan + Test Cases — **hoàn thành, chờ phê duyệt** (tài liệu này + `02-test-cases.md`).
3. Customer Functional: Homepage/Product/Search/Cart/Auth/Profile.
4. E-commerce Transaction: Checkout/Pricing/Payment/Orders/Inventory/Refund.
5. Admin: Dashboard/Products/Categories/Inventory/Orders/Customers/Staff/RBAC/Audit.
6. API & Database: contract/validation/integrity/transactions.
7. Security: AuthN/AuthZ/IDOR/injection/XSS/upload/business logic.
8. UI/UX & Responsive: 1920/1440/1366/1024/768/430/390/375/360 + accessibility (một phần BLOCKED thiếu Chromium).
9. Performance: API/DB/N+1; load 10/50/100 VU chỉ khi có công cụ + phê duyệt.
10. Final Report: tổng hợp kết quả/bug/rủi ro/đề xuất, chờ phê duyệt sửa.
11. Fix & Regression: chỉ khi người dùng phê duyệt từng lỗi/nhóm lỗi.

Sau mỗi giai đoạn báo cáo theo Phần 19 và dừng chờ phê duyệt nếu còn vấn đề nghiêm trọng.
