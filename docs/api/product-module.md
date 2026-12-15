# Module Product — Backend/API (VELNORA DAILY)

> Phạm vi: Product + Category/Brand/Variant/Image/Collection + Auth tối thiểu (Sanctum).
> Không gồm Cart/Order/Payment. Không đổi schema domain; migration bổ sung duy nhất là
> `personal_access_tokens` chuẩn Sanctum. Blade storefront không bị sửa.

## 1. Kiến trúc

```
routes/api.php                     → /api/v1 (public) + /api/v1/admin
app/Http/Controllers/Api/V1/       → Auth, Product, Catalog (public)
app/Http/Controllers/Api/V1/Admin/ → Product, ProductVariant, ProductImage,
                                     Category/Brand/Collection (TaxonomyController dùng chung)
app/Http/Requests/Api/V1[/Admin]/  → Form Request riêng từng thao tác (chỉ validated())
app/Http/Resources/Api/V1/         → API Resource (public ẩn cost/tồn chi tiết/status)
app/Services/Api/                  → ProductService, ProductVariantService,
                                     ProductImageService, CatalogService (transaction, query)
app/Policies/                      → Product/Category/Brand/Collection Policy theo RBAC
app/Http/Middleware/EnsureActiveUser.php
app/Support/ApiResponse.php        → chuẩn response
bootstrap/app.php                  → routing api, alias active.user, throttleApi, exception handler
app/Providers/AppServiceProvider.php → rate limiter api/login
```

Không dùng Repository (Eloquent + Service là đủ). Controller mỏng: authorize (Policy) →
Form Request validated → Service → Resource → ApiResponse.

### Chuẩn response

Thành công (mọi endpoint):

```json
{ "success": true, "message": "Lấy danh sách sản phẩm thành công.", "data": [ ... ],
  "meta": { "current_page": 1, "per_page": 20, "total": 28, "last_page": 2, "from": 1, "to": 20 } }
```

`meta` là object (rỗng `{}` nếu không phân trang). Lỗi:

```json
{ "success": false, "message": "Dữ liệu không hợp lệ.",
  "errors": { "price": ["The price field must be at least 0."] } }
```

HTTP status: `200` OK, `201` tạo mới, `401` chưa đăng nhập/sai thông tin,
`403` không quyền/tài khoản khóa, `404` không tìm thấy (kể cả IDOR sai sản phẩm cha),
`405` sai method, `422` validation, `429` rate limit, `500` lỗi hệ thống
(message chung, không lộ stack/SQL/secret; chi tiết chỉ ghi log).

### Auth & phân quyền

- Laravel Sanctum 4.5 (tương thích Laravel 13.46/PHP 8.3), Bearer token,
  hạn mặc định 7 ngày (`SANCTUM_EXPIRATION` phút trong `.env`).
- Login kiểm tra `users.status = active`; middleware `active.user` chặn token của
  tài khoản bị khóa sau khi đã cấp. Sai email/mật khẩu trả cùng một thông điệp 401.
- Quyền theo RBAC hiện có (`User::hasPermissionTo`), **không theo tên role**:
  role "Admin" không có permission vẫn bị 403. (Ngoại lệ sẵn có: Super Admin mọi quyền.)
- Permissions module: `products.view/create/update/delete/restore/manage_variants/manage_images`,
  `categories.manage`, `brands.manage`, `collections.manage`, `inventory.view`
  (3 permission `products.restore/manage_variants/manage_images` + `brands.manage` mới,
  seed idempotent qua `RolePermissionSeeder`, tổng 27 permissions/7 roles;
  Product Manager được gán đủ quyền product + taxonomy + `inventory.view`).
- `cost_price` và tồn chi tiết chỉ hiện khi có `inventory.view`.
- Rate limit: API 120 req/phút (user hoặc IP), login 5 lần/phút (email+IP).
- CORS: giữ mặc định framework (`api/*`, origins `*`, không credentials) — phù hợp
  Bearer token; khi lên production nên publish `config/cors.php` và giới hạn origin thật.
- Không log token/mật khẩu. Token chỉ hiện một lần ở response login.

## 2. Endpoint công khai (không cần đăng nhập)

Chỉ trả dữ liệu published/active: product `status=active` và `published_at` null/đã tới,
variant/category/brand/collection `active` (collection trong khung `starts_at/ends_at`),
review `approved`. Draft/inactive/archived/soft-deleted không bao giờ xuất hiện.

| Method | Endpoint | Mô tả |
|---|---|---|
| GET | `/api/v1/products` | Danh sách + lọc/tìm/sắp xếp/phân trang (mục 3) |
| GET | `/api/v1/products/{slug}` | Chi tiết: brand, categories, collections, images, variants active (SKU, giá riêng, `in_stock`, `quantity_available` tổng các kho), colors, sizes, reviews đã duyệt, related_products, rating_avg/reviews_count |
| GET | `/api/v1/categories` | Danh sách; `?tree=1` cây cha-con, `?parent_id=` lọc theo cha; kèm `products_count` (published), `children_count` |
| GET | `/api/v1/categories/{slug}` | Chi tiết + parent + children |
| GET | `/api/v1/categories/{slug}/products` | Sản phẩm của danh mục (nhận đủ tham số mục 3) |
| GET | `/api/v1/brands`, `/brands/{slug}`, `/brands/{slug}/products` | Thương hiệu |
| GET | `/api/v1/collections`, `/collections/{slug}`, `/collections/{slug}/products` | Bộ sưu tập |
| GET | `/api/v1/colors`, `/api/v1/sizes` | Màu/size active cho bộ lọc |

Ví dụ:

```bash
curl "http://localhost:8000/api/v1/products?keyword=dam%20lua&sort=price_asc&per_page=12"
curl "http://localhost:8000/api/v1/products/dam-lua-hai-day-ivory"
```

Trường sản phẩm (list): `id, name, slug, sku, short_description, material, price,
compare_at_price, currency=VND, is_featured, in_stock, published_at, meta_*,
brand, categories, primary_image, images, rating_avg, reviews_count, created_at`.
Giá là chuỗi decimal 2 số lẻ (VD `"650000.00"`). Variant public: `id, sku, color, size,
price` (giá hiệu lực: `variants.price`, bằng 0 thì lấy `products.price`),
`compare_at_price, weight_grams, in_stock, stock_status` — **không** có số tồn/cost.
Ảnh: `image_path` gốc + `url` tuyệt đối (`/assets/...` seed hoặc `/storage/products/...` upload).
Review: chỉ `user{id,name}`, không lộ email/phone.

## 3. Tham số danh sách sản phẩm (public + admin + theo taxonomy)

| Param | Kiểu/validation | Ý nghĩa |
|---|---|---|
| `page` | int ≥ 1 | Trang (mặc định 1) |
| `per_page` | int 1–100 | Mặc định 20; >100 → 422 |
| `keyword` | string ≤200 | Tìm theo tên (collation `utf8mb4_unicode_ci` không phân biệt dấu phần lớn tiếng Việt) + slug ASCII (nên "dam lua" khớp "Đầm Lụa", kể cả chữ đ) + SKU sản phẩm/biến thể/barcode. Ký tự `%_\\` được escape |
| `category` / `category_id` | slug / int | Theo danh mục |
| `brand` / `brand_id` | slug / int | Theo thương hiệu |
| `collection` / `collection_id` | slug / int | Theo bộ sưu tập |
| `color` / `color_id` | slug hoặc tên / int | Biến thể có màu này |
| `size` / `size_id` | code hoặc tên / int | Biến thể có size này (color+size+in_stock khớp trên **cùng** biến thể) |
| `min_price`, `max_price` | numeric ≥ 0, min ≤ max | Theo `products.price` |
| `is_featured` | boolean (1/0/true/false) | Sản phẩm nổi bật |
| `in_stock` | boolean | Có/không có biến thể active còn hàng (`quantity_available > 0`) |
| `sort` | whitelist | `price_asc`, `price_desc`, `newest` (mặc định), `oldest`, `name_asc`, `name_desc`; ngoài whitelist → 422 |

Admin bổ sung: `status` ∈ `draft|active|inactive|archived`,
`trashed` ∈ `with|only` (mặc định ẩn soft-deleted).

## 4. Auth

| Method | Endpoint | Quyền | Body / ghi chú |
|---|---|---|---|
| POST | `/api/v1/auth/login` | guest, throttle 5/phút | `{email*, password*, device_name}` → `{token, token_type:"Bearer", user{id,name,email,phone,status,roles,permissions}}`. Sai → 401, tài khoản khóa → 403 |
| GET | `/api/v1/auth/me` | Bearer | Thông tin + roles/permissions |
| POST | `/api/v1/auth/logout` | Bearer | Thu hồi token hiện tại |
| POST | `/api/v1/auth/revoke-all` | Bearer | Thu hồi mọi token của mình |
| DELETE | `/api/v1/auth/tokens/{id}` | Bearer | Thu hồi 1 token của mình; token người khác → 404 |

## 5. Admin — Sản phẩm (`/api/v1/admin`, Bearer + Policy)

| Method | Endpoint | Permission | Ghi chú |
|---|---|---|---|
| GET | `/products` | `products.view` | Thấy draft/inactive/archived; `trashed=with/only`; search/filter/pagination như mục 3; kèm `variants_count/images_count/reviews_count` |
| POST | `/products` | `products.create` (+`manage_variants` nếu gửi `variants[]`) | 201. Transaction: product + categories + collections + variants, lỗi là rollback hết |
| GET | `/products/{id}` | `products.view` | Kể cả soft-deleted; variants kể cả inactive/deleted |
| PUT/PATCH | `/products/{id}` | `products.update` | Sửa một phần; gửi `category_ids/collection_ids` thì sync, không gửi thì giữ nguyên |
| PATCH | `/products/{id}/status` | `products.update` | `{status, is_featured, published_at}`; active lần đầu tự set `published_at=now` nếu đang null |
| DELETE | `/products/{id}` | `products.delete` | Soft delete |
| POST | `/products/{id}/restore` | `products.restore` | Khôi phục soft-deleted |

Body tạo/sửa sản phẩm (chỉ field này được nhận — chống mass assignment, `id/deleted_at/...` bị bỏ qua):

```json
{
  "name": "Áo Sơ Mi Lụa",              // bắt buộc khi tạo, ≤255
  "slug": "ao-so-mi-lua",              // tùy chọn: tự sinh từ name + hậu tố -2,-3 nếu trùng; regex a-z0-9-; unique (kể cả soft-deleted), ignore chính nó khi sửa
  "sku": "VDN-P31",                    // tùy chọn, unique
  "brand_id": 1,                       // tồn tại, chưa xóa
  "short_description": "...", "description": "...", "material": "Lụa pha",
  "care_instructions": "...",
  "price": 650000,                     // bắt buộc khi tạo, ≥0
  "compare_at_price": 800000,          // ≥ price nếu có
  "cost_price": 300000,                // ≥0; chỉ hiện lại nếu có inventory.view
  "status": "draft",                   // draft|active|inactive|archived
  "is_featured": false, "published_at": null,
  "meta_title": "...", "meta_description": "...",
  "category_ids": [1, 2], "primary_category_id": 1,
  "collection_ids": [1],
  "variants": [ { "sku": "VDN-P31-IVORY-M", "color_id": 1, "size_id": 3, "price": 650000 } ]
}
```

## 6. Admin — Biến thể

| Method | Endpoint | Permission |
|---|---|---|
| GET | `/products/{id}/variants?status=&trashed=&per_page=` | `products.view` |
| POST | `/products/{id}/variants` | `products.manage_variants` |
| GET | `/products/{id}/variants/check?sku=&color_id=&size_id=&ignore_variant_id=` | `products.view` |
| GET | `/products/{id}/variants/{variantId}` | `products.view` |
| PUT/PATCH | `/products/{id}/variants/{variantId}` | `products.manage_variants` |
| PATCH | `/products/{id}/variants/{variantId}/status` `{status:active\|inactive}` | `products.manage_variants` |
| DELETE / POST `.../restore` | soft delete / khôi phục | `products.manage_variants` |

Body: `sku*` (unique toàn hệ thống kể cả soft-deleted), `barcode` (unique),
`color_id/size_id` (phải tồn tại), `price ≥0` (thiếu khi tạo → lấy giá sản phẩm),
`compare_at_price ≥ price`, `cost_price ≥0`, `weight_grams ≥0`, `status`.
Tổ hợp `(product, color, size)` duy nhất (kể cả null, kiểm tra qua cột generated
`color_key/size_key` + unique index sẵn có) → trùng trả 422 ở `color_id/size_id`.
Không đổi được `product_id` qua body. Biến thể không thuộc sản phẩm trên URL → 404 (IDOR).
Check trả `{sku, sku_available, combination_available, available}`.
Admin variant resource thêm `barcode, status, deleted_at`; `quantity_available` +
`inventory[]` theo kho và `cost_price` chỉ khi có `inventory.view`.

## 7. Admin — Ảnh sản phẩm

| Method | Endpoint | Permission | Ghi chú |
|---|---|---|---|
| GET | `/products/{id}/images` | `products.view` | Theo `sort_order` |
| POST | `/products/{id}/images` (multipart) | `products.manage_images` | `image` 1 file hoặc `images[]` tối đa 20; kèm `alt_text, sort_order, is_primary, product_variant_id` (phải thuộc sản phẩm). 201, trả mảng ảnh đã tạo |
| PATCH/PUT | `/products/{id}/images/{imageId}` | `products.manage_images` | Sửa `alt_text/sort_order/is_primary/product_variant_id` |
| POST | `/products/{id}/images/{imageId}/primary` | `products.manage_images` | Đặt ảnh chính (tắt primary cũ trong transaction) |
| PUT/PATCH | `/products/{id}/images/reorder` `{image_ids:[...]}` | `products.manage_images` | `sort_order` theo vị trí; id không thuộc sản phẩm → 422 |
| DELETE | `/products/{id}/images/{imageId}` | `products.manage_images` | Xóa bản ghi + file vật lý nếu thuộc `products/` trên disk `public`; ảnh seed `/assets/...` không xóa file. Xóa primary → ảnh đầu còn lại thành primary |

Upload validation: `image` + `mimes:jpg,jpeg,png,webp` + `mimetypes` + kiểm tra nội dung
thật bằng `getimagesize` (file text/PHP đội lốt `.jpg` bị 422), tối đa **5MB/ảnh**.
Lưu disk `public` tại `products/{product_id}/{uuid}.{jpg|png|webp}` — tên file sinh
ngẫu nhiên, đuôi theo MIME thật, không dùng tên gốc client (chống path traversal/upload nguy hiểm).
Cần `php artisan storage:link` để phục vụ `/storage/...`. Ảnh đầu tiên tự là primary.

## 8. Admin — Category / Brand / Collection

Mỗi loại: `GET` list (admin thấy inactive + `trashed=with/only`, `keyword`, `status`,
category thêm `parent_id` và kèm parent/children), `POST` tạo (201),
`GET /{id}` (kể cả soft-deleted), `PUT/PATCH /{id}`, `DELETE` soft, `POST /{id}/restore`.
Permission: xem cần `*.manage` hoặc `products.view`; ghi cần `categories.manage` /
`brands.manage` / `collections.manage` tương ứng.

- Category body: `name*, slug, parent_id, description, image_path, status(active|inactive),
  sort_order, meta_title, meta_description`. Chặn parent là chính nó/hậu duệ (vòng lặp) → 422.
- Brand body: `name*, slug, description, logo_path, status, sort_order`.
- Collection body: `name*, slug, description, image_path, status(draft|active|inactive),
  sort_order, starts_at, ends_at (≥ starts_at), meta_*`.
- Slug tự sinh nếu bỏ trống, unique kể cả soft-deleted, ignore chính nó khi sửa.

Gắn/gỡ sản phẩm collection:

| Method | Endpoint | Permission | Body |
|---|---|---|---|
| GET | `/admin/collections/{id}/products` | view | Sản phẩm trong collection (gồm draft), phân trang |
| POST | `/admin/collections/{id}/products` | `collections.manage` | `{product_ids:[...]}` gắn thêm, không nhân đôi, sort_order nối tiếp |
| DELETE | `/admin/collections/{id}/products` | `collections.manage` | `{product_ids:[...]}` gỡ ra |

`product_ids.*` phải tồn tại và chưa soft-delete, nếu không 422.

## 9. Bảo mật & toàn vẹn (đã triển khai + có test)

- Guest vào admin → 401; Customer (không permission) → 403; Admin role thiếu permission → 403.
- IDOR: variant/image phải thuộc product trên URL (404), token chỉ thu hồi của mình (404),
  reorder chứa ảnh của sản phẩm khác → 422.
- Mass assignment: chỉ `validated()` + `$fillable` sẵn có; gửi `id/deleted_at/is_admin` bị bỏ qua.
- SQL injection: query builder binding + escape LIKE + sort whitelist.
- Upload nguy hiểm: mục 7. Giá âm/compare < price/màu-size không tồn tại/FK sai → 422.
- Transaction: tạo product lồng variants/categories/collections, primary/reorder/attach —
  lỗi giữa chừng rollback (có test SKU trùng → không còn product/pivot).
- Soft delete + restore cho product/variant/category/brand/collection; slug/SKU unique
  tính cả bản ghi đã xóa mềm (đúng unique index DB).

## 10. Vận hành

```bash
composer install
php artisan migrate            # gồm personal_access_tokens (Sanctum)
php artisan db:seed --class=RolePermissionSeeder   # idempotent, chạy lại không trùng
php artisan storage:link
php artisan serve
php artisan test               # toàn bộ test (DB fashion_store_test)
```

Ví dụ admin:

```bash
TOKEN=$(curl -s -X POST localhost:8000/api/v1/auth/login -H 'Content-Type: application/json' \
  -d '{"email":"<email>","password":"<password>"}' | php -r 'echo json_decode(stream_get_contents(STDIN))->data->token;')
curl localhost:8000/api/v1/admin/products -H "Authorization: Bearer $TOKEN"
```

## 11. Giới hạn đã biết / việc tiếp theo

- Chưa nối Blade storefront vào API (theo yêu cầu không sửa frontend).
- Lọc giá theo `products.price`, chưa theo giá biến thể thấp nhất.
- Related products: cùng category hoặc brand, tối đa 8, chưa cá nhân hóa.
- Reviews trong chi tiết sản phẩm chỉ đọc bản đã duyệt; viết/kiểm duyệt/hữu ích thuộc module Đánh giá (`docs/api/review-module.md`).
- CORS production cần giới hạn origin; token chưa có refresh-token flow (hết hạn đăng nhập lại).


## Storefront Blade đã nối Product API

`resources/views/velnora.blade.php` tải catalog thật qua `CatalogService`
(fetch cùng origin, không secret ở frontend): boot nạp song song
`/colors`, `/sizes`, `/categories`, `/collections`,
`/products?per_page=100&sort=newest` rồi mới khôi phục giỏ/wishlist và render.
PLP/search gửi tham số lọc/sắp xếp của API (`category`, `collection`,
`color`, `size`, `min_price/max_price`, `in_stock`, `keyword`, `sort`);
đa chọn/chất liệu/giảm giá được tinh chỉnh trên kết quả API. PDP gọi
`/products/{slug}`. Để storefront dựng chọn màu/size và chặn giỏ hàng theo
tồn, public list/detail trả thêm `variants[]` kèm `quantity_available`
(tổng tồn khả dụng các kho; không lộ tồn theo kho/on_hand/reserved/cost)
và `collections[]`, `categories[].is_primary`. Không đổi schema.
Giới hạn: cart/wishlist vẫn localStorage (chưa Cart API), checkout/auth
chưa nối backend, mã `VELNORA10` frontend chưa khớp coupon database.
