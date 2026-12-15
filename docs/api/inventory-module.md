# Module Inventory — Backend/API (VELNORA DAILY)

> Phạm vi: tồn kho admin (danh sách/chi tiết/dashboard/cảnh báo), kho hàng,
> biến động nhập/xuất/hỏng/điều chỉnh/hoàn hàng/chuyển kho, lịch sử sổ cái,
> đối soát sổ cái. Tiếp nối Module Product (xem `product-module.md`).
> Không gồm Cart/Order/Payment module mới; không đổi schema domain
> (`transaction_type` là `varchar(64)` không enum nên bổ sung type
> `EXPORT`/`DAMAGE`/`TRANSFER_OUT`/`TRANSFER_IN` không cần migration);
> Blade storefront không bị sửa.

## 1. Kiến trúc

```
routes/api.php                                   → /api/v1/admin/inventory...
app/Http/Controllers/Api/V1/Admin/               → Inventory, InventoryTransaction, Warehouse
app/Http/Requests/Api/V1/Admin/                  → Form Request từng thao tác (chỉ validated())
app/Http/Resources/Api/V1/                       → Inventory, InventoryTransaction, Warehouse Resource
app/Services/InventoryService.php                → ĐIỂM DUY NHẤT thay đổi số lượng tồn
                                                   (import/export/damage/return/adjustment/transfer
                                                   + reserve/release/fulfill sẵn có của OrderService)
app/Services/Api/AdminInventoryService.php       → query danh sách/dashboard/sổ cái/đối soát/CRUD kho
app/Policies/InventoryPolicy.php, WarehousePolicy.php
app/Exceptions/IdempotencyConflictException.php  → HTTP 409
```

Không Repository thừa. Controller mỏng: Policy → Form Request → Service →
Resource → `ApiResponse` (chuẩn `success/message/data/meta`, lỗi
`success/message/errors` như Module Product).

### Mô hình tồn 3 lớp + sổ cái

- `quantity_on_hand` (vật lý), `quantity_reserved` (giữ chỗ cho đơn),
  `quantity_available = on_hand - reserved` (cột generated, không ghi trực tiếp).
- Mọi biến động: `DB::transaction` + `lockForUpdate` trên dòng tồn
  (chuyển kho khóa cả hai dòng theo thứ tự `warehouse_id` tăng dần chống
  deadlock), ghi `inventory_transactions` bất biến gồm
  `quantity_before/quantity_change/quantity_after` (**theo available**),
  `reference_type/reference_id`, `reason`, `created_by`.
  Fulfill đơn có `quantity_change = 0` vì available không đổi (quy ước sẵn có).
- Không bao giờ âm, không giảm `on_hand` xuống dưới `reserved`
  (tức không xuất/điều chỉnh/chuyển quá `available`). Vi phạm → `422`,
  không ghi bút toán, rollback toàn bộ.
- Nhập/hoàn hàng/chuyển vào chỉ vào kho `active`; xuất/hỏng/điều chỉnh/
  chuyển ra được phép ở kho `inactive` (dọn kho trước khi ngừng dùng).
- `stock_status`: `out_of_stock` (available = 0), `low_stock`
  (0 < available ≤ `reorder_point`, reorder_point > 0), `in_stock` còn lại.

### Phân quyền (RBAC, không theo tên role)

| Permission | Phạm vi |
|---|---|
| `inventory.view` | Xem tồn/dashboard/cảnh báo/chi tiết/lịch sử sổ cái/danh sách kho |
| `inventory.manage` | CRUD kho, nhập/xuất/hỏng/hoàn hàng, `reorder_point`, đối soát (reconcile) |
| `inventory.adjust` *(mới)* | Điều chỉnh kiểm kê delta/set |
| `inventory.transfer` *(mới)* | Chuyển kho |

Tổng **29 permissions / 7 roles** (27 của Module Product + 2 mới, seed
idempotent qua `RolePermissionSeeder`). Gán: Super Admin tất cả; Admin tất cả
trừ `roles.manage`; Inventory Manager đủ 4 quyền inventory; Product/Order
Manager chỉ `inventory.view`. Guest → `401`, customer/thiếu permission → `403`.
`inventory.manage` **không** mặc nhiên gồm adjust/transfer.

## 2. Endpoint

Tất cả dưới `/api/v1/admin/inventory`, Bearer token Sanctum + tài khoản active,
rate limit API 120 req/phút như Module Product.

| Method | Endpoint | Permission | Mô tả |
|---|---|---|---|
| GET | `/` | view | Danh sách tồn phân trang/lọc/sort (mục 3) |
| GET | `/dashboard?warehouse_id=` | view | Tổng SKU/sản phẩm/kho, on_hand/reserved/available, hết/thấp/còn hàng |
| GET | `/alerts` | view | Chỉ hết hàng + tồn thấp (nhận đủ filter mục 3) |
| GET | `/reconcile` | manage | Đối soát sổ cái vs tồn (chỉ đọc, mục 6) |
| GET | `/{inventoryId}` | view | Chi tiết một dòng variant × warehouse |
| GET | `/variants/{variantId}/warehouses/{warehouseId}` | view | Chi tiết theo variant × kho (404 nếu chưa có dòng tồn) |
| GET | `/variants/{variantId}` | view | Tồn một biến thể trên mọi kho + totals |
| GET | `/products/{productId}` | view | Totals sản phẩm + từng biến thể (phân trang theo biến thể) |
| POST | `/import` | manage | Nhập kho → 201 |
| POST | `/export` | manage | Xuất kho thủ công (reason bắt buộc) → 201 |
| POST | `/damage` | manage | Hàng hỏng/hao hụt (reason bắt buộc) → 201 |
| POST | `/return` | manage | Nhập lại hàng khách trả → 201 |
| POST | `/adjustment` | adjust | Điều chỉnh kiểm kê delta hoặc set_on_hand → 201 |
| POST | `/transfer` | transfer | Chuyển kho nguyên tử → 201 |
| PUT/PATCH | `/{inventoryId}/reorder-point` | manage | Cập nhật ngưỡng tồn thấp |
| PUT/PATCH | `/variants/{variantId}/warehouses/{warehouseId}/reorder-point` | manage | Như trên; tạo dòng tồn 0 nếu chưa có |
| GET | `/transactions` | view | Lịch sử sổ cái, lọc mục 5 |
| GET | `/transactions/{id}` | view | Chi tiết bút toán |
| GET | `/warehouses` | view | Danh sách kho + tổng tồn từng kho |
| POST | `/warehouses` | manage | Tạo kho → 201 |
| GET | `/warehouses/{id}` | view | Chi tiết kho |
| PUT/PATCH | `/warehouses/{id}` | manage | Sửa kho |
| DELETE | `/warehouses/{id}` | manage | Xóa cứng, chỉ khi kho trống & không mặc định |
| POST | `/warehouses/{id}/restore` | manage | Kích hoạt lại kho `inactive` → `active` |

27 route mới (tổng API 94 route). Sổ cái **không có** route sửa/xóa:
`PUT/PATCH/DELETE /transactions/{id}` → `405`.

> Kho hàng không có cột soft-delete trong schema hiện tại và không đổi schema,
> nên `DELETE` là xóa cứng có điều kiện, còn `restore` là kích hoạt lại kho
> đã đặt `status=inactive`. Kho còn dòng tồn/bút toán/shipment không xóa được
> (422) — ngừng dùng bằng `status=inactive` để giữ đối soát.

## 3. Danh sách tồn / cảnh báo — tham số

| Param | Validation | Ý nghĩa |
|---|---|---|
| `page`, `per_page` | int ≥1, per_page 1–100 (mặc định 20) | Phân trang; >100 → 422 |
| `keyword` | string ≤200 | Tên sản phẩm có/không dấu (collation + slug ASCII, "dam lua" khớp "Đầm Lụa") + SKU sản phẩm/biến thể/barcode; `%_\` được escape |
| `sku` | string ≤100 | Lọc gần đúng SKU biến thể |
| `warehouse_id`, `product_id`, `product_variant_id` (alias `variant_id`) | int ≥1 | Theo kho/sản phẩm/biến thể |
| `category_id`, `brand_id`, `color_id`, `size_id` | int ≥1 | Theo danh mục/thương hiệu/màu/size |
| `stock_status` | `in_stock\|low_stock\|out_of_stock` | Trạng thái tồn |
| `min_available`, `max_available` | int 0–1.000.000 | Khoảng tồn khả dụng |
| `sort` | whitelist | `available_asc/desc`, `on_hand_asc/desc`, `reserved_asc/desc`, `sku_asc` (mặc định)/`sku_desc`, `product_name_asc/desc`, `newest`, `oldest`; ngoài whitelist → 422 |

Mỗi dòng: `id, product_variant_id, warehouse_id, quantity_on_hand,
quantity_reserved, quantity_available, reorder_point, stock_status,
is_low_stock, variant{id,sku,barcode,status,color,size}, product{id,name,slug,
sku,status,brand}, warehouse{...}, created_at, updated_at`. Eager loading
variant/product/brand/color/size/warehouse (không N+1); biến thể/sản phẩm đã
xóa mềm vẫn hiện kèm `status/deleted_at` để đối soát.

Dashboard trả: `warehouse_id, total_inventory_rows, total_skus,
total_sku_codes, total_products, total_warehouses, active_warehouses,
total_on_hand, total_reserved, total_available, out_of_stock_count,
low_stock_count, in_stock_count`.

## 4. Biến động tồn — body & validation

Chung (import/export/damage/return):

```json
{
  "product_variant_id": 12,        // bắt buộc, tồn tại, chưa xóa mềm (alias: variant_id)
  "warehouse_id": 1,               // bắt buộc, tồn tại
  "quantity": 5,                   // bắt buộc, int 1..1.000.000
  "reason": "Nhập đợt 2",          // bắt buộc với export/damage; tối đa 200 ký tự
  "reference_type": "PurchaseOrder", // tùy chọn, phải đi cặp với reference_id
  "reference_id": 77,
  "idempotency_key": "po-2026-001" // tùy chọn 8..128 ký tự [A-Za-z0-9._:/-],
                                   // hoặc header Idempotency-Key
}
```

Adjustment thay `quantity` bằng **đúng một** trong `delta` (int khác 0,
±1.000.000) hoặc `set_on_hand` (int 0..1.000.000, tồn vật lý đích; phải
≥ reserved; set đúng số hiện tại → 422), `reason` bắt buộc.
Transfer: `product_variant_id, from_warehouse_id, to_warehouse_id`
(khác nhau), `quantity`, `reason` bắt buộc, reference/idempotency như trên.

Response biến động (201; replay idempotency 200):

```json
{ "success": true, "message": "Nhập kho thành công.",
  "data": {
    "inventory": { "id": 12, "quantity_on_hand": 15, "quantity_reserved": 3,
                   "quantity_available": 12, "stock_status": "in_stock", "...": "..." },
    "transaction": { "id": 301, "transaction_type": "IMPORT",
                     "quantity_before": 7, "quantity_change": 5, "quantity_after": 12,
                     "reference_type": "PurchaseOrder", "reference_id": 77,
                     "reason": "Nhập đợt 2", "created_by": 1 },
    "idempotent_replay": false },
  "meta": { "idempotent_replay": false } }
```

Transfer trả `data{quantity, source, destination, transactions{out,in},
idempotent_replay}` — hai bút toán `TRANSFER_OUT`/`TRANSFER_IN` cùng reference.

### Idempotency (không đổi schema)

Khi gửi `idempotency_key`, service kiểm tra bút toán gốc **trong transaction
sau khi khóa dòng tồn** (chống trùng cả khi gửi đồng thời cùng variant×kho):

- Có kèm `reference_type+reference_id`: cặp reference là khóa duy nhất theo
  (variant, warehouse, transaction_type) — transfer kiểm cả hai phía.
- Không có reference: lưu `reference_type = "idempotency:" . sha256(user|thao tác|variant|kho|key)`,
  `reference_id = null` trong sổ cái.
- Gửi lại cùng key + cùng payload → `200`, `idempotent_replay=true`, trả
  bút toán gốc, **không** cộng/trừ lần hai (kể cả adjustment set sau khi tồn
  đã đổi bởi thao tác khác; giá trị đích được ghi kèm reason `[set_on_hand=N]`
  để đối chiếu).
- Cùng key nhưng khác số lượng/giá trị đích → `409`.
- Không gửi key: reference chỉ là liên kết chứng từ, không chống trùng
  (một phiếu nhập có thể có nhiều dòng). Giới hạn: chưa có cột
  idempotency riêng/unique index DB nên cơ chế dựa vào khóa dòng tồn +
  kiểm tra trong transaction; hai request khác variant/kho dùng cùng key
  được coi là hai thao tác khác nhau (marker có phạm vi variant×kho).

## 5. Lịch sử sổ cái — tham số

`product_variant_id`/`variant_id`, `product_id`, `warehouse_id`,
`type`/`transaction_type` ∈ `IMPORT, EXPORT, DAMAGE, ADJUSTMENT,
ORDER_RESERVED, ORDER_RELEASED, ORDER_FULFILLED, RETURN, TRANSFER_OUT,
TRANSFER_IN`, `reference_type`, `reference_id`, `order_id`, `order_number`
(lọc bút toán của đơn qua reference `App\Models\Order`), `created_by`,
`date_from`, `date_to` (chỉ có ngày thì tính hết ngày; from > to → 422),
`keyword` như mục 3, `sort=newest` (mặc định)/`oldest`, `page/per_page`.
Bút toán gồm variant/product/warehouse/creator (id + tên, không lộ email).

## 6. Đối soát (reconcile)

`GET /reconcile?warehouse_id=&product_variant_id=&only_discrepancies=1&page=&per_page=`
(chỉ đọc, `inventory.manage`). Mỗi dòng variant×warehouse kiểm tra:
`SUM(quantity_change)` = `quantity_available` hiện tại, chuỗi
before/after liên tục, `after = before + change` từng bút toán.
Trả `data{summary{checked_rows, discrepancy_rows, is_consistent, ...},
rows[...]}` + `meta` phân trang; mỗi row có `sku, warehouse_code,
quantity_on_hand/reserved/available, ledger_available, difference,
transactions_count, is_consistent, issues[]` với issue ∈
`balance_mismatch | chain_break | arithmetic_mismatch | missing_ledger |
missing_inventory_row`. Mặc định chỉ trả dòng lệch; `only_discrepancies=0`
trả mọi dòng. Endpoint không tự sửa dữ liệu.

## 7. Kho hàng — body & quy tắc

```json
{ "name": "Kho Đà Nẵng", "code": "KHO-DA-NANG",   // code bắt buộc, duy nhất,
                                                  // [A-Z0-9-_], tự chuẩn hóa chữ hoa
  "address": "...", "province": "Đà Nẵng", "phone": "0901000009",
  "status": "active",                              // active|inactive
  "is_default": false }
```

Danh sách lọc `keyword` (tên/code/tỉnh), `status`, `is_default`,
`sort=name_asc|name_desc|code_asc|code_desc|newest|oldest`, phân trang;
kèm `inventory_rows_count, total_on_hand/reserved/available, transactions_count`.

Quy tắc kho mặc định: kho active đầu tiên tự làm mặc định nếu chưa có;
đặt kho mới làm mặc định sẽ tắt mặc định cũ trong cùng transaction; kho
mặc định phải `active`; không bỏ mặc định/vô hiệu hóa/xóa kho mặc định
duy nhất (422 — đặt kho khác làm mặc định trước). Xóa kho còn dòng tồn
(kể cả tồn 0), bút toán hoặc shipment → 422.

## 8. Bảo mật & toàn vẹn

- Guest `401`; customer/thiếu permission `403`; biến thể/kho không tồn tại
  hoặc biến thể đã xóa mềm khi biến động → `422`; ID không tồn tại khi xem
  chi tiết → `404`; sai method → `405`; validation → `422`; xung đột
  idempotency → `409`; rate limit → `429`; lỗi hệ thống `500` message chung.
- Chỉ `validated()` + `$fillable` sẵn có: gửi `id/quantity_on_hand/is_admin`
  trong body bị bỏ qua (chống mass assignment).
- Query builder binding + escape LIKE + sort whitelist (chống SQL injection).
- Chống bán vượt giữ nguyên: `reserve/release/fulfill` của OrderService
  không đổi; xuất/điều chỉnh/chuyển đều tôn trọng `reserved` và khóa dòng.
- Không log token/mật khẩu; `created_by` lấy từ token, không nhận từ body.

## 9. Vận hành

```bash
php artisan migrate                              # không migration mới ở module này
php artisan db:seed --class=RolePermissionSeeder # idempotent: 29 permissions
php artisan serve
php artisan test                                 # DB fashion_store_test riêng
```

Ví dụ:

```bash
TOKEN=... # lấy từ POST /api/v1/auth/login (không ghi token vào tài liệu/log)
curl localhost:8000/api/v1/admin/inventory/dashboard -H "Authorization: Bearer $TOKEN"
curl -X POST localhost:8000/api/v1/admin/inventory/import \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -H 'Idempotency-Key: po-2026-001' \
  -d '{"product_variant_id":12,"warehouse_id":1,"quantity":5,"reason":"Nhập đợt 2"}'
```

## 10. Giới hạn đã biết

- Idempotency chưa có cột/unique index riêng (mục 4); khi có migration
  riêng nên bổ sung bảng/cột idempotency + unique index.
- Kho chưa có soft delete (mục 2); địa chỉ kho seed vẫn là dữ liệu mẫu
  chờ xác nhận trước vận hành thật.
- Reconcile quét sổ cái theo chunk 1.000 bút toán; kho rất lớn nên chạy
  lọc theo `warehouse_id` và/hoặc đưa vào job nền ở giai đoạn sau.
- Chưa nối Blade storefront vào API; chưa có module Cart/Order/Payment
  (reserve/release/fulfill vẫn là service nội bộ cho OrderService).
