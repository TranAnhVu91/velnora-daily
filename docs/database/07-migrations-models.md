# G–H. Migrations, Models & Services — VELNORA DAILY

Tài liệu này mô tả **code thật đang chạy** (Laravel 13.46.0, PHP 8.3.6,
MySQL 8.0.46), không phải bản thiết kế dự kiến ở mục A–F. Khi A–F và code
lệch nhau, migration là nguồn sự thật (xem G.4).

## G. Migrations

### G.1. Danh sách và thứ tự chạy

3 migration mặc định của Laravel chạy trước, sau đó 14 migration domain
`2026_12_14_000001` → `000014` theo đúng thứ tự phụ thuộc khóa ngoại
(tài khoản/RBAC/danh mục → sản phẩm/biến thể → tồn kho → giỏ → mã giảm/
phương thức → đơn → thanh toán → vận chuyển → khuyến mãi/đánh giá →
nội dung → audit). Tổng cộng **55 bảng**: 47 bảng domain + 8 bảng hệ thống
Laravel (`users`, `password_reset_tokens`, `sessions`, `cache`,
`cache_locks`, `jobs`, `job_batches`, `failed_jobs`; bảng `migrations`
không tính). MySQL thật có **62 khóa ngoại** và 35 CHECK constraint.

| # | File migration | Bảng tạo / thay đổi |
|---|---|---|
| — | `0001_01_01_000000_create_users_table` | `users`, `password_reset_tokens`, `sessions` (mặc định Laravel) |
| — | `0001_01_01_000001_create_cache_table` | `cache`, `cache_locks` |
| — | `0001_01_01_000002_create_jobs_table` | `jobs`, `job_batches`, `failed_jobs` |
| 1 | `2026_12_14_000001_alter_users_and_create_customer_tables` | Thêm `phone` (unique), `phone_verified_at`, `status`, `deleted_at` vào `users`; tạo `customer_profiles`, `customer_addresses` |
| 2 | `2026_12_14_000002_create_rbac_tables` | `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` |
| 3 | `2026_12_14_000003_create_catalog_taxonomy_tables` | `categories`, `brands`, `colors`, `sizes`, `collections` |
| 4 | `2026_12_14_000004_create_products_tables` | `products`, `product_categories`, `collection_products` |
| 5 | `2026_12_14_000005_create_product_variants_and_images_tables` | `product_variants`, `product_images` |
| 6 | `2026_12_14_000006_create_inventory_tables` | `warehouses`, `inventory`, `inventory_transactions` |
| 7 | `2026_12_14_000007_create_cart_and_wishlist_tables` | `carts`, `cart_items`, `wishlists`, `wishlist_items` |
| 8 | `2026_12_14_000008_create_coupons_and_method_tables` | `coupons`, `payment_methods`, `shipping_methods` |
| 9 | `2026_12_14_000009_create_orders_tables` | `orders`, `order_items`, `order_addresses`, `order_status_histories`, `order_notes` |
| 10 | `2026_12_14_000010_create_payments_tables` | `payments`, `payment_transactions`, `refunds` |
| 11 | `2026_12_14_000011_create_shipping_tables` | `shipments`, `shipment_histories` |
| 12 | `2026_12_14_000012_create_promotions_and_reviews_tables` | `coupon_usages`, `product_promotions`, `product_reviews`, `product_review_images` |
| 13 | `2026_12_14_000013_create_content_tables` | `banners`, `pages`, `newsletters`, `settings` |
| 14 | `2026_12_14_000014_create_activity_logs_table` | `activity_logs` |

### G.2. Quy tắc migration của dự án

- Migration domain dùng anonymous class (`return new class extends Migration`),
  mỗi file một nhóm bảng liên quan; `down()` drop theo thứ tự ngược phụ
  thuộc (con trước, cha sau) và hoàn tác cột thêm vào `users` ở file 1.
- Khóa chính `BIGINT UNSIGNED` (`id()`), tiền `DECIMAL(14,2)` VND, charset
  `utf8mb4` / collation `utf8mb4_unicode_ci`, engine InnoDB.
- Trạng thái là `VARCHAR(32)` thường, **không dùng ENUM cứng** — thêm trạng
  thái mới không cần migration; giá trị hợp lệ do service/model kiểm soát.
- CHECK constraint khai bằng `DB::statement` chỉ khi driver là MySQL
  (`if (DB::getDriverName() === 'mysql')`): giá ≥ 0, tồn kho
  `quantity_reserved BETWEEN 0 AND quantity_on_hand`, rating 1–5, số lượng
  giỏ/đơn > 0, tiền đơn/thanh toán/hoàn tiền ≥ 0…
- Cột generated (STORED, không bao giờ ghi trực tiếp, không fillable):
  - `inventory.quantity_available = quantity_on_hand − quantity_reserved`
    (tồn kho 3 lớp: vật lý / giữ chỗ / khả dụng);
  - `product_variants.color_key = COALESCE(color_id, 0)`,
    `size_key = COALESCE(size_id, 0)` để UNIQUE
    `(product_id, color_key, size_key)` chặn cả tổ hợp trùng khi màu/size
    NULL (UNIQUE thường không chặn NULL trùng nhau).
- Giá: schema thật dùng **`products.price`** (giá hiển thị/tham chiếu) và
  **`product_variants.price`** (giá bán của biến thể). Không có cột
  `base_price`/`price_override`. Nếu `product_variants.price = 0`,
  `ProductVariant::effectivePrice()` lấy `products.price`.
- UNIQUE nghiệp vụ quan trọng: `products.slug`, `products.sku`,
  `product_variants.sku`, `(cart_id, product_variant_id)` ở `cart_items`,
  `orders.order_number`, `(gateway, gateway_transaction_id)` ở
  `payment_transactions` (nền tảng idempotent webhook),
  `(coupon_id, order_id)` ở `coupon_usages`, `order_item_id` ở
  `product_reviews` (một đánh giá cho một dòng đơn), `(order_id, type)` ở
  `order_addresses`, `(product_variant_id, warehouse_id)` ở `inventory`.
- `onDelete`: `RESTRICT` bảo vệ lịch sử/chứng từ (tồn kho, thanh toán,
  hoàn tiền, vận đơn, lượt dùng mã, dòng đơn…), `CASCADE` chỉ bảng trung
  gian/phụ thuộc thật (dòng giỏ, ảnh, pivot), `SET NULL` khi bản ghi con
  sống độc lập hoặc đã có snapshot (đơn của khách xoá tài khoản, dòng đơn
  khi catalog bị gỡ…). Chi tiết nguyên tắc ở mục E.1.
- Chứng từ/sổ cái/lịch sử/audit (`orders`, `payments`,
  `inventory_transactions`, `order_status_histories`, `activity_logs`…)
  **không soft delete, không xoá cứng** trong vận hành; sửa sai bằng chứng
  từ ngược.
- Rollback chỉ dùng ở dev/test. Đã kiểm chứng thật trên
  `fashion_store_test`: `migrate:fresh` (55 bảng) → `migrate:rollback`
  (còn 1 bảng `migrations`) → `migrate` (đủ 55 bảng). Production ưu tiên
  migration sửa tiến + backup trước thay đổi lớn (mục K.7).

### G.3. Lệnh thường dùng

```sh
php artisan migrate:status          # xem trạng thái
php artisan migrate                 # chạy migration còn thiếu (DB dev)
php artisan migrate:fresh --seed    # XOÁ SẠCH + tạo lại + seed (chỉ dev)
DB_DATABASE=fashion_store_test php artisan migrate:fresh --force   # DB test
```

### G.4. Lệch thiết kế A–F so với code thật (đã biết)

A–F là tài liệu thiết kế; một số cột/quan hệ dự kiến **chưa** được triển
khai trong migration, ví dụ `products.search_text`/`is_new_arrival` +
FULLTEXT tìm kiếm không dấu, `customer_profiles.preferred_size_id`,
`product_images.color_id`, `inventory_transactions.inventory_id`/`order_id`
(code dùng `reference_type`/`reference_id` đa hình). Vì vậy số khóa ngoại
thật là **62**, không phải 68 như bản thiết kế. Giá (`products.price`,
`product_variants.price`), SKU (`products.sku`) và tên vai trò RBAC trong
A–F đã được sửa cho khớp code; các lệch còn lại thuộc giai đoạn tính năng
sau (tìm kiếm, lọc…) và phải bổ sung bằng migration mới khi triển khai.

## H. Models, relationships, casts, services

### H.1. 44 models cho 47 bảng domain

`app/Models` có **44 model**. Ba bảng RBAC trung gian
(`model_has_roles`, `model_has_permissions`, `role_has_permissions`)
không có model riêng — truy cập qua quan hệ morph của `User`/`Role`/
`Permission`. Hai model pivot `ProductCategory`, `CollectionProduct`
kế thừa `Pivot`, `$incrementing = false`, `$timestamps = false` (PK kép,
không id/timestamps). `Inventory` khai `protected $table = 'inventory'`
(bảng không số nhiều), `Setting` khai `$table = 'settings'`.

| Nhóm | Models |
|---|---|
| Tài khoản & RBAC | `User`, `CustomerProfile`, `CustomerAddress`, `Role`, `Permission` |
| Catalog | `Category`, `Brand`, `Color`, `Size`, `Collection`, `Product`, `ProductCategory`, `CollectionProduct`, `ProductVariant`, `ProductImage`, `ProductPromotion` |
| Tồn kho | `Warehouse`, `Inventory`, `InventoryTransaction` |
| Giỏ & wishlist | `Cart`, `CartItem`, `Wishlist`, `WishlistItem` |
| Đơn hàng | `Order`, `OrderItem`, `OrderAddress`, `OrderStatusHistory`, `OrderNote` |
| Thanh toán & vận chuyển | `PaymentMethod`, `Payment`, `PaymentTransaction`, `Refund`, `ShippingMethod`, `Shipment`, `ShipmentHistory` |
| Khuyến mãi & đánh giá | `Coupon`, `CouponUsage`, `ProductReview`, `ProductReviewImage` |
| Nội dung & audit | `Banner`, `Page`, `Newsletter`, `Setting`, `ActivityLog` |

### H.2. Relationships chính

- `Product`: `brand` (BelongsTo), `categories`/`collections` (BelongsToMany
  qua pivot, có `withPivot`), `variants`, `images`, `primaryImage`,
  `reviews`, `promotions`; scope `active`/`published`/`featured`.
- `ProductVariant`: `product`, `color`, `size` (BelongsTo), `inventory`,
  `inventoryTransactions`, `images`, `orderItems`, `cartItems` (HasMany);
  `effectivePrice(): string` — giá biến thể, bằng 0 thì lấy giá sản phẩm.
- `Inventory`: `variant`, `warehouse`; `quantity_available` là cột
  generated, cast integer, không fillable.
- `Cart` → `items`; `CartItem` gắn **`variant`** (`product_variant_id`),
  không gắn trực tiếp product — giỏ hàng luôn theo biến thể màu/size.
- `Order`: `user`, `items`, `addresses`, `shippingAddress`,
  `billingAddress`, `statusHistories`, `notes`, `payments`, `shipments`,
  `coupon`, `couponUsage`, `paymentMethod`, `shippingMethod`. Ba trục
  trạng thái độc lập: `order_status`
  (pending/confirmed/processing/shipping/delivered/completed/cancelled/
  returned), `payment_status`, `fulfillment_status`.
- `OrderItem`: `order`, `product`, `variant`, `review`; chứa snapshot
  `product_name_snapshot`, `sku_snapshot`, `color_name_snapshot`,
  `size_name_snapshot`, `image_snapshot`, `unit_price` — không đổi khi
  catalog thay đổi.
- `Payment` → `order`, `method`, `transactions`, `refunds`;
  `PaymentTransaction` → `payment`.
- `User`: `profile`, `addresses`, `carts`, `wishlists`, `orders`,
  `reviews`, `roles`/`permissions` (MorphToMany qua bảng RBAC trung gian);
  `hasRole()`, `hasPermissionTo()` (quyền trực tiếp hoặc qua role;
  `Super Admin` có mọi quyền).
- `Role` ↔ `Permission` BelongsToMany qua `role_has_permissions`;
  `Category` tự tham chiếu `parent`/`children`.
- Eager load để tránh N+1 được ghi trong docblock từng model, ví dụ PLP/PDP:
  `Product::published()->with(['brand','categories','images','variants.color','variants.size','variants.inventory'])`.

### H.3. Casts và soft deletes

- Tiền cast `decimal:2` (trả chuỗi, tính bằng BCMath — không dùng float):
  `products.price/compare_at_price/cost_price`,
  `product_variants.price/...`, `orders.subtotal/discount_total/
  shipping_fee/tax_total/grand_total`, `order_items.unit_price/line_total`,
  `payments.amount`, `payment_transactions.amount`, `coupons.discount_value`…
- Boolean: `is_featured`, `is_primary`, `is_active`, `is_default`,
  `is_public`, `is_verified_purchase`…; datetime: `published_at`,
  `placed_at`, `cancelled_at`, `paid_at`, `starts_at`/`expires_at`…;
  JSON → array: `customer_profiles.preferences`, `payments.raw_response`,
  `payment_transactions.raw_payload`, `payment_methods.config`.
- `User`: `password` cast `hashed`, ẩn `password`/`remember_token`.
- SoftDeletes ở **11 model**: `User`, `CustomerAddress`, `Category`,
  `Brand`, `Collection`, `Product`, `ProductVariant`, `Coupon`,
  `ProductReview`, `Banner`, `Page`. Các model chứng từ/lịch sử còn lại
  không soft delete.
- `InventoryTransaction` là sổ cái append-only: `UPDATED_AT = null`
  (chỉ `created_at`); `quantity_before/after` là tồn **khả dụng**
  trước/sau biến động, `quantity_change` là chênh lệch khả dụng.

### H.4. Services (app/Services)

Ba service là điểm duy nhất thực thi nghiệp vụ ghi dữ liệu quan trọng;
controller/API sau này gọi service, không tự sửa tồn kho/đơn/thanh toán.

**`InventoryService`** — điểm duy nhất thay đổi tồn kho 3 lớp, mọi thao tác
trong `DB::transaction` + `lockForUpdate` trên dòng `inventory`:
`importStock` (nhập, tăng on_hand, tạo dòng nếu chưa có), `adjustStock`
(điều chỉnh delta, không xuống dưới reserved), `reserve` (giữ chỗ, tăng
reserved, thiếu khả dụng thì throw `DomainException`), `release` (giải
phóng, không âm), `fulfill` (xuất kho, giảm cả on_hand và reserved).
Mỗi biến động ghi một dòng `inventory_transactions`
(`IMPORT`/`ADJUSTMENT`/`ORDER_RESERVED`/`ORDER_RELEASED`/`ORDER_FULFILLED`)
kèm `reference_type`/`reference_id`.

**`OrderService`** — vòng đời đơn hàng, tiền tính BCMath trên chuỗi decimal:
`placeOrder` (một transaction: khoá biến thể theo id tăng dần chống
deadlock → snapshot tên/SKU/màu/size/giá/ảnh → giữ tồn qua
`InventoryService` → địa chỉ snapshot → coupon kiểm tra hạn/giới hạn +
ghi `coupon_usages` + tăng `used_count` → tạo `payments` pending → lịch
sử trạng thái; thiếu tồn/vượt giới hạn mã thì rollback toàn bộ, không có
đơn dở dang), `confirmOrder`, `startProcessing`, `markPaid`, `markShipped`
(tạo/cập nhật shipment), `markDelivered` (fulfill tồn đúng một lần),
`completeOrder` (không fulfill lần hai), `cancelOrder` (giải phóng giữ
chỗ đúng một lần — hủy lần hai throw; hoàn lượt coupon; đơn đã thanh toán
chuyển `refund_pending`). Mã đơn dạng `VDN-YYYYMMDD-XXXXXX`, unique ở DB.

**`PaymentService`** — ghi giao dịch cổng thanh toán idempotent:
`recordGatewayTransaction` kiểm tra trùng `(gateway, gateway_transaction_id)`
trước và bắt `QueryException` unique khi webhook song song, nên gửi lại
cùng giao dịch chỉ có một `payment_transactions`, không cộng tiền hai lần.
Số tiền `success` phải khớp `payments.amount`; thành công thì cập nhật
`payments.status = paid` + `orders.payment_status = paid` + lịch sử;
payload lưu trữ được lọc khóa dữ liệu thẻ (`card_number`, `cvv`…).
Chưa tích hợp cổng thanh toán thật — service là nền cho webhook sau này.

Chưa có service cho giỏ hàng/catalog/xác thực: giỏ hàng hiện thao tác qua
model (`CartItem::updateOrCreate` theo `(cart_id, product_variant_id)`),
storefront Blade vẫn là prototype mock data + localStorage, chưa nối
database/API thật.
