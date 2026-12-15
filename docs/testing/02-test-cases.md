# Test Cases — cập nhật sau Giai đoạn 11 Fix & Regression (14/12/2026)

> Lập 14/12/2026. Sau Giai đoạn 11: 98 case — 87 PASS, 0 FAIL, 11 BLOCKED (trình duyệt thật/webhook/dependency/load quy mô). Chi tiết docs/testing/11-fix-regression-report.md.

## TC-HOME-001 — Tải trang chủ và section chính

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-HOME-001 |
| Module | Homepage |
| Test Scenario | Tải trang chủ và section chính |
| Preconditions | Seed có sản phẩm/collections |
| Test Data | — |
| Steps | Mở /; kiểm tra header/hero/new arrivals/best sellers/collections/brand story/footer |
| Expected Result | Hiển thị đúng dữ liệu API, không lỗi JS/ảnh hỏng |
| Actual Result | GET / 200; API products total=28, collections=4; 5 ảnh mẫu 200 |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe HTTP DB test 14/12/2026; chi tiết docs/testing/03-phase-3-report.md |
| Notes | HTTP + HTML/API/assets; render JS chưa chạy (không Chromium/jsdom) |

## TC-HOME-002 — CTA và liên kết điều hướng

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-HOME-002 |
| Module | Homepage |
| Test Scenario | CTA và liên kết điều hướng |
| Preconditions | Trang chủ đã tải |
| Test Data | — |
| Steps | Bấm CTA hero, menu, xem thêm, footer links |
| Expected Result | Tới đúng trang đích, không link 404/hash sai |
| Actual Result | Hash routes/CTA/footer có trong source; link Tài Khoản có click handler |
| Status | BLOCKED |
| Priority | P2 |
| Evidence | Probe HTTP DB test 14/12/2026; chi tiết docs/testing/03-phase-3-report.md |
| Notes | Chưa bấm thử thật do không Chromium/jsdom |

## TC-HOME-003 — API lỗi khi tải trang chủ

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-HOME-003 |
| Module | Homepage |
| Test Scenario | API lỗi khi tải trang chủ |
| Preconditions | Chặn API products |
| Test Data | — |
| Steps | Tải lại trang chủ |
| Expected Result | Hiện error + Thử lại, không fallback dữ liệu giả |
| Actual Result | Chỉ thấy text Thử Lại trong source |
| Status | BLOCKED |
| Priority | P1 |
| Evidence | Probe HTTP DB test 14/12/2026; chi tiết docs/testing/03-phase-3-report.md |
| Notes | Không chặn được API trong trình duyệt thật |

## TC-PRODUCT-001 — Danh sách, phân trang/load more, sắp xếp

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PRODUCT-001 |
| Module | PLP |
| Test Scenario | Danh sách, phân trang/load more, sắp xếp |
| Preconditions | Seed 30 sản phẩm |
| Test Data | sort price/new |
| Steps | Mở PLP, đổi sắp xếp, tải thêm |
| Expected Result | Thứ tự/số lượng khớp API, không trùng/thiếu |
| Actual Result | total=28; page1/page2 mỗi 10 không trùng; price_asc 390000→990000 |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe HTTP DB test 14/12/2026; chi tiết docs/testing/03-phase-3-report.md |
| Notes | API thật trên DB test |

## TC-PRODUCT-002 — Lọc kết hợp danh mục+màu+size+giá+còn hàng

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PRODUCT-002 |
| Module | PLP |
| Test Scenario | Lọc kết hợp danh mục+màu+size+giá+còn hàng |
| Preconditions | Seed đủ biến thể |
| Test Data | Bộ lọc nhiều điều kiện |
| Steps | Áp từng lọc rồi kết hợp, xóa chip |
| Expected Result | Kết quả AND giữa nhóm/OR trong nhóm, khớp DB |
| Actual Result | Lọc quan-nu+grey+XS+giá+còn hàng: count=1, mọi kết quả khớp |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe HTTP DB test 14/12/2026; chi tiết docs/testing/03-phase-3-report.md |
| Notes | API thật |

## TC-PRODUCT-003 — Tìm kiếm có dấu/không dấu/SKU/không kết quả

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PRODUCT-003 |
| Module | PLP |
| Test Scenario | Tìm kiếm có dấu/không dấu/SKU/không kết quả |
| Preconditions | Có sản phẩm đầm lụa |
| Test Data | dam lua; đầm; SKU; xyz |
| Steps | Tìm từng từ khóa, tìm rỗng |
| Expected Result | Đúng kết quả; rỗng/không có hiện empty state |
| Actual Result | dam lua=2; đầm=6; SKU MST-P26-GRY-XS=1; không kết quả=0; rỗng=28 |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe HTTP DB test 14/12/2026; chi tiết docs/testing/03-phase-3-report.md |
| Notes | API thật |

## TC-PRODUCT-004 — Chọn màu/size cập nhật SKU/giá/tồn

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PRODUCT-004 |
| Module | PDP |
| Test Scenario | Chọn màu/size cập nhật SKU/giá/tồn |
| Preconditions | Sản phẩm nhiều biến thể |
| Test Data | 2 màu × S/M/L |
| Steps | Đổi màu, đổi size |
| Expected Result | SKU/giá/tồn đúng biến thể, size hết hàng bị khóa |
| Actual Result | PDP so-mi-poplin-trang-oversize: 12 variants, SKU duy nhất, giá/tồn từng biến thể |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe HTTP DB test 14/12/2026; chi tiết docs/testing/03-phase-3-report.md |
| Notes | API thật |

## TC-PRODUCT-005 — Không thêm giỏ khi chưa chọn size/hết hàng/vượt tồn

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PRODUCT-005 |
| Module | PDP |
| Test Scenario | Không thêm giỏ khi chưa chọn size/hết hàng/vượt tồn |
| Preconditions | PDP mở |
| Test Data | qty > tồn |
| Steps | Thêm giỏ các trường hợp |
| Expected Result | Bị chặn với thông báo rõ, giỏ không đổi |
| Actual Result | Hết hàng VDN-P08-BLK-L 422; vượt tồn 422; thiếu variant 422 |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe HTTP DB test 14/12/2026; chi tiết docs/testing/03-phase-3-report.md |
| Notes | API thật; guard chọn size chỉ kiểm source |

## TC-PRODUCT-006 — Sản phẩm draft/ngừng bán/hết hàng/giá bất thường

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PRODUCT-006 |
| Module | PDP |
| Test Scenario | Sản phẩm draft/ngừng bán/hết hàng/giá bất thường |
| Preconditions | Tạo dữ liệu tạm DB test |
| Test Data | draft; price 0; compare<price |
| Steps | Mở public PDP/PLP |
| Expected Result | Draft không hiện public; giá hiển thị không gây hiểu nhầm |
| Actual Result | Draft detail 404 + không liệt kê; inactive 404; compare<price bị check constraint DB chặn; seed anomalies=0 |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe HTTP DB test 14/12/2026; chi tiết docs/testing/03-phase-3-report.md |
| Notes | Giá 0 vẫn public (validation min:0) — quan sát nghiệp vụ, chưa kết luận bug |

## TC-CART-001 — Thêm/sửa số lượng/đổi biến thể/xóa dòng guest

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-CART-001 |
| Module | Cart |
| Test Scenario | Thêm/sửa số lượng/đổi biến thể/xóa dòng guest |
| Preconditions | Guest token mới |
| Test Data | 1 SKU còn hàng |
| Steps | Thêm, tăng/giảm, đổi size, xóa |
| Expected Result | Tổng server tính đúng, tồn được kiểm tra |
| Actual Result | Thêm 2 subtotal server 2.160.000; sửa qty; đổi variant; xóa trống |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe HTTP DB test 14/12/2026; chi tiết docs/testing/03-phase-3-report.md |
| Notes | API guest thật |

## TC-CART-002 — Số lượng 0/âm/vượt tồn/gửi giá giả

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-CART-002 |
| Module | Cart |
| Test Scenario | Số lượng 0/âm/vượt tồn/gửi giá giả |
| Preconditions | Giỏ có hàng |
| Test Data | qty 0,-1,999; price=1 |
| Steps | Gửi API trực tiếp |
| Expected Result | 422 hoặc cắt theo tồn; giá client bị bỏ qua |
| Actual Result | qty 0/-1/999 đều 422; price=1 bị bỏ qua, subtotal đúng giá server |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe HTTP DB test 14/12/2026; chi tiết docs/testing/03-phase-3-report.md |
| Notes | API trực tiếp |

## TC-CART-003 — Giá/tồn thay đổi sau khi thêm vào giỏ

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-CART-003 |
| Module | Cart |
| Test Scenario | Giá/tồn thay đổi sau khi thêm vào giỏ |
| Preconditions | Giỏ có SKU |
| Test Data | Admin đổi giá; tồn giảm |
| Steps | Mở giỏ/checkout |
| Expected Result | Báo price_changed/hết hàng, chặn đặt sai |
| Actual Result | Đổi giá: price_changed=true, unit_price tươi; tồn về 0: issue=Đã hết hàng, is_available=false |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe HTTP DB test 14/12/2026; chi tiết docs/testing/03-phase-3-report.md |
| Notes | DB test tạm, đã reseed |

## TC-CART-004 — Gộp giỏ guest khi đăng nhập

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-CART-004 |
| Module | Cart |
| Test Scenario | Gộp giỏ guest khi đăng nhập |
| Preconditions | Guest có giỏ, khách có giỏ |
| Test Data | Trùng SKU vượt tồn |
| Steps | Đăng nhập |
| Expected Result | Gộp không trùng, cắt theo tồn, coupon kiểm lại |
| Actual Result | Merge 1 dòng qty=2; merge cắt tồn: requested=2 kept=1 SKU VDN-P23-GRY-XL |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe HTTP DB test 14/12/2026; chi tiết docs/testing/03-phase-3-report.md |
| Notes | API thật, 2 kịch bản |

## TC-CART-005 — Coupon hợp lệ/hết hạn/dưới tối thiểu/vượt trần

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-CART-005 |
| Module | Cart |
| Test Scenario | Coupon hợp lệ/hết hạn/dưới tối thiểu/vượt trần |
| Preconditions | Coupon seed |
| Test Data | WELCOME10; mã sai/hết hạn |
| Steps | Áp/gỡ coupon |
| Expected Result | Giảm đúng điều kiện/trần; mã sai bị từ chối |
| Actual Result | WELCOME10 giảm 200.000 (trần); mã sai/hết hạn/dưới tối thiểu 422; mã 50% trần 100.000 giảm đúng 100.000; gỡ mã discount=0 |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe HTTP DB test 14/12/2026; chi tiết docs/testing/03-phase-3-report.md |
| Notes | Coupon tạm DB test đã dọn |

## TC-CHECKOUT-001 — Đặt COD guest thành công end-to-end

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-CHECKOUT-001 |
| Module | Checkout |
| Test Scenario | Đặt COD guest thành công end-to-end |
| Preconditions | Giỏ hợp lệ |
| Test Data | Thông tin giao hợp lệ |
| Steps | Checkout COD, xác nhận |
| Expected Result | 1 đơn, snapshot đúng, reserve tồn, giỏ trống |
| Actual Result | 201, đơn pending/unpaid, grand 5.780.000, reserved 1→3, giỏ trống |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | DB test + dữ liệu tạm, đã reseed về gốc |

## TC-CHECKOUT-002 — Đặt chuyển khoản chờ xác nhận

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-CHECKOUT-002 |
| Module | Checkout |
| Test Scenario | Đặt chuyển khoản chờ xác nhận |
| Preconditions | Giỏ hợp lệ |
| Test Data | bank_transfer |
| Steps | Checkout |
| Expected Result | Đơn pending payment, không giả lập đã trả/QR giả |
| Actual Result | 201, payment_status=unpaid, payment row pending, hướng dẫn chờ xác nhận, không QR/giả lập đã trả |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | DB test + dữ liệu tạm, đã reseed về gốc |

## TC-CHECKOUT-003 — Tổng tiền nhiều dòng+coupon+phí giao+freeship

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-CHECKOUT-003 |
| Module | Checkout |
| Test Scenario | Tổng tiền nhiều dòng+coupon+phí giao+freeship |
| Preconditions | Giỏ nhiều SKU |
| Test Data | Đơn dưới/trên 1.500.000 |
| Steps | Đối chiếu subtotal/discount/shipping/grand |
| Expected Result | Khớp công thức, backend là nguồn cuối |
| Actual Result | Nhiều dòng subtotal 12.760.000, shipping 0 (freeship), tax 0, grand khớp công thức; dưới ngưỡng phí 35.000 (TC-CHECKOUT-009) |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | DB test + dữ liệu tạm, đã reseed về gốc |

## TC-CHECKOUT-004 — Client sửa tổng tiền/giá/coupon trái phép

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-CHECKOUT-004 |
| Module | Checkout |
| Test Scenario | Client sửa tổng tiền/giá/coupon trái phép |
| Preconditions | Giỏ hợp lệ |
| Test Data | expected_total sai; discount giả |
| Steps | Gửi API trực tiếp |
| Expected Result | 422 rollback, không tạo đơn/giữ tồn/mất giỏ |
| Actual Result | expected_grand_total=1 + giá/tổng/phí/user_id giả: 422, không đơn mới, reserved không đổi, giỏ giữ 1 dòng; bỏ expected: server tính grand 2.890.000, discount 0, user_id NULL |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | DB test + dữ liệu tạm, đã reseed về gốc |

## TC-CHECKOUT-005 — Bấm đúp/gửi lại cùng Idempotency-Key

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-CHECKOUT-005 |
| Module | Checkout |
| Test Scenario | Bấm đúp/gửi lại cùng Idempotency-Key |
| Preconditions | Giỏ hợp lệ |
| Test Data | Cùng key cùng/khác payload |
| Steps | Gửi 2 lần |
| Expected Result | Cùng payload trả đơn cũ; khác payload 409; chỉ 1 đơn |
| Actual Result | Lần 1 201; gửi lại cùng key/payload 200 cùng mã đơn; khác payload 409; thiếu key 422; chỉ 1 đơn |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | DB test + dữ liệu tạm, đã reseed về gốc |

## TC-CHECKOUT-006 — Validate form giao hàng và phương thức không hỗ trợ

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-CHECKOUT-006 |
| Module | Checkout |
| Test Scenario | Validate form giao hàng và phương thức không hỗ trợ |
| Preconditions | Checkout mở |
| Test Data | Phone/email sai; thẻ online |
| Steps | Submit từng trường hợp |
| Expected Result | Lỗi tại chỗ; phương thức thẻ bị 422 |
| Actual Result | Phone/email sai, card, online_gateway, chưa đồng ý điều khoản, địa chỉ ngắn, shipping không tồn tại: đều 422 |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | DB test + dữ liệu tạm, đã reseed về gốc |

## TC-CHECKOUT-007 — Thất bại giữa chừng không để dữ liệu một phần

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-CHECKOUT-007 |
| Module | Checkout |
| Test Scenario | Thất bại giữa chừng không để dữ liệu một phần |
| Preconditions | SKU sắp hết |
| Test Data | Ép lỗi tồn/coupon |
| Steps | Checkout |
| Expected Result | Rollback toàn bộ, không order item mồ côi |
| Actual Result | Giỏ trống 422; tồn giảm giữa chừng 422, không đơn mới, giỏ giữ nguyên 1 dòng (rollback) |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | DB test + dữ liệu tạm, đã reseed về gốc |

## TC-PAYMENT-001 — COD giao thành công ghi nhận đã thu

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PAYMENT-001 |
| Module | Payment |
| Test Scenario | COD giao thành công ghi nhận đã thu |
| Preconditions | Đơn COD shipping |
| Test Data | — |
| Steps | Admin deliver |
| Expected Result | Payment paid đúng 1 lần, doanh thu ghi nhận 1 lần |
| Actual Result | COD deliver: payment_status=paid, payment row paid 5.780.000 đúng 1 lần |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | DB test + dữ liệu tạm, đã reseed về gốc |

## TC-PAYMENT-002 — Mark paid chuyển khoản sau đối soát, gửi lại

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PAYMENT-002 |
| Module | Payment |
| Test Scenario | Mark paid chuyển khoản sau đối soát, gửi lại |
| Preconditions | Đơn bank pending |
| Test Data | — |
| Steps | Mark paid 2 lần |
| Expected Result | Chỉ ghi nhận 1 lần, trạng thái nhất quán |
| Actual Result | Mark paid chuyển khoản 200; lần hai 422; payment_status=paid, chỉ 1 payment row |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | DB test + dữ liệu tạm, đã reseed về gốc |

## TC-PAYMENT-003 — Hoàn tiền một phần/toàn phần/vượt số đã thu

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PAYMENT-003 |
| Module | Payment |
| Test Scenario | Hoàn tiền một phần/toàn phần/vượt số đã thu |
| Preconditions | Đơn đã paid |
| Test Data | Refund > amount; trùng mã |
| Steps | Admin refund các mức |
| Expected Result | Chặn vượt/trùng; partially_refunded/refunded đúng |
| Actual Result | Hoàn một phần 100.000→partially_refunded; trùng reference 422; vượt số đã trả 422; hoàn phần còn lại→refunded; đơn chưa trả hoàn 422; tổng hoàn 2.890.000/2 giao dịch |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | DB test + dữ liệu tạm, đã reseed về gốc |

## TC-PAYMENT-004 — Webhook/callback cổng thanh toán

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PAYMENT-004 |
| Module | Payment |
| Test Scenario | Webhook/callback cổng thanh toán |
| Preconditions | Chưa có cổng thật |
| Test Data | — |
| Steps | — |
| Expected Result | BLOCKED: chưa chọn nhà cung cấp/sandbox |
| Actual Result | Chưa có cổng thanh toán/sandbox/webhook thật để kiểm thử |
| Status | BLOCKED |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | DB test + dữ liệu tạm, đã reseed về gốc |

## TC-PAYMENT-005 — Nhiều lần thử thanh toán một đơn không trùng doanh thu

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PAYMENT-005 |
| Module | Payment |
| Test Scenario | Nhiều lần thử thanh toán một đơn không trùng doanh thu |
| Preconditions | Đơn có 2 payment |
| Test Data | 1 failed 1 paid |
| Steps | Xem dashboard/report |
| Expected Result | Doanh thu tính theo đơn, không cộng payment |
| Actual Result | Thêm payment failed 999.999 vào đơn đã giao: doanh thu ròng SQL/Dashboard không đổi 13.610.000 (tính theo đơn, không cộng payment) |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | DB test + dữ liệu tạm, đã reseed về gốc |

## TC-INVENTORY-001 — Reserve khi đặt, fulfill khi giao, release khi hủy

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-INVENTORY-001 |
| Module | Inventory |
| Test Scenario | Reserve khi đặt, fulfill khi giao, release khi hủy |
| Preconditions | SKU tồn biết trước |
| Test Data | Đơn 2 chiếc |
| Steps | Đặt→giao; đặt→hủy |
| Expected Result | On-hand/reserved/available và sổ cái khớp từng bước |
| Actual Result | Reserve khi đặt 1→3; fulfill khi giao on_hand 25→23, reserved 3→1; hủy release reserved về mức trước (TC-ORDER-002) |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | DB test + dữ liệu tạm, đã reseed về gốc |

## TC-INVENTORY-002 — Hai khách mua SKU cuối cùng đồng thời

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-INVENTORY-002 |
| Module | Inventory |
| Test Scenario | Hai khách mua SKU cuối cùng đồng thời |
| Preconditions | Tồn available=1 |
| Test Data | 2 checkout song song |
| Steps | Gửi đồng thời |
| Expected Result | Đúng 1 đơn thành công, tồn không âm |
| Actual Result | 4 process đồng thời mua tồn 1: đúng 1 thành công 201, 3 bị 422 hết hàng, reserved=1, available=0, không âm |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | DB test + dữ liệu tạm, đã reseed về gốc |

## TC-INVENTORY-003 — Nhập/xuất/hỏng/hoàn/điều chỉnh/kiểm kê/chuyển kho

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-INVENTORY-003 |
| Module | Inventory |
| Test Scenario | Nhập/xuất/hỏng/hoàn/điều chỉnh/kiểm kê/chuyển kho |
| Preconditions | Admin inventory |
| Test Data | Lý do bắt buộc |
| Steps | Thực hiện từng thao tác + gửi lại idempotent |
| Expected Result | Sổ cái khớp, không cộng đôi, chặn dưới reserved |
| Actual Result | Import/export/damage/return/adjustment/transfer đều 201, on_hand 25→28→31 đúng phép tính, xuất vượt tồn 422, import gửi lại idempotent 200 không cộng đôi |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | DB test + dữ liệu tạm, đã reseed về gốc |

## TC-INVENTORY-004 — Đối chiếu sổ cái với tồn hiện tại

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-INVENTORY-004 |
| Module | Inventory |
| Test Scenario | Đối chiếu sổ cái với tồn hiện tại |
| Preconditions | Seed inventory |
| Test Data | — |
| Steps | Reconcile toàn bộ SKU |
| Expected Result | Không lệch; lệch được báo, không tự sửa lịch sử |
| Actual Result | Seed sạch: reconcile 204 dòng, 0 lệch, is_consistent=true; sau các thao tác kho: 205 dòng, 0 lệch |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | DB test + dữ liệu tạm, đã reseed về gốc |

## TC-ORDER-001 — Máy trạng thái hợp lệ và chuyển sai bị chặn

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-ORDER-001 |
| Module | Orders |
| Test Scenario | Máy trạng thái hợp lệ và chuyển sai bị chặn |
| Preconditions | Đơn pending |
| Test Data | confirm/process/ship/deliver/complete |
| Steps | Chuyển đúng và nhảy cóc |
| Expected Result | Đúng luồng; sai trạng thái bị 422 |
| Actual Result | Nhảy pending→deliver 422; confirm/process/ship/deliver/complete 200; lặp ship 422; sau completed chuyển tiếp 422 |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | DB test + dữ liệu tạm, đã reseed về gốc |

## TC-ORDER-002 — Hủy đơn giải phóng tồn+coupon đúng một lần

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-ORDER-002 |
| Module | Orders |
| Test Scenario | Hủy đơn giải phóng tồn+coupon đúng một lần |
| Preconditions | Đơn pending có coupon |
| Test Data | Hủy 2 lần |
| Steps | Admin/khách hủy |
| Expected Result | Giải phóng 1 lần, history/audit đúng |
| Actual Result | Hủy đơn coupon: used_count 1→2→1, reserved 0→3→0, hủy lần hai 422 không giải phóng đôi; hủy được pending/confirmed/processing, shipping bị 422 |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | DB test + dữ liệu tạm, đã reseed về gốc |

## TC-ORDER-003 — Snapshot không đổi khi sửa sản phẩm/địa chỉ

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-ORDER-003 |
| Module | Orders |
| Test Scenario | Snapshot không đổi khi sửa sản phẩm/địa chỉ |
| Preconditions | Đơn đã đặt |
| Test Data | Đổi tên/giá/địa chỉ hồ sơ |
| Steps | Xem chi tiết đơn |
| Expected Result | Snapshot giữ nguyên thời điểm mua |
| Actual Result | Đổi tên/giá sản phẩm sau đặt: snapshot tên/SKU/đơn giá 1.190.000 và địa chỉ giữ nguyên |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | DB test + dữ liệu tạm, đã reseed về gốc |

## TC-ORDER-004 — Guest tra cứu/hủy bằng mã+phone/email, chống dò mã

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-ORDER-004 |
| Module | Orders |
| Test Scenario | Guest tra cứu/hủy bằng mã+phone/email, chống dò mã |
| Preconditions | Đơn guest |
| Test Data | Sai phone; dò nhiều lần |
| Steps | Lookup/cancel |
| Expected Result | Sai thông tin 404 chung; rate limit hoạt động |
| Actual Result | Tra cứu đúng 200; sai phone/sai mã đều 404 cùng thông điệp; dò liên tục bị 429 từ request thứ 11 |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | DB test + dữ liệu tạm, đã reseed về gốc |

## TC-ORDER-005 — Khách xem/hủy đơn người khác (IDOR)

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-ORDER-005 |
| Module | Orders |
| Test Scenario | Khách xem/hủy đơn người khác (IDOR) |
| Preconditions | 2 khách có đơn |
| Test Data | Đổi order ID |
| Steps | Gọi API khách B |
| Expected Result | 404/403, không lộ dữ liệu |
| Actual Result | Khách B xem/hủy đơn khách A: đều 404, không lộ dữ liệu |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | DB test + dữ liệu tạm, đã reseed về gốc |

## TC-ADMIN-001 — Số liệu khớp MySQL theo kỳ, đơn hủy/refund

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-ADMIN-001 |
| Module | Admin Dashboard |
| Test Scenario | Số liệu khớp MySQL theo kỳ, đơn hủy/refund |
| Preconditions | Seed + đơn tạm |
| Test Data | Kỳ 7/30 ngày/tùy chọn |
| Steps | Đối chiếu SQL độc lập |
| Expected Result | Doanh thu/đơn/khách/top/low-stock khớp định nghĩa |
| Actual Result | Overview 30d doanh thu ròng 6.550.000₫ khớp SQL độc lập (delivered/completed, trừ refund, không phí giao); CS thiếu dashboard.view_revenue bị ẩn doanh thu (revenue_visible=false) và endpoint revenue 403; bộ lọc 7d/30d/today/tháng/năm 200; phân bố trạng thái tổng 10 đơn; low-stock/top-products 200 |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026 (154/158 kiểm tra PASS); chi tiết docs/testing/05-phase-5-report.md |
| Notes | DB test + nhân viên/dữ liệu tạm, đã reseed về gốc |

## TC-ADMIN-002 — CRUD sản phẩm/biến thể/ảnh/bulk/export

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-ADMIN-002 |
| Module | Admin Product |
| Test Scenario | CRUD sản phẩm/biến thể/ảnh/bulk/export |
| Preconditions | Product Manager |
| Test Data | SKU trùng; ảnh nguy hiểm |
| Steps | Tạo/sửa/xóa/khôi phục/upload/bulk/CSV |
| Expected Result | Đúng RBAC/validation, CSV an toàn |
| Actual Result | Tạo sản phẩm+biến thể 201, sửa giá, trùng SKU/slug/tổ hợp biến thể 422, upload PNG thật 201, PHP đội lốt JPG 422, bulk trạng thái, export CSV chống formula injection (prefix '), xóa mềm/khôi phục đúng DB |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026 (154/158 kiểm tra PASS); chi tiết docs/testing/05-phase-5-report.md |
| Notes | DB test + nhân viên/dữ liệu tạm, đã reseed về gốc |

## TC-ADMIN-003 — Danh mục cây/thương hiệu/màu/size/collection

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-ADMIN-003 |
| Module | Admin Catalog |
| Test Scenario | Danh mục cây/thương hiệu/màu/size/collection |
| Preconditions | Product Manager |
| Test Data | Vòng lặp cha-con; xóa đang dùng |
| Steps | CRUD từng mục |
| Expected Result | Chặn vòng lặp/xóa đang dùng kèm số lượng |
| Actual Result | Danh mục cha/con, vòng lặp cha-con 422, chặn xóa danh mục còn con/sản phẩm, thương hiệu/màu/size đang dùng; HEX sai 422; gắn/gỡ collection đúng pivot; đúng 4 collections |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026 (154/158 kiểm tra PASS); chi tiết docs/testing/05-phase-5-report.md |
| Notes | DB test + nhân viên/dữ liệu tạm, đã reseed về gốc |

## TC-ADMIN-004 — UI tồn kho, cảnh báo, kho mặc định

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-ADMIN-004 |
| Module | Admin Inventory |
| Test Scenario | UI tồn kho, cảnh báo, kho mặc định |
| Preconditions | Inventory Manager |
| Test Data | SKU thấp/hết |
| Steps | Lọc, thao tác, cảnh báo dashboard |
| Expected Result | Mở đúng bộ lọc, số liệu khớp DB |
| Actual Result | Dashboard/cảnh báo tồn 200; nhập +10, idempotency không cộng đôi, xuất vượt 422, kiểm kê set 8, chuyển kho 2 (6/2), reconcile sổ cái khớp; bấm thử UI thuộc TC-ADMIN-009 BLOCKED |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026 (154/158 kiểm tra PASS); chi tiết docs/testing/05-phase-5-report.md |
| Notes | DB test + nhân viên/dữ liệu tạm, đã reseed về gốc |

## TC-ADMIN-005 — Xử lý đơn/thanh toán/vận đơn/coupon/review

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-ADMIN-005 |
| Module | Admin Order |
| Test Scenario | Xử lý đơn/thanh toán/vận đơn/coupon/review |
| Preconditions | Order Manager |
| Test Data | Đơn đủ trạng thái |
| Steps | Thao tác từng mục |
| Expected Result | Đồng bộ trạng thái/tồn/audit, in phiếu đúng |
| Actual Result | Nhảy cóc trạng thái 422, confirm 200; payments/shipments list, cập nhật mã vận đơn, mark-paid 200; coupon tạo/tắt; review từ chối thiếu lý do/quyền bị chặn, duyệt pending→approved |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026 (154/158 kiểm tra PASS); chi tiết docs/testing/05-phase-5-report.md |
| Notes | DB test + nhân viên/dữ liệu tạm, đã reseed về gốc |

## TC-ADMIN-006 — Danh sách/chi tiêu/khóa/xóa khách

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-ADMIN-006 |
| Module | Admin Customer |
| Test Scenario | Danh sách/chi tiêu/khóa/xóa khách |
| Preconditions | Admin customers |
| Test Data | Khách có đơn đang xử lý |
| Steps | Sửa trùng email, khóa, xóa |
| Expected Result | Thu hồi token, chặn xóa, chi tiêu đúng định nghĩa |
| Actual Result | Danh sách/thống kê khách, chi tiêu ròng 3.370.000₫ khớp SQL, export CSV chống formula injection, sửa email trùng 422, ghi chú nội bộ, khóa→login bị chặn, mở khóa, chặn xóa khách có đơn đang xử lý, xóa mềm/khôi phục, nhân viên qua mục khách 404 |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026 (154/158 kiểm tra PASS); chi tiết docs/testing/05-phase-5-report.md |
| Notes | DB test + nhân viên/dữ liệu tạm, đã reseed về gốc |

## TC-ADMIN-007 — Thông báo/audit/báo cáo/cài đặt/nội dung

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-ADMIN-007 |
| Module | Admin System |
| Test Scenario | Thông báo/audit/báo cáo/cài đặt/nội dung |
| Preconditions | Admin đủ quyền |
| Test Data | Khóa bí mật settings |
| Steps | Đọc thông báo, lọc audit, xuất báo cáo |
| Expected Result | Che nhạy cảm, allowlist, số liệu khớp |
| Actual Result | Thông báo theo quyền + đã đọc; audit xem/export CSV, quét không lộ mật khẩu/token, 37 dòng audit sau thao tác; báo cáo revenue/orders/products/inventory 200, net 6.550.000₫ khớp Dashboard, CS báo cáo doanh thu 403; settings allowlist, khóa bí mật 422, email sai 422; banner/trang nháp→published/newsletter export |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026 (154/158 kiểm tra PASS); chi tiết docs/testing/05-phase-5-report.md |
| Notes | DB test + nhân viên/dữ liệu tạm, đã reseed về gốc |

## TC-ADMIN-008 — Quản lý nhân viên tạo/sửa/khóa/xóa/khôi phục

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-ADMIN-008 |
| Module | Admin Staff |
| Test Scenario | Tạo nhân viên 5 vai trò, trùng email, đăng nhập, khóa/mở khóa/xóa mềm/khôi phục |
| Preconditions | Super Admin, DB test seed |
| Test Data | Nhân viên tạm QA5 |
| Steps | Staff API từng thao tác, đối chiếu DB/token |
| Expected Result | Đúng RBAC/validation, khóa thu hồi token |
| Actual Result | Tạo 5 nhân viên tạm theo vai trò 201 + đăng nhập 200; trùng email 422; khóa→token 401; mở khóa/xóa mềm/khôi phục đúng |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; docs/testing/05-phase-5-report.md |
| Notes | Bổ sung Giai đoạn 5; nhân viên tạm trên DB test, đã reseed |

## TC-ADMIN-009 — Bấm thử UI Admin trên trình duyệt thật

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-ADMIN-009 |
| Module | Admin UI |
| Test Scenario | Menu theo quyền, bấm thử 28 mục, responsive/accessibility trình duyệt thật |
| Preconditions | Chromium/Playwright |
| Test Data | 6 vai trò, 6 độ rộng |
| Steps | E2E trình duyệt thật |
| Expected Result | Menu/nút đúng quyền, không lỗi JS/tràn ngang |
| Actual Result | Chưa thực thi: môi trường không có Chromium; mới kiểm chứng HTTP /admin + /admin/login 200 và API phân quyền |
| Status | BLOCKED |
| Priority | P1 |
| Evidence | docs/testing/05-phase-5-report.md |
| Notes | Bổ sung Giai đoạn 5; thuộc phạm vi Giai đoạn 8 khi có Chromium |

## TC-RBAC-001 — Customer/guest vào Admin API và UI

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-RBAC-001 |
| Module | RBAC |
| Test Scenario | Customer/guest vào Admin API và UI |
| Preconditions | Tài khoản customer |
| Test Data | Token customer |
| Steps | Gọi admin endpoints |
| Expected Result | 401/403, không cấp token Admin |
| Actual Result | 6 vai trò nhân sự đăng nhập Admin 200, /admin/me trả permissions từ DB; customer login Admin 403 không cấp token, token customer gọi /admin/me 401, guest 401; /admin và /admin/login 200; logout thu hồi token 401 |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026 (154/158 kiểm tra PASS); chi tiết docs/testing/05-phase-5-report.md |
| Notes | DB test + nhân viên/dữ liệu tạm, đã reseed về gốc |

## TC-RBAC-002 — Staff truy cập ngoài quyền từng module

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-RBAC-002 |
| Module | RBAC |
| Test Scenario | Staff truy cập ngoài quyền từng module |
| Preconditions | Customer Support |
| Test Data | Gọi products/orders/staff write |
| Steps | API trực tiếp |
| Expected Result | 403 mọi thao tác ngoài quyền |
| Actual Result | Retest Giai đoạn 11: ngoài quyền + payload sai ở tạo sản phẩm/điều chỉnh tồn/hoàn tiền/cài đặt/danh sách đơn đều 403 trước validation (middleware admin.permission); có quyền vẫn 422 validation đúng. BUG-QA5-001 đã sửa. |
| Status | PASS |
| Priority | P0 |
| Evidence | QaPhase11FixTest + probe DB test 14/12/2026; docs/testing/11-fix-regression-report.md |
| Notes | DB test + nhân viên/dữ liệu tạm, đã reseed về gốc |

## TC-RBAC-003 — Tự nâng quyền/Admin cấp Super Admin

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-RBAC-003 |
| Module | RBAC |
| Test Scenario | Tự nâng quyền/Admin cấp Super Admin |
| Preconditions | Admin thường |
| Test Data | Gán role/quyền vượt phạm vi |
| Steps | Staff/role API |
| Expected Result | Bị chặn, audit ghi nhận |
| Actual Result | Admin thường tạo/gán Super Admin, tự sửa vai trò, sửa Super Admin, sửa ma trận quyền đều bị chặn 403/422; PM tạo nhân viên 403 |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026 (154/158 kiểm tra PASS); chi tiết docs/testing/05-phase-5-report.md |
| Notes | DB test + nhân viên/dữ liệu tạm, đã reseed về gốc |

## TC-RBAC-004 — Khóa/xóa/hạ quyền Super Admin cuối cùng

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-RBAC-004 |
| Module | RBAC |
| Test Scenario | Khóa/xóa/hạ quyền Super Admin cuối cùng |
| Preconditions | 1 Super Admin active |
| Test Data | Lock/delete/demote |
| Steps | Thao tác qua API |
| Expected Result | Bị chặn, hệ thống còn quản trị được |
| Actual Result | Tự khóa/xóa/hạ quyền Super Admin cuối bị chặn 403, vai trò còn nguyên; đổi tên vai trò hệ thống 422, xóa vai trò còn nhân viên 422, cấp quyền cho Customer role 422 |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026 (154/158 kiểm tra PASS); chi tiết docs/testing/05-phase-5-report.md |
| Notes | DB test + nhân viên/dữ liệu tạm, đã reseed về gốc |

## TC-RBAC-005 — Đổi vai trò/quyền thu hồi token liên quan

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-RBAC-005 |
| Module | RBAC |
| Test Scenario | Đổi vai trò/quyền thu hồi token liên quan |
| Preconditions | Nhân viên đang đăng nhập |
| Test Data | Thu hồi quyền |
| Steps | Dùng token cũ |
| Expected Result | Token bị thu hồi/không còn quyền cũ |
| Actual Result | Đổi vai trò nhân viên → token cũ 401; khóa nhân viên thu hồi token; tạo/xóa vai trò tùy chỉnh trống đúng |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026 (154/158 kiểm tra PASS); chi tiết docs/testing/05-phase-5-report.md |
| Notes | DB test + nhân viên/dữ liệu tạm, đã reseed về gốc |

## TC-DB-001 — PK/FK/unique/index/soft delete toàn schema

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-DB-001 |
| Module | Database |
| Test Scenario | PK/FK/unique/index/soft delete toàn schema |
| Preconditions | DB test |
| Test Data | Metadata information_schema |
| Steps | Đối chiếu migrations |
| Expected Result | Không FK mồ côi, unique SKU/email/mã đơn hiệu lực |
| Actual Result | 56 bảng InnoDB utf8mb4_unicode_ci, 529 cột, 62 FK (SET NULL 22/CASCADE 17/RESTRICT 23), mọi bảng có PK, 33 unique index, 204 index, 11 bảng soft delete, 0 trùng slug/SKU/email/phone/coupon/order_number/tổ hợp biến thể, 0 mồ côi mẫu |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe API/SQL DB test fashion_store_test 14/12/2026; docs/testing/06-phase-6-report.md |
| Notes | Chỉ DB test, đã reseed về gốc |

## TC-DB-002 — Tiền decimal và đối chiếu tổng các bảng

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-DB-002 |
| Module | Database |
| Test Scenario | Tiền decimal và đối chiếu tổng các bảng |
| Preconditions | Đơn/payment/refund mẫu |
| Test Data | — |
| Steps | SQL đối chiếu subtotal/discount/shipping/grand/payment |
| Expected Result | Không chênh lệch, không float/double |
| Actual Result | 0 cột float/double; 23 cột tiền decimal(14,2); tổng đơn khớp công thức, subtotal khớp order_items, coupon used_count khớp usages (5 mã), refund không vượt paid, tồn âm 0 |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API/SQL DB test fashion_store_test 14/12/2026; docs/testing/06-phase-6-report.md |
| Notes | Chỉ DB test, đã reseed về gốc |

## TC-DB-003 — Lịch sử snapshot/sổ cái/audit bất biến

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-DB-003 |
| Module | Database |
| Test Scenario | Lịch sử snapshot/sổ cái/audit bất biến |
| Preconditions | Dữ liệu đã giao dịch |
| Test Data | Sửa product/customer/staff |
| Steps | Đối chiếu history |
| Expected Result | Lịch sử không bị sửa theo dữ liệu hiện tại |
| Actual Result | Sổ cái 264 dòng/204 dòng tồn; snapshot đơn giữ nguyên đã chứng minh GĐ4; audit không lộ secret GĐ5 |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe API/SQL DB test fashion_store_test 14/12/2026; docs/testing/06-phase-6-report.md |
| Notes | Chỉ DB test, đã reseed về gốc |

## TC-DB-004 — Seeder chạy lại idempotent, guard production

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-DB-004 |
| Module | Database |
| Test Scenario | Seeder chạy lại idempotent, guard production |
| Preconditions | DB test sạch |
| Test Data | Seed 2 lần |
| Steps | So số dòng/giao dịch |
| Expected Result | Không trùng/ghi đè; production bị chặn |
| Actual Result | Seed lần 2 exit 0, counts giữ nguyên 21 user/30 sản phẩm/204 biến thể/10 đơn/4 collections, 0 trùng khóa |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe API/SQL DB test fashion_store_test 14/12/2026; docs/testing/06-phase-6-report.md |
| Notes | Chỉ DB test, đã reseed về gốc |

## TC-API-001 — Contract response/lỗi/pagination/validation

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-API-001 |
| Module | API |
| Test Scenario | Contract response/lỗi/pagination/validation |
| Preconditions | API public+admin |
| Test Data | Thiếu/sai kiểu/vượt giới hạn |
| Steps | Gọi mẫu từng nhóm endpoint |
| Expected Result | Status + {success,message,data/errors} đúng, không stack |
| Actual Result | 251 API/258 routes; contract success/message/data/meta + errors; 404/405/422 JSON hỏng/thiếu Accept 401 JSON; per_page 0/-1/10000/abc 422, page 9999 rỗng, sort/filter lạ 422; giá decimal string, ngày ISO+tz; không lộ stack/SQL/cost/reserved |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe API/SQL DB test fashion_store_test 14/12/2026; docs/testing/06-phase-6-report.md |
| Notes | Chỉ DB test, đã reseed về gốc |

## TC-API-002 — Không token/token hết hạn/sai quyền/ID không tồn tại

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-API-002 |
| Module | API |
| Test Scenario | Không token/token hết hạn/sai quyền/ID không tồn tại |
| Preconditions | Token các loại |
| Test Data | ID 999999 |
| Steps | Gọi endpoints đại diện |
| Expected Result | 401/403/404 đúng, không lộ dữ liệu |
| Actual Result | Token sai/hết hạn 401, customer vào Admin 403, IDOR đơn 404, slug/ID không tồn tại 404, mass assignment role/id bị bỏ qua (role Customer) |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API/SQL DB test fashion_store_test 14/12/2026; docs/testing/06-phase-6-report.md |
| Notes | Chỉ DB test, đã reseed về gốc |

## TC-API-003 — Rate limit auth/checkout/lookup/review

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-API-003 |
| Module | API |
| Test Scenario | Rate limit auth/checkout/lookup/review |
| Preconditions | — |
| Test Data | Gửi vượt ngưỡng |
| Steps | Lặp request |
| Expected Result | 429 đúng limiter, không khóa oan luồng hợp lệ |
| Actual Result | Login sai: 5×401 rồi 429; checkout idempotency khác payload 409 (bổ sung TC-API-005) |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe API/SQL DB test fashion_store_test 14/12/2026; docs/testing/06-phase-6-report.md |
| Notes | Chỉ DB test, đã reseed về gốc |

## TC-API-004 — Security headers và CORS

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-API-004 |
| Module | API |
| Test Scenario | Security headers và CORS |
| Preconditions | API public |
| Test Data | GET /api/v1/products |
| Steps | Kiểm tra response headers |
| Expected Result | Có X-Content-Type-Options/X-Frame-Options; CORS giới hạn origin |
| Actual Result | Retest Giai đoạn 11: có X-Content-Type-Options nosniff, X-Frame-Options DENY, frame-ancestors 'none', Referrer/Permissions-Policy; CORS allowlist qua env, origin lạ không được cấp, origin local được cấp đúng. BUG-QA6-001 đã sửa. |
| Status | PASS |
| Priority | P3 |
| Evidence | QaPhase11FixTest + probe HTTP DB test; 11-fix-regression-report.md |
| Notes | Không lộ dữ liệu; cần chốt trước production, kiểm chứng sâu ở Giai đoạn 7 |

## TC-API-005 — Idempotency checkout khác payload

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-API-005 |
| Module | API |
| Test Scenario | Idempotency checkout khác payload |
| Preconditions | Giỏ guest có hàng |
| Test Data | Cùng Idempotency-Key, đổi customer_name |
| Steps | Checkout 201 rồi gửi lại khác payload |
| Expected Result | 409, chỉ một đơn |
| Actual Result | Checkout 201, gửi lại khác payload 409 |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API DB test 14/12/2026; docs/testing/06-phase-6-report.md |
| Notes | Chỉ DB test, đã reseed về gốc |

## TC-DB-005 — Migration down/up và index truy vấn nóng

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-DB-005 |
| Module | Database |
| Test Scenario | Migration down/up và index truy vấn nóng |
| Preconditions | DB test |
| Test Data | Rollback step=1 rồi migrate; EXPLAIN 3 truy vấn |
| Steps | Đối chiếu trạng thái migration và key EXPLAIN |
| Expected Result | Khôi phục đủ migration; truy vấn nóng dùng index |
| Actual Result | Rollback/migrate migration cuối thành công, 19 migration Ran; EXPLAIN products/orders/inventory đều type=ref dùng index |
| Status | PASS |
| Priority | P2 |
| Evidence | Probe SQL DB test 14/12/2026; docs/testing/06-phase-6-report.md |
| Notes | Chỉ DB test, khôi phục chắc chắn |

## TC-SEC-001 — SQL injection keyword/sort/filter

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-SEC-001 |
| Module | Security |
| Test Scenario | SQL injection keyword/sort/filter |
| Preconditions | API search/list |
| Test Data | Payload an toàn |
| Steps | Gửi payload |
| Expected Result | Không lỗi SQL/không lộ dữ liệu, sort whitelist |
| Actual Result | Keyword injection 200 không dump; sort injection 422 whitelist; filter category 200; login injection 422; bảng products nguyên 30 dòng; không SQLSTATE/stack |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe bảo mật DB test 14/12/2026 (76 kiểm tra); docs/testing/07-phase-7-report.md |
| Notes | Payload vô hại, giới hạn request |

## TC-SEC-002 — XSS nội dung review/tên/ghi chú hiển thị

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-SEC-002 |
| Module | Security |
| Test Scenario | XSS nội dung review/tên/ghi chú hiển thị |
| Preconditions | Tài khoản khách |
| Test Data | Payload script an toàn |
| Steps | Tạo rồi xem storefront/Admin |
| Expected Result | Được escape, không thực thi |
| Actual Result | API: review HTML bị strip_tags khi lưu, avatar javascript:/http nội bộ 422, search reflected trả JSON; Blade esc() 185 điểm storefront/401 Admin. Chưa thực thi trong trình duyệt thật |
| Status | BLOCKED |
| Priority | P0 |
| Evidence | Probe API + rà soát tĩnh 14/12/2026; docs/testing/07-phase-7-report.md |
| Notes | Không Chromium/jsdom; token localStorage là rủi ro thiết kế đã ghi nhận |

## TC-SEC-003 — Mass assignment đăng ký/profile/product

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-SEC-003 |
| Module | Security |
| Test Scenario | Mass assignment đăng ký/profile/product |
| Preconditions | API ghi |
| Test Data | roles/is_admin/used_count giả |
| Steps | Gửi trường thừa |
| Expected Result | Trường nhạy cảm bị bỏ qua |
| Actual Result | Register role/is_admin/id/email_verified_at giả bị bỏ qua (role Customer); profile status/email giả bị bỏ qua; admin product id giả bị bỏ qua; settings khóa bí mật 422 |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe bảo mật DB test 14/12/2026; docs/testing/07-phase-7-report.md |
| Notes |  |

## TC-SEC-004 — Upload nguy hiểm/path traversal ảnh

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-SEC-004 |
| Module | Security |
| Test Scenario | Upload nguy hiểm/path traversal ảnh |
| Preconditions | Admin product/review |
| Test Data | PHP đội lốt JPG, tên ../ |
| Steps | Upload |
| Expected Result | 422, file lưu tên UUID đúng thư mục |
| Actual Result | PHP đội lốt JPG 422, double-extension nội dung PHP 422, >5MB 422; PNG tên traversal lưu UUID products/31/<uuid>.png; catalog không nhận URL 422 |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe bảo mật DB test 14/12/2026; docs/testing/07-phase-7-report.md |
| Notes | File tạm đã dọn |

## TC-SEC-005 — Đăng nhập sai liên tục/token thu hồi/đổi mật khẩu

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-SEC-005 |
| Module | Security |
| Test Scenario | Đăng nhập sai liên tục/token thu hồi/đổi mật khẩu |
| Preconditions | Tài khoản tạm |
| Test Data | Sai nhiều lần |
| Steps | Login/logout/change password |
| Expected Result | Throttle, token cũ mất hiệu lực |
| Actual Result | Login sai 5×401 rồi 429; đổi mật khẩu thu hồi token khác 401; token hết hạn 401; khóa tài khoản token cũ 403 + login 403; logout thu hồi 401 |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe bảo mật DB test 14/12/2026; docs/testing/07-phase-7-report.md |
| Notes | Giới hạn 7 lần thử, không brute force quy mô |

## TC-RESP-001 — Storefront 1920/1440/1366/1024/768/430/390/375/360

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-RESP-001 |
| Module | Responsive |
| Test Scenario | Storefront 1920/1440/1366/1024/768/430/390/375/360 |
| Preconditions | Chromium thật |
| Test Data | Homepage/PLP/PDP/cart/checkout |
| Steps | Kiểm tra tràn ngang/nút/form/menu |
| Expected Result | Không vỡ layout, thao tác được |
| Actual Result | Không có Chromium/Firefox/jsdom/Playwright trong môi trường; chỉ audit CSS tĩnh: breakpoints max 399/479/560/639/767/1023, không width cố định >360px, không 100vw/overflow-x:hidden che lỗi; HTTP / 200 |
| Status | BLOCKED |
| Priority | P1 |
| Evidence | docs/testing/08-phase-8-report.md |
| Notes | Cần trình duyệt thật đo scrollWidth-clientWidth 9 viewport |

## TC-RESP-002 — Admin 9 kích thước, sidebar/bảng/modal/chart

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-RESP-002 |
| Module | Responsive |
| Test Scenario | Admin 9 kích thước, sidebar/bảng/modal/chart |
| Preconditions | Chromium thật |
| Test Data | 28 mục menu |
| Steps | Kiểm tra drawer/cuộn bảng/modal |
| Expected Result | Không tràn ngang, bảng thao tác được |
| Actual Result | Không có trình duyệt thật; audit tĩnh: breakpoints 768/1024, /admin và /admin/login HTTP 200 (361.100B) |
| Status | BLOCKED |
| Priority | P1 |
| Evidence | docs/testing/08-phase-8-report.md |
| Notes | Cần Chromium lái 28 mục menu/bảng/modal/in phiếu |

## TC-RESP-003 — Contrast/focus/keyboard/label/alt

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-RESP-003 |
| Module | Accessibility |
| Test Scenario | Contrast/focus/keyboard/label/alt |
| Preconditions | Trang chính |
| Test Data | Tab qua form/menu |
| Steps | Kiểm tra focus/label/alt |
| Expected Result | Focus thấy rõ, label/alt đầy đủ |
| Actual Result | Retest Giai đoạn 11: hover nút ivory trên champagne đậm #7D6853 = 4,98:1; gold #E8D5B5 trên footer taupe đậm #655748 = 4,86:1, đều >=4,5:1. Alt/aria/focus tĩnh giữ nguyên. BUG-QA8-001 đã sửa, chờ duyệt thị giác màu. |
| Status | PASS |
| Priority | P2 |
| Evidence | QaPhase11FixTest tính tương phản; 11-fix-regression-report.md |
| Notes | Keyboard thật vẫn cần trình duyệt |

## TC-RESP-004 — Thương hiệu/typography/spacing nhất quán

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-RESP-004 |
| Module | UI/UX |
| Test Scenario | Đối chiếu màu/font/spacing chuẩn đã chốt |
| Preconditions | Audit tĩnh Blade |
| Test Data | velnora.blade.php, admin/app.blade.php |
| Steps | Kiểm tra font nạp, tokens màu, container, spacing |
| Expected Result | Chỉ Be Vietnam Pro + Playfair Display, palette đã chốt, container 1200px, spacing 4px |
| Actual Result | Google Fonts chỉ 2 font đúng weight; tokens ivory/cream/beige/champagne/dark brown + Admin palette riêng; --space-1:4px; container 1200px |
| Status | PASS |
| Priority | P2 |
| Evidence | 08-phase-8-report.md |
| Notes | Kiểm chứng tĩnh, chưa đo computed style trình duyệt |

## TC-RESP-005 — SEO/semantic/title-meta-H1

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-RESP-005 |
| Module | UI/UX |
| Test Scenario | Title/meta/OG/lang/heading/JSON-LD |
| Preconditions | Audit tĩnh + HTTP |
| Test Data | Storefront/Admin |
| Steps | Kiểm tra head, lang, H1 template, JSON-LD PDP |
| Expected Result | Title/meta tiếng Việt, lang=vi, viewport, structured data thật |
| Actual Result | Title/meta description/OG 5 thẻ/viewport/lang=vi có đủ; JSON-LD PDP từ API thật; chưa canonical do chưa chốt domain + hash routing |
| Status | PASS |
| Priority | P2 |
| Evidence | 08-phase-8-report.md |
| Notes | Canonical chờ domain chính thức |

## TC-RESP-006 — Trạng thái loading/empty/error + nội dung dự kiến

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-RESP-006 |
| Module | UI/UX |
| Test Scenario | Loading/empty/error/retry; phí/chính sách mẫu ghi rõ dự kiến |
| Preconditions | Audit tĩnh nội dung |
| Test Data | Storefront/Admin |
| Steps | Đếm trạng thái, rà soát câu chính sách/phí |
| Expected Result | Có loading/empty/error+retry; nội dung chưa chốt ghi dự kiến |
| Actual Result | Retest Giai đoạn 11: menu mobile ghi 'Miễn phí vận chuyển dự kiến...' và 'Đổi size theo chính sách dự kiến, chờ xác nhận chính thức.' BUG-QA8-002 đã sửa. |
| Status | PASS |
| Priority | P2 |
| Evidence | QaPhase11FixTest + HTML probe; 11-fix-regression-report.md |
| Notes | Chưa bấm thử error state trình duyệt thật |

## TC-RESP-007 — Ảnh/link/asset không hỏng, lazy loading

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-RESP-007 |
| Module | UI/UX |
| Test Scenario | Asset refs tồn tại, HTTP trang/ảnh, lazy |
| Preconditions | Server DB test |
| Test Data | 16 asset storefront + 3 Admin |
| Steps | Đối chiếu public/assets, curl trang/ảnh |
| Expected Result | Không asset thiếu, HTTP 200, ảnh dưới fold lazy |
| Actual Result | 0 asset thiếu; / 200 519.269B, /admin 200, hero/logo 200; lazy 19/24 img storefront |
| Status | PASS |
| Priority | P2 |
| Evidence | 08-phase-8-report.md |
| Notes | Ảnh render thật cần trình duyệt |

## TC-PERF-001 — API chính response time + N+1

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PERF-001 |
| Module | Performance |
| Test Scenario | API chính response time + N+1 |
| Preconditions | Seed |
| Test Data | Dashboard/list products/orders/inventory/reports |
| Steps | Đo median/p95, đếm query |
| Expected Result | Đạt ngưỡng thống nhất, không N+1 rõ ràng |
| Actual Result | Retest Giai đoạn 11: product detail seed 20 query/request (trước ~150), median 53,8ms local; test trần query <=35 với 6 biến thể + 8 related. BUG-QA9-001 đã sửa. |
| Status | PASS |
| Priority | P1 |
| Evidence | QaPhase11FixTest + probe DB test seed; 11-fix-regression-report.md |
| Notes | BUG-QA9-001 P2 |

## TC-PERF-002 — Frontend load/LCP/CLS/JS errors/network

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PERF-002 |
| Module | Performance |
| Test Scenario | Frontend load/LCP/CLS/JS errors/network |
| Preconditions | Chromium thật |
| Test Data | Trang chủ/PDP/Admin |
| Steps | Đo Web Vitals |
| Expected Result | Không lỗi JS, chỉ số đạt ngưỡng thống nhất |
| Actual Result | Khong Chromium nen khong do LCP/CLS/JS errors that |
| Status | BLOCKED |
| Priority | P2 |
| Evidence | Kiem tra cong cu san co |
| Notes | Can Chromium |

## TC-PERF-003 — Load 10/50/100 VU staging

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PERF-003 |
| Module | Performance |
| Test Scenario | Load 10/50/100 VU staging |
| Preconditions | Staging + k6 + phê duyệt |
| Test Data | Search/cart/checkout/dashboard |
| Steps | Tăng tải từng mức |
| Expected Result | Báo cáo avg/median/p95/p99/throughput/error |
| Actual Result | Load local thay the conc 10/50/100: 22-25 rps, 0% loi, p95 470/2083/5896ms; chua staging/k6 |
| Status | BLOCKED |
| Priority | P1 |
| Evidence | 09-phase-9-report.md |
| Notes | Server dev khong dai dien production |

## TC-PERF-004 — Payload/nén/cache asset

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PERF-004 |
| Module | Performance |
| Test Scenario | Kích thước HTML/JSON/asset, gzip, cache header |
| Preconditions | Seed, server local |
| Test Data | /, /admin, products, hero |
| Steps | Đo size/header, ước tính gzip |
| Expected Result | Payload hợp lý, có nén/cache |
| Actual Result | Retest Giai đoạn 11 (phía app): HTML/API công khai có ETag + Cache-Control (catalog max-age=60 stale-while-revalidate, HTML no-cache revalidate 304), .htaccess Apache bật deflate + cache asset tĩnh; gzip ước tính HTML 519->123KB, products per_page=100 178->9,9KB. BUG-QA9-002 đã sửa phía app; nén nginx/CDN production còn checklist staging. |
| Status | PASS |
| Priority | P3 |
| Evidence | Probe HTTP DB test + QaPhase11FixTest; 11-fix-regression-report.md |
| Notes | BUG-QA9-002 P3 |

## TC-PERF-005 — Checkout/đăng nhập dưới tải nhỏ

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PERF-005 |
| Module | Performance |
| Test Scenario | Checkout tuần tự + đồng thời 10, login timing |
| Preconditions | DB test, giỏ guest riêng |
| Test Data | COD, biến thể còn tồn |
| Steps | 8 checkout tuần tự, 10 đồng thời, 4 login |
| Expected Result | Thành công, không lỗi tranh chấp |
| Actual Result | Checkout median 44,7ms tuần tự, 387ms conc=10, 18/18 thành công; login median 422ms (bcrypt) |
| Status | PASS |
| Priority | P1 |
| Evidence | 09-phase-9-report.md |
| Notes | Rate limit checkout 10/phút, login 5/phút |

## TC-PERF-006 — Quy mô 500/10.000 user đồng thời

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PERF-006 |
| Module | Performance |
| Test Scenario | Kết luận khả năng chịu tải quy mô lớn |
| Preconditions | Staging + k6 + chốt tổng/đồng thời |
| Test Data | Kịch bản khuyến mãi/checkout |
| Steps | Load tăng dần tới mục tiêu |
| Expected Result | p95/error đạt ngưỡng thống nhất |
| Actual Result | Chưa thực thi: không staging/k6, chưa rõ 10.000 tổng hay đồng thời |
| Status | BLOCKED |
| Priority | P1 |
| Evidence | 09-phase-9-report.md |
| Notes | Không kết luận từ server dev |

## TC-PERF-007 — Load đọc local 10/50/100 concurrency

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PERF-007 |
| Module | Performance |
| Test Scenario | Mix products/detail/search/collections/trang chủ |
| Preconditions | DB test seed, server local 4 workers |
| Test Data | 300/500/500 request |
| Steps | Tăng concurrency 10→50→100 |
| Expected Result | Không lỗi hệ thống, ghi throughput/latency |
| Actual Result | 24,6/25,2/22,4 rps, 0% lỗi, p95 470/2083/5896ms, bão hòa CPU dev |
| Status | PASS |
| Priority | P2 |
| Evidence | 09-phase-9-report.md |
| Notes | Chỉ chứng minh không sập ở tải nhỏ local |

## TC-AUTH-001 — Đăng ký hợp lệ/trùng email-phone/sai định dạng

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-AUTH-001 |
| Module | Authentication |
| Test Scenario | Đăng ký hợp lệ/trùng email-phone/sai định dạng |
| Preconditions | DB test seed |
| Test Data | Tài khoản tạm; email/phone trùng; email sai; mật khẩu yếu/lệch; terms=false |
| Steps | POST /auth/register từng trường hợp |
| Expected Result | Hợp lệ 201 + token, không lộ password; còn lại 422 |
| Actual Result | Register 201; trùng email/phone 422; sai định dạng 422; không lộ password |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe HTTP DB test 14/12/2026; chi tiết docs/testing/03-phase-3-report.md |
| Notes | API thật |

## TC-AUTH-002 — Đăng nhập email/phone, sai mật khẩu, khóa, logout, token hết hạn

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-AUTH-002 |
| Module | Authentication |
| Test Scenario | Đăng nhập email/phone, sai mật khẩu, khóa, logout, token hết hạn |
| Preconditions | Tài khoản tạm active |
| Test Data | login bằng phone; sai mật khẩu; status inactive; token expires_at quá khứ |
| Steps | Login/logout rồi dùng lại token |
| Expected Result | Đúng 200; sai/khóa bị từ chối; token thu hồi/hết hạn 401 |
| Actual Result | Login phone 200; sai 401; khóa 403; logout 200; token cũ 401; hết hạn 401 |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe HTTP DB test 14/12/2026; chi tiết docs/testing/03-phase-3-report.md |
| Notes | API thật |

## TC-AUTH-003 — Quên/đặt lại/đổi mật khẩu

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-AUTH-003 |
| Module | Authentication |
| Test Scenario | Quên/đặt lại/đổi mật khẩu |
| Preconditions | Tài khoản tạm; mail array, không gửi thật |
| Test Data | Email tồn tại/không tồn tại; reset token dùng lại |
| Steps | Forgot, reset, login mật khẩu mới/cũ, đổi mật khẩu |
| Expected Result | Forgot luôn 200 không lộ token; reset 1 lần; đổi mật khẩu thu hồi token khác |
| Actual Result | Forgot 200 cả email lạ; reset 200, dùng lại 422; mật khẩu cũ bị từ chối; đổi mật khẩu thu hồi token khác 401 |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe HTTP DB test 14/12/2026; chi tiết docs/testing/03-phase-3-report.md |
| Notes | Mail array, không gửi thật |

## TC-PROFILE-001 — Xem/sửa hồ sơ, trùng phone, guest bị chặn

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PROFILE-001 |
| Module | Customer Profile |
| Test Scenario | Xem/sửa hồ sơ, trùng phone, guest bị chặn |
| Preconditions | Khách đã đăng nhập |
| Test Data | Phone của khách khác |
| Steps | GET/PUT /customer/profile; guest GET |
| Expected Result | Sửa đúng; trùng phone 422; guest 401 |
| Actual Result | Xem/sửa hồ sơ 200; trùng phone khách khác 422; guest 401 |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe HTTP DB test 14/12/2026; chi tiết docs/testing/03-phase-3-report.md |
| Notes | API thật |

## TC-PROFILE-002 — Sổ địa chỉ CRUD và mặc định duy nhất

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PROFILE-002 |
| Module | Customer Profile |
| Test Scenario | Sổ địa chỉ CRUD và mặc định duy nhất |
| Preconditions | Khách đã đăng nhập, chưa có địa chỉ |
| Test Data | 2 địa chỉ |
| Steps | Thêm 2, đặt mặc định, xóa mặc định |
| Expected Result | Luôn tối đa 1 mặc định; xóa mặc định thì địa chỉ còn lại thành mặc định |
| Actual Result | Thêm 2 địa chỉ 201; mặc định duy nhất; xóa mặc định thì địa chỉ còn lại thành mặc định |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe HTTP DB test 14/12/2026; chi tiết docs/testing/03-phase-3-report.md |
| Notes | API thật |

## TC-PROFILE-003 — IDOR hồ sơ/địa chỉ khách khác

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PROFILE-003 |
| Module | Customer Profile |
| Test Scenario | IDOR hồ sơ/địa chỉ khách khác |
| Preconditions | 2 khách, khách A có địa chỉ |
| Test Data | Khách B dùng address ID của A |
| Steps | GET/PUT/DELETE/default địa chỉ của A bằng token B |
| Expected Result | 404 mọi thao tác, không lộ dữ liệu |
| Actual Result | IDOR GET/PUT/DELETE/default đều 404 |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe HTTP DB test 14/12/2026; chi tiết docs/testing/03-phase-3-report.md |
| Notes | API thật 2 khách |

## TC-WISHLIST-001 — Wishlist guest thêm/check/xóa/merge, draft bị chặn

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-WISHLIST-001 |
| Module | Wishlist |
| Test Scenario | Wishlist guest thêm/check/xóa/merge, draft bị chặn |
| Preconditions | Guest token; sản phẩm published + draft |
| Test Data | product_id published/draft |
| Steps | Thêm, check, xóa; guest thêm rồi đăng nhập merge |
| Expected Result | Đúng danh sách; draft 422; merge không mất mục |
| Actual Result | Guest thêm/check/xóa 200; draft 422; merge khi đăng nhập giữ product_id |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe HTTP DB test 14/12/2026; chi tiết docs/testing/03-phase-3-report.md |
| Notes | API thật |

## TC-CHECKOUT-008 — Giỏ trống/đổi giá/ngừng bán giữa chừng + đặt hàng customer

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-CHECKOUT-008 |
| Module | Checkout |
| Test Scenario | Giỏ trống/đổi giá/ngừng bán giữa chừng + đặt hàng customer |
| Preconditions | Giỏ hợp lệ |
| Test Data | Đổi giá variant; variant inactive; khách đăng nhập |
| Steps | Checkout từng trường hợp |
| Expected Result | 422 rollback khi giá đổi (expected cũ)/ngừng bán; customer đặt thành công gắn user_id |
| Actual Result | Ngừng bán giữa chừng 422; giá đổi + expected cũ 422; customer 201, user_id đúng trong DB |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | Bổ sung Giai đoạn 4; DB test + dữ liệu tạm, đã reseed về gốc |

## TC-CHECKOUT-009 — Ngưỡng freeship biên + tax/làm tròn tiền

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-CHECKOUT-009 |
| Module | Checkout |
| Test Scenario | Ngưỡng freeship biên + tax/làm tròn tiền |
| Preconditions | Variant giá tạm 749.999,5 và 750.000; coupon 10% giá 333.333 |
| Test Data | Subtotal 1.499.999 / 1.500.000 |
| Steps | Đặt 2 chiếc mỗi mức; đặt với coupon % |
| Expected Result | Dưới ngưỡng phí 35.000, đúng ngưỡng freeship; tiền decimal chính xác |
| Actual Result | 1.499.999: shipping 35.000, grand 1.534.999, tax 0; 1.500.000: shipping 0; coupon 10% của 333.333 giảm 33.333,30, grand 334.999,70 |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | Bổ sung Giai đoạn 4; DB test + dữ liệu tạm, đã reseed về gốc |

## TC-CHECKOUT-010 — Coupon giới hạn tổng/theo khách/đồng thời/hết hạn giữa chừng

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-CHECKOUT-010 |
| Module | Checkout |
| Test Scenario | Coupon giới hạn tổng/theo khách/đồng thời/hết hạn giữa chừng |
| Preconditions | Coupon tạm usage_limit=1; coupon race limit=1 |
| Test Data | 2 khách cùng phone; 2 process đồng thời; coupon hết hạn sau khi áp |
| Steps | Áp + checkout từng trường hợp |
| Expected Result | Chỉ 1 lượt được dùng; hết hạn giữa chừng 422 không tạo đơn |
| Actual Result | Lượt đầu giảm 50.000 used=1; lượt hai áp 422, checkout không giảm, used giữ 1; race 2 process đúng 1 thành công used=1; hết hạn giữa chừng checkout 422, 0 đơn mới |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | Bổ sung Giai đoạn 4; DB test + dữ liệu tạm, đã reseed về gốc |

## TC-PAYMENT-006 — Doanh thu Admin sau hoàn tiền toàn phần

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-PAYMENT-006 |
| Module | Payment |
| Test Scenario | Doanh thu Admin sau hoàn tiền toàn phần |
| Preconditions | Đơn chuyển khoản đã giao/hoàn tất, đã mark paid |
| Test Data | Hoàn toàn phần 2.890.000 |
| Steps | Đọc Dashboard overview trước/sau (sau cache 30s) |
| Expected Result | Doanh thu ròng giảm đúng phần hàng hóa của đơn, không tính phí giao |
| Actual Result | Doanh thu 16.500.000→13.610.000, giảm đúng 2.890.000 sau khi cache Dashboard hết hạn |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | Bổ sung Giai đoạn 4; DB test + dữ liệu tạm, đã reseed về gốc |

## TC-INVENTORY-005 — Reserve đa kho khi một kho không đủ

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-INVENTORY-005 |
| Module | Inventory |
| Test Scenario | Reserve đa kho khi một kho không đủ |
| Preconditions | Variant tồn kho chính 1 + kho tạm 2 |
| Test Data | Đặt 3 chiếc |
| Steps | Checkout guest |
| Expected Result | Reserve phân bổ 1+2, tổng reserved=3 |
| Actual Result | 201, reserved_total=3, split theo kho 1+2 |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | Bổ sung Giai đoạn 4; DB test + dữ liệu tạm, đã reseed về gốc |

## TC-ORDER-006 — Giao thất bại rồi giao lại

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-ORDER-006 |
| Module | Orders |
| Test Scenario | Giao thất bại rồi giao lại |
| Preconditions | Đơn shipping |
| Test Data | delivery_failed |
| Steps | Chuyển delivery_failed→ship→deliver |
| Expected Result | Trạng thái đúng, giao lại được |
| Actual Result | delivery_failed 200 đúng trạng thái, reship 200, deliver 200 |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe API→DB test fashion_store_test 14/12/2026; chi tiết docs/testing/04-phase-4-report.md |
| Notes | Bổ sung Giai đoạn 4; DB test + dữ liệu tạm, đã reseed về gốc |

## TC-SEC-006 — Liệt kê tài khoản, chính sách mật khẩu, vòng đời token

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-SEC-006 |
| Module | Security/Auth |
| Test Scenario | Liệt kê tài khoản, chính sách mật khẩu, vòng đời token |
| Preconditions | Tài khoản tạm QA7 |
| Test Data | Email tồn tại/không tồn tại; mật khẩu yếu |
| Steps | Register trùng, forgot, login sai, mật khẩu chỉ chữ/số, kiểm tra hash |
| Expected Result | Forgot/login không phân biệt tồn tại; mật khẩu yếu bị chặn; hash mạnh |
| Actual Result | Forgot cùng 200+message giống hệt; login sai/không tồn tại cùng 401+message; mật khẩu chỉ chữ/chỉ số 422; hash bcrypt; register trùng email 422 lộ tồn tại qua validation (quan sát UX) |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe bảo mật DB test fashion_store_test 14/12/2026 (76 kiểm tra, 72 PASS/4 FAIL cùng BUG-QA6-001); docs/testing/07-phase-7-report.md |
| Notes | Bổ sung Giai đoạn 7; timing login short-circuit Hash::check là quan sát |

## TC-SEC-007 — IDOR đơn/địa chỉ/review/giỏ/wishlist và leo quyền

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-SEC-007 |
| Module | Security/IDOR-RBAC |
| Test Scenario | IDOR đơn/địa chỉ/review/giỏ/wishlist và leo quyền |
| Preconditions | 2 khách tạm + dữ liệu seed |
| Test Data | Đổi ID tài nguyên người khác |
| Steps | Xem/hủy đơn, CRUD địa chỉ, sửa review, sửa/xóa dòng giỏ, xóa wishlist người khác |
| Expected Result | Bị chặn, dữ liệu người khác nguyên vẹn |
| Actual Result | Đơn/địa chỉ 404 mọi thao tác; review/giỏ/wishlist 422 thông điệp không thuộc tài khoản, dữ liệu nguyên vẹn |
| Status | PASS |
| Priority | P0 |
| Evidence | Probe bảo mật DB test fashion_store_test 14/12/2026 (76 kiểm tra, 72 PASS/4 FAIL cùng BUG-QA6-001); docs/testing/07-phase-7-report.md |
| Notes | Bổ sung Giai đoạn 7; BUG-QA5-001 vẫn chờ sửa |

## TC-SEC-008 — CSRF token API, CORS, security headers, clickjacking

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-SEC-008 |
| Module | Security/CSRF-CORS-Headers |
| Test Scenario | CSRF token API, CORS, security headers, clickjacking |
| Preconditions | API + trang chủ |
| Test Data | Origin lạ; POST không Bearer |
| Steps | Kiểm tra headers API/trang chủ; POST cross-origin không token |
| Expected Result | CORS giới hạn origin; có XCTO/XFO; không token không mutate được |
| Actual Result | Retest Giai đoạn 11: CORS allowlist (origin lạ 204 không cấp ACAO, origin local cấp đúng), XCTO/XFO/frame-ancestors có ở API + trang chủ/Admin, POST không Bearer vẫn 401. BUG-QA6-001 đã sửa. |
| Status | PASS |
| Priority | P3 |
| Evidence | QaPhase11FixTest + probe HTTP; 11-fix-regression-report.md |
| Notes | Bổ sung Giai đoạn 7; không phải bug mới |

## TC-SEC-009 — Lộ .env/debug/backup/directory listing/version, audit masking

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-SEC-009 |
| Module | Security/Info Disclosure |
| Test Scenario | Lộ .env/debug/backup/directory listing/version, audit masking |
| Preconditions | Server local DB test |
| Test Data | 13 đường dẫn nhạy cảm; audit chứa khóa nhạy cảm mẫu |
| Steps | GET từng đường dẫn; export audit |
| Expected Result | Không lộ secret/stack/SQL/version; audit che nhạy cảm |
| Actual Result | /.env, composer, phpinfo, telescope, horizon, debugbar, .git, backup, vendor đều 404; log 403; không X-Powered-By; audit export che password/token/api_key |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe bảo mật DB test fashion_store_test 14/12/2026 (76 kiểm tra, 72 PASS/4 FAIL cùng BUG-QA6-001); docs/testing/07-phase-7-report.md |
| Notes | Bổ sung Giai đoạn 7; không trích xuất secret |

## TC-SEC-010 — Rate limit forgot/lookup/checkout/review, dò coupon/đơn

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-SEC-010 |
| Module | Security/Rate Limit |
| Test Scenario | Rate limit forgot/lookup/checkout/review, dò coupon/đơn |
| Preconditions | Tài khoản/giỏ tạm |
| Test Data | Lặp request giới hạn 7–12 lần |
| Steps | Vượt ngưỡng từng limiter; đoán coupon |
| Expected Result | 429 đúng limiter; mã sai bị từ chối chung |
| Actual Result | Forgot 5×200 rồi 429; lookup/checkout 10 lần rồi 429; review 4×200 rồi 429; coupon đoán sai 422, mã đúng 200 |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe bảo mật DB test fashion_store_test 14/12/2026 (76 kiểm tra, 72 PASS/4 FAIL cùng BUG-QA6-001); docs/testing/07-phase-7-report.md |
| Notes | Bổ sung Giai đoạn 7 |

## TC-SEC-011 — CSV formula injection, SSRF URL ảnh, open redirect returnTo

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-SEC-011 |
| Module | Security/CSV-SSRF-Redirect |
| Test Scenario | CSV formula injection, SSRF URL ảnh, open redirect returnTo |
| Preconditions | Admin + sản phẩm tên bắt đầu = |
| Test Data | Tên formula; URL nội bộ; returnTo |
| Steps | Export CSV; gửi URL ảnh/avatar; rà soát returnTo |
| Expected Result | CSV prefix an toàn; không fetch URL; redirect chỉ nội bộ |
| Actual Result | CSV được prefix dấu nháy đơn; catalog image URL 422; avatar http nội bộ 422; returnTo chỉ gán nội bộ hash route, không đọc từ URL |
| Status | PASS |
| Priority | P1 |
| Evidence | Probe bảo mật DB test fashion_store_test 14/12/2026 (76 kiểm tra, 72 PASS/4 FAIL cùng BUG-QA6-001); docs/testing/07-phase-7-report.md |
| Notes | Bổ sung Giai đoạn 7; open redirect rà soát tĩnh |

## TC-SEC-012 — Dependency audit, mật khẩu seed dev, quyền file storage

| Trường | Nội dung |
|---|---|
| Test Case ID | TC-SEC-012 |
| Module | Security/Dependency-Seed |
| Test Scenario | Dependency audit, mật khẩu seed dev, quyền file storage |
| Preconditions | Repo hiện tại |
| Test Data | composer audit; rà soát seeder; stat quyền file |
| Steps | Chạy audit công cụ sẵn có; kiểm tra guard production |
| Expected Result | Không lỗ hổng dependency đã biết; seed bị chặn production |
| Actual Result | composer audit BLOCKED: Packagist 403 qua proxy, cache cũ; seeder mẫu có guard production, mật khẩu fallback dev trong source + UserSeeder cứng không được gọi (rủi ro checklist); .env 660, storage 770, symlink public/storage 777 |
| Status | BLOCKED |
| Priority | P2 |
| Evidence | Probe bảo mật DB test fashion_store_test 14/12/2026 (76 kiểm tra, 72 PASS/4 FAIL cùng BUG-QA6-001); docs/testing/07-phase-7-report.md |
| Notes | Bổ sung Giai đoạn 7; không cài package |
