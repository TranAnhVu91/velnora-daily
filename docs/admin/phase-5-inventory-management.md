# Admin Giai đoạn 5 — Inventory Management UI

Trang **Tồn kho** tại `/admin` (route nội bộ `inventory`), dùng Admin Inventory API
27 routes sẵn có (`docs/api/inventory-module.md`). Không đổi schema, không thêm
package/font, không thêm route API. Mọi thay đổi số lượng đi qua
`InventoryService` (transaction + khóa dòng + sổ cái bất biến).

## Giao diện

- **Tổng quan kho**: 6 thẻ từ `GET /admin/inventory/dashboard` (tổng SKU, tồn vật
  lý, giữ chỗ, khả dụng, sắp hết, hết hàng); lọc theo kho thì thẻ theo kho đó.
- **Danh sách theo SKU/kho**: ảnh sản phẩm, tên, SKU, màu/size, kho, vật lý,
  giữ chỗ, khả dụng, ngưỡng cảnh báo, trạng thái (Còn hàng/Sắp hết/Hết hàng).
  Tìm SKU/tên không dấu, lọc kho/danh mục/thương hiệu/màu/size/trạng thái tồn,
  sắp xếp, phân trang. Bảng cuộn ngang trên màn hình hẹp.
- **Cảnh báo**: tab riêng dùng `GET /admin/inventory/alerts`; liên kết
  "Xem cảnh báo tồn kho" trên Dashboard mở đúng tab này.
- **Chi tiết SKU**: tồn từng kho + tổng, lịch sử sổ cái bất biến (loại giao
  dịch, trước/thay đổi/sau theo khả dụng, lý do, người thực hiện, thời gian,
  chứng từ/đơn liên quan nếu có; khóa idempotency nội bộ không hiển thị),
  phân trang sổ cái, đối chiếu sổ cái (chỉ `inventory.manage`).
- **Thao tác** (panel + modal xác nhận, lý do bắt buộc, idempotency key sinh
  khi mở form, chống gửi đúp): nhập hàng, xuất hàng, hàng hỏng, hàng trả về,
  điều chỉnh tăng/giảm (delta) hoặc kiểm kê về số đếm thực (`set_on_hand`),
  chuyển kho (chọn kho đích khác kho nguồn), sửa ngưỡng cảnh báo.
  Giao diện chặn trước xuất/hỏng/chuyển vượt khả dụng; backend kiểm tra độc
  lập (không xuất dưới reserved, không tồn âm) và trả 422 khi vi phạm.
- **Kho hàng**: danh sách kèm số dòng tồn/tổng vật lý/giữ chỗ/khả dụng, thêm/
  sửa (tên, mã, địa chỉ, tỉnh/thành, điện thoại, trạng thái, mặc định), đặt
  mặc định, ngừng hoạt động/kích hoạt lại, xóa kho trống. Kho có tồn/sổ cái
  hoặc kho mặc định duy nhất bị backend chặn xóa (422) — ngừng hoạt động thay thế.
- Toast/loading/empty/error/retry theo hệ thống Admin Giai đoạn 1.

## Phân quyền

| Quyền | Giao diện |
|---|---|
| `inventory.view` | Xem tổng quan/danh sách/cảnh báo/chi tiết/sổ cái/kho |
| `inventory.manage` | Nhập/xuất/hỏng/hoàn, ngưỡng cảnh báo, đối chiếu, CRUD kho |
| `inventory.adjust` | Điều chỉnh/kiểm kê |
| `inventory.transfer` | Chuyển kho |

Nút ẩn theo permission thật từ API đăng nhập; backend kiểm tra độc lập
(403 khi thiếu quyền, kể cả `inventory.manage` không mặc nhiên có adjust/transfer).

## Thay đổi backend tối thiểu

- `AdminInventoryService::inventoryRelations()` eager-load `primaryImage`.
- `InventoryResource` trả thêm `product.image_url` (ảnh chính, null nếu chưa có).

## Kiểm chứng

- Test mới `AdminInventoryManagementTest` (3 test): `image_url` + cảnh báo +
  dashboard, lý do bắt buộc + chặn xuất/kiểm kê dưới reserved, chuyển kho mặc
  định + xóa kho trống/chặn xóa kho mặc định duy nhất.
- Toàn bộ suite: **166 test / 5.764 assertions passed** (trước Giai đoạn 5:
  163 / 5.744). Tổng API giữ nguyên **173 routes**.
- Probe jsdom trên server dev bằng tài khoản Inventory Manager tạm: danh sách
  + 6 thẻ, nhập/xuất/hỏng/hoàn/điều chỉnh delta/kiểm kê về số đếm, sửa ngưỡng
  rồi khôi phục, tìm SKU, chi tiết + sổ cái + đối chiếu khớp, tạo kho, chuyển
  kho đi/về, ngừng hoạt động kho, tab cảnh báo, console sạch. Probe phát hiện
  và đã sửa lỗi giao diện đọc sai khóa `inventory` của API chi tiết SKU.
- Dữ liệu probe dọn về seed: 204 dòng tồn, 1 kho, 21 user, 30 sản phẩm, SKU
  thao tác về đúng tồn gốc. Bút toán sổ cái probe net-zero còn lại trong sổ
  cái bất biến (không sửa/xóa sổ cái), đối chiếu vẫn khớp.

## Giới hạn

- Chưa kiểm chứng Chromium thật (jsdom + breakpoint CSS như các giai đoạn trước).
- Idempotency tồn kho vẫn theo cơ chế hiện có (chưa có cột/bảng riêng).
- Xóa kho chỉ áp dụng kho trống chưa có sổ cái; kho đã vận hành dùng ngừng hoạt động.
