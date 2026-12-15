# Giai đoạn 4 – E-commerce Transaction Testing: Báo cáo

> Thực thi 14/12/2026 trên DB test riêng `fashion_store_test` (seed phát triển + tài khoản/coupon/kho tạm), mail array — không giao dịch/email/SMS thật, không cổng thanh toán thật, không sửa source/schema/cấu hình, không cài package. Sau kiểm thử đã `migrate:fresh --seed` lại DB test về seed gốc và kiểm chứng số dòng. DB dev gốc không bị chạm.

## 1. Phạm vi và phương pháp

Checkout/Pricing/Payment thủ công/Orders/Inventory/Refund, kiểm chứng xuyên API thật → Business Logic → DB test (đối chiếu trực tiếp bảng orders/payments/refunds/inventory/coupons). Tranh chấp đồng thời chạy bằng nhiều process PHP độc lập cùng checkout. **Giới hạn:** môi trường không có Chromium nên bấm thử UI checkout thật chưa thực thi (thuộc Giai đoạn 8); webhook/cổng thanh toán/vận chuyển thật chưa có nhà cung cấp nên ghi BLOCKED/NOT APPLICABLE, không ghi PASS quá mức. Bổ sung 6 case còn thiếu: TC-CHECKOUT-008/009/010, TC-PAYMENT-006, TC-INVENTORY-005, TC-ORDER-006 (tổng danh sách nay 78 case).

## 2. Kết quả tổng hợp

| Chỉ số | Kết quả |
|---|---|
| Test cases Giai đoạn 4 | 27 |
| PASS | 26 |
| FAIL | 0 |
| BLOCKED | 1 (TC-PAYMENT-004 webhook/cổng thật) |
| NOT TESTED (trong giai đoạn) | 0 |
| Pass Rate = PASS/(PASS+FAIL) | 100% |
| Bug xác nhận | 0 (P0: 0, P1: 0, P2: 0, P3: 0) |
| Probe giao dịch | 32/32 kiểm tra PASS + probe bổ sung kho/coupon/rounding |
| Automated hồi quy liên quan | OrderCheckout/AdminOrderManagement/AdminInventory/Cart: 39 passed, 564 assertions |

Chi tiết Actual/Evidence từng case: `02-test-cases.md`.

## 3. Bằng chứng chính theo module

- **Checkout guest/customer (TC-CHECKOUT-001/002/008):** COD guest 201, đơn `pending/unpaid`, grand 5.780.000₫, reserved 1→3, giỏ trống; chuyển khoản 201 với payment row `pending`, hướng dẫn chờ xác nhận, không QR/giả lập đã trả; customer đặt hàng gắn đúng `user_id` trong DB. Giỏ trống, hết hàng giữa chừng, ngừng bán giữa chừng, giá đổi so với `expected_grand_total` cũ đều 422 và rollback (không đơn mới, giỏ giữ nguyên, không giữ tồn).
- **Pricing (TC-CHECKOUT-003/009):** nhiều dòng subtotal 12.760.000₫, freeship, tax 0, grand khớp `subtotal − discount + shipping + tax`; biên freeship chính xác: subtotal 1.499.999₫ phí 35.000₫/grand 1.534.999₫, subtotal đúng 1.500.000₫ phí 0. Coupon 10% trên 333.333₫ giảm 33.333,30₫, grand 334.999,70₫ — decimal chính xác, không lỗi float. Toàn bộ đơn trong DB test không có dòng lệch công thức tổng, không tồn âm.
- **Chống thao túng (TC-CHECKOUT-004/006):** client gửi giá 1₫, `expected_grand_total=1`, discount/shipping giả, `user_id` người khác: 422 rollback toàn bộ; khi bỏ expected, server tự tính grand 2.890.000₫, discount 0, `user_id` NULL. Phone/email sai, `card`, `online_gateway`, chưa đồng ý điều khoản, địa chỉ quá ngắn, phương thức giao không tồn tại đều 422.
- **Idempotency (TC-CHECKOUT-005):** lần đầu 201; gửi lại cùng key + cùng payload 200 trả cùng mã đơn; cùng key khác payload 409; thiếu key 422; chỉ 1 đơn được tạo, không reserve đôi.
- **Coupon (TC-CHECKOUT-010):** coupon giới hạn tổng 1 lượt: lượt đầu giảm 50.000₫, `used_count=1`; lượt hai áp mã 422, checkout không được giảm, `used_count` giữ 1. Race 2 process cùng coupon limit 1: đúng 1 thành công, process còn lại 422 "đã hết lượt sử dụng", `used_count=1`. Coupon hết hạn sau khi áp vào giỏ: checkout 422, 0 đơn mới.
- **Inventory (TC-INVENTORY-001..005):** reserve khi đặt, fulfill khi giao (on_hand 25→23, reserved 3→1), release khi hủy đúng một lần. Race 4 process mua SKU tồn 1: đúng 1 đơn 201, 3 bị 422 hết hàng, reserved=1, available=0. Reserve đa kho 1+2 khi kho chính không đủ. Import/export/damage/return/adjustment/transfer đều 201 và khớp phép tính on_hand, xuất vượt tồn 422, import gửi lại cùng idempotency key trả 200 không cộng đôi. Reconcile seed sạch 204 dòng 0 lệch; sau các thao tác kho 205 dòng 0 lệch.
- **Orders (TC-ORDER-001..006):** máy trạng thái chặn nhảy cóc/lặp/sau completed bằng 422, luồng hợp lệ confirm→process→ship→deliver→complete 200; `delivery_failed` → giao lại → deliver thành công. Hủy được ở pending/confirmed/processing, bị chặn ở shipping; hủy hoàn coupon `used_count` 1→2→1 và giải phóng reserved 0→3→0, hủy lần hai 422. Snapshot tên/SKU/đơn giá/địa chỉ không đổi khi sửa catalog. Guest tra cứu sai phone/sai mã đều 404 cùng thông điệp, dò liên tục bị 429 từ request thứ 11. Khách B xem/hủy đơn khách A đều 404.
- **Payment/Refund/Revenue (TC-PAYMENT-001/002/003/005/006):** COD giao thành công tự ghi `paid` đúng một lần; mark paid chuyển khoản lần hai bị 422. Hoàn một phần 100.000₫ → `partially_refunded`; trùng reference 422; hoàn vượt số đã trả 422; hoàn phần còn lại → `refunded`; hoàn tiền đơn chưa trả 422; tổng hoàn đúng 2.890.000₫/2 giao dịch. Thêm payment `failed` 999.999₫ vào đơn đã giao không làm đổi doanh thu (tính theo đơn, không cộng payment). Sau hoàn toàn phần, doanh thu Dashboard giảm đúng 2.890.000₫ (16.500.000→13.610.000₫) sau khi cache Dashboard 30 giây hết hạn.

## 4. Bug reports

Không có bug xác nhận trong giai đoạn này (0 FAIL). Không tự sửa code theo nguyên tắc kiểm thử.

**Quan sát nghiệp vụ (chưa phải bug):**

1. Coupon phần trăm trên giá lẻ tạo số tiền có phần thập phân đồng (ví dụ giảm 33.333,30₫, grand 334.999,70₫). Decimal chính xác về kỹ thuật, nhưng thương hiệu cần xác nhận có muốn làm tròn về đồng nguyên khi hiển thị/thu tiền COD hay không.
2. Doanh thu Dashboard có cache 30 giây (đã ghi ở tài liệu Admin Giai đoạn 2): ngay sau hoàn tiền, số liệu có thể chưa đổi tối đa 30 giây. Đây là hành vi đã thiết kế, cần lưu ý khi đối soát tức thời.
3. `tax_total` hiện luôn 0 trong seed/cấu hình hiện tại; chưa có quy tắc thuế/VAT được chốt để kiểm thử sâu hơn.

## 5. Rủi ro/giới hạn còn lại

- TC-PAYMENT-004 BLOCKED: chưa chọn cổng thanh toán/sandbox nên chưa kiểm thử webhook/callback, chữ ký, webhook trùng/sai thứ tự, hoàn tiền qua cổng.
- Vận chuyển thật/mã vận đơn/đồng bộ trạng thái hãng giao chưa có nhà cung cấp; mới kiểm thử chuyển trạng thái thủ công và `delivery_failed`.
- Bấm thử UI checkout trên trình duyệt thật, responsive và accessibility thuộc Giai đoạn 8 khi có Chromium.
- Idempotency vẫn lưu ở `activity_logs` không unique index riêng; race thực tế trong giai đoạn này cho kết quả đúng, nhưng bảo đảm cứng ở quy mô lớn vẫn là hạng mục hạ tầng đã ghi nhận từ trước.

## 6. Đề xuất bước tiếp theo

Phê duyệt **Giai đoạn 5 – Admin Testing** (Dashboard/Products/Categories/Inventory/Orders/Customers/Staff/RBAC/Audit Logs) trên DB test. Dừng tại đây chờ phê duyệt, không tự sửa quan sát nào.
