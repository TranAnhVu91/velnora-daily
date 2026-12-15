# Seeders, Factories & Kiểm thử — VELNORA DAILY

Tài liệu này gồm 8 mục A–H: tổng quan, seeders theo module, dữ liệu mẫu
chi tiết, factories, số lượng kiểm chứng thực tế, idempotent/guard
production, kiểm thử tự động và giới hạn còn lại.

## A. Tổng quan và nguyên tắc

Dữ liệu mẫu seed vào MySQL dev (`fashion_store`) phục vụ phát triển và
kiểm chứng tầng database/service. Sau `migrate:fresh --seed` trên DB dev
sạch, số lượng chính xác là:

- **1 Super Admin** `admin@example.com` + **20 khách** tiếng Việt
  (không còn tài khoản nhân sự mẫu thừa như bản trước; 7 roles /
  23 permissions vẫn đầy đủ).
- **10 danh mục, 3 thương hiệu, 10 màu, 5 size, 4 bộ sưu tập thương hiệu,
  30 sản phẩm** (204 biến thể, 120 ảnh), 1 kho chính.
- **10 đơn** `ORD-202612-0001..0010`, **4 phương thức thanh toán,
  3 phương thức vận chuyển, 5 mã giảm giá** (`WELCOME10`, `NEWUSER50`,
  `FASHION15`, `SUMMER20`, `FREESHIP` — thay bộ mã cũ
  `VELNORA10`/`WELCOME15`/`VELNORA200K` ở tầng database; mã `VELNORA10`
  trong prototype storefront localStorage chưa nối backend nên chưa đổi),
  **4 banner, 5 trang**, 24 đánh giá, 6 giỏ hàng, 10 wishlist,
  10 newsletter.

Nguyên tắc:

- **Idempotent**: `php artisan db:seed` lần hai không tạo thêm, không
  trùng và không ghi đè giao dịch (đơn/thanh toán/tồn kho/sổ cái) hay
  mật khẩu admin. Dùng `firstOrCreate`/`updateOrCreate` theo khóa tự
  nhiên (email/slug/code/SKU/order_number), `syncWithoutDetaching` cho
  quan hệ nhiều-nhiều, kiểm tra tồn tại trước khi nhập kho/tạo đơn.
- **Guard production**: mọi seeder mẫu chặn chạy khi
  `APP_ENV=production`, trừ khi đặt cờ xác nhận rõ ràng
  `SEED_ALLOW_PRODUCTION=true` (mục F). Seeder không bao giờ tự
  `truncate` hay `migrate:fresh`.
- **Qua services**: tồn kho nhập/điều chỉnh/trả hàng qua
  `InventoryService`, đơn hàng qua `OrderService`, giao dịch cổng qua
  `PaymentService` để snapshot/giữ tồn/lịch sử nhất quán.
- **Không secret thật**: mật khẩu seed lấy từ env (mục F), thanh toán/
  vận chuyển là dự kiến chưa tích hợp thật, không lưu dữ liệu thẻ,
  chính sách ghi dự thảo/chờ phê duyệt.
- **Ảnh asset thật**: mọi `image_path`/`logo_path` trỏ tới file có sẵn
  trong `public/assets/` (kiểm chứng bằng test). Vì ảnh nằm thẳng trong
  `public/` nên **không cần** `php artisan storage:link`; chỉ chạy lệnh
  đó khi sau này có file upload lưu ở `storage/app/public` và cần
  symlink `public/storage`.

```sh
php artisan migrate:fresh --seed   # tạo lại DB dev sạch + seed (chỉ dev)
php artisan db:seed                # seed lại, idempotent
```

## B. Seeders theo module và cách chạy từng seeder

`DatabaseSeeder` gọi các seeder theo đúng thứ tự phụ thuộc khóa ngoại.
Mỗi seeder chạy lẻ được bằng `php artisan db:seed --class=<TênSeeder>`
nhưng phải tôn trọng điều kiện tiên quyết ở cột cuối (seeder thiếu dữ
liệu nền sẽ báo lỗi rõ ràng thay vì tạo FK sai). `UserSeeder` và
`PageBannerNewsletterSeeder` là wrapper giữ tương thích tên cũ.

| # | Seeder | Nội dung | Cần chạy trước |
|---|---|---|---|
| 1 | `RolePermissionSeeder` | 23 permission, 7 role (Super Admin, Admin, Product Manager, Order Manager, Inventory Manager, Customer Support, Customer) | — |
| 2 | `AdminSeeder` | Đúng 1 Super Admin `admin@example.com` | RolePermission |
| 3 | `CustomerSeeder` | Đúng 20 khách: profile, địa chỉ (8 khách có 2 địa chỉ), đúng 1 địa chỉ mặc định/khách | RolePermission |
| 4 | `CategorySeeder` | Đúng 10 danh mục, cha–con: Áo nữ ⊃ Áo sơ mi/Áo kiểu, Váy ⊃ Chân váy, Quần nữ ⊃ Quần jeans | — |
| 5 | `BrandSeeder` | VELNORA DAILY + Atelier An Nhiên + Maison Thanh (2 thương hiệu hư cấu) | — |
| 6 | `ColorSeeder` | Đúng 10 màu Ivory `#F7F4EF`, Beige `#E5DDD2`, Taupe `#B6A697`, Black `#171717`, White, Brown, Grey, Navy, Cream, Olive | — |
| 7 | `SizeSeeder` | XS/S/M/L/XL | — |
| 8 | `CollectionSeeder` | Everyday Essentials, Minimalist Office, Casual Elegance, Timeless Collection (tự chuyển đổi 5 collections seed cũ: ánh xạ pivot, gỡ Bộ Sưu Tập Mới) | — |
| 9 | `WarehouseSeeder` | 1 kho chính `KHO-CHINH` (địa chỉ mẫu chờ xác nhận) | — |
| 10 | `PaymentShippingSeeder` | 4 thanh toán (COD/chuyển khoản/thẻ/cổng trực tuyến) + 3 vận chuyển (tiêu chuẩn/nhanh/tiết kiệm), description ghi dự kiến chưa tích hợp thật | — |
| 11 | `CouponSeeder` | Đúng 5 mã ở mục A; `used_count`/thời hạn không ghi đè khi seed lại | — |
| 12 | `ProductSeeder` | 30 sản phẩm, pivot danh mục/bộ sưu tập, 3–5 ảnh/sản phẩm, 4–12 biến thể/sản phẩm, khuyến mãi cho sản phẩm giảm giá | Category, Brand, Color, Size, Collection |
| 13 | `InventorySeeder` | Tồn từng biến thể × kho qua `InventoryService`: cao/thấp/hết/điều chỉnh kiểm kê | Warehouse, Product |
| 14 | `BannerSeeder` | Đúng 4 banner: New Arrivals, Timeless Collection, Summer Essentials, Best Sellers | — |
| 15 | `PageSeeder` | Đúng 5 trang: giới thiệu, vận chuyển, đổi trả, bảo mật, điều khoản (dự thảo/chờ phê duyệt) | — |
| 16 | `NewsletterSeeder` | 10 email duy nhất (1 đã hủy đăng ký) | — |
| 17 | `SettingSeeder` | 6 cấu hình công khai, không bí mật | — |
| 18 | `OrderSeeder` | Đúng 10 đơn qua services (mục C), kèm vận đơn/thanh toán/trả hàng nhập lại kho | Admin, Customer, Product, Inventory, PaymentShipping, Coupon |
| 19 | `CartSeeder` | 6 giỏ hàng khách, 1–3 biến thể/giỏ | Customer, Product |
| 20 | `WishlistSeeder` | 10 wishlist, 3 sản phẩm/khách | Customer, Product |
| 21 | `ProductReviewSeeder` | 24 đánh giá, verified từ đơn đã giao | Customer, Product, Order |

Ví dụ chạy từng phần:

```sh
php artisan db:seed --class=RolePermissionSeeder
php artisan db:seed --class=CouponSeeder
php artisan db:seed --class=ProductSeeder     # sau các seeder danh mục/màu/size/...
php artisan db:seed --class=InventorySeeder   # sau ProductSeeder
php artisan db:seed --class=OrderSeeder       # sau Inventory + Coupon + PaymentShipping
```

Mỗi seeder bọc phần ghi dữ liệu liên quan trong transaction (đơn hàng
dùng transaction của services cho từng chuyển trạng thái).

## C. Dữ liệu mẫu chi tiết

### C.1. Tài khoản

- Admin: `admin@example.com`, role Super Admin (toàn quyền). Mật khẩu
  từ `SEED_ADMIN_PASSWORD` (mục F), hash khi lưu, seed lại không ghi đè.
- 20 khách `khach01@example.com` … `khach20@example.com`, tên tiếng
  Việt, email/phone duy nhất, mật khẩu mẫu từ `SEED_CUSTOMER_PASSWORD`,
  profile (ngày sinh, giới tính, preferences), địa chỉ Việt Nam;
  8 khách đầu có thêm địa chỉ công ty.

### C.2. Catalog

- 30 sản phẩm nữ tiếng Việt Minimalist Luxury: mô tả ngắn/dài, chất
  liệu, bảo quản, giá VND nguyên (DECIMAL), `compare_at_price > price`
  khi giảm giá (12 sản phẩm, kèm `product_promotions`), danh mục chính
  qua pivot (+ danh mục cha), bộ sưu tập qua pivot (mỗi collection
  10–16 sản phẩm published/bộ sưu tập).
- Trạng thái mẫu: mới (6 sản phẩm `published_at` 10–12/12/2026 —
  New Arrivals lấy theo ngày xuất bản, không theo bộ sưu tập), nổi bật/bán chạy (8 sản phẩm `is_featured` — schema
  không có cột bestseller riêng), giảm giá (12), chưa xuất bản
  (2 sản phẩm `draft`, `published_at = null`), hết hàng (túi tote
  `AAN-P28` tồn 0 ở mọi biến thể, status vẫn `active` — không dùng
  status thay tồn).
- Ảnh: 3–5 ảnh/sản phẩm từ `public/assets`, đúng 1 ảnh chính, alt
  tiếng Việt, `sort_order` tăng dần.
- Biến thể: 4–12/sản phẩm, SKU `[MÃ SP]-[MÃ MÀU]-[SIZE]`
  (ví dụ `VDN-P01-BEI-M`), không trùng tổ hợp màu/size, giá riêng theo
  size (XS −10.000₫, XL +20.000₫).

### C.3. Tồn kho và sổ cái

Mỗi biến thể có 1 dòng `inventory` tại kho chính (204 dòng):
`quantity_available = quantity_on_hand - quantity_reserved` (cột
generated), không âm. Phân bố có tồn cao (≥20), tồn thấp (1–2), hết
hàng (26 dòng on_hand = 0) và giữ chỗ (11 dòng, tổng reserved = 11 do
đơn chưa giao). Sổ cái `inventory_transactions` (264 dòng) gồm
`IMPORT` 204, `ADJUSTMENT` 36 (kiểm kê, gồm đưa sản phẩm hết hàng về
0), `ORDER_RESERVED` 17, `ORDER_RELEASED` 1 (đơn hủy),
`ORDER_FULFILLED` 5 (đơn đã giao), `RETURN` 1 (khách đổi size nhập lại
kho qua `InventoryService::returnStock`). Quy ước sổ cái:
`quantity_before/after` là tồn khả dụng, `quantity_change = after -
before` (fulfill = 0 vì available không đổi); test chạy lại toàn bộ
sổ cái và đối chiếu số dư cuối với `quantity_available`.

### C.4. Đơn hàng, thanh toán, vận chuyển

10 đơn `ORD-202612-0001..0010`, mỗi đơn 1–5 dòng snapshot đầy đủ
(tên/SKU/màu/size/ảnh/giá), địa chỉ giao snapshot (+ địa chỉ thanh toán
cho đơn chuyển khoản/thẻ/cổng), lịch sử trạng thái hợp lý, tổng
`grand_total = subtotal - discount_total + shipping_fee + tax_total`
(thuế 0 — giá mẫu coi như đã gồm thuế, chờ chốt chính sách):

| Đơn | Trạng thái | Thanh toán | Ghi chú |
|---|---|---|---|
| 0001 | pending | COD chờ | `WELCOME10` −10% |
| 0002 | pending | chuyển khoản chờ (tx pending) | giao tiết kiệm |
| 0003 | confirmed | cổng trực tuyến đang xử lý (tx processing) | `FASHION15` −15% (chạm trần 400.000₫), giao nhanh |
| 0004 | confirmed | thẻ thất bại (tx failed) | `NEWUSER50` −50.000₫, chờ thanh toán lại |
| 0005 | processing | chuyển khoản đã thanh toán (tx success) | vận đơn pending |
| 0006 | processing | COD chờ | `SUMMER20` −20% (chạm trần 500.000₫), vận đơn pending |
| 0007 | shipping | COD thu khi giao (`cod_amount` = tổng đơn) | `FREESHIP` giảm đúng phí giao 35.000₫ |
| 0008 | delivered | COD đã thu khi giao (tx success) | 3 dòng hàng, fulfill tồn, 1 hàng trả nhập lại kho |
| 0009 | delivered | cổng trực tuyến đã thanh toán (tx success) | giao nhanh, `delivered_at` đầy đủ |
| 0010 | cancelled | đã hủy | giải phóng giữ chỗ, không vận đơn, không giao thành công |

`payments` đủ trạng thái chờ (`pending`)/thành công (`paid`)/thất bại
(`failed`)/đang xử lý (`processing`)/hủy (`cancelled`);
`payment_transactions` đủ `pending`/`success`/`failed`/`processing`,
amount khớp payment/đơn, VND, reference `(gateway,
gateway_transaction_id)` duy nhất, payload không chứa dữ liệu thẻ.
`shipments` 5 vận đơn (2 pending, 1 shipped, 2 delivered), tracking
duy nhất, `shipment_histories` khớp trạng thái cuối. Mã giảm giá:
5 usages (mỗi mã đúng 1 lần), không vượt giới hạn tổng/khách, dùng
trong thời hạn, `discount_amount` khớp `discount_total` của đơn.
`OrderService` hỗ trợ `discount_type = free_shipping`: khoản giảm
bằng phí giao (tối đa `max_discount_amount` nếu có).

### C.5. Đánh giá, giỏ hàng, wishlist, nội dung

- 24 đánh giá tiếng Việt rating 1–5: 20 `approved` (tích cực + trung
  lập rating 3), 4 `pending` chờ kiểm duyệt (gồm rating 1–2). Verified
  (5) chỉ gắn `order_item` của đúng khách từ 2 đơn đã giao; còn lại
  không verified, không trùng cặp khách–sản phẩm. 8 ảnh đánh giá từ
  asset thật.
- 6 giỏ hàng (13 dòng) và 10 wishlist (30 dòng): không trùng biến thể,
  `unit_price`/product khớp biến thể.
- 4 banner, 5 trang (chính sách dự thảo/chờ phê duyệt), 10 newsletter,
  6 settings công khai.

## D. Factories

42 factory cho **mọi model có trait `HasFactory`** (2 model pivot
`ProductCategory`/`CollectionProduct` không có trait nên không có
factory): User, CustomerProfile, CustomerAddress, Role, Permission,
Category, Brand, Color, Size, Collection, Product, ProductVariant,
ProductImage, Warehouse, Inventory, InventoryTransaction, Cart,
CartItem, Wishlist, WishlistItem, Coupon, PaymentMethod,
ShippingMethod, Order, OrderItem, OrderAddress, OrderStatusHistory,
OrderNote, Payment, PaymentTransaction, Refund, Shipment,
ShipmentHistory, CouponUsage, ProductPromotion, ProductReview,
ProductReviewImage, Banner, Page, Newsletter, Setting, ActivityLog.

Đặc điểm:

- SKU/slug/email/code sinh kèm hậu tố ngẫu nhiên nên tạo nhiều không
  trùng; quan hệ mặc định tự tạo model cha hợp lệ (không FK sai).
- Đồng bộ nhất quán: `OrderItem` tự lấy snapshot/giá từ biến thể,
  `WishlistItem.product_id` khớp biến thể, `Payment.amount` lấy
  `grand_total` của đơn, `PaymentTransaction.amount` lấy amount của
  payment, `Refund` khớp payment/đơn, `CouponUsage.user_id` khớp chủ
  đơn, `Inventory` refresh cột generated `quantity_available`.
- State tiêu biểu: `User::factory()->admin()/customer()/unverified()`,
  `Product::factory()->draft()/featured()/onSale()`,
  `Coupon::factory()->fixedAmount()/freeShipping()/expired()`,
  `Order::factory()->confirmed()/processing()/shipping()/delivered()/
  cancelled()/paid()/guest()`, `Payment::factory()->paid()/failed()/
  processing()`, `Shipment::factory()->shipped()/delivered()`,
  `Inventory::factory()->outOfStock()/lowStock()/highStock()/
  fullyReserved()`, `ProductReview::factory()->pending()/
  verifiedPurchase()` (tự tạo đơn đã giao + order_item của đúng
  khách/sản phẩm), `InventoryTransaction::factory()->adjustment()/
  reserved()/fulfilled()/returned()`.

```php
$product = Product::factory()->onSale()->create();
$order = Order::factory()->delivered()->create();
$review = ProductReview::factory()->verifiedPurchase()->create();
```

## E. Số lượng kiểm chứng thực tế và truy vấn kiểm tra

Đếm trực tiếp trên DB dev `fashion_store` sau `migrate:fresh --seed`
(chạy `db:seed` lần hai giữ nguyên mọi số dưới đây):

| Bảng | Số dòng | Bảng | Số dòng |
|---|---:|---|---:|
| users | 21 | products | 30 |
| customer_profiles / addresses | 20 / 28 | product_variants | 204 |
| roles / permissions | 7 / 23 | product_images | 120 |
| model_has_roles | 21 | product_categories | 42 |
| role_has_permissions | 72 | collection_products | 59 |
| categories | 10 | product_promotions | 12 |
| brands | 3 | warehouses / inventory | 1 / 204 |
| colors / sizes | 10 / 5 | inventory_transactions | 264 |
| collections | 5 | orders / order_items | 10 / 17 |
| coupons / coupon_usages | 5 / 5 | order_addresses | 15 |
| payment_methods | 4 | order_status_histories / notes | 32 / 4 |
| shipping_methods | 3 | payments / payment_transactions | 10 / 6 |
| carts / cart_items | 6 / 13 | shipments / shipment_histories | 5 / 10 |
| wishlists / wishlist_items | 10 / 30 | product_reviews / images | 24 / 8 |
| banners / pages | 4 / 5 | newsletters / settings | 10 / 6 |
| refunds / activity_logs | 0 / 0 | | |

Truy vấn kiểm tra nhanh (MySQL):

```sql
-- Số lượng chính
SELECT (SELECT COUNT(*) FROM users) users,
       (SELECT COUNT(*) FROM products) products,
       (SELECT COUNT(*) FROM product_variants) variants,
       (SELECT COUNT(*) FROM orders) orders;

-- Phân bố trạng thái đơn / thanh toán
SELECT order_status, COUNT(*) FROM orders GROUP BY order_status;
SELECT status, COUNT(*) FROM payments GROUP BY status;

-- Tổng đơn phải khớp công thức
SELECT order_number FROM orders
WHERE grand_total <> subtotal - discount_total + shipping_fee + tax_total;

-- Tồn kho không âm, available đúng
SELECT COUNT(*) FROM inventory
WHERE quantity_available <> quantity_on_hand - quantity_reserved
   OR quantity_available < 0;

-- SKU/slug trùng (phải rỗng)
SELECT sku, COUNT(*) c FROM product_variants GROUP BY sku HAVING c > 1;
SELECT slug, COUNT(*) c FROM products GROUP BY slug HAVING c > 1;

-- Mã giảm giá và lượt dùng
SELECT code, discount_type, used_count, usage_limit FROM coupons;
```

## F. Idempotent, guard production và mật khẩu seed

- **Idempotent đã kiểm chứng thật**: sau `migrate:fresh --seed`, chạy
  `php artisan db:seed` lần hai trên DB dev — mọi bảng giữ nguyên số
  dòng, `used_count` của 5 mã vẫn 1, hash mật khẩu admin không đổi.
  Test tự động còn đổi mật khẩu admin rồi seed lại để khóa hành vi
  không ghi đè.
- **Guard production**: trait `Database\Seeders\Concerns\
  GuardsSampleData` được mọi seeder mẫu gọi ở đầu `run()`; khi
  `APP_ENV=production` seeder throw `RuntimeException` và không ghi gì,
  kể cả khi chạy lẻ `--class=...`. Chỉ khi người vận hành đặt rõ
  `SEED_ALLOW_PRODUCTION=true` mới seed được trên production (không
  đặt sẵn ở bất kỳ đâu). Seeder không tự truncate/migrate:fresh;
  `migrate:fresh` là lệnh thủ công chỉ dành cho dev/test.
- **Mật khẩu**: admin đọc `SEED_ADMIN_PASSWORD`, khách mẫu đọc
  `SEED_CUSTOMER_PASSWORD`; `.env.example` chứa placeholder dev
  (giá trị fallback khi env trống cũng là placeholder đó — chỉ dùng
  local, bắt buộc đổi/xóa tài khoản mẫu trước production). Mật khẩu
  luôn hash (bcrypt) khi lưu và không in ra log/báo cáo.

## G. Kiểm thử tự động

### G.1. Cấu hình: MySQL thật, database test riêng

Test chạy trên **MySQL thật** (không SQLite in-memory) trong database
riêng **`fashion_store_test`** nên dữ liệu seed dev ở `fashion_store`
không bị đụng tới: `phpunit.xml` đặt `DB_CONNECTION=mysql`,
`DB_DATABASE=fashion_store_test` (`force="true"`), host/user/password
kế thừa `.env` (không hardcode secret). Tạo DB test một lần bằng tài
khoản quản trị MySQL (xem `docs/database/README.md` mục K.2). Base
class `tests/Feature/Database/DatabaseTestCase.php` dùng
`RefreshDatabase` và guard fail cứng nếu database kết nối không phải
`fashion_store_test`.

### G.2. Danh sách test (tests/Feature/Database)

| File | Bao phủ |
|---|---|
| `SeederDataTest` (9) | Số lượng chính xác (1 admin + 20 khách, 10 danh mục, 3 thương hiệu, 10 màu + hex, 5 size, 5 collection, 30 sản phẩm, 10 đơn, 4/3 phương thức, 5 coupon, 4 banner, 5 trang); ảnh 3–5/sản phẩm + đúng 1 ảnh chính + file tồn tại trên đĩa; biến thể 4–12, SKU đúng dạng/duy nhất, slug tiếng Việt; FK mồ côi 45 quan hệ; tồn kho + chạy lại sổ cái khớp số dư; giá VND nguyên/compare > giá; tổng đơn/snapshot/payment/shipment/history nhất quán; coupon usages trong giới hạn/thời hạn; reviews verified đúng khách; cart/wishlist không trùng; seed lại idempotent + không ghi đè mật khẩu admin; guard production chặn cả DatabaseSeeder lẫn seeder lẻ; 42 factories tạo được + states + quan hệ nhất quán |
| `ProductVariantTest` (8) | Schema 55 bảng, cột giá/generated, biến thể màu/size SKU riêng, trùng SKU/tổ hợp bị chặn, CHECK tồn/giá |
| `CartTest` (4) | Gộp dòng cùng biến thể, giỏ gắn variant, unique `(cart, variant)` |
| `OrderInventoryTest` (9) | Snapshot + tổng đơn, giữ chỗ/hủy/fulfill đúng một lần, vượt tồn rollback, tồn không âm |
| `PaymentCouponTest` (6) | Webhook idempotent + lọc dữ liệu thẻ, trùng giao dịch/sai số tiền bị chặn, `WELCOME10` giảm 10% + usage, vượt giới hạn bị chặn, hủy đơn hoàn lượt coupon |
| `RbacReviewTest` (6) | Quyền theo role, Super Admin toàn quyền, RolePermissionSeeder idempotent, rating CHECK, 1 review/order_item |
| `StorefrontTest` (1) | `GET /` trả 200 chứa `VELNORA DAILY` |

### G.3. Cách chạy và kết quả thật

```sh
php artisan test                                        # toàn bộ
php artisan test tests/Feature/Database/SeederDataTest.php
php artisan test --filter=OrderInventoryTest
```

Kết quả chạy thật ngày 14/12/2026 trên MySQL 8.0.46,
DB `fashion_store_test` (sau khi seed DB dev và seed lại lần hai):

```text
Tests:    45 passed (4403 assertions)
Duration: ~25s
```

(43 test database + 2 test mặc định Laravel; riêng `SeederDataTest`
9 test / 4214 assertions vì đối chiếu từng dòng sổ cái/snapshot.)
Sau khi chạy test, DB dev `fashion_store` vẫn nguyên dữ liệu seed ở
mục E.

### G.4. Rollback migration và đồng thời (kiểm chứng shell)

Không đưa vào PHPUnit (tránh migrate phá cấu trúc giữa suite):

```sh
DB_DATABASE=fashion_store_test php artisan migrate:fresh --force   # 55 bảng
DB_DATABASE=fashion_store_test php artisan migrate:rollback --force
# -> rollback đủ 17 migration, còn 1 bảng migrations
DB_DATABASE=fashion_store_test php artisan migrate --force         # đủ 55 bảng
```

Tranh chấp tồn kho 2 process song song (tồn = 1, cùng đặt 1) đã kiểm
chứng bằng script ngoài `tests/` trên `fashion_store_test`: 3/3 lần
đúng một process thành công, process còn lại nhận `DomainException`,
không bán vượt tồn nhờ transaction + `lockForUpdate`.

## H. Giới hạn và việc còn lại

- Dữ liệu mẫu chỉ cho dev/test: tài khoản/mật khẩu placeholder, địa chỉ
  kho, phí giao/ngưỡng freeship, thời hạn coupon (đến 2027) và chính
  sách đều là mẫu/dự thảo chờ phê duyệt; xóa/đổi trước production.
  Số lượng chính xác ở mục A/E áp dụng sau `migrate:fresh --seed`
  trên DB sạch — seed chồng lên DB cũ có dữ liệu khác sẽ không tự xóa
  dữ liệu thừa (cố ý, tránh phá dữ liệu).
- Chưa có API/controller/auth nối storefront: giao diện vẫn prototype
  localStorage (kể cả mã `VELNORA10` phía frontend), chưa tích hợp cổng
  thanh toán/đơn vị vận chuyển thật, chưa gửi email thật. Khi nối API
  cần đồng bộ mã giảm giá frontend với bộ 5 mã ở database.
- Chưa test tải/hiệu năng (500–10.000 user); test phụ thuộc MySQL chạy
  sẵn + DB `fashion_store_test`, CI cần dựng MySQL 8 tương đương.
  `SeederDataTest` seed toàn bộ dữ liệu mẫu cho từng test nên suite
  chạy khoảng 25 giây.
- Ảnh mẫu dùng chung asset có sẵn trong `public/assets` (một ảnh xuất
  hiện ở nhiều sản phẩm); catalog thật cần ảnh riêng từng sản phẩm.
  Nếu chuyển ảnh sang `storage/app/public` thì chạy
  `php artisan storage:link` một lần trên mỗi môi trường.
