# Giai đoạn 3 — Product Management UI (Admin VELNORA DAILY)

> Phạm vi: giao diện quản lý sản phẩm trong `/admin` dùng Admin Product/Variant/Image
> API sẵn có (xem `docs/api/product-module.md`), bổ sung tối thiểu bulk + export CSV.
> Không đổi schema, không thêm package/font. Dừng chờ xác nhận trước Giai đoạn 4
> (Catalog Management: danh mục/thương hiệu/màu/size/bộ sưu tập).

## 1. Giao diện

- **Danh sách** (`#/products`): bảng checkbox, ảnh, tên/slug, SKU (SKU sản phẩm hoặc
  SKU biến thể đại diện), danh mục, thương hiệu, giá bán, giá gốc, số biến thể,
  tổng tồn khả dụng (aggregate các kho), trạng thái, ngày tạo, thao tác
  Xem/Sửa/Xóa/Khôi phục. Tìm kiếm debounce 350ms (tên/slug/SKU không dấu),
  lọc danh mục/thương hiệu/trạng thái/khoảng giá/đã xóa, sắp xếp, phân trang
  10/20/50. Bảng cuộn ngang trên mobile.
- **Chi tiết**: thông tin, giá, danh mục/bộ sưu tập, chất liệu, mô tả, bảo quản,
  hình ảnh (alt + ảnh chính), bảng biến thể kèm tồn khả dụng.
- **Thêm/Sửa**: tên, slug tự đề xuất từ tên (sửa được), SKU sản phẩm, thương hiệu,
  trạng thái draft/active (Đang bán = published)/inactive/archived, danh mục và
  bộ sưu tập (checkbox), giá bán, giá gốc gạch ngang, giá vốn (chỉ hiện khi có
  `inventory.view`), chất liệu, mô tả ngắn/chi tiết, bảo quản, meta title, nổi bật.
  Database chỉ có `price` + `compare_at_price` nên không có trường "giá khuyến mãi"
  riêng; schema không có tags nên không hiển thị trường giả.
- **Biến thể**: bảng màu × size, thêm/sửa/ngừng bán/xóa mềm/khôi phục, SKU tự đề
  xuất từ SKU sản phẩm + màu + size (sửa được), giá riêng, giá gốc, barcode.
  Hệ thống chống trùng SKU toàn hệ thống và trùng tổ hợp màu/size (422).
  Tồn kho chỉ hiển thị đọc; biến thể mới khởi tạo tồn 0, nhập/điều chỉnh tồn thuộc
  Giai đoạn 5 qua Inventory Service — không sửa tồn tùy tiện ở form sản phẩm.
- **Hình ảnh**: upload nhiều ảnh thật JPG/PNG/WebP ≤ 5MB/ảnh, tối đa 20/lần
  (kiểm tra MIME + nội dung thật ở backend, tên UUID), preview trước khi tạo,
  alt text sửa trực tiếp, đặt ảnh chính, sắp xếp ←/→ (reorder API), xóa kèm xác nhận.
  Khi tạo mới, ảnh chờ được tải lên ngay sau khi sản phẩm tạo thành công.
- **Bulk**: chọn nhiều → đổi trạng thái, gán thêm danh mục, xóa mềm; xác nhận trước,
  kết quả báo số đã xử lý/bỏ qua. **Xuất CSV** theo bộ lọc hiện tại (BOM tiếng Việt,
  chống formula injection). **Import chưa triển khai** ở giai đoạn này (ghi rõ trên UI,
  không có nút giả) để tránh ghi hàng loạt chưa kiểm chứng.
- Menu/nút ẩn theo permission thật (`products.view/create/update/delete/restore/
  manage_variants/manage_images`); backend kiểm tra độc lập bằng Policy/RBAC.
  Toast, skeleton loading, empty/error + thử lại, modal xác nhận thao tác nguy hiểm.
  Form giữ nguyên dữ liệu đang nhập khi thêm/đổi biến thể hoặc chọn ảnh (draft).

## 2. API bổ sung (ngoài API sản phẩm sẵn có)

| Method | Endpoint | Quyền | Mô tả |
|---|---|---|---|
| POST | `/api/v1/admin/products/bulk` | `products.delete` (action delete) / `products.update` (status, assign_category) | `{action: delete\|status\|assign_category, ids[1..200], status?, category_id?}`; transaction, ID không tồn tại bỏ qua, ghi audit `activity_logs` (`products.bulk.*`), trả `{affected, requested, skipped}` |
| GET | `/api/v1/admin/products/export` | `products.view` | CSV theo cùng bộ lọc danh sách, tối đa 5000 dòng, escape formula injection |

Danh sách admin (`GET /admin/products`) bổ sung `stock_available` (tổng
`quantity_available` các kho của biến thể chưa xóa, aggregate subquery không N+1)
và `representative_sku` (SKU biến thể đầu tiên). Tổng API: **160 routes**.

## 3. Kiểm chứng

- Test mới `AdminProductManagementTest`: 4 test — tổng tồn/SKU đại diện, bulk
  status/gán danh mục/xóa + audit, RBAC theo action + validation + guest/customer,
  export CSV lọc + escape formula. CRUD/biến thể/ảnh/SKU trùng/upload nguy hiểm đã có
  test ở `AdminProductApiTest`/`AdminVariantImageApiTest`.
- Probe jsdom trên server dev thật (Product Manager tạm): đăng nhập, danh sách
  20/30 sản phẩm, tìm "dam lua" ra 2, tạo sản phẩm + biến thể (slug/SKU tự đề xuất),
  sửa giá, bulk đổi trạng thái, bulk xóa, lọc Đã xóa + khôi phục, console không lỗi JS.
  Upload ảnh thật 201, file PHP đội lốt JPG 422, SKU biến thể trùng 422 qua API.
- Dữ liệu probe đã dọn: DB dev về đúng seed (30 sản phẩm, 21 user).
- Chưa kiểm chứng tràn ngang bằng Chromium thật (môi trường không có); bảng dùng
  cuộn ngang + breakpoint sẵn có của Admin Foundation.
