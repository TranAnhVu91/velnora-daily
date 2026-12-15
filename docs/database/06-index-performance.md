# F. Index và hiệu năng — VELNORA DAILY

## F.1. Nguyên tắc

- Mọi FK đều có index (InnoDB tự tạo nếu migration không khai; vẫn khai rõ
  index ghép cho truy vấn nóng).
- Index ghép đặt cột lọc bằng (`=`, `IN`) trước, cột khoảng/sắp xếp sau;
  cột chọn lọc cao đứng trước trong nhóm bằng nhau.
- Index phục vụ truy vấn thật của storefront/admin; không đánh index tràn lan
  vì mỗi index làm chậm INSERT/UPDATE và tốn dung lượng — đặc biệt ở bảng ghi
  nhiều như `inventory_transactions`, `payment_transactions`, `activity_logs`.
- Đo bằng `EXPLAIN`/`EXPLAIN ANALYZE` trên dữ liệu gần thật trước khi thêm
  index mới; theo dõi slow query log khi vận hành.

## F.2. UNIQUE index (toàn vẹn dữ liệu, không chỉ hiệu năng)

| Bảng | UNIQUE | Bảo vệ điều gì |
|---|---|---|
| users | `email` | Một email một tài khoản |
| customer_profiles / wishlists | `user_id` | Quan hệ 1-1 |
| categories / brands / collections / products / pages | `slug` | URL duy nhất |
| brands / colors / sizes | `name`, `slug` | Danh mục không trùng |
| products | `sku` | Tiền tố SKU không trùng |
| product_variants | `sku`, `barcode`, `(product_id, color_key, size_key)` | SKU duy nhất; một tổ hợp màu/size một biến thể kể cả khi NULL |
| product_categories | PK `(product_id, category_id)` | Không gán trùng danh mục |
| collection_products | PK `(collection_id, product_id)` | Không gán trùng bộ sưu tập |
| warehouses | `code` | Mã kho duy nhất |
| inventory | `(product_variant_id, warehouse_id)` | Một dòng tồn cho mỗi biến thể/kho |
| carts | `guest_token` | Giỏ khách không lẫn |
| cart_items | `(cart_id, product_variant_id)` | Thêm trùng thì cộng số lượng |
| wishlist_items | `(wishlist_id, product_id, variant_key)` | Không trùng mục yêu thích |
| orders | `order_number` | Mã đơn duy nhất |
| order_addresses | `(order_id, type)` | Một địa chỉ giao + một địa chỉ thanh toán |
| payments | `(gateway, gateway_transaction_id)` | Chống ghi trùng thanh toán từ webhook |
| payment_transactions | `(gateway, gateway_transaction_id)`, `idempotency_key` | Idempotency webhook/xử lý lại |
| refunds | `gateway_refund_id` | Chống hoàn trùng phía cổng |
| shipments | `tracking_code` | Mã vận đơn duy nhất |
| coupons | `code` | Mã giảm duy nhất |
| coupon_usages | `order_id` | Một đơn tối đa một mã (MVP) |
| roles / permissions | `(name, guard_name)` | RBAC không trùng |
| model_has_roles / model_has_permissions / role_has_permissions | PK ghép | Không gán trùng quyền/vai trò |
| product_reviews | `order_item_id` | Mỗi dòng đơn một đánh giá |
| newsletters | `email`, `confirmation_token` | Không đăng ký trùng |
| settings | `key` | Một khóa một giá trị |
| payment_methods / shipping_methods | `code` | Mã phương thức duy nhất |

Lưu ý: UNIQUE chứa cột NULL trong MySQL cho phép nhiều dòng NULL, nên
`barcode`, `gateway_transaction_id`, `tracking_code`, `order_item_id`…
không chặn các dòng chưa có giá trị — đúng ý đồ thiết kế.

## F.3. Index ghép cho truy vấn nóng

| Bảng | Index | Truy vấn phục vụ |
|---|---|---|
| products | `(status, is_featured, published_at)` | Trang chủ/New Arrivals: sản phẩm active, nổi bật, mới nhất |
| products | `(brand_id, status)`, `(material, status)` | Lọc PLP theo thương hiệu/chất liệu |
| product_categories | `(category_id, product_id)` | PLP theo danh mục (chiều ngược PK) |
| collection_products | `(collection_id, sort_order)` | Trang bộ sưu tập theo thứ tự editorial |
| product_images | `(product_id, sort_order)`, `(product_id, color_id)` | Gallery PDP, ảnh theo màu |
| product_variants | `(product_id, status)`, `(color_id)`, `(size_id)` | Biến thể khả dụng, lọc màu/size |
| inventory | `(warehouse_id, quantity_available)`, `(quantity_available)` | Còn hàng theo kho, cảnh báo hết hàng |
| inventory_transactions | `(product_variant_id, created_at)`, `(order_id)`, `(reference_type, reference_id)` | Lịch sử tồn theo biến thể/đơn/chứng từ |
| carts | `(user_id, status)`, `(status, expires_at)` | Giỏ đang hoạt động, job dọn giỏ hết hạn |
| orders | `(user_id, created_at)`, `(status, created_at)`, `(payment_status, created_at)`, `(customer_phone)`, `(customer_email)` | Lịch sử đơn khách, hàng đợi xử lý admin, tra cứu đơn khách vãng lai |
| order_items | `(order_id)`, `(product_id)`, `(sku)` | Chi tiết đơn, bán chạy theo sản phẩm |
| order_status_histories | `(order_id, created_at)` | Timeline đơn |
| payments | `(order_id, status)`, `(status, created_at)` | Thanh toán của đơn, đối soát theo trạng thái |
| payment_transactions | `(payment_id, created_at)` | Lịch sử giao dịch |
| refunds | `(payment_id, status)`, `(order_id)` | Hoàn tiền theo thanh toán/đơn |
| shipments | `(order_id, status)`, `(status, created_at)` | Vận đơn của đơn, hàng đợi giao hàng |
| shipment_histories | `(shipment_id, created_at)`, `(shipment_id, occurred_at)` | Timeline vận chuyển |
| coupons | `(is_active, starts_at, ends_at)` | Mã đang chạy |
| coupon_usages | `(coupon_id, user_id)`, `(coupon_id, created_at)` | Đếm giới hạn theo user, báo cáo mã |
| product_promotions | `(product_id, is_active, starts_at, ends_at)` | Khuyến mãi đang áp cho sản phẩm |
| product_reviews | `(product_id, status, created_at)` | Đánh giá đã duyệt của sản phẩm |
| banners | `(position, is_active, sort_order)` | Banner theo vị trí |
| pages | `(status, published_at)` | Trang đã xuất bản |
| newsletters | `(status, created_at)` | Danh sách gửi tin |
| settings | `(group, is_public)` | Nạp cấu hình theo nhóm/public |
| activity_logs | `(actor_id, created_at)`, `(subject_type, subject_id)`, `(action, created_at)` | Audit theo người/đối tượng/hành động |
| model_has_roles / model_has_permissions | `(model_type, model_id)` | Nạp quyền của user khi đăng nhập |

Thứ tự cột: cột bằng nhau trước (`status`, `user_id`…), cột khoảng/sắp xếp
cuối (`created_at`, `sort_order`) để index vừa lọc vừa sắp xếp, tránh filesort.
Truy vấn sắp xếp giá PLP đi qua `product_variants.price` kết hợp lọc biến thể
active; khi catalog lớn, cân nhắc cột giá denormalize trên `products`
(`min_price`/`max_price`) cập nhật khi biến thể đổi giá.

## F.4. UNIQUE + soft delete

MySQL không có partial unique index, nên slug/email/SKU/mã của bản ghi đã soft
delete vẫn chiếm UNIQUE. Quy ước vận hành: khôi phục bản ghi cũ thay vì tạo
mới trùng khóa; purge chỉ khi chắc chắn không còn liên kết lịch sử và có phê
duyệt. Nếu sau này bắt buộc tái sử dụng khóa sau xoá, thêm generated column
kiểu `active_slug = IF(deleted_at IS NULL, slug, NULL)` và UNIQUE trên cột đó
(nhiều NULL được phép) — thay đổi này cần migration riêng, chưa áp dụng ở MVP.

## F.5. Fulltext và collation tiếng Việt

- `utf8mb4_unicode_ci`: lưu đủ dấu tiếng Việt; so sánh `=`/`LIKE` không phân
  biệt hoa thường và phần lớn dấu thanh, nhưng không thay thế tìm kiếm không
  dấu hoàn toàn (ví dụ `đ` khác `d`).
- FULLTEXT InnoDB trên `products(name, description)` cho tìm có dấu và
  `products(search_text)` cho chuỗi bỏ dấu do ứng dụng duy trì khi
  tạo/sửa sản phẩm (bỏ dấu, chuẩn hoá `đ→d`, chữ thường). Truy vấn tìm kiếm
  chuẩn hoá từ khóa cùng cách rồi mới MATCH…AGAINST.
- Giới hạn FULLTEXT: từ quá ngắn (mặc định `innodb_ft_min_token_size=3`)
  không được index; stopword tiếng Anh mặc định có thể nuốt từ ngắn. Với
  catalog MVP (hàng trăm–vài nghìn sản phẩm), FULLTEXT + LIKE dự phòng là đủ;
  khi catalog/truy vấn lớn, cân nhắc search engine riêng (Meilisearch/
  Elasticsearch) đồng bộ từ database, database vẫn là nguồn sự thật.

## F.6. N+1 và eager loading

- PLP/trang chủ: nạp `products` cùng `images` (ảnh chính), `variants`
  (giá/tồn), `categories`/`collections` bằng eager loading; không truy vấn
  trong vòng lặp từng sản phẩm.
- PDP: `variants.color`, `variants.size`, `images`, `reviews` đã duyệt,
  `promotions` đang chạy trong số truy vấn cố định.
- Danh sách đơn admin: `orders` + `items`, `payments`, `shipments` eager
  load; tổng tiền lấy từ snapshot trên `orders`, không cộng lại từ dòng.
- Đếm/ tổng hợp (đánh giá trung bình, bán chạy) dùng `withCount`/`withAvg`
  hoặc truy vấn GROUP BY có index, không tải toàn bộ quan hệ về PHP.
- Phân trang bằng `paginate`/`cursorPaginate` cho danh sách dài; tránh
  `OFFSET` sâu ở bảng lớn (`activity_logs`, `inventory_transactions`).

## F.7. Khóa tồn kho và đồng thời

Quy trình đặt đơn (chống bán vượt tồn, an toàn khi nhiều khách cùng mua):

1. Mở transaction; khóa dòng giỏ/mã giảm giá nếu cần.
2. Với từng biến thể, `SELECT … FROM inventory WHERE product_variant_id = ?
   AND warehouse_id = ? FOR UPDATE` (`lockForUpdate`), **khóa theo thứ tự
   `product_variant_id` tăng dần** để tránh deadlock giữa các đơn nhiều dòng.
3. Kiểm tra `quantity_available >= quantity`; thiếu tồn thì rollback và báo
   khách, không giữ chỗ một phần.
4. Tăng `quantity_reserved`, ghi `inventory_transactions` loại `reserve`,
   tạo `orders`/`order_items` snapshot, ghi `coupon_usages` và tăng
   `coupons.used_count` (khóa dòng coupon) trong cùng transaction.
5. Commit; thanh toán cổng thực hiện ngoài transaction giữ tồn, webhook xác
   nhận idempotent qua UNIQUE giao dịch.

Hủy đơn: chỉ chuyển trạng thái `cancelled` một lần (kiểm tra trạng thái hiện
tại trong transaction có khóa dòng đơn, ghi `cancelled_at`); giải phóng
`reserved` và ghi dòng `release` đúng một lần theo các dòng đơn. Xuất kho:
giảm đồng thời `on_hand` và `reserved`, ghi `sale_out`. CHECK
`reserved <= on_hand` và generated `quantity_available` là chốt chặn cuối
cùng ở tầng database.

Thời gian giữ chỗ cho đơn chưa thanh toán (QR/chuyển khoản) cần chính sách
chốt: job hết hạn hủy đơn quá `payments.expires_at` và giải phóng tồn theo
đúng quy trình hủy ở trên.

## F.8. Mở rộng quy mô

- Cache catalog/banner/settings (ít đổi, đọc nhiều); queue cho email, xử lý
  webhook nặng, dọn giỏ hết hạn.
- `activity_logs`, `inventory_transactions`, `payment_transactions` tăng
  nhanh: archive/partition theo tháng khi dữ liệu lớn, giữ index gọn.
- Read replica cho báo cáo/đọc catalog khi tải đọc cao; ghi và khóa tồn luôn
  ở primary. Chỉ tách search/cache/replica khi số đo thực tế cho thấy cần,
  đặc biệt sau khi chốt giả định 10.000 user là tổng hay đồng thời (A.6).
