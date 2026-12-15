# A. Phân tích nghiệp vụ — Database VELNORA DAILY

> Phạm vi: thiết kế cơ sở dữ liệu cho website thương mại điện tử thời trang nữ
> **VELNORA DAILY** (Laravel 13.46.0, PHP 8.3.6, MySQL 8 InnoDB,
> `utf8mb4_unicode_ci`). Storefront hiện là Blade prototype dùng mock data +
> localStorage; tài liệu này là nền để chuyển sang backend thật, **chưa** khẳng
> định thanh toán/xác thực/đơn hàng thật đã hoạt động.

## A.1. Bối cảnh và mục tiêu

- Bán lẻ B2C thời trang nữ cao cấp tại Việt Nam, giao diện tiếng Việt, tiền VND,
  ưu tiên điện thoại; khách 20–35 tuổi, định vị boutique thanh lịch, tối giản.
- MVP (P0 theo PRD): storefront, giỏ hàng/checkout **không bắt buộc tài khoản**,
  COD + chuyển khoản/QR + một cổng thanh toán (dự kiến, chưa tích hợp thật),
  sản phẩm theo biến thể màu/size (SKU, tồn riêng), tồn kho 3 lớp, đơn hàng
  8 trạng thái, mã giảm giá cơ bản, báo cáo cơ bản, phân quyền nội bộ RBAC.
- Ngoài MVP: app mobile, đa ngôn ngữ/tiền tệ, B2B, điểm thưởng, POS, AI gợi ý.
  Schema chừa chỗ mở rộng (đa kho, đa kênh qua `orders.source`, barcode) nhưng
  không xây trước tính năng chưa chốt.

## A.2. Module nghiệp vụ và nhu cầu dữ liệu

| # | Module | Nhu cầu dữ liệu chính | Bảng |
|---|---|---|---|
| 1 | Identity & Customer | Tài khoản đăng nhập của khách hàng và nhân viên nội bộ; Hồ sơ mở rộng 1-1 của khách hàng, tách khỏi users để bảng xác thực gọn.… | `users`, `customer_profiles`, `customer_addresses` |
| 2 | Catalog Taxonomy | Danh mục thời trang phân cấp (Áo khoác, Blazer, Váy, Áo len, Sơ mi, Chân váy, Quần, Set đồ…).; Thương hiệu của sản phẩm (VELNORA DAILY và thương hiệu đối tác nếu có sau này).… | `categories`, `brands`, `collections` |
| 3 | Product | Sản phẩm gốc (SPU); Bảng trung gian n-n sản phẩm ↔ danh mục… | `products`, `product_categories`, `collection_products`, `product_images`, `colors`, `sizes`, `product_variants` |
| 4 | Inventory | Kho hàng; Tồn kho 3 lớp theo biến thể × kho… | `warehouses`, `inventory`, `inventory_transactions` |
| 5 | Cart & Wishlist | Giỏ hàng của khách đăng nhập hoặc khách vãng lai (guest_token/session).; Dòng giỏ hàng theo biến thể… | `carts`, `cart_items`, `wishlists`, `wishlist_items` |
| 6 | Order | Đơn hàng; Dòng đơn với snapshot tên/SKU/màu/size/giá — lịch sử không đổi khi catalog thay đổi.… | `orders`, `order_items`, `order_addresses`, `order_status_histories`, `order_notes` |
| 7 | Payment | Phương thức thanh toán cấu hình được; Khoản thanh toán của đơn… | `payment_methods`, `payments`, `payment_transactions`, `refunds` |
| 8 | Shipping | Phương thức giao hàng và phí cơ bản; Vận đơn xuất kho cho đơn… | `shipping_methods`, `shipments`, `shipment_histories` |
| 9 | Promotion | Mã giảm giá; Lượt dùng mã giảm giá gắn với đơn, chống dùng vượt giới hạn và phục vụ đối soát.… | `coupons`, `coupon_usages`, `product_promotions` |
| 10 | RBAC | Vai trò RBAC tự triển khai tương đương Spatie; Quyền chi tiết dạng module.action, ví dụ products.create, orders.cancel.… | `roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions` |
| 11 | Review | Đánh giá sản phẩm, có kiểm duyệt; Ảnh khách đính kèm đánh giá.… | `product_reviews`, `product_review_images` |
| 12 | Content | Banner trang chủ/chiến dịch theo vị trí hiển thị và lịch chạy.; Trang nội dung/chính sách (giới thiệu, đổi trả, bảo mật, FAQ…)… | `banners`, `pages`, `newsletters` |
| 13 | System & Audit | Cấu hình hệ thống dạng key-value có kiểu; Nhật ký audit hành động nội bộ/hệ thống, append-only.… | `settings`, `activity_logs` |

Tổng cộng **47 bảng** thuộc **13 module**, **68 quan hệ khóa ngoại**
(chi tiết ở `02-architecture.md`, `03-erd.md`, `05-relationships.md`).

## A.3. Frontend (storefront) cần gì từ database

- **Trang chủ/Collections:** banner theo vị trí + lịch chạy (`banners`), 4 bộ
  sưu tập Everyday Essentials / Minimalist Office / Casual Elegance / Timeless
  Collection (`collections`, `collection_products` có thứ tự editorial),
  New Arrivals/Best Sellers suy ra từ `products.is_new_arrival`,
  `published_at` và doanh số `order_items`.
- **Danh sách sản phẩm (PLP):** lọc theo danh mục, bộ sưu tập, màu, size, chất
  liệu (`products.material`), khoảng giá biến thể, còn hàng
  (`inventory.quantity_available > 0`); sắp xếp giá/mới nhất/bán chạy; tìm kiếm
  tiếng Việt có dấu và không dấu (`products.search_text` + FULLTEXT).
- **Chi tiết sản phẩm (PDP):** gallery theo màu (`product_images.color_id`),
  chọn màu + size **S/M/L** (seed thêm XS/XL, có thể chưa mở bán), tồn theo
  từng biến thể, bảng size (nội dung tĩnh/trang `pages`), khuyến mãi đang chạy
  (`product_promotions`), đánh giá đã duyệt (`product_reviews`).
- **Giỏ hàng/Wishlist:** khách vãng lai dùng `carts.guest_token`, đăng nhập thì
  gộp giỏ; wishlist gắn user. Giá trong giỏ luôn lấy tươi từ biến thể, chỉ chốt
  giá khi đặt đơn (snapshot ở `order_items`).
- **Checkout:** không bắt buộc tài khoản (`orders.user_id` NULL được), địa chỉ
  snapshot (`order_addresses`), mã giảm giá (mẫu `VELNORA10` giảm 10%), phương
  thức thanh toán COD + chuyển khoản/QR dự kiến, phí giao theo
  `shipping_methods` (ngưỡng freeship mẫu 1.500.000₫ và phí mẫu 35.000₫ trong
  prototype **chưa phải chính sách chính thức**).
- **Tài khoản:** hồ sơ, sổ địa chỉ, lịch sử/chi tiết đơn, wishlist, đổi mật
  khẩu. Xác thực thật thuộc giai đoạn backend; schema `users` đã sẵn sàng.
- **Nội dung/dịch vụ:** trang chính sách, FAQ, liên hệ (`pages`), newsletter
  (`newsletters`, xác thực hai bước), cấu hình public (`settings.is_public`).

## A.4. Admin (nội bộ) cần gì từ database

- Quản lý catalog: danh mục phân cấp, thương hiệu, bộ sưu tập, sản phẩm, biến
  thể SKU/màu/size, ảnh, khuyến mãi, banner, trang nội dung.
- Quản lý tồn kho: nhập/xuất/điều chỉnh/kiểm kê theo kho, cảnh báo
  `reorder_point`, sổ cái `inventory_transactions` để đối soát.
- Quản lý đơn: 8 trạng thái, ghi chú nội bộ, lịch sử trạng thái, in/xuất vận
  đơn, thu COD, xác nhận chuyển khoản thủ công, hoàn tiền.
- Quản lý khách, đánh giá (kiểm duyệt), mã giảm giá, newsletter.
- Phân quyền RBAC theo vai trò (Super Admin/Admin/Product Manager/Order Manager/Inventory Manager/Customer Support/Customer) và quyền chi
  tiết `module.action`; mọi thao tác nhạy cảm ghi `activity_logs`.
- Báo cáo cơ bản: doanh thu theo ngày/trạng thái, sản phẩm bán chạy, tồn kho
  thấp, hiệu quả mã giảm giá — đều suy ra từ `orders`, `order_items`,
  `inventory`, `coupon_usages` (không cần bảng báo cáo riêng ở MVP).

## A.5. Quy tắc nghiệp vụ cốt lõi (database phải bảo vệ)

1. **Tồn kho 3 lớp:** `quantity_available = quantity_on_hand − quantity_reserved`
   (generated column). Đặt đơn thành công → tăng `reserved`; xuất kho → giảm cả
   `on_hand` và `reserved`; hủy đơn → giảm `reserved` **đúng một lần**.
2. **Chống bán vượt tồn:** transaction + `SELECT … FOR UPDATE`
   (`lockForUpdate`) trên dòng `inventory`, kiểm tra `available >= quantity`
   ngay trong transaction; CHECK `reserved <= on_hand` là chốt chặn cuối.
3. **Snapshot đơn hàng:** tên sản phẩm, SKU, màu, size, giá, địa chỉ, mã giảm,
   phương thức thanh toán/giao hàng được chép vào đơn; catalog đổi sau đó
   không làm sai lịch sử.
4. **Tiền tệ:** `DECIMAL(14,2)` VND, không dùng float; tổng đơn tính ở server,
   không tin số tiền client gửi lên.
5. **Thanh toán idempotent:** webhook/IPN gửi lại không tạo giao dịch trùng
   nhờ UNIQUE `(gateway, gateway_transaction_id)` và `idempotency_key`;
   COD/chuyển khoản thủ công xác nhận qua `payments` + `payment_transactions`
   loại `manual_confirm`.
6. **Mã giảm giá:** kiểm tra hạn, giới hạn tổng/theo user, đơn tối thiểu, trần
   giảm trong cùng transaction đặt đơn; `coupon_usages` UNIQUE theo đơn.
7. **Không xoá chứng từ:** đơn, thanh toán, hoàn tiền, sổ tồn, lịch sử trạng
   thái, audit log không soft delete và không xoá cứng trong vận hành; sai sót
   sửa bằng chứng từ ngược (hủy đơn, hoàn tiền, điều chỉnh tồn).
8. **Trạng thái dạng string** (không ENUM cứng) để thêm trạng thái không cần
   sửa schema; tập giá trị hợp lệ do ứng dụng kiểm soát và ghi trong
   data dictionary.
9. **Đánh giá:** chỉ khách đã mua (gắn `order_item_id`) mới là
   `is_verified_purchase`; đánh giá qua kiểm duyệt mới hiển thị.
10. **Bảo mật dữ liệu:** mật khẩu hash, secret cổng thanh toán để ở `.env`/secret
    manager (không vào DB), payload webhook lọc secret trước khi lưu, setting
    chỉ lộ khi `is_public = 1`.

## A.6. Giả định và điểm còn thiếu — cần chốt trước khi vận hành thật

| # | Điểm chưa chốt | Giả định trong schema | Ảnh hưởng nếu đổi |
|---|---|---|---|
| 1 | Bán độc lập hay song song sàn/mạng xã hội (đa kênh) | Một nguồn tồn duy nhất, `orders.source` + đa kho chừa sẵn; chưa đồng bộ tồn đa kênh | Nếu bán đa kênh cần cơ chế giữ tồn/đồng bộ theo kênh, có thể thêm bảng kênh bán và quy tắc phân bổ tồn |
| 2 | Chính sách đổi trả/đổi size (thời hạn, phí, điều kiện) | `refunds`, trạng thái đơn `returned`, nhập lại kho `return_in` đã sẵn; chưa có bảng yêu cầu đổi trả riêng | Có thể cần bảng `return_requests` khi chính sách chốt; hiện xử lý thủ công qua ghi chú đơn |
| 3 | Cổng thanh toán cụ thể (MoMo/VNPay/ZaloPay/thẻ…) | `payment_methods.gateway`, `payments.gateway_transaction_id`, webhook idempotent thiết kế trung lập cổng | Tích hợp thật cần thêm chữ ký, mapping trạng thái, đối soát theo cổng đã chọn |
| 4 | Đơn vị vận chuyển cụ thể | `shipping_methods.carrier`, `shipments.tracking_code`, lịch sử vận đơn trung lập | API vận chuyển thật cần mapping mã tỉnh/phường, webhook trạng thái, phí theo cân nặng/khu vực |
| 5 | **10.000 user là tổng số hay đồng thời** | Ghi nhận là **giả định cần chốt**; PRD giả định 500 đồng thời, đỉnh khuyến mãi gấp 5–10 lần. Schema thiết kế index/lock sẵn sàng mở rộng (mục F) cho cả hai cách hiểu | Nếu 10.000 **đồng thời** thật: cần thêm cache, queue, read replica, kiểm thử tải và có thể tách dịch vụ tồn kho; database đơn lẻ vẫn đúng nhưng cần hạ tầng đi kèm |
| 6 | Phí giao, ngưỡng freeship, điều kiện `VELNORA10` | Số mẫu trong prototype (35.000₫, freeship từ 1.500.000₫, giảm 10%) chỉ là dữ liệu seed mẫu | Chốt chính sách rồi cập nhật seed/settings, không đổi schema |
| 7 | Pháp nhân, địa chỉ, email/hotline, tài khoản ngân hàng nhận chuyển khoản | Chưa đưa vào schema dạng cứng; để ở `settings`/nội dung trang | Bổ sung khi có thông tin chính thức; tuyệt đối không bịa số tài khoản |
| 8 | Một kho hay nhiều kho, có cửa hàng vật lý/POS không | `warehouses` đa kho, seed 1 kho mặc định | POS/đa kho cần quy tắc chọn kho trừ tồn và chuyển kho (`transfer_in/out` đã chừa) |
| 9 | Cộng dồn khuyến mãi sản phẩm + mã giảm giá | `product_promotions.priority`, một mã/đơn; quy tắc cộng dồn do ứng dụng quyết | Chốt quy tắc trước khi mở khuyến mãi thật để tránh giảm chồng ngoài ý muốn |
| 10 | Thuế VAT hiển thị trong giá hay cộng thêm | `orders.tax_total` dự phòng, mặc định 0 | Cần chốt cách tính và xuất hoá đơn nếu có |

## A.7. Ngoài phạm vi tài liệu này

Thiết kế API, giao diện admin, tích hợp cổng thanh toán/vận chuyển thật, và
việc nối Blade prototype vào database thuộc các giai đoạn sau; tài liệu này chỉ
chốt cấu trúc dữ liệu và quy tắc mà các giai đoạn đó phải tuân theo.
