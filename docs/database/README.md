# Tài liệu Database — VELNORA DAILY

Thiết kế cơ sở dữ liệu cho website thương mại điện tử thời trang nữ
**VELNORA DAILY**: Laravel 13.46.0, PHP 8.3.6, **MySQL 8 InnoDB**,
`utf8mb4_unicode_ci`, khóa chính `BIGINT UNSIGNED`, tiền `DECIMAL(14,2)` VND.
**47 bảng domain / 13 module** (+ 8 bảng hệ thống Laravel = 55 bảng;
62 khóa ngoại thật trong MySQL — bản thiết kế A–F dự kiến 68, xem
[07-migrations-models.md](07-migrations-models.md) mục G.4).

> Trạng thái hiện tại: tầng database đã triển khai thật trên MySQL
> (`fashion_store`): 14 migration domain, 44 models, 3 services
> (Inventory/Order/Payment), seeders/factories và test tự động trên DB
> riêng `fashion_store_test`. Storefront vẫn là Blade prototype dùng mock
> data + localStorage, chưa nối database/API/thanh toán/xác thực thật;
> các chính sách chưa phê duyệt (đổi trả, cổng thanh toán, vận chuyển,
> phí giao…) được ghi rõ là giả định/dự kiến.

## Mục lục A–K

| Mục | Nội dung | Tài liệu |
|---|---|---|
| A | Phân tích nghiệp vụ: module, frontend/admin, quy tắc, giả định còn thiếu | [01-business-analysis.md](01-business-analysis.md) |
| B | Kiến trúc: 47 bảng theo 13 module, quyết định kiến trúc | [02-architecture.md](02-architecture.md) |
| C | ERD Mermaid tổng quan + từng module | [03-erd.md](03-erd.md) |
| D | Data dictionary đầy đủ 47 bảng | [04-data-dictionary.md](04-data-dictionary.md) |
| E | Bảng tổng hợp quan hệ, FK, onDelete | [05-relationships.md](05-relationships.md) |
| F | Index, hiệu năng, fulltext tiếng Việt, khóa tồn kho | [06-index-performance.md](06-index-performance.md) |
| G | Migrations: 14 file, thứ tự, quy tắc | [07-migrations-models.md](07-migrations-models.md) |
| H | Models, relationships, casts, soft deletes, services, RBAC | [07-migrations-models.md](07-migrations-models.md) |
| I | Seeders/factories + số lượng seed thật | [08-seeders-testing.md](08-seeders-testing.md) |
| J | Kiểm thử tự động, rollback, đồng thời | [08-seeders-testing.md](08-seeders-testing.md) |
| K | Hướng dẫn triển khai | Mục K dưới đây |

## G. Migrations & quy tắc nghiệp vụ (tóm tắt — chi tiết ở 07-migrations-models.md)

- Tồn kho 3 lớp: `quantity_available = quantity_on_hand − quantity_reserved`
  (generated column); đặt đơn giữ chỗ, xuất kho trừ vật lý, hủy đơn giải phóng
  đúng một lần — tất cả trong transaction + `lockForUpdate` theo thứ tự biến
  thể tăng dần để chống bán vượt tồn và deadlock (F.7).
- Đơn hàng snapshot tên/SKU/màu/size/giá/địa chỉ/mã giảm/phương thức; tổng
  tiền tính ở server bằng `DECIMAL(14,2)`.
- Thanh toán idempotent: UNIQUE `(gateway, gateway_transaction_id)` ở
  `payment_transactions`; webhook gửi lại không ghi trùng, không cộng đôi.
- Mã giảm giá kiểm tra hạn/giới hạn trong transaction đặt đơn;
  `coupon_usages` UNIQUE theo đơn.
- Chứng từ/sổ cái/lịch sử/audit không soft delete, không xoá cứng; sửa sai
  bằng chứng từ ngược.

## H. Models, services, bảo mật & phân quyền (tóm tắt — chi tiết ở 07-migrations-models.md)

- RBAC tự triển khai tương đương Spatie (morph `model_type`/`model_id`),
  không cài package; 7 vai trò thật do seeder tạo: `Super Admin`, `Admin`,
  `Product Manager`, `Order Manager`, `Inventory Manager`,
  `Customer Support`, `Customer`; 23 quyền dạng `module.action`.
- Mật khẩu chỉ lưu hash; secret cổng thanh toán/vận chuyển để ở `.env`/secret
  manager, không vào database, không commit.
- Payload webhook lọc secret trước khi lưu; `settings` chỉ lộ ra storefront
  khi `is_public = 1`; giá vốn `cost_price` không lộ API khách hàng.
- Thao tác nhạy cảm của admin ghi `activity_logs`; tài khoản DB của ứng dụng
  chỉ cấp quyền trên database của dự án (K.2).

## I. Dữ liệu mẫu (seed — chi tiết ở 08-seeders-testing.md)

Seeder theo module, idempotent và chặn trên production (trừ cờ
`SEED_ALLOW_PRODUCTION=true`) đã chạy thật: RBAC 7 role/23 permission,
đúng 1 Super Admin + 20 khách, 10 danh mục, 3 thương hiệu, 10 màu,
5 size, 4 bộ sưu tập thương hiệu, 30 sản phẩm/204 biến thể/120 ảnh, 1 kho, tồn kho
qua `InventoryService`, 4 phương thức thanh toán + 3 vận chuyển dự kiến
(chưa tích hợp thật), 5 mã `WELCOME10`/`NEWUSER50`/`FASHION15`/
`SUMMER20`/`FREESHIP` (thay bộ mã cũ gồm `VELNORA10` ở tầng database),
10 đơn `ORD-202612-0001..0010`, 24 đánh giá, 4 banner, 5 trang dự thảo.
Số lượng từng bảng ở mục E của 08-seeders-testing.md. Không seed secret
hay thông tin ngân hàng chưa được xác nhận.

## J. Kiểm thử & rollback (tóm tắt — chi tiết ở 08-seeders-testing.md)

- 45 test tự động (4403 assertions) chạy trên MySQL thật, database riêng
  `fashion_store_test` (phpunit.xml), không đụng dữ liệu seed dev:
  số lượng seed chính xác/idempotent/guard production/factories
  (`SeederDataTest`), biến thể/SKU, giỏ hàng, snapshot đơn, giữ/hủy/
  fulfill tồn kho, webhook idempotent, coupon, RBAC, review, `GET /` 200.
- Đã kiểm chứng rollback migration (55 → 1 → 55 bảng) và đồng thời
  2 process tranh tồn kho = 1 (đúng một đơn thành công, 3/3 lần).
- Rollback migration chỉ dùng ở môi trường phát triển/test; production ưu
  tiên migration sửa tiến (forward fix) và backup trước thay đổi lớn (K.7).

## K. Hướng dẫn triển khai

### K.1. Cài MySQL 8

Cài MySQL Server 8.x theo hệ điều hành (gói chính thức của Oracle hoặc
Docker). Ví dụ Docker cho môi trường phát triển (đổi mật khẩu root bằng giá
trị của bạn, không dùng nguyên văn ở production):

```sh
docker run --name velnora-mysql -e MYSQL_ROOT_PASSWORD=<mat-khau-root-cua-ban> \
  -p 3306:3306 -d mysql:8
```

Kiểm tra phiên bản và charset mặc định:

```sql
SELECT VERSION();
SHOW VARIABLES LIKE 'character_set_server';
```

### K.2. Tạo database và user riêng cho ứng dụng

```sql
CREATE DATABASE fashion_store
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE fashion_store_test
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE USER 'velnora_app'@'127.0.0.1' IDENTIFIED BY '<mat-khau-manh-cua-ban>';
GRANT ALL PRIVILEGES ON fashion_store.* TO 'velnora_app'@'127.0.0.1';
GRANT ALL PRIVILEGES ON fashion_store_test.* TO 'velnora_app'@'127.0.0.1';
FLUSH PRIVILEGES;
```

Không dùng tài khoản root cho ứng dụng; không cấp quyền toàn server. Host
đổi theo nơi ứng dụng chạy (`127.0.0.1` khi app kết nối qua TCP như `.env`
hiện tại; thêm grant cho `'velnora_app'@'localhost'` nếu dùng socket).
Database `fashion_store_test` dành riêng cho test tự động (mục J).

### K.3. Cấu hình `.env` (mẫu, không chứa secret thật)

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=fashion_store
DB_USERNAME=velnora_app
DB_PASSWORD=<mat-khau-cua-ban>
```

File `.env` thật không commit lên git; chỉ commit `.env.example` với
placeholder như trên. Sau khi sửa `.env`, chạy `php artisan config:clear`.

### K.4. Chạy migration

```sh
php artisan migrate:status   # xem trạng thái trước khi chạy
php artisan migrate          # tạo 47 bảng domain + 8 bảng hệ thống Laravel
```

Migration phải tạo bảng theo thứ tự phụ thuộc khóa ngoại (users/danh mục
trước, đơn/thanh toán sau) hoặc thêm FK ở bước riêng; generated column
(`quantity_available`, `color_key`, `size_key`, `variant_key`), CHECK và
FULLTEXT khai trong migration tương ứng.

### K.5. Seed dữ liệu mẫu

```sh
php artisan db:seed
```

Chạy lại lần hai để kiểm chứng idempotent: không lỗi, không nhân đôi
vai trò/sản phẩm/đơn/mã giảm giá; mật khẩu admin không bị ghi đè.

### K.6. Kiểm thử sau triển khai

```sh
php artisan test   # 45 test trên DB riêng fashion_store_test (phpunit.xml
                   # đặt DB_CONNECTION=mysql, DB_DATABASE=fashion_store_test;
                   # host/user/password kế thừa .env, không hardcode secret)
php artisan migrate:status
```

Kiểm tra tay tối thiểu trên database phát triển:

```sql
SHOW TABLES;                                   -- đủ 55 bảng (47 domain + 8 Laravel)
SHOW CREATE TABLE inventory;                   -- quantity_available là generated column
SHOW CREATE TABLE product_variants;            -- UNIQUE (product_id, color_key, size_key)
SELECT COUNT(*) FROM sizes;                    -- 5: XS, S, M, L, XL
SELECT code, discount_type FROM coupons;       -- WELCOME10, NEWUSER50, FASHION15, SUMMER20, FREESHIP
```

### K.7. Rollback

```sh
php artisan migrate:rollback --step=1   # lùi một đợt migration (chỉ dev)
php artisan migrate:fresh --seed        # XOÁ SẠCH và tạo lại (chỉ dev/test)
```

`migrate:fresh` phá hủy toàn bộ dữ liệu — tuyệt đối không chạy ở production.
Production: backup (`mysqldump`) trước migration lớn, ưu tiên migration sửa
tiến thay vì rollback khi đã có dữ liệu thật, và kiểm thử migration trên bản
sao dữ liệu trước.

## Quy ước xuyên suốt

FK `RESTRICT` bảo vệ lịch sử, `CASCADE` chỉ bảng trung gian/phụ thuộc thật,
`SET NULL` khi con sống độc lập hoặc đã snapshot; soft delete chọn lọc
(không ở orders/payments/histories/inventory_transactions/activity_logs);
trạng thái string không ENUM cứng; CHECK giá/tồn/rating; xem chi tiết ở
B.3, D.0, E.1 và F.
