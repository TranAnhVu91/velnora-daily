# B. Kiến trúc database — VELNORA DAILY

## B.1. Nền tảng và quy ước chung

| Hạng mục | Quyết định |
|---|---|
| Hệ quản trị | MySQL 8, engine InnoDB (transaction, khóa ngoại, row lock) |
| Charset/collation | `utf8mb4` / `utf8mb4_unicode_ci` (tiếng Việt đầy đủ, so sánh không phân biệt hoa thường) |
| Khóa chính | `BIGINT UNSIGNED AUTO_INCREMENT` (`id`), trừ bảng trung gian/RBAC dùng khóa chính ghép |
| Tiền | `DECIMAL(14,2)`, đơn vị VND; không dùng FLOAT/DOUBLE cho tiền |
| Số lượng | `INT UNSIGNED` (delta sổ cái dùng `INT` có dấu) |
| Trạng thái | `VARCHAR(30)` string, không ENUM cứng |
| Thời gian | `created_at`/`updated_at` chuẩn Laravel; mốc nghiệp vụ riêng (`placed_at`, `paid_at`…) khi cần |
| File/ảnh | Chỉ lưu đường dẫn (`*_path`), file nằm ở storage/CDN |
| JSON | Chỉ cho cấu hình/payload linh hoạt (`settings.value`, `raw_payload`, `properties`), không thay quan hệ |
| Tên bảng/cột | snake_case, bảng số nhiều, khóa ngoại `<bảng_số_ít>_id` |

## B.2. Danh sách 47 bảng theo 13 module

| Module | Số bảng | Bảng |
|---|---:|---|
| 1. Identity & Customer | 3 | `users`, `customer_profiles`, `customer_addresses` |
| 2. Catalog Taxonomy | 3 | `categories`, `brands`, `collections` |
| 3. Product | 7 | `products`, `product_categories`, `collection_products`, `product_images`, `colors`, `sizes`, `product_variants` |
| 4. Inventory | 3 | `warehouses`, `inventory`, `inventory_transactions` |
| 5. Cart & Wishlist | 4 | `carts`, `cart_items`, `wishlists`, `wishlist_items` |
| 6. Order | 5 | `orders`, `order_items`, `order_addresses`, `order_status_histories`, `order_notes` |
| 7. Payment | 4 | `payment_methods`, `payments`, `payment_transactions`, `refunds` |
| 8. Shipping | 3 | `shipping_methods`, `shipments`, `shipment_histories` |
| 9. Promotion | 3 | `coupons`, `coupon_usages`, `product_promotions` |
| 10. RBAC | 5 | `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` |
| 11. Review | 2 | `product_reviews`, `product_review_images` |
| 12. Content | 3 | `banners`, `pages`, `newsletters` |
| 13. System & Audit | 2 | `settings`, `activity_logs` |
| **Tổng** | **47** | |

## B.3. Quyết định kiến trúc quan trọng

### B.3.1. Biến thể là đơn vị bán và trừ tồn
`products` giữ thông tin chung; `product_variants` (sản phẩm × màu × size, SKU
riêng) là thứ được thêm vào giỏ, đặt hàng và trừ tồn. Màu/size cho phép NULL
(sản phẩm không phân màu/freesize) nhưng UNIQUE tổ hợp vẫn chặt nhờ generated
column `color_key`/`size_key = COALESCE(color_id,0)` và
UNIQUE `(product_id, color_key, size_key)` — tránh bẫy NULL của MySQL.

### B.3.2. Không có `product_variant_attributes` ở MVP
Bảng thuộc tính động (EAV) bị **loại khỏi 47 bảng triển khai** vì:
- Thời trang MVP chỉ biến thiên theo **màu + size**; chất liệu, hướng dẫn bảo
  quản nằm ở `products.material`/`care_instructions` và đủ cho lọc/hiển thị.
- EAV làm truy vấn lọc, kiểm tra trùng biến thể và trừ tồn phức tạp, dễ sinh
  dữ liệu rác, khó đặt UNIQUE/CHECK.
- Cách mở rộng sau: nếu xuất hiện thuộc tính thật sự biến thiên theo biến thể
  (ví dụ độ dài, form dáng theo SKU), thêm bảng `attributes`,
  `attribute_values`, `product_variant_attributes` và mở rộng UNIQUE tổ hợp
  bằng cột khóa tổng hợp; hoặc thêm cột chuyên biệt nếu chỉ một thuộc tính.
  Dữ liệu hiện tại không phải di chuyển vì màu/size vẫn là cột riêng.

### B.3.3. Tồn kho 3 lớp + sổ cái
`inventory` giữ trạng thái hiện tại theo biến thể × kho với
`quantity_available` là **generated column** `on_hand − reserved` (ứng dụng
không ghi trực tiếp, không lệch số). `inventory_transactions` là sổ cái
append-only ghi mọi biến động kèm số dư sau biến động để đối soát và truy vết
theo đơn/chứng từ. Trừ/giữ tồn luôn trong transaction + `lockForUpdate`.

### B.3.4. Snapshot chứng từ, RESTRICT bảo vệ lịch sử
Đơn hàng chép snapshot (tên, SKU, màu, size, giá, địa chỉ, mã giảm, phương
thức) nên FK từ `order_items` về catalog là `SET NULL`: xoá catalog không phá
lịch sử. Ngược lại `payments`, `refunds`, `shipments`, `coupon_usages`,
`inventory` dùng `RESTRICT` để không ai xoá cứng được chứng từ/tồn đang có
liên kết. `CASCADE` chỉ dùng cho bảng trung gian và dữ liệu phụ thuộc thật
(dòng giỏ, ảnh, lịch sử thuộc về đơn/vận đơn…).

### B.3.5. Soft delete chọn lọc
- **Có soft delete (19 bảng):** `users`, `customer_addresses`, `categories`, `brands`, `collections`, `products`, `product_images`, `colors`, `sizes`, `product_variants`, `warehouses`, `carts`, `payment_methods`, `shipping_methods`, `coupons`, `product_reviews`, `banners`, `pages`, `newsletters`.
  Đây là dữ liệu danh mục/nội dung/tài khoản cần khôi phục được và ẩn khỏi
  storefront mà không phá liên kết.
- **Không soft delete (28 bảng):** `customer_profiles`, `product_categories`, `collection_products`, `inventory`, `inventory_transactions`, `cart_items`, `wishlists`, `wishlist_items`, `orders`, `order_items`, `order_addresses`, `order_status_histories`, `order_notes`, `payments`, `payment_transactions`, `refunds`, `shipments`, `shipment_histories`, `coupon_usages`, `product_promotions`, `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`, `product_review_images`, `settings`, `activity_logs`.
  Gồm chứng từ, sổ cái, lịch sử, audit và bảng trung gian — xoá/ẩn các dòng
  này sẽ phá đối soát; vòng đời của chúng đi qua trạng thái.
- Lưu ý UNIQUE + soft delete: slug/email/SKU/mã vẫn chiếm chỗ sau khi soft
  delete (MySQL không có partial unique index). Muốn tái sử dụng phải khôi
  phục bản ghi cũ hoặc purge có kiểm soát; xem mục F.

### B.3.6. RBAC tự triển khai tương đương Spatie, không cài package
`roles`, `permissions`, `model_has_roles`, `model_has_permissions`,
`role_has_permissions` giữ đúng tên bảng/cột và `guard_name` của
spatie/laravel-permission, nhưng **tự triển khai** thay vì cài package vì:
- MVP chỉ cần gán vai trò/quyền cơ bản cho nhân viên nội bộ; tự triển khai
  giảm phụ thuộc, tránh xung đột phiên bản Laravel 13 và giữ toàn quyền kiểm
  soát cache/quyền trong code dự án.
- Giữ tương thích cấu trúc để sau này nếu cần tính năng nâng cao của Spatie
  (cache, directive, team) thì chuyển sang package mà không đổi dữ liệu.
- Quan hệ đa hình `model_type`/`model_id` không có FK (giới hạn của morph);
  ứng dụng chịu trách nhiệm dọn dòng gán khi xoá model.

### B.3.7. Thanh toán trung lập cổng, idempotent
COD và chuyển khoản/QR dự kiến chưa tích hợp thật; schema không khóa cứng vào
một cổng. `payment_transactions` UNIQUE `(gateway, gateway_transaction_id)`
và `idempotency_key` đảm bảo webhook gửi lại, khách bấm hai lần, hay job chạy
lại đều không ghi trùng tiền. Secret của cổng để ở `.env`, không vào DB.

### B.3.8. Sẵn sàng mở rộng quy mô (giả định 10.000 user)
Chưa rõ 10.000 user là tổng hay đồng thời (xem A.6). Schema chuẩn bị sẵn:
index cho mọi truy vấn nóng (mục F), row lock hẹp theo dòng tồn thay vì khóa
bảng, generated column cho số khả dụng, sổ cái append-only dễ partition,
`activity_logs`/`inventory_transactions` có thể archive theo thời gian.
Nếu 10.000 đồng thời là thật, phần cần thêm nằm ở hạ tầng (cache, queue,
read replica, kiểm thử tải), không phải đổi cấu trúc bảng.

### B.3.9. Tìm kiếm tiếng Việt
`products.search_text` lưu chuỗi đã bỏ dấu do ứng dụng duy trì, FULLTEXT trên
`(name, description)` và `search_text` để tìm cả có dấu lẫn không dấu; chi
tiết collation/fulltext ở mục F.

## B.4. Sơ đồ phụ thuộc module (luồng dữ liệu)

```text
Identity ──► Cart/Wishlist ──► Order ──► Payment ──► Refund
Catalog ──► Product ──► Inventory ──► (giữ/xuất tồn theo Order)
                │           ▲
                └────► Promotion (coupon/promotion áp khi đặt Order)
Order ──► Shipping (shipment, tracking)
RBAC ──► bảo vệ mọi thao tác Admin;  Review gắn Product + Order
Content (banner/page/newsletter) + Settings phục vụ storefront
Activity Logs ghi audit xuyên module
```
