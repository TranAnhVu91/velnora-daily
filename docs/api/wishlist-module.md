# Module Wishlist — API `/api/v1/wishlist`

Danh sách yêu thích thật cho khách vãng lai và khách hàng đăng nhập, nối
storefront (badge/tim trên card, PDP, quick view, drawer Sản Phẩm Yêu Thích,
trang `#/wishlist`, tab yêu thích trong Account).

## Nhận diện chủ wishlist

- **Guest**: dùng **chung guest token với Cart** (header `X-Guest-Token`,
  server cấp 64 ký tự). Database chỉ lưu bản băm SHA-256 vào
  `wishlists.session_id` (cùng cơ chế `carts.session_id`), không lưu token gốc.
  - Token đã có giỏ guest: wishlist gắn vào đúng token đó, không cấp token mới.
  - Chưa có token/token lạ: server cấp token mới, trả `data.guest_token`
    (client lưu localStorage) và tạo kèm giỏ guest cùng token để Cart API
    tái sử dụng — giỏ và yêu thích luôn chung một token.
  - Wishlist guest hết hạn sau **30 ngày** không hoạt động (gia hạn khi
    thêm/xóa); hết hạn thì bị xóa và tạo lại trống.
- **Customer**: Bearer Sanctum, wishlist `default` của tài khoản; tài khoản
  bị khóa trả 403.
- Đăng nhập/đăng ký gửi kèm `guest_token`: server gộp wishlist guest vào
  tài khoản (không trùng sản phẩm) và trả `data.wishlist` kèm
  `merge.merged_items`, cùng lúc với merge giỏ. Wishlist guest bị xóa sau gộp.
- Đăng xuất: storefront bỏ token cũ, tải giỏ + wishlist guest mới.

## Migration

Schema gốc `wishlists` chỉ có `user_id` NOT NULL nên guest không thể có
wishlist trên server. Migration
`2026_12_14_000015_add_guest_support_to_wishlists` là thay đổi tối thiểu,
cộng thêm: `user_id` nullable, `session_id` (index), `expires_at`.
Không đổi dữ liệu hiện có; `down()` xóa wishlist guest rồi khôi phục
nguyên trạng.

## Endpoint

| Method | Đường dẫn | Mô tả |
|---|---|---|
| GET | `/api/v1/wishlist` | Xem danh sách; tự tạo nếu chưa có, trả `guest_token` khi mới cấp |
| POST | `/api/v1/wishlist/items` | Thêm sản phẩm `{product_id, product_variant_id?}` — idempotent, không trùng; tối đa 200 mục |
| DELETE | `/api/v1/wishlist/items/{product}` | Xóa một sản phẩm (theo product id) |
| DELETE | `/api/v1/wishlist` | Xóa toàn bộ |
| POST | `/api/v1/wishlist/check` | Kiểm tra nhiều sản phẩm cùng lúc `{product_ids[]}` (tối đa 200) → `wishlist_product_ids` cho trạng thái tim/badge |
| POST | `/api/v1/wishlist/merge` | Gộp wishlist guest vào customer (bắt buộc `auth:sanctum` + tài khoản active), body `{guest_token}` hoặc header `X-Guest-Token` |

Rate limit 120/phút. Response chuẩn `{success, message, data, meta}`.
Mọi thao tác chỉ chạm wishlist của chính chủ token/tài khoản — xóa sản phẩm
trong wishlist người khác trả 422 như không tồn tại (chống IDOR).

## Dữ liệu trả về

Mỗi mục gồm `id`, `product_id`, `product_variant_id`, `added_at`,
`is_published`, `in_stock`, `quantity_available` (tổng các kho), `issue`
tiếng Việt khi không mua được, `product` (tên/slug/danh mục/ảnh/giá/giá gốc/
trạng thái) và `variants[]` (SKU/màu/size/giá/giá gốc/tồn khả dụng) để
drawer dựng chọn màu/size và thêm giỏ đúng biến thể qua Cart API.
Không lộ tồn theo kho hay giá vốn.

Quy tắc trạng thái:

- Chỉ thêm được sản phẩm **published** (active + đã tới ngày xuất bản);
  sản phẩm draft/ngừng bán/không tồn tại trả 422.
- Sản phẩm đã lưu mà sau đó ngừng bán hoặc hết hàng **vẫn hiển thị** kèm
  `issue` rõ ràng, không tự xóa âm thầm; storefront khóa nút Thêm Vào Giỏ
  cho mục có `issue`.
- Giá/tồn luôn lấy tươi từ product/variant hiện tại.

## Storefront

- Tim trên card/PDP/quick view, badge header, drawer, trang wishlist và tab
  Account đọc/ghi API; bấm tim phản hồi ngay (optimistic) và **rollback**
  kèm thông báo nếu API lỗi.
- Wishlist localStorage cũ được migrate lên API một lần khi boot rồi xóa
  key `velnora_daily_wishlist`; mục đã ngừng bán bị bỏ qua kèm thông báo.
- Chọn màu/size + Thêm Vào Giỏ trong drawer qua Cart API như trước;
  "Chuyển sang yêu thích" ở trang giỏ thêm wishlist qua API rồi mới xóa
  khỏi giỏ, Hoàn tác làm ngược lại.
- Loading/error + nút Thử Lại ở drawer, trang wishlist và tab Account.

## Kiểm thử

`tests/Feature/Api/WishlistApiTest.php` — 6 test: guest thêm/trùng/xóa/xóa
toàn bộ + chung token với Cart, token Cart gắn wishlist, IDOR guest/customer,
draft không thêm được nhưng mục cũ hiển thị trạng thái khi ngừng bán/hết
hàng, merge khi đăng nhập/đăng ký không trùng, wishlist guest hết hạn và
merge yêu cầu đăng nhập.
