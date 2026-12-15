# Báo cáo Giai đoạn 9 – Performance Testing

Môi trường: server local PHP built-in (`PHP_CLI_SERVER_WORKERS=4`), DB test `fashion_store_test` seed gốc (21 user, 30 sản phẩm, 204 biến thể, 10 đơn), máy chia sẻ CPU giới hạn, mail array. Công cụ: curl + Python (không có k6/ab/wrk/hey, không cài thêm). **Không sửa source/schema/cấu hình, không stress production, không email/giao dịch thật, không chạm DB dev.** Sau kiểm thử đã reseed DB test về gốc (21/30/204/10, 4 collections), dừng server, xóa mật khẩu tạm.

**Giới hạn:** 1 server dev + CPU chia sẻ + dữ liệu seed nhỏ không đại diện production, không kết luận chịu 500/10.000 user đồng thời. LCP/CLS cần Chromium (không có).

## Kết quả tổng hợp

| Chỉ số | Kết quả |
|---|---|
| Test cases Giai đoạn 9 | 7 (TC-PERF-001..007, bổ sung 004–007; tổng danh sách 98) |
| PASS | 2 |
| FAIL | 2 (TC-PERF-001, TC-PERF-004) |
| BLOCKED | 3 (TC-PERF-002 LCP/CLS, TC-PERF-003 load staging/k6, TC-PERF-006 quy mô 500–10.000) |
| Pass Rate PASS/(PASS+FAIL) | 50% |
| Bug mới | 1 P2 + 1 P3 (P0/P1: 0) |

## Baseline (30 request/endpoint, warmup 3, tuần tự)

| Endpoint | Median | p95 | p99 | Size |
|---|---|---|---|---|
| GET / HTML | 13,8ms | 15,7 | 15,8 | 519.269B |
| GET /admin HTML | 13,2ms | 14,2 | 14,6 | 361.100B |
| GET /api/v1/products | 76,4ms | 79,3 | 91,7 | 125.935B |
| products?per_page=12 | 55,1ms | 62,2 | 62,4 | 75.058B |
| product detail | 78,5ms | 92,3 | 114,6 | 41.640B |
| search "dam lua" | 31,4ms | 35,9 | 40,8 | 12.707B |
| filter giá+tồn | 75,8ms | 86,5 | 105,3 | 123.356B |
| collections | 14,9ms | 15,6 | 15,7 | 2.703B |
| admin dashboard | 40,6ms | 79,7 | 92,4 | 10.660B |
| admin products | 40,1ms | 46,5 | 47,8 | 75.481B |
| admin orders | 25,8ms | 28,1 | 28,4 | 11.097B |
| admin inventory | 32,2ms | 38,7 | 40,2 | 23.174B |
| admin report revenue | 20,9ms | 23,1 | 24,1 | 2.678B |
| POST cart/items (n=15) | 32,1ms | 46,9 | 46,9 | 2.659B |
| POST admin login (n=4, giới hạn 5/phút) | 422ms | 444,7 | 444,7 | — |
| POST checkout tuần tự (n=8, giới hạn 10/phút) | 44,7ms | 56,6 | 56,6 | 201×8 |

Login ~0,42s chủ yếu chi phí bcrypt (chủ đích bảo mật, không phải bug). Dashboard sau cache:clear 43,8ms, các lần sau 40–48ms — cache 30s không tạo khác biệt lớn ở seed nhỏ.

## Load đọc có kiểm soát (mix products/detail/search/collections/trang chủ)

| Concurrency | Request | Throughput | Median | p95 | p99 | Lỗi |
|---|---|---|---|---|---|---|
| 10 | 300 | 24,6 rps | 398ms | 470 | 549 | 0% |
| 50 | 500 | 25,2 rps | 1.977ms | 2.083 | 2.096 | 0% |
| 100 | 500 | 22,4 rps | 4.076ms | 5.896 | 6.013 | 0% |

Throughput bão hòa ~22–25 rps, latency tăng tuyến tính theo concurrency: nút thắt CPU/server dev 1 tiến trình, không phải lỗi ứng dụng (0 lỗi, 0 lần 429 trong đợt đo từ 1 IP). Không suy ra năng lực production.

Checkout đồng thời 10 (giỏ riêng, cùng biến thể còn tồn): 10/10 thành công 201, median 387ms, p95 446ms, 12,8 rps — không bán vượt/lỗi tranh chấp ở tải nhỏ (đã kiểm chứng race tồn ở Giai đoạn 4).

## Query/N+1 (đếm query thật, warm)

| Endpoint | Query | Query ms |
|---|---|---|
| products list / per_page=12 / search | 16 | 6–8 |
| **product detail** | **150** | 25,6 |
| collections | 7 | 2,8 |
| admin dashboard | 9 | 2,0 |
| admin products | 13 | 6,5 |
| admin orders | 14 | 3,3 |
| admin inventory | 16 | 9,1 |
| admin report revenue | 16 | 4,0 |

EXPLAIN truy vấn nóng dùng index (`products_status_published_at_index`, `uq_variant_product_color_size`, type=ref). Chỉ product detail có N+1 rõ.

## Payload/asset

- HTML storefront 519KB, Admin 361KB, không nén gzip từ server dev (gzip ước tính tại chỗ: 519KB→123KB; JSON products per_page=12 81KB→5,3KB). Production cần bật gzip/brotli ở reverse proxy/CDN.
- `/api/v1/products` mặc định 126KB vì kèm variants+images+colors+sizes cho từng sản phẩm; per_page=12 vẫn 75KB. Cân nhắc payload danh sách nhẹ hơn (chỉ ảnh chính + biến thể tóm tắt) khi catalog lớn.
- `public/assets` 3,0MB, ảnh lớn nhất 230KB (logo PNG), hero 93KB; lazy loading 19/24 ảnh storefront; font Google 2 họ, display=swap. Ảnh tĩnh chưa có Cache-Control/ETag từ server dev.

## Bug Reports

### BUG-QA9-001 (P2 Medium) — N+1 ở API chi tiết sản phẩm (150 query/request)
- Module: Performance/Product API. Môi trường: DB test seed, đếm query log.
- Steps: GET /api/v1/products/{slug} warm, đếm query.
- Expected: số query hằng số thấp như list (16). Actual: 150 query, query time 25,6ms, median HTTP 78,5ms ở seed nhỏ.
- Root cause giả thuyết: eager loading thiếu cho variants/inventory/images/reviews/sản phẩm liên quan, query lặp theo biến thể/ảnh.
- Ảnh hưởng: PDP là trang nóng; catalog/đánh giá lớn hơn sẽ tăng latency + tải DB tuyến tính.
- Proposed fix: `with()` đầy đủ quan hệ + kiểm tra resource không lazy-load; thêm test đếm query trần cho PDP. Regression: TC-PERF-001, TC-PRODUCT-*.

### BUG-QA9-002 (P3 Low) — Payload lớn, chưa nén/cache asset ở tầng phục vụ
- Module: Performance/Frontend. Steps: đo size + header gzip/cache.
- Expected: HTML/JSON được nén, asset tĩnh có cache header. Actual: HTML 519KB/Admin 361KB không Content-Encoding, products 126KB, ảnh tĩnh không Cache-Control/ETag (server dev).
- Root cause: Blade một file lớn + payload list giàu dữ liệu; chưa cấu hình nén/cache production.
- Proposed fix: gzip/brotli + cache asset ở nginx/CDN, tách/minify CSS-JS khi production, payload list nhẹ. Regression: TC-PERF-004.

## Khuyến nghị ưu tiên

1. Sửa N+1 PDP (BUG-QA9-001) + test trần query.
2. Production: PHP-FPM nhiều worker + OPcache, nginx gzip/brotli, CDN/cache asset, Redis cho cache/session/queue thay database.
3. Payload list nhẹ + phân trang mặc định nhỏ hơn.
4. Staging tương xứng + k6: kịch bản 10/50/100/500 VU, checkout/coupon race, soak; chốt 10.000 user là tổng hay đồng thời trước khi kết luận kiến trúc.
5. Chromium đo LCP/CLS/INP trang chủ/PDP/Admin.

## Đề xuất

Phê duyệt **Giai đoạn 10 – Final Report**. Bug chỉ sửa ở Giai đoạn 11 sau phê duyệt. Dừng chờ phê duyệt, không tự tối ưu.
