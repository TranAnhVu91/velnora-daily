# Báo cáo Giai đoạn 6 – API & Database Testing (14/12/2026)

Môi trường: DB test riêng `fashion_store_test`, mail array, probe HTTP in-process + SQL độc lập (information_schema). Không sửa source/schema/cấu hình, không migration phá hủy (chỉ rollback 1 bước rồi migrate lại trên DB test, khôi phục đủ), không cài package, không email/giao dịch thật, không chạm DB dev. Sau kiểm thử reseed DB test về gốc (21 user, 30 sản phẩm, 204 biến thể, 10 đơn, 4 collections).

## Kết quả

| Chỉ số | Kết quả |
|---|---|
| Test cases Giai đoạn 6 | 10 (TC-DB-001..005, TC-API-001..005; bổ sung API-004/005, DB-005; tổng danh sách 83) |
| PASS | 9 |
| FAIL | 1 (TC-API-004) |
| BLOCKED/NOT TESTED trong giai đoạn | 0 |
| Pass Rate | 90% |
| Bug xác nhận | 1 P3 (P0/P1/P2: 0) |
| Probe API | 33/34 kiểm tra PASS |
| Hồi quy Database/Unit | 51 passed, 4.450 assertions |

## Bằng chứng API

- Route inventory đúng 251 API / 258 tổng. Contract `success/message/data/meta`, lỗi `success/message/errors`; content-type JSON kể cả khi thiếu Accept (admin 401 JSON).
- Status: 200/201/401 token sai-hết hạn/403 customer vào Admin/404 route-slug-ID-IDOR/405 sai method/409 idempotency khác payload/422 validation-JSON hỏng/429 rate limit (login sai 5×401 rồi 429). Không lộ stack/SQL/secret; public product không lộ cost/reserved/on-hand/kho.
- Pagination: per_page 0/-1/10000/abc và page âm đều 422; page 9999 trả rỗng kèm total đúng. Sort/filter lạ và payload injection vào sort đều 422 (whitelist), bảng products nguyên vẹn.
- Search tiếng Việt có dấu `đầm lụa` và không dấu `dam lua` cùng 2 kết quả. Giá trả decimal dạng string (`"1090000.00"`), ngày ISO 8601 kèm timezone.
- Mass assignment: đăng ký kèm `role/is_admin/id` giả bị bỏ qua, tài khoản vẫn role Customer.

## Bằng chứng Database (SQL độc lập)

- **56 bảng** (sai lệch tài liệu cũ ghi 57 là lỗi tài liệu, thực tế 56), toàn bộ InnoDB + `utf8mb4_unicode_ci`, 529 cột, mọi bảng có PK.
- 62 FK: SET NULL 22, CASCADE 17, RESTRICT 23; 33 unique index, 204 index, 35 check constraint, 11 bảng soft delete.
- 0 cột float/double; 23 cột tiền `decimal(14,2)`. 0 trùng slug/SKU/email/phone/coupon/order_number/tổ hợp biến thể; 0 bản ghi mồ côi ở các quan hệ mẫu; tồn âm/reserved vượt on-hand: 0.
- Tổng đơn khớp `subtotal-discount+shipping_fee+tax`, subtotal khớp tổng order_items, coupon `used_count` khớp coupon_usages cả 5 mã, refund completed không vượt payments. Sổ cái 264 dòng/204 dòng tồn.
- EXPLAIN truy vấn nóng (products theo status/published_at, orders theo user, inventory theo variant) đều `type=ref` dùng index.
- Seed chạy lần 2: exit 0, counts không đổi, không trùng khóa/ghi đè giao dịch. Migration rollback step=1 + migrate lại thành công, đủ 19 migration Ran. Tiếng Việt/encoding đúng, slug thuần ASCII.

## Bug Report

### BUG-QA6-001 (P3 Low) — Thiếu security headers, CORS mở `*`

- Module: API. Môi trường: DB test, GET /api/v1/products.
- Steps: gọi API public, kiểm tra response headers.
- Expected: có `X-Content-Type-Options`, `X-Frame-Options`; CORS giới hạn origin tin cậy.
- Actual: thiếu cả hai header; `Access-Control-Allow-Origin: *`; repo chưa có `config/cors.php` nên dùng mặc định framework.
- Evidence: probe API 14/12/2026 (kiểm tra duy nhất FAIL trong 34).
- Root cause: chưa cấu hình middleware security headers/CORS cho production (đã nằm trong checklist production từ trước).
- Proposed fix: thêm middleware headers + `config/cors.php` giới hạn origin thật khi chốt domain; regression TC-API-004 và Giai đoạn 7 Security.
- Không tự sửa theo nguyên tắc kiểm thử; sửa ở Giai đoạn 11 sau phê duyệt. BUG-QA5-001 (P3) cũng vẫn chờ.

## Đề xuất

Phê duyệt Giai đoạn 7 – Security Testing. Dừng chờ phê duyệt, không tự sửa bug nào.
