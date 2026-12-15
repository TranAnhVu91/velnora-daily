# E. Quan hệ giữa các bảng — VELNORA DAILY

## E.1. Nguyên tắc onDelete

- **RESTRICT** bảo vệ lịch sử/chứng từ: không xoá cứng được bản ghi cha khi còn
  con (tồn kho, thanh toán, hoàn tiền, vận đơn, lượt dùng mã).
- **CASCADE** chỉ cho bảng trung gian và dữ liệu phụ thuộc thật (dòng giỏ,
  dòng đơn, ảnh, lịch sử thuộc đơn/vận đơn, dòng gán RBAC).
- **SET NULL** khi bản ghi con phải sống tiếp độc lập hoặc đã có snapshot
  (đơn của khách vãng lai/xoá tài khoản, dòng đơn khi catalog bị gỡ, người
  thao tác trong audit).
- Soft delete không kích hoạt onDelete; các hành vi dưới đây áp dụng khi xoá
  cứng (purge) và là lưới an toàn cuối cùng.

## E.2. Bảng tổng hợp 68 quan hệ khóa ngoại

| # | Bảng cha | Bảng con | Quan hệ | FK ở bảng con | onDelete | Lý do |
|---:|---|---|---|---|---|---|
| 1 | `users` | `customer_profiles` | 1-1 | `user_id` | CASCADE | Hồ sơ phụ thuộc tài khoản |
| 2 | `users` | `customer_addresses` | 1-n | `user_id` | CASCADE | Sổ địa chỉ phụ thuộc tài khoản |
| 3 | `sizes` | `customer_profiles` | 1-n | `preferred_size_id` | SET NULL | Size ưa thích, mất size không mất hồ sơ |
| 4 | `categories` | `categories` | 1-n (tự tham chiếu) | `parent_id` | SET NULL | Xoá danh mục cha thì con thành danh mục gốc, không xoá dây chuyền |
| 5 | `brands` | `products` | 1-n | `brand_id` | SET NULL | Sản phẩm vẫn bán được khi gỡ thương hiệu |
| 6 | `products` | `product_categories` | 1-n | `product_id` | CASCADE | Bảng trung gian |
| 7 | `categories` | `product_categories` | 1-n | `category_id` | CASCADE | Bảng trung gian |
| 8 | `collections` | `collection_products` | 1-n | `collection_id` | CASCADE | Bảng trung gian |
| 9 | `products` | `collection_products` | 1-n | `product_id` | CASCADE | Bảng trung gian |
| 10 | `products` | `product_images` | 1-n | `product_id` | CASCADE | Ảnh phụ thuộc sản phẩm |
| 11 | `colors` | `product_images` | 1-n | `color_id` | SET NULL | Ảnh vẫn giữ khi gỡ màu |
| 12 | `products` | `product_variants` | 1-n | `product_id` | CASCADE | Biến thể phụ thuộc sản phẩm; nhưng FK RESTRICT phía dưới chặn xoá cứng khi đã có tồn/đơn |
| 13 | `colors` | `product_variants` | 1-n | `color_id` | SET NULL | Giữ biến thể/SKU khi gỡ màu |
| 14 | `sizes` | `product_variants` | 1-n | `size_id` | SET NULL | Giữ biến thể/SKU khi gỡ size |
| 15 | `product_variants` | `inventory` | 1-n | `product_variant_id` | RESTRICT | Bảo vệ tồn kho, không xoá biến thể còn tồn |
| 16 | `warehouses` | `inventory` | 1-n | `warehouse_id` | RESTRICT | Bảo vệ tồn kho theo kho |
| 17 | `inventory` | `inventory_transactions` | 1-n | `inventory_id` | SET NULL | Sổ cái giữ nguyên kể cả khi dòng tồn bị dọn |
| 18 | `warehouses` | `inventory_transactions` | 1-n | `warehouse_id` | RESTRICT | Truy vết kho trong sổ cái |
| 19 | `product_variants` | `inventory_transactions` | 1-n | `product_variant_id` | RESTRICT | Truy vết biến thể trong sổ cái |
| 20 | `orders` | `inventory_transactions` | 1-n | `order_id` | SET NULL | Giữ sổ cái khi đơn bị dọn (đơn không xoá cứng trong vận hành) |
| 21 | `users` | `inventory_transactions` | 1-n | `created_by` | SET NULL | Người thao tác |
| 22 | `users` | `carts` | 1-n | `user_id` | SET NULL | Giỏ khách vãng lai có user_id NULL |
| 23 | `orders` | `carts` | 1-n | `converted_order_id` | SET NULL | Giỏ đã chuyển thành đơn |
| 24 | `carts` | `cart_items` | 1-n | `cart_id` | CASCADE | Dòng giỏ phụ thuộc giỏ |
| 25 | `product_variants` | `cart_items` | 1-n | `product_variant_id` | CASCADE | Biến thể ngừng bán thì gỡ khỏi giỏ |
| 26 | `users` | `wishlists` | 1-1 | `user_id` | CASCADE | Wishlist phụ thuộc tài khoản |
| 27 | `wishlists` | `wishlist_items` | 1-n | `wishlist_id` | CASCADE |  |
| 28 | `products` | `wishlist_items` | 1-n | `product_id` | CASCADE |  |
| 29 | `product_variants` | `wishlist_items` | 1-n | `product_variant_id` | SET NULL | Giữ sản phẩm yêu thích khi biến thể bị gỡ |
| 30 | `users` | `orders` | 1-n | `user_id` | SET NULL | Đơn khách vãng lai; giữ lịch sử đơn khi xoá tài khoản |
| 31 | `coupons` | `orders` | 1-n | `coupon_id` | SET NULL | Snapshot coupon_code giữ lại |
| 32 | `payment_methods` | `orders` | 1-n | `payment_method_id` | SET NULL | Snapshot payment_method_code giữ lại |
| 33 | `shipping_methods` | `orders` | 1-n | `shipping_method_id` | SET NULL | Snapshot shipping_method_name giữ lại |
| 34 | `orders` | `order_items` | 1-n | `order_id` | CASCADE | Dòng đơn phụ thuộc đơn (đơn không xoá cứng trong vận hành) |
| 35 | `products` | `order_items` | 1-n | `product_id` | SET NULL | Snapshot tên/SKU/giá giữ lịch sử |
| 36 | `product_variants` | `order_items` | 1-n | `product_variant_id` | SET NULL | Snapshot màu/size/giá giữ lịch sử |
| 37 | `orders` | `order_addresses` | 1-n | `order_id` | CASCADE | Địa chỉ snapshot phụ thuộc đơn |
| 38 | `orders` | `order_status_histories` | 1-n | `order_id` | CASCADE | Lịch sử phụ thuộc đơn |
| 39 | `users` | `order_status_histories` | 1-n | `changed_by` | SET NULL | Người chuyển trạng thái |
| 40 | `orders` | `order_notes` | 1-n | `order_id` | CASCADE |  |
| 41 | `users` | `order_notes` | 1-n | `user_id` | SET NULL | Người viết ghi chú |
| 42 | `orders` | `payments` | 1-n | `order_id` | RESTRICT | Chứng từ thanh toán, không xoá đơn còn payment |
| 43 | `payment_methods` | `payments` | 1-n | `payment_method_id` | RESTRICT | Bảo vệ lịch sử thanh toán |
| 44 | `payments` | `payment_transactions` | 1-n | `payment_id` | RESTRICT | Sổ giao dịch append-only |
| 45 | `payments` | `refunds` | 1-n | `payment_id` | RESTRICT |  |
| 46 | `orders` | `refunds` | 1-n | `order_id` | RESTRICT |  |
| 47 | `users` | `refunds` | 1-n | `processed_by` | SET NULL | Nhân viên xử lý hoàn tiền |
| 48 | `orders` | `shipments` | 1-n | `order_id` | RESTRICT | Bảo vệ lịch sử giao hàng |
| 49 | `shipping_methods` | `shipments` | 1-n | `shipping_method_id` | RESTRICT |  |
| 50 | `warehouses` | `shipments` | 1-n | `warehouse_id` | SET NULL | Kho xuất |
| 51 | `shipments` | `shipment_histories` | 1-n | `shipment_id` | CASCADE | Lịch sử phụ thuộc vận đơn |
| 52 | `coupons` | `coupon_usages` | 1-n | `coupon_id` | RESTRICT | Đối soát lượt dùng mã |
| 53 | `orders` | `coupon_usages` | 1-n | `order_id` | RESTRICT |  |
| 54 | `users` | `coupon_usages` | 1-n | `user_id` | SET NULL | Đếm giới hạn theo user |
| 55 | `products` | `product_promotions` | 1-n | `product_id` | CASCADE | Khuyến mãi phụ thuộc sản phẩm |
| 56 | `product_variants` | `product_promotions` | 1-n | `product_variant_id` | CASCADE | Khuyến mãi riêng biến thể |
| 57 | `roles` | `model_has_roles` | 1-n | `role_id` | CASCADE | Bảng gán RBAC; phía model đa hình không FK |
| 58 | `permissions` | `model_has_permissions` | 1-n | `permission_id` | CASCADE | Bảng gán RBAC; phía model đa hình không FK |
| 59 | `roles` | `role_has_permissions` | 1-n | `role_id` | CASCADE |  |
| 60 | `permissions` | `role_has_permissions` | 1-n | `permission_id` | CASCADE |  |
| 61 | `products` | `product_reviews` | 1-n | `product_id` | CASCADE | Đánh giá phụ thuộc sản phẩm |
| 62 | `users` | `product_reviews` | 1-n | `user_id` | SET NULL | Giữ đánh giá ẩn danh |
| 63 | `orders` | `product_reviews` | 1-n | `order_id` | SET NULL | Bằng chứng đã mua |
| 64 | `order_items` | `product_reviews` | 1-n | `order_item_id` | SET NULL | Mỗi dòng đơn một đánh giá |
| 65 | `product_reviews` | `product_review_images` | 1-n | `product_review_id` | CASCADE | Ảnh phụ thuộc đánh giá |
| 66 | `users` | `pages` | 1-n | `created_by` | SET NULL | Người tạo trang |
| 67 | `users` | `settings` | 1-n | `updated_by` | SET NULL | Người sửa cấu hình |
| 68 | `users` | `activity_logs` | 1-n | `actor_id` | SET NULL | Giữ audit khi xoá tài khoản |

## E.3. Quan hệ nhiều-nhiều (qua bảng trung gian)

| Bảng A | Bảng B | Bảng trung gian |
|---|---|---|
| `products` | `categories` | `product_categories` |
| `products` | `collections` | `collection_products` |
| `roles` | `permissions` | `role_has_permissions` |
| `users (model đa hình)` | `roles` | `model_has_roles` |
| `users (model đa hình)` | `permissions` | `model_has_permissions` |

## E.4. Quan hệ đa hình (không FK vật lý)

| Bảng | Cột đa hình | Trỏ tới | Trách nhiệm của ứng dụng |
|---|---|---|---|
| `model_has_roles` | `model_type`, `model_id` | Thường là `users` | Dọn dòng gán khi xoá user; kiểm tra model tồn tại khi gán |
| `model_has_permissions` | `model_type`, `model_id` | Thường là `users` | Tương tự |
| `activity_logs` | `subject_type`, `subject_id` | Mọi model được audit | Chỉ để truy vết, không join bắt buộc |
| `inventory_transactions` | `reference_type`, `reference_id` | Đơn/phiếu nhập/kiểm kê | Truy vết chứng từ nguồn |

## E.5. Chuỗi quan hệ nghiệp vụ quan trọng

- **Đặt hàng:** `users/guest → carts → cart_items → orders → order_items`
  (+ `order_addresses`, `order_status_histories`); tồn giữ chỗ qua
  `inventory` + dòng `reserve` trong `inventory_transactions`.
- **Thanh toán:** `orders → payments → payment_transactions`; hoàn tiền
  `payments → refunds`; mã giảm `coupons → coupon_usages → orders`.
- **Giao hàng:** `orders → shipments → shipment_histories`; xuất kho giảm
  `inventory.quantity_on_hand` và `quantity_reserved` cùng lúc.
- **Catalog:** `categories/brands/collections → products → product_variants
  → inventory`; ảnh theo `products` và `colors`.
