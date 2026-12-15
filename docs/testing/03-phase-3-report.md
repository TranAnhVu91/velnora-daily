# Giai đoạn 3 – Customer Functional Testing: Báo cáo

> Thực thi 14/12/2026 trên DB test riêng `fashion_store_test` (seed phát triển + tài khoản/dữ liệu tạm), server local cổng 8013, mail array — không giao dịch/email thật, không sửa source/schema/cấu hình. Sau kiểm thử đã `migrate:fresh --seed` lại DB test về seed gốc (21 user, 30 sản phẩm, 10 đơn) và dừng server. DB dev gốc không bị chạm.

## 1. Phạm vi và phương pháp

Homepage, Product Listing/Detail, Search, Cart, Authentication, Customer Profile/Address, Wishlist phía khách. Kiểm chứng xuyên Frontend (HTTP + HTML/JS tĩnh) → API thật → DB test. **Giới hạn:** môi trường không có Chromium/jsdom nên hành vi bấm/render JS thật chưa thực thi; các case phụ thuộc bị đánh dấu BLOCKED thay vì ghi PASS. Bổ sung 7 case còn thiếu: TC-AUTH-001..003, TC-PROFILE-001..003, TC-WISHLIST-001 (tổng danh sách nay 72 case).

## 2. Kết quả tổng hợp

| Chỉ số | Kết quả |
|---|---|
| Test cases Giai đoạn 3 | 21 |
| PASS | 19 |
| FAIL | 0 |
| BLOCKED | 2 |
| NOT TESTED (trong giai đoạn) | 0 |
| Pass Rate = PASS/(PASS+FAIL) | 100% |
| Bug xác nhận | 0 (P0: 0, P1: 0) |
| Automated hồi quy liên quan | PublicProduct/Cart/AuthCustomer/Wishlist: 33 passed, 431 assertions |

Chi tiết Actual/Evidence từng case: `02-test-cases.md`.

## 3. Bằng chứng chính theo module

- **Homepage (TC-HOME-001 PASS):** `GET /` 200, HTML chứa brand/hero/sections; API products total=28 (published), collections=4; 5 ảnh mẫu đều 200.
- **TC-HOME-002/003 BLOCKED:** hash routes/CTA/footer và text "Thử Lại" có trong source, link Tài Khoản có click handler; nhưng chưa bấm thử/chặn API trong trình duyệt thật.
- **PLP/Search (TC-PRODUCT-001..003 PASS):** phân trang 10+10 không trùng, sort giá đúng; lọc kết hợp category+color+size+giá+còn hàng khớp mọi kết quả; tìm `dam lua`=2, `đầm`=6, theo SKU=1, không kết quả=0, keyword rỗng trả đủ 28.
- **PDP (TC-PRODUCT-004..006 PASS):** sản phẩm 12 biến thể SKU duy nhất kèm giá/tồn từng biến thể; thêm giỏ hết hàng/vượt tồn/thiếu biến thể đều 422; draft/inactive detail 404 và không liệt kê; `compare_at_price < price` bị check constraint DB chặn; seed không có giá bất thường.
- **Cart (TC-CART-001..005 PASS):** guest thêm/sửa qty/đổi biến thể/xóa đúng, subtotal server tính (2.160.000₫); qty 0/âm/999 đều 422, giá client gửi bị bỏ qua; đổi giá sau khi vào giỏ báo `price_changed` + giá tươi, tồn về 0 báo issue "Đã hết hàng"; merge guest→customer 1 dòng, merge vượt tồn bị cắt (requested=2, kept=1); coupon WELCOME10 giảm đúng trần 200.000₫, mã sai/hết hạn/dưới tối thiểu 422, coupon 50% trần 100.000₫ giảm đúng 100.000₫, gỡ mã discount về 0.
- **Auth (TC-AUTH-001..003 PASS):** đăng ký 201, trùng email/phone và sai định dạng 422, không lộ password; login bằng phone 200, sai mật khẩu 401, tài khoản khóa 403, logout thu hồi token (dùng lại 401), token hết hạn 401; forgot luôn 200 kể cả email không tồn tại và không lộ token, reset dùng một lần (lần hai 422), mật khẩu cũ bị từ chối, đổi mật khẩu thu hồi token khác.
- **Profile/Address (TC-PROFILE-001..003 PASS):** xem/sửa hồ sơ 200, trùng phone khách khác 422, guest 401; sổ địa chỉ luôn tối đa 1 mặc định, xóa mặc định thì địa chỉ còn lại thành mặc định; IDOR địa chỉ khách khác GET/PUT/DELETE/default đều 404.
- **Wishlist (TC-WISHLIST-001 PASS):** guest thêm/check/xóa 200, sản phẩm draft bị 422, merge khi đăng nhập giữ mục đã lưu.

## 4. Bug reports

Không có bug xác nhận trong giai đoạn này (0 FAIL). Không tự sửa code theo nguyên tắc kiểm thử.

**Quan sát nghiệp vụ (chưa phải bug):** sản phẩm giá 0 vẫn hiển thị public vì validation Admin cho phép `price min:0`. Cần thương hiệu xác nhận đây là chủ đích (quà tặng/miễn phí) hay cần chặn giá 0 khi xuất bản; nếu cần chặn, đề xuất sửa validation + test hồi quy TC-PRODUCT-006 sau phê duyệt.

## 5. Rủi ro/giới hạn còn lại

- Render/bấm thật, error state khi API lỗi, responsive và accessibility chưa kiểm chứng trình duyệt thật (BLOCKED TC-HOME-002/003, chuyển sang Giai đoạn 8 khi có Chromium).
- Guard "chưa chọn size" trên PDP mới kiểm chứng ở source + API thiếu biến thể, chưa bấm UI thật.
- Email đặt lại mật khẩu mới kiểm chứng qua mail array/token DB test, chưa gửi thật.

## 6. Đề xuất bước tiếp theo

Phê duyệt **Giai đoạn 4 – E-commerce Transaction Testing** (Checkout/Pricing/Payment thủ công/Orders/Inventory/Refund) trên DB test; đồng thời cân nhắc bổ sung Chromium để gỡ 2 case BLOCKED. Dừng tại đây chờ phê duyệt, không tự sửa lỗi/quan sát nào.
