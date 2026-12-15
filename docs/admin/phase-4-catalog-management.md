# Giai đoạn 4 — Catalog Management (Admin VELNORA DAILY)

> Phạm vi: giao diện quản trị 5 mục catalog trong `/admin` — Danh mục, Thương hiệu,
> Màu sắc, Kích thước, Bộ sưu tập. Tận dụng Admin Category/Brand/Collection API
> sẵn có, bổ sung Admin API màu/size + tải ảnh catalog. Không đổi schema,
> không thêm package/font. Dừng chờ xác nhận trước Giai đoạn 5 (Inventory UI).

## 1. Giao diện

- **Danh mục** (`#/categories`): cây cha/con thụt lề theo cấp, số danh mục con và
  số sản phẩm liên kết thật, thêm/sửa/xóa mềm/khôi phục, bật/tắt trạng thái,
  thứ tự hiển thị, ảnh (tải lên thật hoặc đường dẫn), slug tự đề xuất, mô tả,
  meta title/description. Chọn danh mục cha loại trừ chính nó và hậu duệ;
  backend chống vòng lặp cha–con.
- **Thương hiệu** (`#/brands`): CRUD/khôi phục/bật-tắt, logo (tải lên thật hoặc
  đường dẫn), mô tả, thứ tự, số sản phẩm liên kết.
- **Màu sắc** (`#/colors`): swatch theo mã HEX, bộ chọn màu + nhập HEX
  (`#RRGGBB`, tự chuẩn hóa viết hoa), slug tự đề xuất, trạng thái hoạt động,
  thứ tự, số biến thể đang dùng.
- **Kích thước** (`#/sizes`): tên, mã size duy nhất (tự viết hoa), trạng thái,
  thứ tự, số biến thể đang dùng. Schema hiện tại không có cột nhóm kích thước
  nên không hiển thị trường giả.
- **Bộ sưu tập** (`#/collections`): CRUD/khôi phục/bật-tắt, ảnh, mô tả, thứ tự,
  ngày bắt đầu/kết thúc, meta; trong form sửa có panel sản phẩm thuộc bộ sưu tập,
  tìm sản phẩm để gắn và gỡ sản phẩm. Bốn bộ sưu tập thương hiệu hiện tại
  (Everyday Essentials, Minimalist Office, Casual Elegance, Timeless Collection)
  hiển thị đúng tên/thứ tự/số sản phẩm từ API.
- Cả 5 mục: tìm kiếm debounce, lọc trạng thái (và đã xóa với mục xóa mềm),
  sắp xếp (thứ tự/tên/mới nhất/cũ nhất/nhiều sản phẩm), phân trang 10/20/50,
  xác nhận trước khi xóa, toast, skeleton, empty/error + thử lại, bảng cuộn
  ngang trên mobile. Menu/nút theo permission thật; backend kiểm tra độc lập.

## 2. Quy tắc toàn vẹn khi xóa

- Danh mục còn danh mục con hoặc sản phẩm liên kết: **chặn xóa (422)** kèm số
  lượng cụ thể; hướng dẫn chuyển dữ liệu hoặc tắt trạng thái.
- Thương hiệu còn sản phẩm: **chặn xóa (422)**.
- Màu/size đang được biến thể dùng: **chặn xóa (422)**; hai bảng này không có
  xóa mềm trong schema nên chỉ xóa hẳn khi không còn biến thể nào dùng, còn lại
  dùng trạng thái ngừng hoạt động.
- Bộ sưu tập xóa mềm (khôi phục được, giữ liên kết sản phẩm).

## 3. API bổ sung

| Endpoint | Quyền | Chức năng |
|---|---|---|
| `GET/POST /api/v1/admin/colors` | xem: `colors.manage`/`products.view`; tạo: `colors.manage` | Danh sách (keyword/is_active/sort/phân trang, kèm `variants_count`) / tạo |
| `GET/PUT/PATCH/DELETE /api/v1/admin/colors/{id}` | `colors.manage` | Chi tiết/sửa/xóa (chặn khi đang dùng) |
| `GET/POST /api/v1/admin/sizes` | xem: `sizes.manage`/`products.view`; tạo: `sizes.manage` | Danh sách / tạo |
| `GET/PUT/PATCH/DELETE /api/v1/admin/sizes/{id}` | `sizes.manage` | Chi tiết/sửa/xóa (chặn khi đang dùng) |
| `POST /api/v1/admin/catalog/images` | một trong `categories/brands/collections.manage` | Tải ảnh JPG/PNG/WebP ≤ 5 MB, lưu `storage/app/public/catalog/Y/m` tên UUID, trả `image_path` |

- Danh mục/thương hiệu/bộ sưu tập dùng API sẵn có; danh sách bổ sung tham số
  `sort` và `children_count` (danh mục).
- Validation: slug duy nhất kể cả bản ghi đã xóa mềm, HEX `#RRGGBB`, mã size
  duy nhất chỉ gồm chữ in hoa/số/gạch, danh mục cha không tạo vòng lặp.
- Audit `activity_logs`: `categories/brands/collections/colors/sizes`
  `.created/.updated/.deleted/.restored` và
  `collections.products_attached/.products_detached` (kèm user, IP, user agent;
  không ghi secret).
- Tổng API sau giai đoạn này: **173 routes**.

## 4. Phân quyền

Thêm 2 permission `colors.manage`, `sizes.manage` qua `RolePermissionSeeder`
(tổng **33 permissions / 7 roles**), gán cho Super Admin, Admin và
Product Manager. Nhân sự chỉ có `products.view` vẫn đọc được màu/size để dựng
form sản phẩm nhưng không tạo/sửa/xóa được (backend trả 403).

## 5. Kiểm chứng

- `AdminCatalogManagementTest`: 7 test / 70 assertions — CRUD màu/size, HEX/slug/
  mã size trùng-sai, chặn xóa khi đang dùng (màu/size/thương hiệu/danh mục),
  vòng lặp danh mục, gắn/gỡ sản phẩm bộ sưu tập, audit + khôi phục,
  tải ảnh catalog + file độc hại, RBAC guest/customer/thiếu quyền.
- Probe jsdom trên server dev thật bằng tài khoản Product Manager tạm: mở đủ
  5 mục (10 danh mục dạng cây, 3 thương hiệu, 10 màu, 5 size, đúng 4 bộ sưu tập
  thương hiệu), tạo + xóa màu qua giao diện, panel sản phẩm bộ sưu tập và tìm
  sản phẩm để gắn; console không lỗi JS. Dữ liệu probe đã dọn về seed
  (21 user, 10 màu, 5 size, 4 bộ sưu tập, 30 sản phẩm).
- Chưa kiểm chứng tràn ngang bằng Chromium thật (môi trường không có);
  đã kiểm chứng jsdom + bảng cuộn ngang/breakpoint sẵn có.

## 6. Giới hạn

- Nhóm kích thước theo loại sản phẩm chưa có trong schema — cần migration riêng
  nếu thương hiệu chốt nhu cầu này.
- Ảnh catalog tải lên lưu ở disk `public`; production cần `storage:link` và
  cân nhắc CDN. Token Admin vẫn ở localStorage (giới hạn XSS đã ghi ở Giai đoạn 1).
