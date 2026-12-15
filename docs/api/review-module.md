# Module Đánh giá sản phẩm — API `/api/v1`

Đánh giá thật gắn với sản phẩm đã mua: chỉ khách có đơn **đã giao/hoàn tất**
mới viết được, mỗi `order_item` một đánh giá, trạng thái **chờ duyệt**
(không tự duyệt). Public chỉ thấy bản đã duyệt; tổng hợp sao chỉ tính từ
bản đã duyệt. Nối storefront: khối đánh giá trên PDP (tổng hợp, phân bố sao,
lọc/sắp xếp/phân trang, hữu ích, form viết) và tab **Đánh giá của tôi**
trong Account (`#/account/reviews`).

## Quy tắc nghiệp vụ

- Trạng thái: `pending` (chờ duyệt) → `approved` (đã duyệt) /
  `rejected` (bị từ chối) / `hidden` (đã ẩn). Seed giữ nguyên:
  20 approved + 4 pending.
- Tạo đánh giá: `order_item_id` phải thuộc đơn của chính khách và đơn ở
  trạng thái `delivered`/`completed`; `is_verified_purchase = true`.
  Trùng `order_item` bị chặn (unique DB + kiểm tra trong transaction).
- Khách sửa đánh giá của mình: nội dung mới quay về `pending` chờ duyệt lại.
  Khách xóa: xóa hẳn (kèm ảnh upload + lượt hữu ích) để có thể đánh giá lại
  trên cùng `order_item`.
- Ảnh: tối đa 3 ảnh JPG/PNG/WebP, mỗi ảnh 5 MB, kiểm tra MIME thật, tên
  file UUID lưu `storage/app/public/reviews/{review_id}/`. Sửa kèm ảnh mới
  sẽ thay toàn bộ ảnh cũ; `remove_images=1` xóa ảnh. Chỉ xóa file trong
  `reviews/` — không đụng asset seed dùng chung.
- Nội dung/tiêu đề bị loại bỏ HTML phía server (chống XSS lưu trữ);
  storefront vẫn escape khi hiển thị. Không lộ email/phone người đánh giá,
  chỉ tên hiển thị.
- Lượt **hữu ích**: schema không có bảng vote nên ghi vào `activity_logs`
  (`action=review.helpful`, subject là review, user là người đánh dấu) —
  chống trùng theo user, không đổi schema. Cần đăng nhập; không tự vote
  đánh giá của mình; chỉ vote bản `approved`.
- Lý do kiểm duyệt: schema `product_reviews` không có cột lý do nên lưu vào
  audit log `review.moderated` (kèm trạng thái cũ/mới, admin, IP).
  Từ chối bắt buộc lý do; khách xem được lý do ở Account/PDP.
- Rate limit: viết/sửa đánh giá 5 lần/phút theo user; hữu ích 30 lần/phút.

## Endpoint công khai

| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/api/v1/products/{slug}/reviews` | Đánh giá đã duyệt của sản phẩm published. Query: `rating` 1–5, `sort` = `newest` (mặc định) / `oldest` / `highest` / `lowest` / `helpful`, `per_page` ≤ 50, `page`. Trả `data.summary` {`average`, `count`, `verified_count`, `distribution` {"5".."1"}} chỉ từ bản đã duyệt + `data.reviews[]` + meta phân trang |

Mỗi đánh giá trả: `id, product_id, order_item_id, rating, title, content,
status, status_label, is_verified_purchase, helpful_count, user{id,name},
images[{id,url,sort_order}], created_at, updated_at`.

## Endpoint khách hàng (Bearer Sanctum + tài khoản active)

| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/api/v1/customer/reviewable-items?product_id=` | Sản phẩm đủ điều kiện đánh giá (đơn đã giao, chưa đánh giá) + `purchased_pending_delivery` (đã mua nhưng đơn chưa giao) + `my_reviews` của sản phẩm nếu có lọc |
| GET | `/api/v1/customer/reviews` | Đánh giá của tôi (mọi trạng thái, kèm `moderation_reason` nếu bị từ chối/ẩn), phân trang 20 |
| POST | `/api/v1/customer/reviews` | Tạo đánh giá chờ duyệt. Body/form-data: `order_item_id, rating 1–5, title? ≤120, content 5–2000, images[]? ≤3`. 201 |
| PATCH/PUT/POST | `/api/v1/customer/reviews/{review}` | Sửa đánh giá của mình → về chờ duyệt. POST để gửi multipart kèm ảnh. `images[]` thay toàn bộ, `remove_images=1` xóa ảnh |
| DELETE | `/api/v1/customer/reviews/{review}` | Xóa hẳn đánh giá của mình |
| POST | `/api/v1/reviews/{review}/helpful` | Đánh dấu hữu ích (idempotent) |
| DELETE | `/api/v1/reviews/{review}/helpful` | Bỏ đánh dấu hữu ích |

Chống IDOR: `order_item`/đánh giá của khách khác trả 422 như không tồn tại.

## Endpoint quản trị (RBAC `reviews.moderate`)

Vai trò có quyền: Super Admin, Admin, Product Manager, Customer Support.

| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/api/v1/admin/reviews` | Danh sách: lọc `status`, `rating`, `product_id`, `keyword` (tiêu đề/nội dung/tên khách/tên sản phẩm), `sort`, `per_page` ≤ 50 |
| GET | `/api/v1/admin/reviews/{review}` | Chi tiết kèm khách (chỉ tên), sản phẩm, order item, ảnh, lý do kiểm duyệt gần nhất |
| POST | `/api/v1/admin/reviews/{review}/moderate` | `{action: approve\|reject\|hide, reason?}` — `reject` bắt buộc `reason` ≤ 500. Ghi audit `activity_logs` |

## Storefront

- PDP: tổng hợp điểm trung bình + sao + phân bố sao (bấm lọc theo sao),
  sắp xếp mới nhất/hữu ích/sao cao/thấp, phân trang 5/trang, ảnh khách,
  nhãn "Đã mua hàng", nút Hữu ích (chưa đăng nhập → đăng nhập kèm quay lại
  đúng sản phẩm). JSON-LD `AggregateRating` chỉ khi có đánh giá đã duyệt thật.
- Form viết đánh giá trên PDP: chưa đăng nhập → nút đăng nhập (returnTo
  sản phẩm); đã mua chưa giao → ghi rõ đánh giá mở sau khi giao; đã viết →
  hiện trạng thái chờ duyệt/đã duyệt/bị từ chối kèm lý do. Gửi xong đánh
  giá chưa hiện public cho tới khi admin duyệt.
- Account `#/account/reviews`: sản phẩm chờ đánh giá (form từng sản phẩm) +
  đánh giá đã viết (sửa/xóa, trạng thái, lý do kiểm duyệt).

## Kiểm chứng

- `tests/Feature/Api/ReviewApiTest.php`: 7 test / 109 assertions — public chỉ
  approved + summary/filter/sort/phân trang, chưa mua/chưa giao/IDOR/trùng
  order_item, chờ duyệt không hiện public, admin duyệt/từ chối/ẩn + audit +
  RBAC, sửa về chờ duyệt, xóa rồi đánh giá lại, hữu ích chống trùng,
  upload ảnh giới hạn/thay ảnh, rate limit.
- Probe jsdom trên server thật: PDP khách vãng lai thấy tổng hợp + danh sách
  + nút đăng nhập; khách có đơn đã giao viết đánh giá → "Chờ duyệt", public
  vẫn 2 đánh giá cũ; hữu ích 0→1; Account tab hiện đánh giá chờ duyệt kèm
  sửa/xóa; console không lỗi JS. Dữ liệu tạm đã dọn về seed
  (21 user/10 đơn/24 reviews/6 giỏ/10 wishlist).

## Giới hạn

- Chưa có giao diện Admin kiểm duyệt (API đã sẵn sàng theo RBAC).
- Chưa gửi thông báo cho khách khi đánh giá được duyệt/từ chối.
- Lượt hữu ích và lý do kiểm duyệt lưu `activity_logs` (không đổi schema);
  quy mô lớn nên tách bảng vote/moderation riêng.
- Chưa kiểm chứng tràn ngang mobile bằng trình duyệt thật (môi trường không
  có Chromium); layout dùng grid/flex-wrap theo token hiện có.
