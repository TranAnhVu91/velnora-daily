# Giai đoạn 11 – Fix & Regression: VELNORA DAILY

> Ngày thực hiện: 14/12/2026. Phạm vi: sửa 6 bug Open được phê duyệt (1 P2, 5 P3) theo
> `10-final-report.md`, kiểm thử hồi quy trên DB test `fashion_store_test`, không đổi
> schema/package/font/nội dung nghiệp vụ ngoài phạm vi bug, không email/giao dịch thật,
> không chạm dữ liệu production. Sau kiểm thử đã reseed DB test về gốc
> (21 user, 30 sản phẩm, 10 đơn) và dừng server probe.

## 1. Kết quả tổng hợp

| Chỉ số | Trước Giai đoạn 11 | Sau Giai đoạn 11 |
|---|---|---|
| Test cases | 98 (80 PASS / 7 FAIL / 11 BLOCKED) | **98 (87 PASS / 0 FAIL / 11 BLOCKED)** |
| Pass Rate PASS/(PASS+FAIL) | 92,0% | **100%** trên case đã thực thi |
| Bug Open | 6 (1 P2, 5 P3) | **0** trong phạm vi đã sửa phía app |
| Automated tests | 193 passed / 6.174 assertions | **198 passed / 6.214 assertions, 0 failed** (thêm 5 test hồi quy) |

**Đánh giá lại: READY FOR RETEST** — chưa `READY FOR UAT` đầy đủ và chưa
`READY FOR RELEASE` vì 11 case BLOCKED quan trọng còn nguyên (trình duyệt thật/E2E/XSS,
webhook/cổng thanh toán, dependency audit, LCP/CLS, load staging/quy mô), màu tương phản
mới cần người dùng duyệt thị giác, CORS production cần đặt domain thật qua env và
nén/cache tầng nginx/CDN cần kiểm chứng trên staging.

## 2. Chi tiết từng bug

### BUG-QA9-001 (P2) — N+1 API chi tiết sản phẩm

- **Nguyên nhân:** sản phẩm liên quan chỉ eager load `inventory`, nên
  `ProductResource` lazy-load `color`/`size` cho từng biến thể của 8 sản phẩm liên quan;
  biến thể giá 0 còn lazy-load `product` trong `effectivePrice()`. Tổng ~150 query/request.
- **Cách sửa:** `ProductService` eager load thêm `color`, `size`, `product:id,price`
  cho biến thể ở list/detail/related; `ProductResource` chỉ pluck color/size khi quan hệ
  đã load (chặn tái phát N+1 âm thầm). Contract dữ liệu/giá/tồn/review/related giữ nguyên.
- **Bằng chứng:** chi tiết sản phẩm trên DB test seed: **20 query/request** (trước ~150),
  median 53,8ms local (trước 78,5ms); test trần query ≤35 với 6 biến thể giá 0 +
  8 sản phẩm liên quan × 6 biến thể đạt.
- **File:** `app/Services/Api/ProductService.php`, `app/Http/Resources/Api/V1/ProductResource.php`.

### BUG-QA5-001 (P3) — Ngoài quyền + payload sai trả 422 thay vì 403

- **Nguyên nhân:** Form Request `authorize()` trả `true`, Gate kiểm tra ở controller sau validation.
- **Cách sửa:** middleware mới `EnsureAdminPermission` (`admin.permission`) gắn vào nhóm
  route Admin + Dashboard, kiểm tra quyền theo route/method TRƯỚC validation, gồm các
  trường hợp đặc biệt: bulk theo action, transition hủy đơn, tạo sản phẩm kèm biến thể,
  báo cáo doanh thu cần cả hai quyền. Policy/Gate trong controller giữ nguyên làm lớp cuối.
- **Bằng chứng:** ngoài quyền + payload sai ở tạo sản phẩm/điều chỉnh tồn/hoàn tiền/
  cài đặt/danh sách đơn đều **403**; có quyền + payload sai vẫn **422** đúng.
  Toàn bộ suite Admin/RBAC không hồi quy.
- **File:** `app/Http/Middleware/EnsureAdminPermission.php` (mới), `bootstrap/app.php`, `routes/api.php`.

### BUG-QA6-001 (P3) — CORS `*` + thiếu security headers

- **Cách sửa:** `config/cors.php` mới — allowlist origin qua env `CORS_ALLOWED_ORIGINS`,
  mặc định chỉ origin local (localhost/127.0.0.1 :8000/:5173), không credentials
  (token qua Authorization header). Middleware `SecurityHeaders` toàn cục:
  `X-Content-Type-Options: nosniff`, `X-Frame-Options: DENY`,
  `Content-Security-Policy: frame-ancestors 'none'`, `Referrer-Policy`,
  `Permissions-Policy`; HSTS chỉ khi HTTPS + production.
- **Bằng chứng:** probe HTTP — origin lạ preflight 204 không được cấp
  `Access-Control-Allow-Origin`; origin local được cấp đúng; headers có ở trang chủ,
  Admin và API. **Production bắt buộc đặt `CORS_ALLOWED_ORIGINS` theo domain thật.**
- **File:** `config/cors.php` (mới), `app/Http/Middleware/SecurityHeaders.php` (mới), `bootstrap/app.php`.

### BUG-QA8-001 (P3) — Tương phản hover/footer dưới 4,5:1

- **Cách sửa tối thiểu, scoped:** thêm token `--champagne-hover:#7D6853` (champagne đậm hơn)
  cho nền hover 3 nút + selection; footer taupe đậm hơn `--footer-bg:#655748` dùng qua biến.
  Không đổi toàn palette, giữ tinh thần champagne/taupe.
- **Màu trước → sau (cần người dùng duyệt thị giác):**
  - Hover nút: nền `#A58B72` → `#7D6853`, chữ ivory `#FAF8F4`: **3,03:1 → 4,98:1**.
  - Footer: nền `#726558` → `#655748`, chữ gold `#E8D5B5`: **3,93:1 → 4,86:1**
    (chữ ivory `#F5EBDD` trên nền mới: 5,92:1).
- **Bằng chứng:** test tính tương phản WCAG đạt ≥4,5:1 cả hai cặp.
- **File:** `resources/views/velnora.blade.php`.

### BUG-QA8-002 (P3) — Menu mobile ghi chính sách như chính thức

- **Cách sửa:** wording menu mobile thành “Miễn phí vận chuyển **dự kiến** cho đơn hàng
  từ 1.500.000₫. Đổi size theo **chính sách dự kiến, chờ xác nhận chính thức**.”
  Không tự chốt đổi size 14 ngày/freeship.
- **File:** `resources/views/velnora.blade.php`.

### BUG-QA9-002 (P3) — Payload lớn, chưa nén/cache asset

- **Đã sửa phía app:** `SecurityHeaders` gắn cache/ETag an toàn — API catalog công khai
  `Cache-Control: public, max-age=60, stale-while-revalidate=300` + ETag; vỏ HTML
  storefront/Admin `no-cache` + ETag (revalidate trả **304** khi không đổi);
  API Admin/customer/auth `no-store, private`. `public/.htaccess` bật Apache
  `mod_deflate` (HTML/CSS/JS/JSON/SVG) + cache asset tĩnh (ảnh/font 30 ngày, CSS/JS 7 ngày).
  Contract payload danh sách giữ nguyên để không phá frontend.
- **Bằng chứng probe local (DB test seed, server PHP built-in):**
  HTML `/` 519.395B, gzip ước tính 122.787B, median 17,4ms, ETag revalidate 304;
  `/admin` 361.100B → gzip 77.407B; products `per_page=100` 177.829B → gzip 9.897B,
  median 98,3ms; `per_page=12` 75.058B → gzip 5.163B; detail 50.640B → gzip 4.295B.
- **Còn cần tầng server production:** gzip/brotli + cache/CDN trên nginx/CDN và đo lại
  trên staging — server dev PHP built-in không áp `.htaccess`, nên chưa hứa số nén thực tế
  ngoài ước tính. Đây là checklist production, không còn là lỗi code phía app.
- **File:** `app/Http/Middleware/SecurityHeaders.php`, `public/.htaccess`.

## 3. Kiểm thử hồi quy đã chạy

- Test mới `tests/Feature/Api/QaPhase11FixTest.php`: **5 passed / 40 assertions**
  (trần query PDP, 403 trước 422, validation khi có quyền, headers/CORS/cache/ETag,
  tương phản + wording).
- Toàn bộ suite: **`php artisan test` — 198 passed / 6.214 assertions, 0 failed**
  (trước: 193 / 6.174), gồm checkout/tồn kho/coupon/refund/RBAC/IDOR/Admin.
- Probe HTTP trên DB test seed (server local 4 workers): trang chủ/Admin/API/detail/CORS/ETag
  như số đo ở mục 2; query chi tiết sản phẩm đếm trực tiếp = 20.
- Cập nhật `02-test-cases.md`: 7 case FAIL → PASS kèm bằng chứng retest;
  tổng 87 PASS / 0 FAIL / 11 BLOCKED.

## 4. Còn mở / BLOCKED / cần quyết định

- **11 case BLOCKED giữ nguyên:** trình duyệt thật/E2E/responsive/XSS (6),
  webhook/cổng thanh toán thật (1), dependency audit (1), LCP/CLS + load staging/k6 +
  quy mô 500–10.000 user (3). Không kết luận chịu tải 10.000 user đồng thời.
- **Cần người dùng duyệt:** màu hover `#7D6853` và footer `#655748` trên thiết bị thật.
- **Checklist production:** đặt `CORS_ALLOWED_ORIGINS` theo domain thật; nén/cache
  nginx/CDN + staging load test; mailer/cổng thanh toán/vận chuyển thật; dữ liệu/chính sách
  chính thức; đổi/xóa tài khoản seed dev; cân nhắc cookie HttpOnly thay token localStorage.
- Quan sát nghiệp vụ chưa chốt giữ nguyên: sản phẩm giá 0, làm tròn coupon, VAT,
  cache doanh thu 30 giây, roles chỉ-đọc.

## 5. File đã sửa

- `app/Services/Api/ProductService.php`, `app/Http/Resources/Api/V1/ProductResource.php`
- `app/Http/Middleware/EnsureAdminPermission.php` (mới),
  `app/Http/Middleware/SecurityHeaders.php` (mới)
- `config/cors.php` (mới), `bootstrap/app.php`, `routes/api.php`
- `resources/views/velnora.blade.php`, `public/.htaccess`
- `tests/Feature/Api/QaPhase11FixTest.php` (mới)
- `docs/testing/02-test-cases.md`, `docs/testing/11-fix-regression-report.md` (mới)

Không đổi schema, không cài package, không đổi font, không sửa nội dung nghiệp vụ
ngoài wording dự kiến ở menu mobile.
