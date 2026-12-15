# D. Data dictionary — VELNORA DAILY (47 bảng)

## D.0. Trường chung (áp dụng mọi bảng, không lặp lại từng bảng)

| Trường | Kiểu | Null/Default | Quy tắc |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | NOT NULL, AUTO_INCREMENT | PK; bảng trung gian/RBAC dùng PK ghép ghi rõ ở từng bảng |
| `created_at` | TIMESTAMP | NULL | Laravel tự ghi |
| `updated_at` | TIMESTAMP | NULL | Laravel tự ghi; bảng trung gian/RBAC không có timestamps |
| `deleted_at` | TIMESTAMP | NULL | Chỉ bảng ghi "Soft delete: Có"; NULL = chưa xoá |

Quy ước đọc cột **Khóa/Ghi chú**: `FK→bảng.cột onDelete` xem chi tiết ở
`05-relationships.md`; UNIQUE/INDEX tổng hợp ở `06-index-performance.md`;
CHECK giá/tồn/rating/số lượng ghi ngay tại trường. Tiền `DECIMAL(14,2)` VND,
trạng thái là string theo tập giá trị ghi tại trường.

## 1. Identity & Customer

### `users`

- **Mục đích:** Tài khoản đăng nhập của khách hàng và nhân viên nội bộ; phân biệt bằng vai trò RBAC, không tách bảng admin.
- **PK:** `id` · **Soft delete:** Có (`deleted_at`) · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `name` | VARCHAR(255) | NOT NULL | Tên hiển thị |
| `email` | VARCHAR(255) | NOT NULL | UNIQUE; định danh đăng nhập, chuẩn hoá chữ thường ở tầng ứng dụng |
| `email_verified_at` | TIMESTAMP | NULL | Thời điểm xác thực email |
| `password` | VARCHAR(255) | NOT NULL | Hash (bcrypt/argon2), không bao giờ lưu mật khẩu gốc |
| `phone` | VARCHAR(20) | NULL | INDEX; không UNIQUE vì số có thể đổi/chia sẻ trong gia đình |
| `avatar_path` | VARCHAR(500) | NULL | Đường dẫn file, không lưu binary trong DB |
| `status` | VARCHAR(30) | NOT NULL DEFAULT 'active' | INDEX; active|inactive|banned — string, không ENUM cứng |
| `last_login_at` | TIMESTAMP | NULL | Phục vụ bảo mật/báo cáo |
| `remember_token` | VARCHAR(100) | NULL | Chuẩn Laravel |

### `customer_profiles`

- **Mục đích:** Hồ sơ mở rộng 1-1 của khách hàng, tách khỏi users để bảng xác thực gọn.
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `user_id` | BIGINT UNSIGNED | NOT NULL | FK→users.id CASCADE; UNIQUE (1-1) |
| `date_of_birth` | DATE | NULL | CHECK <= CURRENT_DATE thực thi ở ứng dụng (CHECK không dùng hàm động) |
| `gender` | VARCHAR(20) | NULL | female|male|other|prefer_not_to_say |
| `height_cm` | SMALLINT UNSIGNED | NULL | CHECK 50–250; hỗ trợ tư vấn size |
| `weight_kg` | DECIMAL(5,2) | NULL | CHECK 20–300; hỗ trợ tư vấn size |
| `preferred_size_id` | BIGINT UNSIGNED | NULL | FK→sizes.id SET NULL; size thường mặc |
| `marketing_opt_in` | BOOLEAN | NOT NULL DEFAULT 0 | Đồng ý nhận marketing, tách khỏi đăng ký newsletter |

### `customer_addresses`

- **Mục đích:** Sổ địa chỉ giao hàng của khách; đơn hàng snapshot riêng, không phụ thuộc bảng này.
- **PK:** `id` · **Soft delete:** Có (`deleted_at`) · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `user_id` | BIGINT UNSIGNED | NOT NULL | FK→users.id CASCADE; INDEX |
| `label` | VARCHAR(50) | NULL | Ví dụ: Nhà riêng, Công ty |
| `recipient_name` | VARCHAR(255) | NOT NULL |  |
| `recipient_phone` | VARCHAR(20) | NOT NULL |  |
| `province_code` | VARCHAR(20) | NULL | Mã tỉnh/thành theo đơn vị vận chuyển, chờ chốt nhà vận chuyển |
| `province_name` | VARCHAR(100) | NOT NULL | Lưu tên tại thời điểm nhập |
| `district_name` | VARCHAR(100) | NULL | Quận/huyện (tương thích dữ liệu cũ/sau sáp nhập hành chính) |
| `ward_name` | VARCHAR(100) | NULL | Phường/xã |
| `address_line` | VARCHAR(500) | NOT NULL | Số nhà, đường |
| `postal_code` | VARCHAR(20) | NULL |  |
| `is_default` | BOOLEAN | NOT NULL DEFAULT 0 | Ứng dụng đảm bảo tối đa 1 địa chỉ mặc định/user trong transaction |

## 2. Catalog Taxonomy

### `categories`

- **Mục đích:** Danh mục thời trang phân cấp (Áo khoác, Blazer, Váy, Áo len, Sơ mi, Chân váy, Quần, Set đồ…).
- **PK:** `id` · **Soft delete:** Có (`deleted_at`) · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `parent_id` | BIGINT UNSIGNED | NULL | FK→categories.id SET NULL; INDEX; chống vòng lặp ở ứng dụng |
| `name` | VARCHAR(255) | NOT NULL |  |
| `slug` | VARCHAR(255) | NOT NULL | UNIQUE; dùng cho URL |
| `description` | TEXT | NULL |  |
| `image_path` | VARCHAR(500) | NULL |  |
| `sort_order` | INT | NOT NULL DEFAULT 0 | INDEX cùng is_active |
| `is_active` | BOOLEAN | NOT NULL DEFAULT 1 | INDEX |
| `meta_title` | VARCHAR(255) | NULL | SEO |
| `meta_description` | VARCHAR(500) | NULL | SEO |

### `brands`

- **Mục đích:** Thương hiệu của sản phẩm (VELNORA DAILY và thương hiệu đối tác nếu có sau này).
- **PK:** `id` · **Soft delete:** Có (`deleted_at`) · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `name` | VARCHAR(255) | NOT NULL | UNIQUE |
| `slug` | VARCHAR(255) | NOT NULL | UNIQUE |
| `description` | TEXT | NULL |  |
| `logo_path` | VARCHAR(500) | NULL |  |
| `is_active` | BOOLEAN | NOT NULL DEFAULT 1 | INDEX |
| `sort_order` | INT | NOT NULL DEFAULT 0 |  |

### `collections`

- **Mục đích:** Bộ sưu tập editorial: Everyday Essentials, Minimalist Office, Casual Elegance, Timeless Collection.
- **PK:** `id` · **Soft delete:** Có (`deleted_at`) · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `name` | VARCHAR(255) | NOT NULL |  |
| `slug` | VARCHAR(255) | NOT NULL | UNIQUE |
| `name_vi` | VARCHAR(255) | NULL | Tên tiếng Việt hiển thị phụ |
| `description` | TEXT | NULL |  |
| `image_path` | VARCHAR(500) | NULL | Ảnh editorial |
| `starts_at` | TIMESTAMP | NULL | Bộ sưu tập theo mùa; NULL = không giới hạn |
| `ends_at` | TIMESTAMP | NULL | CHECK ends_at > starts_at khi cả hai có giá trị |
| `is_active` | BOOLEAN | NOT NULL DEFAULT 1 | INDEX cùng sort_order |
| `sort_order` | INT | NOT NULL DEFAULT 0 |  |
| `meta_title` | VARCHAR(255) | NULL | SEO |
| `meta_description` | VARCHAR(500) | NULL | SEO |

## 3. Product

### `products`

- **Mục đích:** Sản phẩm gốc (SPU): thông tin chung; giá/tồn bán thực tế nằm ở product_variants.
- **PK:** `id` · **Soft delete:** Có (`deleted_at`) · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `brand_id` | BIGINT UNSIGNED | NULL | FK→brands.id SET NULL; INDEX |
| `name` | VARCHAR(255) | NOT NULL | INDEX; thành phần FULLTEXT |
| `slug` | VARCHAR(255) | NOT NULL | UNIQUE |
| `sku` | VARCHAR(50) | NULL | UNIQUE; tiền tố sinh SKU biến thể |
| `short_description` | VARCHAR(500) | NULL |  |
| `description` | TEXT | NULL | FULLTEXT cùng name |
| `material` | VARCHAR(255) | NULL | Chất liệu ở cấp sản phẩm (lý do không cần product_variant_attributes ở MVP); INDEX lọc chất liệu |
| `care_instructions` | TEXT | NULL | Hướng dẫn bảo quản |
| `price` | DECIMAL(14,2) | NOT NULL DEFAULT 0 | CHECK >= 0; giá hiển thị/tham chiếu của sản phẩm; giá bán chốt ở `product_variants.price` (nếu giá biến thể = 0 thì `ProductVariant::effectivePrice()` lấy giá này) |
| `compare_at_price` | DECIMAL(14,2) | NULL | CHECK >= 0; giá gạch ngang |
| `cost_price` | DECIMAL(14,2) | NULL | CHECK >= 0; giá vốn nội bộ, không lộ storefront |
| `status` | VARCHAR(32) | NOT NULL DEFAULT 'draft' | INDEX; draft|active|inactive|archived |
| `is_featured` | BOOLEAN | NOT NULL DEFAULT 0 | INDEX cùng status |
| `is_new_arrival` | BOOLEAN | NOT NULL DEFAULT 0 | New Arrivals; hoặc suy ra từ published_at |
| `published_at` | TIMESTAMP | NULL | INDEX; thời điểm lên kệ |
| `search_text` | TEXT | NULL | Chuỗi bỏ dấu do ứng dụng duy trì để tìm kiếm tiếng Việt không dấu; FULLTEXT |
| `meta_title` | VARCHAR(255) | NULL | SEO |
| `meta_description` | VARCHAR(500) | NULL | SEO |

### `product_categories`

- **Mục đích:** Bảng trung gian n-n sản phẩm ↔ danh mục; một sản phẩm thuộc nhiều danh mục.
- **PK:** `(product_id, category_id)` · **Soft delete:** Không · **Timestamps:** Không

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `product_id` | BIGINT UNSIGNED | NOT NULL | PK ghép; FK→products.id CASCADE |
| `category_id` | BIGINT UNSIGNED | NOT NULL | PK ghép; FK→categories.id CASCADE; INDEX đảo chiều |
| `is_primary` | BOOLEAN | NOT NULL DEFAULT 0 | Danh mục chính cho breadcrumb; ứng dụng giữ tối đa 1/sản phẩm |

### `collection_products`

- **Mục đích:** Bảng trung gian n-n bộ sưu tập ↔ sản phẩm, có thứ tự editorial riêng.
- **PK:** `(collection_id, product_id)` · **Soft delete:** Không · **Timestamps:** Không

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `collection_id` | BIGINT UNSIGNED | NOT NULL | PK ghép; FK→collections.id CASCADE |
| `product_id` | BIGINT UNSIGNED | NOT NULL | PK ghép; FK→products.id CASCADE; INDEX đảo chiều |
| `sort_order` | INT | NOT NULL DEFAULT 0 | INDEX (collection_id, sort_order) |

### `product_images`

- **Mục đích:** Ảnh sản phẩm; có thể gắn theo màu để gallery đổi theo biến thể đã chọn.
- **PK:** `id` · **Soft delete:** Có (`deleted_at`) · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `product_id` | BIGINT UNSIGNED | NOT NULL | FK→products.id CASCADE; INDEX (product_id, sort_order) |
| `color_id` | BIGINT UNSIGNED | NULL | FK→colors.id SET NULL; ảnh riêng theo màu |
| `path` | VARCHAR(500) | NOT NULL | Đường dẫn/URL file |
| `alt_text` | VARCHAR(255) | NULL | Accessibility + SEO |
| `sort_order` | INT | NOT NULL DEFAULT 0 |  |
| `is_primary` | BOOLEAN | NOT NULL DEFAULT 0 | Ảnh đại diện; ứng dụng giữ tối đa 1/sản phẩm (hoặc 1/màu) |

### `colors`

- **Mục đích:** Danh mục màu dùng chung cho biến thể, lọc và swatch.
- **PK:** `id` · **Soft delete:** Có (`deleted_at`) · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `name` | VARCHAR(100) | NOT NULL | UNIQUE, ví dụ: Kem, Nâu đậm |
| `slug` | VARCHAR(100) | NOT NULL | UNIQUE |
| `hex_code` | CHAR(7) | NULL | CHECK dạng #RRGGBB ở ứng dụng; swatch hiển thị |
| `sort_order` | INT | NOT NULL DEFAULT 0 |  |
| `is_active` | BOOLEAN | NOT NULL DEFAULT 1 | INDEX |

### `sizes`

- **Mục đích:** Danh mục size; bán S/M/L, seed sẵn thêm XS/XL để mở rộng không cần đổi schema.
- **PK:** `id` · **Soft delete:** Có (`deleted_at`) · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `name` | VARCHAR(20) | NOT NULL | UNIQUE: XS|S|M|L|XL |
| `slug` | VARCHAR(20) | NOT NULL | UNIQUE |
| `sort_order` | INT | NOT NULL DEFAULT 0 | Thứ tự hiển thị XS→XL |
| `is_active` | BOOLEAN | NOT NULL DEFAULT 1 | INDEX; XS/XL có thể seed is_active=0 đến khi mở bán |

### `product_variants`

- **Mục đích:** Biến thể bán được (SKU): tổ hợp sản phẩm × màu × size, giá và trạng thái riêng.
- **PK:** `id` · **Soft delete:** Có (`deleted_at`) · **Timestamps:** Có
- **Ràng buộc thêm:** UNIQUE (product_id, color_key, size_key). Không dùng trực tiếp UNIQUE(product_id,color_id,size_id) vì MySQL coi NULL là khác nhau nên sẽ lọt trùng tổ hợp khi màu/size NULL.

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `product_id` | BIGINT UNSIGNED | NOT NULL | FK→products.id CASCADE; thành phần UNIQUE tổ hợp |
| `color_id` | BIGINT UNSIGNED | NULL | FK→colors.id SET NULL; NULL = không phân màu |
| `size_id` | BIGINT UNSIGNED | NULL | FK→sizes.id SET NULL; NULL = freesize |
| `color_key` | BIGINT UNSIGNED | GENERATED ALWAYS AS (COALESCE(color_id,0)) STORED | Generated column để UNIQUE tổ hợp hoạt động cả khi color_id NULL |
| `size_key` | BIGINT UNSIGNED | GENERATED ALWAYS AS (COALESCE(size_id,0)) STORED | Generated column tương tự cho size |
| `sku` | VARCHAR(100) | NOT NULL | UNIQUE toàn hệ thống |
| `barcode` | VARCHAR(100) | NULL | UNIQUE; mã vạch kho/POS sau này |
| `price` | DECIMAL(14,2) | NOT NULL | CHECK >= 0; giá bán thực tế của biến thể |
| `compare_at_price` | DECIMAL(14,2) | NULL | CHECK >= price khi có |
| `cost_price` | DECIMAL(14,2) | NULL | CHECK >= 0; giá vốn, chỉ nội bộ, không lộ API storefront |
| `weight_grams` | INT UNSIGNED | NULL | Tính phí vận chuyển |
| `status` | VARCHAR(30) | NOT NULL DEFAULT 'active' | INDEX; active|inactive |

## 4. Inventory

### `warehouses`

- **Mục đích:** Kho hàng; MVP có thể chỉ 1 kho nhưng schema sẵn sàng đa kho/đa kênh.
- **PK:** `id` · **Soft delete:** Có (`deleted_at`) · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `name` | VARCHAR(255) | NOT NULL |  |
| `code` | VARCHAR(50) | NOT NULL | UNIQUE |
| `address_line` | VARCHAR(500) | NULL |  |
| `province_name` | VARCHAR(100) | NULL |  |
| `phone` | VARCHAR(20) | NULL |  |
| `is_active` | BOOLEAN | NOT NULL DEFAULT 1 | INDEX |
| `is_default` | BOOLEAN | NOT NULL DEFAULT 0 | Kho mặc định trừ tồn khi chưa có logic chọn kho |

### `inventory`

- **Mục đích:** Tồn kho 3 lớp theo biến thể × kho: vật lý / giữ chỗ / khả dụng (generated).
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có
- **Ràng buộc thêm:** UNIQUE (product_variant_id, warehouse_id). CAST AS SIGNED tránh tràn số unsigned khi trừ; CHECK đảm bảo available không âm.

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `product_variant_id` | BIGINT UNSIGNED | NOT NULL | FK→product_variants.id RESTRICT; UNIQUE cùng warehouse_id |
| `warehouse_id` | BIGINT UNSIGNED | NOT NULL | FK→warehouses.id RESTRICT; INDEX đảo chiều |
| `quantity_on_hand` | INT UNSIGNED | NOT NULL DEFAULT 0 | Tồn vật lý; CHECK >= quantity_reserved |
| `quantity_reserved` | INT UNSIGNED | NOT NULL DEFAULT 0 | Tồn giữ chỗ cho đơn chưa xuất; CHECK <= quantity_on_hand |
| `quantity_available` | INT | GENERATED ALWAYS AS (CAST(quantity_on_hand AS SIGNED)-CAST(quantity_reserved AS SIGNED)) STORED | Generated column = on_hand − reserved; INDEX phục vụ lọc còn hàng; ứng dụng không ghi trực tiếp |
| `reorder_point` | INT UNSIGNED | NOT NULL DEFAULT 0 | Ngưỡng cảnh báo nhập hàng |
| `last_counted_at` | TIMESTAMP | NULL | Kiểm kê gần nhất |

### `inventory_transactions`

- **Mục đích:** Sổ cái tồn kho append-only: mọi biến động nhập/xuất/giữ/giải phóng/điều chỉnh đều có dòng.
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có
- **Ràng buộc thêm:** Không soft delete, không sửa/xoá dòng đã ghi; sai sót sửa bằng dòng điều chỉnh ngược. Chỉ có created_at (updated_at giữ theo chuẩn Laravel nhưng không dùng để sửa nội dung).

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `inventory_id` | BIGINT UNSIGNED | NULL | FK→inventory.id SET NULL; INDEX |
| `warehouse_id` | BIGINT UNSIGNED | NOT NULL | FK→warehouses.id RESTRICT; INDEX |
| `product_variant_id` | BIGINT UNSIGNED | NOT NULL | FK→product_variants.id RESTRICT; INDEX (product_variant_id, created_at) |
| `order_id` | BIGINT UNSIGNED | NULL | FK→orders.id SET NULL; INDEX; truy vết giữ/giải phóng theo đơn |
| `type` | VARCHAR(30) | NOT NULL | INDEX; purchase_in|sale_out|reserve|release|return_in|adjustment|transfer_in|transfer_out|damage |
| `quantity_delta` | INT | NOT NULL | Thay đổi tồn vật lý, có dấu; 0 với reserve/release |
| `reserved_delta` | INT | NOT NULL DEFAULT 0 | Thay đổi giữ chỗ, có dấu |
| `quantity_after` | INT UNSIGNED | NOT NULL | Tồn vật lý sau biến động (snapshot để đối soát) |
| `reserved_after` | INT UNSIGNED | NOT NULL | Giữ chỗ sau biến động |
| `reference_type` | VARCHAR(100) | NULL | Ví dụ: order, purchase_order, stock_count; INDEX cùng reference_id |
| `reference_id` | BIGINT UNSIGNED | NULL | ID chứng từ nguồn; không FK vì đa hình |
| `reason` | VARCHAR(500) | NULL | Lý do điều chỉnh/hư hỏng |
| `created_by` | BIGINT UNSIGNED | NULL | FK→users.id SET NULL; NULL = hệ thống |

## 5. Cart & Wishlist

### `carts`

- **Mục đích:** Giỏ hàng của khách đăng nhập hoặc khách vãng lai (guest_token/session).
- **PK:** `id` · **Soft delete:** Có (`deleted_at`) · **Timestamps:** Có
- **Ràng buộc thêm:** CHECK/ứng dụng: ít nhất một trong user_id, guest_token khác NULL. Khi khách đăng nhập, gộp giỏ guest vào giỏ user trong transaction.

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `user_id` | BIGINT UNSIGNED | NULL | FK→users.id SET NULL; INDEX; NULL = giỏ khách |
| `guest_token` | VARCHAR(100) | NULL | UNIQUE; token cookie cho khách vãng lai, không chứa dữ liệu nhạy cảm |
| `status` | VARCHAR(30) | NOT NULL DEFAULT 'active' | INDEX; active|converted|abandoned|expired |
| `expires_at` | TIMESTAMP | NULL | INDEX; job dọn giỏ hết hạn |
| `converted_order_id` | BIGINT UNSIGNED | NULL | FK→orders.id SET NULL; giỏ đã chuyển thành đơn nào |

### `cart_items`

- **Mục đích:** Dòng giỏ hàng theo biến thể; giá hiển thị lấy tươi từ biến thể, không chốt giá tại đây.
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có
- **Ràng buộc thêm:** UNIQUE (cart_id, product_variant_id): thêm trùng biến thể thì cộng số lượng.

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `cart_id` | BIGINT UNSIGNED | NOT NULL | FK→carts.id CASCADE; UNIQUE cùng product_variant_id |
| `product_variant_id` | BIGINT UNSIGNED | NOT NULL | FK→product_variants.id CASCADE; INDEX |
| `quantity` | INT UNSIGNED | NOT NULL DEFAULT 1 | CHECK > 0; kiểm tra lại tồn khả dụng khi checkout |

### `wishlists`

- **Mục đích:** Danh sách yêu thích 1-1 theo user (prototype localStorage chuyển thành dữ liệu server khi có auth).
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `user_id` | BIGINT UNSIGNED | NOT NULL | FK→users.id CASCADE; UNIQUE (1-1) |
| `name` | VARCHAR(100) | NULL | Tên danh sách, dự phòng nhiều danh sách sau này |

### `wishlist_items`

- **Mục đích:** Sản phẩm trong wishlist; gắn thêm biến thể nếu khách chọn sẵn màu/size.
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có
- **Ràng buộc thêm:** UNIQUE (wishlist_id, product_id, variant_key).

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `wishlist_id` | BIGINT UNSIGNED | NOT NULL | FK→wishlists.id CASCADE; UNIQUE cùng product_id, variant_key |
| `product_id` | BIGINT UNSIGNED | NOT NULL | FK→products.id CASCADE; INDEX |
| `product_variant_id` | BIGINT UNSIGNED | NULL | FK→product_variants.id SET NULL |
| `variant_key` | BIGINT UNSIGNED | GENERATED ALWAYS AS (COALESCE(product_variant_id,0)) STORED | Generated để UNIQUE hoạt động khi chưa chọn biến thể |

## 6. Order

### `orders`

- **Mục đích:** Đơn hàng: tổng tiền snapshot tại thời điểm đặt, trạng thái 8 bước, hỗ trợ khách vãng lai.
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có
- **Ràng buộc thêm:** Không soft delete: đơn là chứng từ. Hủy đơn bằng status, không xoá dòng.

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `order_number` | VARCHAR(30) | NOT NULL | UNIQUE; mã hiển thị cho khách, sinh ở server |
| `user_id` | BIGINT UNSIGNED | NULL | FK→users.id SET NULL; INDEX (user_id, created_at); NULL = khách vãng lai |
| `coupon_id` | BIGINT UNSIGNED | NULL | FK→coupons.id SET NULL; mã đã dùng, chi tiết snapshot ở coupon_code |
| `coupon_code` | VARCHAR(50) | NULL | Snapshot mã giảm giá |
| `payment_method_id` | BIGINT UNSIGNED | NULL | FK→payment_methods.id SET NULL; snapshot thêm payment_method_code |
| `payment_method_code` | VARCHAR(50) | NULL | Snapshot: cod|bank_transfer|… |
| `shipping_method_id` | BIGINT UNSIGNED | NULL | FK→shipping_methods.id SET NULL; snapshot thêm shipping_method_name |
| `shipping_method_name` | VARCHAR(255) | NULL | Snapshot tên phương thức giao |
| `status` | VARCHAR(30) | NOT NULL DEFAULT 'pending_confirmation' | INDEX (status, created_at); 8 trạng thái: pending_confirmation|confirmed|processing|shipping|delivered|completed|cancelled|returned |
| `payment_status` | VARCHAR(30) | NOT NULL DEFAULT 'unpaid' | INDEX; unpaid|partially_paid|paid|partially_refunded|refunded|failed |
| `fulfillment_status` | VARCHAR(30) | NOT NULL DEFAULT 'unfulfilled' | unfulfilled|partially_fulfilled|fulfilled|returned |
| `subtotal` | DECIMAL(14,2) | NOT NULL DEFAULT 0 | CHECK >= 0; tổng tiền hàng trước giảm/phí |
| `discount_total` | DECIMAL(14,2) | NOT NULL DEFAULT 0 | CHECK >= 0 |
| `shipping_fee` | DECIMAL(14,2) | NOT NULL DEFAULT 0 | CHECK >= 0; snapshot phí giao |
| `tax_total` | DECIMAL(14,2) | NOT NULL DEFAULT 0 | CHECK >= 0; dự phòng VAT |
| `grand_total` | DECIMAL(14,2) | NOT NULL DEFAULT 0 | CHECK >= 0; = subtotal − discount_total + shipping_fee + tax_total, tính ở server |
| `currency` | CHAR(3) | NOT NULL DEFAULT 'VND' | MVP chỉ VND |
| `customer_name` | VARCHAR(255) | NOT NULL | Snapshot người đặt |
| `customer_email` | VARCHAR(255) | NULL | INDEX; tra cứu đơn khách vãng lai |
| `customer_phone` | VARCHAR(20) | NOT NULL | INDEX; tra cứu đơn |
| `customer_note` | TEXT | NULL | Ghi chú của khách |
| `placed_at` | TIMESTAMP | NULL | INDEX; thời điểm đặt |
| `confirmed_at` | TIMESTAMP | NULL |  |
| `cancelled_at` | TIMESTAMP | NULL | Mốc chống giải phóng reserved hai lần |
| `cancel_reason` | VARCHAR(500) | NULL |  |
| `completed_at` | TIMESTAMP | NULL |  |
| `source` | VARCHAR(30) | NOT NULL DEFAULT 'website' | website|admin|marketplace|social — dự phòng đa kênh, chưa chốt |

### `order_items`

- **Mục đích:** Dòng đơn với snapshot tên/SKU/màu/size/giá — lịch sử không đổi khi catalog thay đổi.
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `order_id` | BIGINT UNSIGNED | NOT NULL | FK→orders.id CASCADE; INDEX |
| `product_id` | BIGINT UNSIGNED | NULL | FK→products.id SET NULL; INDEX |
| `product_variant_id` | BIGINT UNSIGNED | NULL | FK→product_variants.id SET NULL; INDEX |
| `product_name` | VARCHAR(255) | NOT NULL | Snapshot |
| `variant_name` | VARCHAR(255) | NULL | Snapshot, ví dụ: Kem / M |
| `sku` | VARCHAR(100) | NOT NULL | Snapshot; INDEX |
| `color_name` | VARCHAR(100) | NULL | Snapshot |
| `size_name` | VARCHAR(20) | NULL | Snapshot |
| `image_path` | VARCHAR(500) | NULL | Snapshot ảnh đại diện |
| `unit_price` | DECIMAL(14,2) | NOT NULL | CHECK >= 0; giá chốt khi đặt |
| `quantity` | INT UNSIGNED | NOT NULL | CHECK > 0 |
| `discount_amount` | DECIMAL(14,2) | NOT NULL DEFAULT 0 | CHECK >= 0; phần giảm phân bổ cho dòng |
| `line_total` | DECIMAL(14,2) | NOT NULL | CHECK >= 0; = unit_price × quantity − discount_amount |

### `order_addresses`

- **Mục đích:** Địa chỉ snapshot của đơn (giao hàng/thanh toán), độc lập sổ địa chỉ khách.
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có
- **Ràng buộc thêm:** UNIQUE (order_id, type).

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `order_id` | BIGINT UNSIGNED | NOT NULL | FK→orders.id CASCADE; UNIQUE cùng type |
| `type` | VARCHAR(20) | NOT NULL | shipping|billing |
| `recipient_name` | VARCHAR(255) | NOT NULL | Snapshot |
| `recipient_phone` | VARCHAR(20) | NOT NULL | Snapshot |
| `province_name` | VARCHAR(100) | NOT NULL | Snapshot |
| `district_name` | VARCHAR(100) | NULL | Snapshot |
| `ward_name` | VARCHAR(100) | NULL | Snapshot |
| `address_line` | VARCHAR(500) | NOT NULL | Snapshot |
| `postal_code` | VARCHAR(20) | NULL | Snapshot |

### `order_status_histories`

- **Mục đích:** Lịch sử chuyển trạng thái đơn, append-only, phục vụ audit và hiển thị timeline.
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `order_id` | BIGINT UNSIGNED | NOT NULL | FK→orders.id CASCADE; INDEX (order_id, created_at) |
| `from_status` | VARCHAR(30) | NULL | NULL ở dòng tạo đơn |
| `to_status` | VARCHAR(30) | NOT NULL | INDEX |
| `note` | VARCHAR(500) | NULL | Lý do/ghi chú chuyển trạng thái |
| `changed_by` | BIGINT UNSIGNED | NULL | FK→users.id SET NULL; NULL = hệ thống/khách |

### `order_notes`

- **Mục đích:** Ghi chú nội bộ của nhân viên trên đơn, tách khỏi ghi chú khách.
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `order_id` | BIGINT UNSIGNED | NOT NULL | FK→orders.id CASCADE; INDEX (order_id, created_at) |
| `user_id` | BIGINT UNSIGNED | NULL | FK→users.id SET NULL; người viết |
| `note` | TEXT | NOT NULL |  |
| `is_customer_visible` | BOOLEAN | NOT NULL DEFAULT 0 | Mặc định chỉ nội bộ |

## 7. Payment

### `payment_methods`

- **Mục đích:** Phương thức thanh toán cấu hình được: COD, chuyển khoản/QR (dự kiến), cổng thanh toán sau này.
- **PK:** `id` · **Soft delete:** Có (`deleted_at`) · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `code` | VARCHAR(50) | NOT NULL | UNIQUE: cod|bank_transfer|qr|… |
| `name` | VARCHAR(255) | NOT NULL | Tên hiển thị |
| `description` | TEXT | NULL | Hướng dẫn, ví dụ thông tin chuyển khoản (không chứa secret) |
| `gateway` | VARCHAR(50) | NULL | Tên cổng nếu có; NULL với COD/chuyển khoản thủ công |
| `is_active` | BOOLEAN | NOT NULL DEFAULT 1 | INDEX cùng sort_order |
| `sort_order` | INT | NOT NULL DEFAULT 0 |  |
| `config` | JSON | NULL | Cấu hình không nhạy cảm; secret để ở .env/secret manager, không để trong DB |

### `payments`

- **Mục đích:** Khoản thanh toán của đơn; một đơn có thể nhiều payments (cọc, trả phần còn lại, thử lại).
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có
- **Ràng buộc thêm:** Không soft delete. UNIQUE (gateway, gateway_transaction_id) chống ghi trùng khi webhook gửi lại; MySQL cho phép nhiều NULL nên COD không bị chặn.

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `order_id` | BIGINT UNSIGNED | NOT NULL | FK→orders.id RESTRICT; INDEX (order_id, status) |
| `payment_method_id` | BIGINT UNSIGNED | NOT NULL | FK→payment_methods.id RESTRICT; INDEX |
| `amount` | DECIMAL(14,2) | NOT NULL | CHECK > 0 |
| `currency` | CHAR(3) | NOT NULL DEFAULT 'VND' |  |
| `status` | VARCHAR(30) | NOT NULL DEFAULT 'pending' | INDEX (status, created_at); pending|authorized|paid|partially_refunded|refunded|failed|cancelled|expired |
| `gateway` | VARCHAR(50) | NULL | INDEX cùng gateway_transaction_id |
| `gateway_transaction_id` | VARCHAR(255) | NULL | Mã giao dịch phía cổng; UNIQUE (gateway, gateway_transaction_id) khi có giá trị |
| `paid_at` | TIMESTAMP | NULL |  |
| `expires_at` | TIMESTAMP | NULL | Hạn thanh toán QR/link |

### `payment_transactions`

- **Mục đích:** Sổ giao dịch thanh toán append-only, kể cả webhook/IPN thô đã lọc secret.
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có
- **Ràng buộc thêm:** Không soft delete, không sửa dòng. Webhook đến trùng: INSERT vi phạm UNIQUE → bỏ qua an toàn (idempotent).

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `payment_id` | BIGINT UNSIGNED | NOT NULL | FK→payments.id RESTRICT; INDEX (payment_id, created_at) |
| `type` | VARCHAR(30) | NOT NULL | INDEX; charge|authorize|capture|void|refund|webhook|manual_confirm |
| `status` | VARCHAR(30) | NOT NULL | pending|success|failed|reversed |
| `amount` | DECIMAL(14,2) | NOT NULL | CHECK >= 0 |
| `gateway` | VARCHAR(50) | NULL | Thành phần UNIQUE idempotency |
| `gateway_transaction_id` | VARCHAR(255) | NULL | UNIQUE (gateway, gateway_transaction_id) — chốt chặn webhook trùng |
| `idempotency_key` | VARCHAR(100) | NULL | UNIQUE; khóa chống xử lý hai lần do ứng dụng sinh |
| `raw_payload` | JSON | NULL | Payload webhook đã loại secret/chữ ký nhạy cảm trước khi lưu |
| `processed_at` | TIMESTAMP | NULL | NULL = chưa xử lý xong |

### `refunds`

- **Mục đích:** Hoàn tiền cho một payment; chính sách/thời gian hoàn còn chờ phê duyệt.
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `payment_id` | BIGINT UNSIGNED | NOT NULL | FK→payments.id RESTRICT; INDEX (payment_id, status) |
| `order_id` | BIGINT UNSIGNED | NOT NULL | FK→orders.id RESTRICT; INDEX; denormalize để báo cáo nhanh |
| `amount` | DECIMAL(14,2) | NOT NULL | CHECK > 0; ứng dụng kiểm tra không vượt số đã thu − đã hoàn |
| `reason` | VARCHAR(500) | NULL |  |
| `status` | VARCHAR(30) | NOT NULL DEFAULT 'pending' | INDEX; pending|approved|processing|completed|failed|cancelled |
| `gateway_refund_id` | VARCHAR(255) | NULL | UNIQUE khi có; mã hoàn phía cổng |
| `processed_by` | BIGINT UNSIGNED | NULL | FK→users.id SET NULL; nhân viên xử lý |
| `processed_at` | TIMESTAMP | NULL |  |

## 8. Shipping

### `shipping_methods`

- **Mục đích:** Phương thức giao hàng và phí cơ bản; nhà vận chuyển cụ thể chưa chốt.
- **PK:** `id` · **Soft delete:** Có (`deleted_at`) · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `code` | VARCHAR(50) | NOT NULL | UNIQUE: standard|express|same_day|pickup |
| `name` | VARCHAR(255) | NOT NULL | Tên hiển thị |
| `description` | TEXT | NULL |  |
| `carrier` | VARCHAR(100) | NULL | Tên đơn vị vận chuyển khi đã chốt |
| `base_fee` | DECIMAL(14,2) | NOT NULL DEFAULT 0 | CHECK >= 0 |
| `free_shipping_threshold` | DECIMAL(14,2) | NULL | CHECK >= 0; ngưỡng miễn phí giao (prototype mẫu 1.500.000₫, chưa chốt chính thức) |
| `estimated_days_min` | SMALLINT UNSIGNED | NULL |  |
| `estimated_days_max` | SMALLINT UNSIGNED | NULL | CHECK >= estimated_days_min khi cả hai có |
| `is_active` | BOOLEAN | NOT NULL DEFAULT 1 | INDEX cùng sort_order |
| `sort_order` | INT | NOT NULL DEFAULT 0 |  |

### `shipments`

- **Mục đích:** Vận đơn xuất kho cho đơn; một đơn có thể giao nhiều lần/giao một phần.
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `order_id` | BIGINT UNSIGNED | NOT NULL | FK→orders.id RESTRICT; INDEX (order_id, status) |
| `shipping_method_id` | BIGINT UNSIGNED | NULL | FK→shipping_methods.id RESTRICT; INDEX |
| `warehouse_id` | BIGINT UNSIGNED | NULL | FK→warehouses.id SET NULL; kho xuất |
| `tracking_code` | VARCHAR(100) | NULL | UNIQUE khi có; mã vận đơn của nhà vận chuyển |
| `carrier` | VARCHAR(100) | NULL | Snapshot nhà vận chuyển |
| `status` | VARCHAR(30) | NOT NULL DEFAULT 'pending' | INDEX (status, created_at); pending|packed|shipped|in_transit|out_for_delivery|delivered|delivery_failed|returned|cancelled |
| `shipping_fee` | DECIMAL(14,2) | NOT NULL DEFAULT 0 | CHECK >= 0; phí thực tế |
| `cod_amount` | DECIMAL(14,2) | NOT NULL DEFAULT 0 | CHECK >= 0; tiền thu hộ |
| `shipped_at` | TIMESTAMP | NULL | Mốc trừ tồn vật lý + giải phóng reserved tương ứng |
| `delivered_at` | TIMESTAMP | NULL |  |

### `shipment_histories`

- **Mục đích:** Lịch sử trạng thái vận đơn, append-only, gồm sự kiện từ nhà vận chuyển.
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `shipment_id` | BIGINT UNSIGNED | NOT NULL | FK→shipments.id CASCADE; INDEX (shipment_id, created_at) |
| `status` | VARCHAR(30) | NOT NULL | INDEX |
| `location` | VARCHAR(255) | NULL | Vị trí/bưu cục |
| `note` | VARCHAR(500) | NULL |  |
| `occurred_at` | TIMESTAMP | NOT NULL | Thời điểm sự kiện phía vận chuyển; INDEX cùng shipment_id |

## 9. Promotion

### `coupons`

- **Mục đích:** Mã giảm giá; seed mã mẫu VELNORA10 giảm 10% (điều kiện chính thức chờ chốt).
- **PK:** `id` · **Soft delete:** Có (`deleted_at`) · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `code` | VARCHAR(50) | NOT NULL | UNIQUE; chuẩn hoá chữ hoa khi lưu/tra cứu |
| `name` | VARCHAR(255) | NULL | Tên chương trình |
| `description` | TEXT | NULL |  |
| `discount_type` | VARCHAR(20) | NOT NULL | percentage|fixed_amount|free_shipping |
| `discount_value` | DECIMAL(14,2) | NOT NULL DEFAULT 0 | CHECK >= 0; % khi percentage (CHECK <= 100 ở ứng dụng theo type), tiền khi fixed_amount |
| `min_order_amount` | DECIMAL(14,2) | NULL | CHECK >= 0 |
| `max_discount_amount` | DECIMAL(14,2) | NULL | CHECK >= 0; trần giảm cho mã % |
| `usage_limit` | INT UNSIGNED | NULL | NULL = không giới hạn tổng |
| `usage_limit_per_user` | INT UNSIGNED | NULL | NULL = không giới hạn/user |
| `used_count` | INT UNSIGNED | NOT NULL DEFAULT 0 | Đếm nhanh; tăng trong transaction có lock khi đặt đơn thành công |
| `starts_at` | TIMESTAMP | NULL | INDEX cùng ends_at, is_active |
| `ends_at` | TIMESTAMP | NULL | CHECK ends_at > starts_at khi cả hai có |
| `is_active` | BOOLEAN | NOT NULL DEFAULT 1 | INDEX |

### `coupon_usages`

- **Mục đích:** Lượt dùng mã giảm giá gắn với đơn, chống dùng vượt giới hạn và phục vụ đối soát.
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `coupon_id` | BIGINT UNSIGNED | NOT NULL | FK→coupons.id RESTRICT; INDEX (coupon_id, created_at) |
| `order_id` | BIGINT UNSIGNED | NOT NULL | FK→orders.id RESTRICT; UNIQUE — một đơn tối đa một mã ở MVP |
| `user_id` | BIGINT UNSIGNED | NULL | FK→users.id SET NULL; INDEX (coupon_id, user_id) đếm giới hạn/user |
| `discount_amount` | DECIMAL(14,2) | NOT NULL | CHECK >= 0; số tiền thực giảm |

### `product_promotions`

- **Mục đích:** Khuyến mãi theo sản phẩm/biến thể theo thời gian, tách khỏi mã giảm giá.
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `product_id` | BIGINT UNSIGNED | NOT NULL | FK→products.id CASCADE; INDEX (product_id, starts_at, ends_at) |
| `product_variant_id` | BIGINT UNSIGNED | NULL | FK→product_variants.id CASCADE; NULL = áp mọi biến thể |
| `name` | VARCHAR(255) | NULL |  |
| `discount_type` | VARCHAR(20) | NOT NULL | percentage|fixed_amount|fixed_price |
| `discount_value` | DECIMAL(14,2) | NOT NULL | CHECK >= 0 |
| `starts_at` | TIMESTAMP | NOT NULL | INDEX |
| `ends_at` | TIMESTAMP | NOT NULL | CHECK ends_at > starts_at |
| `is_active` | BOOLEAN | NOT NULL DEFAULT 1 | INDEX |
| `priority` | INT | NOT NULL DEFAULT 0 | Khi chồng khuyến mãi, priority cao thắng; quy tắc cộng dồn chờ chốt |

## 10. RBAC

### `roles`

- **Mục đích:** Vai trò RBAC tự triển khai tương đương Spatie; không cài package (lý do ở 02-architecture).
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có
- **Ràng buộc thêm:** UNIQUE (name, guard_name).

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `name` | VARCHAR(100) | NOT NULL | UNIQUE cùng guard_name, ví dụ: Super Admin|Admin|Product Manager|Order Manager|Inventory Manager|Customer Support|Customer (tên thật do RolePermissionSeeder tạo) |
| `guard_name` | VARCHAR(50) | NOT NULL DEFAULT 'web' | Chuẩn Spatie để sau này chuyển package không đổi dữ liệu |
| `description` | VARCHAR(500) | NULL |  |

### `permissions`

- **Mục đích:** Quyền chi tiết dạng module.action, ví dụ products.create, orders.cancel.
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có
- **Ràng buộc thêm:** UNIQUE (name, guard_name).

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `name` | VARCHAR(150) | NOT NULL | UNIQUE cùng guard_name |
| `guard_name` | VARCHAR(50) | NOT NULL DEFAULT 'web' |  |
| `description` | VARCHAR(500) | NULL |  |

### `model_has_roles`

- **Mục đích:** Gán vai trò cho model đa hình (thường là users), tương đương Spatie.
- **PK:** `(role_id, model_id, model_type)` · **Soft delete:** Không · **Timestamps:** Không

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `role_id` | BIGINT UNSIGNED | NOT NULL | PK ghép; FK→roles.id CASCADE |
| `model_type` | VARCHAR(255) | NOT NULL | PK ghép; class của model, ví dụ App\Models\User |
| `model_id` | BIGINT UNSIGNED | NOT NULL | PK ghép; INDEX (model_type, model_id); không FK vì đa hình |

### `model_has_permissions`

- **Mục đích:** Gán quyền trực tiếp cho model đa hình, ngoài quyền qua vai trò.
- **PK:** `(permission_id, model_id, model_type)` · **Soft delete:** Không · **Timestamps:** Không

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `permission_id` | BIGINT UNSIGNED | NOT NULL | PK ghép; FK→permissions.id CASCADE |
| `model_type` | VARCHAR(255) | NOT NULL | PK ghép |
| `model_id` | BIGINT UNSIGNED | NOT NULL | PK ghép; INDEX (model_type, model_id); không FK vì đa hình |

### `role_has_permissions`

- **Mục đích:** Quyền thuộc về vai trò.
- **PK:** `(role_id, permission_id)` · **Soft delete:** Không · **Timestamps:** Không

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `role_id` | BIGINT UNSIGNED | NOT NULL | PK ghép; FK→roles.id CASCADE |
| `permission_id` | BIGINT UNSIGNED | NOT NULL | PK ghép; FK→permissions.id CASCADE; INDEX đảo chiều |

## 11. Review

### `product_reviews`

- **Mục đích:** Đánh giá sản phẩm, có kiểm duyệt; chỉ khách đã mua mới được đánh giá (quy tắc ứng dụng).
- **PK:** `id` · **Soft delete:** Có (`deleted_at`) · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `product_id` | BIGINT UNSIGNED | NOT NULL | FK→products.id CASCADE; INDEX (product_id, status, created_at) |
| `user_id` | BIGINT UNSIGNED | NULL | FK→users.id SET NULL; INDEX; giữ đánh giá ẩn danh khi xoá tài khoản |
| `order_id` | BIGINT UNSIGNED | NULL | FK→orders.id SET NULL; bằng chứng đã mua |
| `order_item_id` | BIGINT UNSIGNED | NULL | FK→order_items.id SET NULL; UNIQUE khi có — mỗi dòng đơn một đánh giá |
| `rating` | TINYINT UNSIGNED | NOT NULL | CHECK rating BETWEEN 1 AND 5 |
| `title` | VARCHAR(255) | NULL |  |
| `content` | TEXT | NULL |  |
| `status` | VARCHAR(30) | NOT NULL DEFAULT 'pending' | INDEX; pending|approved|rejected|hidden |
| `is_verified_purchase` | BOOLEAN | NOT NULL DEFAULT 0 | Đặt khi gắn order_item hợp lệ |
| `approved_at` | TIMESTAMP | NULL |  |

### `product_review_images`

- **Mục đích:** Ảnh khách đính kèm đánh giá.
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `product_review_id` | BIGINT UNSIGNED | NOT NULL | FK→product_reviews.id CASCADE; INDEX (product_review_id, sort_order) |
| `path` | VARCHAR(500) | NOT NULL |  |
| `sort_order` | INT | NOT NULL DEFAULT 0 |  |

## 12. Content

### `banners`

- **Mục đích:** Banner trang chủ/chiến dịch theo vị trí hiển thị và lịch chạy.
- **PK:** `id` · **Soft delete:** Có (`deleted_at`) · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `title` | VARCHAR(255) | NULL |  |
| `subtitle` | VARCHAR(500) | NULL |  |
| `image_path` | VARCHAR(500) | NOT NULL |  |
| `mobile_image_path` | VARCHAR(500) | NULL | Ảnh riêng cho điện thoại |
| `link_url` | VARCHAR(500) | NULL | Đích khi bấm |
| `position` | VARCHAR(50) | NOT NULL | INDEX (position, is_active, sort_order): homepage_hero|homepage_promo|… |
| `starts_at` | TIMESTAMP | NULL |  |
| `ends_at` | TIMESTAMP | NULL | CHECK ends_at > starts_at khi cả hai có |
| `is_active` | BOOLEAN | NOT NULL DEFAULT 1 | INDEX |
| `sort_order` | INT | NOT NULL DEFAULT 0 |  |

### `pages`

- **Mục đích:** Trang nội dung/chính sách (giới thiệu, đổi trả, bảo mật, FAQ…); nội dung chính sách chờ phê duyệt.
- **PK:** `id` · **Soft delete:** Có (`deleted_at`) · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `title` | VARCHAR(255) | NOT NULL |  |
| `slug` | VARCHAR(255) | NOT NULL | UNIQUE |
| `content` | LONGTEXT | NULL | HTML đã lọc (sanitize) khi lưu/hiển thị |
| `status` | VARCHAR(30) | NOT NULL DEFAULT 'draft' | INDEX; draft|published|archived |
| `published_at` | TIMESTAMP | NULL | INDEX |
| `meta_title` | VARCHAR(255) | NULL | SEO |
| `meta_description` | VARCHAR(500) | NULL | SEO |
| `created_by` | BIGINT UNSIGNED | NULL | FK→users.id SET NULL |

### `newsletters`

- **Mục đích:** Đăng ký nhận tin; prototype lưu localStorage, bản thật lưu tại đây kèm xác thực hai bước.
- **PK:** `id` · **Soft delete:** Có (`deleted_at`) · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `email` | VARCHAR(255) | NOT NULL | UNIQUE; chuẩn hoá chữ thường |
| `status` | VARCHAR(30) | NOT NULL DEFAULT 'pending' | INDEX; pending|subscribed|unsubscribed |
| `source` | VARCHAR(50) | NULL | footer|popup|checkout |
| `subscribed_at` | TIMESTAMP | NULL |  |
| `unsubscribed_at` | TIMESTAMP | NULL |  |
| `confirmation_token` | VARCHAR(100) | NULL | UNIQUE khi có; token xác nhận/huỷ, hết hạn theo ứng dụng |

## 13. System & Audit

### `settings`

- **Mục đích:** Cấu hình hệ thống dạng key-value có kiểu; không lưu secret.
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `key` | VARCHAR(150) | NOT NULL | UNIQUE, ví dụ: store.name, shipping.free_threshold |
| `value` | TEXT | NULL | Giá trị dạng chuỗi/JSON tuỳ type |
| `type` | VARCHAR(20) | NOT NULL DEFAULT 'string' | string|integer|decimal|boolean|json |
| `group` | VARCHAR(50) | NOT NULL DEFAULT 'general' | INDEX; nhóm cấu hình |
| `description` | VARCHAR(500) | NULL |  |
| `is_public` | BOOLEAN | NOT NULL DEFAULT 0 | Chỉ setting public mới lộ ra storefront API |
| `updated_by` | BIGINT UNSIGNED | NULL | FK→users.id SET NULL |

### `activity_logs`

- **Mục đích:** Nhật ký audit hành động nội bộ/hệ thống, append-only.
- **PK:** `id` · **Soft delete:** Không · **Timestamps:** Có
- **Ràng buộc thêm:** Không soft delete. Cân nhắc partition/archival theo tháng khi log lớn (mục F).

| Trường | Kiểu | Null/Default | Khóa/Ghi chú |
|---|---|---|---|
| `actor_id` | BIGINT UNSIGNED | NULL | FK→users.id SET NULL; INDEX (actor_id, created_at); NULL = hệ thống |
| `action` | VARCHAR(100) | NOT NULL | INDEX; ví dụ: order.cancelled, product.updated |
| `subject_type` | VARCHAR(255) | NULL | Model bị tác động; INDEX cùng subject_id |
| `subject_id` | BIGINT UNSIGNED | NULL | Không FK vì đa hình |
| `description` | VARCHAR(500) | NULL |  |
| `properties` | JSON | NULL | Giá trị cũ/mới đã lọc dữ liệu nhạy cảm |
| `ip_address` | VARCHAR(45) | NULL | IPv4/IPv6 |
| `user_agent` | VARCHAR(500) | NULL |  |
