# Giai đoạn 10 — Final Testing (nghiệm thu cuối Admin)

Ngày kiểm chứng: 14/12/2026. Phạm vi: kiểm thử tích hợp, bảo mật,
responsive/accessibility, hiệu năng; sửa lỗi phát hiện; không thêm tính
năng mới, không đổi schema/package/font, không sửa storefront.

Nền: Admin Giai đoạn 1–9, **251 API routes** (258 routes tổng),
RBAC **34 permissions / 7 roles**.

## 1. Toàn bộ test suite

| Hạng mục | Kết quả |
|---|---|
| `php artisan test` (trước GĐ10) | 190 passed / 6.166 assertions |
| `php artisan test` (sau sửa lỗi GĐ10) | **193 passed / 6.174 assertions, 0 failed** (~41s) |
| `php artisan route:list` | 251 API routes / 258 routes tổng |

Test mới ở Giai đoạn 10:

- `AdminProductManagementTest::test_admin_list_query_count_does_not_grow_per_row`
  — hồi quy N+1 danh sách sản phẩm (mục 5).
- `AdminFinalTestingTest` (2 test) — hồi quy trùng tên hàm global trong
  Admin Blade (mục 4) + trang `/admin`, `/admin/login` render 200.

## 2. Luồng tích hợp end-to-end (server dev thật, HTTP)

Probe bằng tài khoản tạm đủ 6 vai trò nhân sự + khách đăng ký mới,
dọn sạch về seed sau kiểm chứng. **63/63 kiểm tra PASS** (gồm bảo mật
và hiệu năng ở mục 3, 5):

1. Đăng nhập Admin thành công cả 6 vai trò: Super Admin, Admin,
   Product Manager, Order Manager, Inventory Manager, Customer Support.
   Customer Support không thấy doanh thu Dashboard, endpoint revenue 403.
2. Product Manager tạo sản phẩm + biến thể màu/size + upload ảnh thật
   (201); file PHP đội lốt JPG bị 422.
3. Inventory Manager nhập tồn 5; gửi lại cùng `Idempotency-Key` không
   cộng đôi (on_hand vẫn 5).
4. Khách đăng ký (trường `roles`/`is_admin` gửi kèm bị bỏ qua — vẫn là
   Customer), thêm giỏ 2 sản phẩm, đặt đơn COD thành công; thông báo
   Admin hiện đơn chờ xác nhận; khách khác xem đơn bị 404 (IDOR).
5. Order Manager chuyển đơn confirm → process → ship → deliver →
   complete; đơn `completed`, COD `paid`; tồn sau giao 3, reserved 0.
6. Doanh thu: báo cáo và Dashboard tăng đúng **1.000.000₫**/đơn probe
   (2 × 500.000, không cộng phí giao 35.000) — seed 6.550.000 →
   8.550.000 sau 2 đơn probe; Dashboard trễ tối đa 30s do cache đã
   ghi tài liệu Giai đoạn 2, báo cáo cập nhật ngay.
7. Khách viết đánh giá → `pending`, chưa hiện public; Admin duyệt →
   hiện public kèm nội dung. (Order Manager không có `reviews.moderate`
   theo ma trận quyền hiện tại — đúng thiết kế, kiểm duyệt thuộc
   Super Admin/Admin/Product Manager/Customer Support.)
8. Nhật ký kiểm toán ghi nhận thao tác; không lộ mật khẩu/token;
   cài đặt khóa bí mật (`smtp_password`, `app_key`) bị 422.

Sau probe, dữ liệu tạm đã xóa: DB dev về đúng seed — 21 user
(1 Super Admin + 20 khách), 30 sản phẩm, 204 biến thể, 120 ảnh,
204 dòng tồn, 10 đơn, 10 thanh toán, 5 vận đơn, 24 đánh giá
(4 chờ duyệt), 4 bộ sưu tập, doanh thu seed 6.550.000₫. Kèm theo dọn
3 user probe đã xóa mềm còn sót từ các giai đoạn trước và 1 thư mục
ảnh upload mồ côi. Server kiểm tra đã dừng.

## 3. Bảo mật

| Kiểm tra | Kết quả |
|---|---|
| Guest gọi 15 nhóm Admin API (dashboard/products/orders/customers/inventory/staff/roles/audit-logs/reports/settings/notifications/payments/shipments/coupons/reviews) | Tất cả 401 |
| Customer đăng nhập Admin | 403, không cấp token |
| Customer token gọi Admin API | 403 |
| Customer Support thiếu quyền: tạo sản phẩm, nhập kho, nhân viên, audit, báo cáo doanh thu, cài đặt, hủy đơn | Tất cả 403 |
| IDOR: khách xem đơn của khách khác | 404 |
| Mass assignment khi đăng ký (`roles`, `is_admin`) | Bị bỏ qua, vẫn Customer |
| SQL injection keyword/sort (admin + public) | Không trả toàn bộ, không 500 (422 với sort) |
| Upload PHP đội lốt JPG | 422 |
| Token đăng xuất rồi dùng lại | 401 |
| Token hết hạn (`expires_at` quá khứ) | 401 |
| Đăng nhập sai mật khẩu | 401 thông điệp chung |
| 404/422 | Không lộ stack trace/SQL |
| Audit log + settings | Che dữ liệu nhạy cảm; khóa bí mật bị 422 |

## 4. Lỗi phát hiện và đã sửa

### 4.1. [Nghiêm trọng] Menu "Thêm sản phẩm" sập — trùng tên hàm `fieldErr`

Admin Blade có hai hàm global cùng tên `fieldErr`: bản form sản phẩm
(Giai đoạn 3, đọc `pform.errors`) và bản form catalog (Giai đoạn 4,
đọc `cat.form.errors`). Khai báo sau ghi đè khai báo trước nên mở
"Thêm sản phẩm"/sửa sản phẩm khi chưa từng mở form catalog ném
`TypeError: Cannot read properties of null (reading 'errors')` và form
không mở; nếu đã mở catalog trước thì lỗi validation sản phẩm đọc
nhầm form catalog. Sửa: đổi tên bản catalog thành `catFieldErr`
(khai báo + 5 điểm gọi). Kiểm chứng lại bằng jsdom: form mở đúng,
28/28 mục menu không lỗi JS.

### 4.2. [Trung bình] Trùng tên hàm `fmtDateTime`

Bản Giai đoạn 9 ghi đè bản Giai đoạn 6, làm mất định dạng
`dd/mm/yyyy hh:mm` toàn Admin. Sửa: bỏ bản trùng, giữ một định dạng
thống nhất. Test hồi quy `AdminFinalTestingTest` chặn mọi trùng tên
hàm global trong Admin Blade về sau.

### 4.3. [Nhẹ] Accessibility + nhãn cũ

- Hai select thao tác hàng loạt (`bulk-status`, `bulk-cat`) và ô chọn
  ảnh sản phẩm (`pf-files`) thiếu nhãn truy cập → bổ sung `aria-label`.
- Chân sidebar còn ghi "Giai đoạn 9 — Quản lý hệ thống" → đổi thành
  "Quản trị hệ thống".

## 5. Hiệu năng (dữ liệu seed, server dev)

Thời gian phản hồi median 5 lần (HTTP thật):

| API | Median |
|---|---|
| Dashboard overview / full | 24ms / 23ms |
| Danh sách sản phẩm Admin | 58ms |
| Danh sách đơn / tồn / khách | 34ms / 42ms / 30ms |
| Báo cáo doanh thu | 31ms |
| Audit logs | 24ms |
| Public products | 79ms |

Đếm truy vấn (dispatch trong process): phát hiện N+1 danh sách sản
phẩm Admin — `ProductResource`/`ProductVariantResource` gọi
`hasPermissionTo('inventory.view')` cho từng dòng (20 dòng = 32
queries, 32 dòng = 44 queries). Sửa bằng cache kết quả theo request:
**13 queries bất kể 20 hay 50 dòng**; Dashboard full giảm 48 → 16
queries. Các danh sách khác hằng số theo trang: đơn 14, tồn 16,
khách 12, báo cáo 10–16, audit 11, thông báo 17, public products 17.

Kích thước HTML một file: `/admin` ~348 KB, storefront `/` ~495 KB
(chưa nén; production nên bật gzip/brotli ở web server/CDN).

**Không load test 10.000 user**: chưa rõ 10.000 là tổng tài khoản hay
đồng thời, chưa có số đơn/ngày và đỉnh khuyến mãi — cần chốt các số
này trước khi thiết kế tải (PRD giả định 500 đồng thời, đỉnh gấp
5–10 lần).

## 6. Responsive / accessibility

Kiểm chứng jsdom trên server thật (môi trường không có Chromium nên
không đo layout/tràn ngang thật): đủ 6 độ rộng 1440/1280/1024/768/
390/360, đăng nhập Super Admin, mở lần lượt **28/28 mục menu** —
không lỗi JS, nút đều có tên truy cập, ảnh đều có `alt`, bảng đều
nằm trong `.tbl-wrap` cuộn ngang, còn 0 input thiếu nhãn sau sửa
mục 4.3. CSS: ≤1024px sidebar thu gọn icon, ≤768px sidebar drawer +
hamburger, nội dung chính không margin trái; bảng `min-width`
520–1040px đều trong vùng cuộn ngang. Kiểm chứng tràn ngang bằng
trình duyệt thật vẫn còn thiếu (giới hạn xuyên suốt các giai đoạn).

## 7. Checklist production (chưa thực hiện — cần quyết định/vận hành thật)

- [ ] Mailer thật + `APP_URL` đúng domain (hiện `MAIL_MAILER=log`,
      email đặt lại mật khẩu/xác nhận đơn chưa gửi thật).
- [ ] Cổng thanh toán thật (chưa chốt nhà cung cấp/tài khoản nhận
      tiền; hiện COD + chuyển khoản ghi nhận thủ công, không QR giả).
- [ ] Đơn vị vận chuyển thật (hiện cập nhật vận đơn thủ công; phí/
      thời gian giao là dự kiến chờ thương hiệu chốt).
- [ ] `storage:link`/CDN cho ảnh upload; bật nén gzip/brotli.
- [ ] Cân nhắc cookie HttpOnly thay token Admin/storefront ở
      localStorage (giới hạn XSS).
- [ ] Đổi/xóa tài khoản seed dev, đổi mật khẩu Super Admin seed.
- [ ] Giới hạn CORS theo origin thật; HTTPS + HSTS ở web server.
- [ ] Sao lưu MySQL định kỳ + diễn tập khôi phục; giám sát lỗi/log.
- [ ] Chốt thông tin chính thức: liên hệ, chính sách, phí giao,
      ngưỡng freeship — đồng bộ cài đặt Admin sang storefront.
- [ ] Load test sau khi chốt tổng/đồng thời 10.000 user, đơn/ngày,
      đỉnh khuyến mãi.

## 8. Giới hạn còn lại (trung thực)

- Chưa kiểm chứng tràn ngang/in phiếu bằng Chromium thật.
- Thông báo suy ra từ trạng thái hiện tại, chưa có bảng notifications
  + hàng đợi; ghi chú khách hàng/lượt hữu ích/lý do kiểm duyệt lưu
  `activity_logs`; idempotency tồn kho/đơn hàng chưa có bảng/cột
  unique riêng — quy mô lớn nên tách riêng.
- Import sản phẩm từ file chưa triển khai (UI ghi rõ).
- Dashboard cache 30s; báo cáo tồn kho tối đa 200 SKU tồn thấp nhất.
- Dữ liệu catalog/giá/tồn/đánh giá/liên hệ hiện là seed phát triển,
  chưa phải dữ liệu vận hành thật.
- File hướng dẫn trong repo yêu cầu cài thêm package setup — không
  thực hiện vì ngoài phạm vi và trái ràng buộc không thêm package.

## 9. Kết luận nghiệm thu Admin

Admin Dashboard/Back-office hoàn chỉnh 10 giai đoạn: Foundation,
Dashboard, Sản phẩm, Catalog, Tồn kho, Đơn hàng (thanh toán/vận
chuyển/mã giảm/đánh giá), Khách hàng, Nhân viên & RBAC, Hệ thống
(thông báo/audit/báo cáo/cài đặt/nội dung), Final Testing.
251 API routes, RBAC 34 permissions/7 roles, 193 test /
6.174 assertions PASS, luồng tích hợp và bảo mật kiểm chứng thật
trên server dev, dữ liệu probe đã dọn về seed.
