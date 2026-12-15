# VELNORA DAILY — Website Thương Mại Điện Tử Thời Trang Nữ

Storefront thời trang nữ cao cấp tối giản (Luxury Minimalist) cho phụ nữ 20–35 tuổi tại Việt Nam: trang chủ editorial, danh sách/chi tiết sản phẩm theo biến thể màu–size, giỏ hàng, checkout frontend, tài khoản, 8 trang dịch vụ khách hàng và các trang thông tin.

> **Cập nhật nối Product API (14/12/2026):** bản Blade trong Laravel
> (`resources/views/velnora.blade.php`) đã nối catalog thật từ Product API
> `/api/v1` (Homepage/PLP/PDP/quick view/search/menu), giỏ/wishlist
> localStorage gắn variant/SKU/giá thật và chặn theo tồn khả dụng; API lỗi
> báo error state + thử lại, không fallback mock. Checkout/account/auth vẫn
> chưa nối backend. Chi tiết mapping/giới hạn: README mục Storefront và
> `docs/api/product-module.md`. Phần dưới mô tả kiến trúc prototype gốc.
>
> **Trạng thái prototype gốc: Frontend Prototype.** Chưa có Backend, Database, cổng thanh toán hay hệ thống xác thực thật. Dữ liệu sản phẩm là mock data trong code; giỏ hàng/wishlist/nháp checkout/newsletter lưu ở localStorage của trình duyệt. Nút hoàn tất đặt hàng **không** tạo đơn và **không** trừ tiền — chỉ thông báo chưa kết nối hệ thống. Tài liệu này chỉ mô tả những gì thực sự tồn tại trong source.

## 1. Công nghệ sử dụng

| Hạng mục | Hiện tại |
|---|---|
| Ngôn ngữ | HTML5, CSS thuần (custom properties/design tokens), JavaScript thuần (ES5-style, classic script, `"use strict"`) |
| Framework/Thư viện | Không dùng framework JS/CSS; không có dependency runtime |
| Font | Playfair Display (tiêu đề) + Be Vietnam Pro (nội dung) — Google Fonts |
| Routing | Hash router tự xây (`#/`, `#/shop`, `#/product/<id>`, `#/cart`, `#/checkout`, `#/account`, `#/login`, `#/register`, `#/forgot-password`, `#/page/<key>`, `#/contact`, `#/search`, `#/wishlist`, `#/collections`, 404) |
| State | Một object `state` trong phiên + `StorageService` bọc localStorage |
| Build | Không có bước build/package manager ở giai đoạn prototype: một file `index.html` tự chứa + thư mục `assets/` |
| Định hướng production (theo PRD) | Laravel (PHP) + MySQL + Blade + Tailwind CSS — cấu trúc service layer trong code đã chuẩn bị điểm tích hợp (xem mục 8) |

## 2. Yêu cầu môi trường

- Trình duyệt hiện đại (Chrome/Edge/Firefox/Safari gần đây) có hỗ trợ CSS custom properties, `color-mix()`, ES6 cơ bản (`normalize`, `Array.prototype.find` không dùng — code giữ phong cách tương thích rộng).
- Không cần Node.js, PHP hay database để chạy prototype.

## 3. Chạy Development

Mở trực tiếp `index.html` bằng trình duyệt, hoặc phục vụ tĩnh bằng bất kỳ static server nào, ví dụ:

```bash
# Python
python3 -m http.server 8000
# hoặc Node
npx serve .
```

rồi truy cập `http://localhost:8000`.

## 4. Build Production

Prototype không có bước build: xuất bản nguyên trạng `index.html` + `assets/`. Khi chuyển sang Laravel theo PRD, các module trong file sẽ được tách về Blade components/layouts tương ứng (bản đồ tách ở mục 6).

## 5. Cấu trúc thư mục thực tế

```text
website-thuong-mai-dien-tu-thoi-trang-nu/
├── index.html      # Toàn bộ storefront: markup tĩnh (header/footer/drawer) + 6 khối CSS + 1 khối JS có tổ chức module bằng banner section
├── assets/         # 29 file ảnh: ảnh sản phẩm, collection, hero, logo (PNG/JPG)
├── README.md       # Tài liệu này
├── space.json      # Cấu hình artifact của nền tảng xuất bản (không sửa tay)
└── icon.webp       # Icon hiển thị của artifact (nền tảng quản lý)
```

Không tạo thư mục `src/` rỗng: nền tảng xuất bản chỉ phục vụ `index.html` + `assets/`, nên việc "tách file" ở giai đoạn này được thực hiện bằng tổ chức module **bên trong** file (banner section + service layer), sẵn sàng tách cơ học sang cấu trúc Laravel khi có dự án backend.

## 6. Kiến trúc Frontend (bên trong `index.html`)

### CSS — 6 khối theo thứ tự cascade cố định (không đảo thứ tự)

1. Design tokens (`--space-*`, màu, font) + base + layout + component dùng chung (button, card, drawer/modal, form, header, footer).
2. Style theo trang: PLP, PDP, Cart/Checkout, Account, trang thông tin/FAQ.
3. Typography scale: ánh xạ token chữ (`--text-*`, `--lh-*`) cho toàn site.
4. Trang Dịch vụ khách hàng — scoped `.cs-*`, palette riêng theo brief.
5. Homepage editorial — scoped `.hp-*`/`.homepage` + vá QA typography.
6. Spacing Design System: chuẩn hoá nhịp section/container/gap về token `--space-*` (chạy cuối để thắng các quy tắc cũ cùng độ ưu tiên).

### JavaScript — các lớp theo banner section

| Lớp | Nội dung | Trách nhiệm |
|---|---|---|
| DATA LAYER | `PRODUCTS`, `COLLECTIONS`, `CATEGORIES`, `PRICE_RANGES`, `FREE_SHIP`, `SHIP_FEE` | Mock data + hằng số nghiệp vụ mẫu của prototype |
| SERVICE LAYER | `API_CONFIG`, `CatalogService` | Điểm tích hợp Backend duy nhất (xem mục 8) |
| STORAGE SERVICE | `STORAGE_KEYS`, `StorageService` | Mọi truy cập localStorage qua một cửa, nuốt lỗi an toàn |
| STATE | `state` | Client state trong phiên: cart, wishlist, recent, promo, filters |
| CORE nghiệp vụ | `totals()`, `cartIssues()`, `stockOf()`, `attemptApplyPromo()` | Tính tiền/giảm giá/phí giao, kiểm tra tồn kho, áp mã giảm — view không tự tính |
| UI dùng chung | overlays + focus trap, `toast()`, drawer, quick view, search panel, mega menu | Tương tác dùng lại nhiều nơi |
| FEATURES (views) | `viewHome`, `viewShop`, `viewProduct`, `viewCart`, `viewCheckout`, `viewAccount`, `viewAuth`, `viewPage` (CS), `viewAbout`, `viewContact`, `viewSearch`, `viewWishlist`, `viewNotFound`… | Mỗi view render một route và bind sự kiện của nó |
| ROUTER | `parseHash`, `render`, `navigateTo`, `goToProduct`, `goToServicePage` | Hash routing + điều hướng chủ động render trực tiếp |

### Phân loại state

- **Server state:** chưa có (chưa có backend) — sẽ nằm ở Service Layer khi tích hợp.
- **Client state:** `state` (giỏ, wishlist, promo, recently viewed, bộ lọc PLP).
- **UI state:** drawer/modal đang mở, focus trap, announcement đã đóng.
- **Form state:** validate tại client; nháp checkout lưu qua `StorageService`.
- **Auth state:** chưa có xác thực thật — `isAuthed()` chỉ phản ánh cờ giao diện của prototype; đăng nhập/đăng ký submit hợp lệ chỉ báo "chưa kết nối backend" và xoá mật khẩu khỏi form.

## 7. Quy ước đặt tên

- View: `view<Tên>()`; hàm dựng chuỗi HTML: hậu tố `HTML` (vd `cardHTML`, `summaryHTML`); gắn sự kiện: tiền tố `bind*`; điều hướng: `goTo*`/`navigateTo`.
- CSS: class theo tính năng — dùng chung không tiền tố (`card`, `btn`, `drawer`), trang chủ `hp-*`, dịch vụ khách hàng `cs-*`; token `--space-*`, `--text-*`, `--s*` (thang spacing gốc).
- Hằng số nghiệp vụ viết HOA_SNAKE (`FREE_SHIP`, `STORAGE_KEYS`); key localStorage giữ nguyên tiền tố `velnora_daily_*`.
- Tiền tệ luôn qua `fmt()` (định dạng `1.500.000₫`); chuỗi người dùng luôn qua `esc()` khi đưa vào HTML; tìm kiếm qua `norm()` (bỏ dấu tiếng Việt).

## 8. Tổ chức API Service & lộ trình Backend

Hiện tại **không có lời gọi mạng nào**. `API_CONFIG` khai báo sẵn các endpoint dự kiến (REST `/api/v1/…`: products, collections, cart, orders, auth, account, contact, newsletter) và `CatalogService` là facade truy cập catalog mà mọi view đều đi qua (`byId()` uỷ quyền cho `CatalogService.getById()`).

Khi Backend Laravel sẵn sàng:

1. Điền `API_CONFIG.baseUrl`.
2. Thay thân hàm trong `CatalogService` (và bổ sung `CartService`/`OrderService`/`AuthService` cùng khuôn) bằng `fetch()` tới endpoint tương ứng — **giữ nguyên chữ ký hàm**, view/component không phải sửa.
3. Các logic bảo vệ (tồn kho 3 lớp, giảm giá, phí giao, trạng thái đơn) phải được xác thực lại ở Backend; validate frontend chỉ là UX.
4. Thay mock data trong DATA LAYER bằng dữ liệu API; bỏ `StorageService` cho các dữ liệu thuộc tài khoản (giỏ đồng bộ server) khi có xác thực thật.

Module còn dùng dữ liệu mẫu: toàn bộ catalog (12 sản phẩm), mã giảm `VELNORA10` (−10%), phí giao mẫu 35.000₫/miễn phí từ 1.500.000₫, thông tin liên hệ/social trong footer (chưa được thương hiệu xác nhận chính thức), chính sách ở các trang dịch vụ (các điểm chưa chốt ghi rõ "dự kiến/chờ xác nhận").

## 9. Thêm một Feature mới

1. Thêm route vào `parseHash`/`render` (hash router) và meta tương ứng trong `syncMeta` nếu cần.
2. Viết `view<Tên>()` render vào `#app`, dùng component có sẵn (`cardHTML`, `bindCards`, `openLayer`, `toast`…).
3. Nếu cần dữ liệu mới: bổ sung qua Service Layer (không đọc mock data trực tiếp trong view ngoài các hằng số đã công khai).
4. Style: thêm vào khối CSS đúng lớp (component dùng chung → khối 1; theo trang → khối 2; scoped theo tiền tố tính năng), dùng token `--space-*`/màu hiện có, không tạo global style tuỳ tiện.

## 10. Thêm một Component mới

1. Dựng hàm `*<Tên>HTML(...)` trả chuỗi HTML + `bind<Tên>()` gắn sự kiện (mẫu: `cartItemHTML`/`bindCartItems`).
2. Class CSS đặt theo khối BEM-lite hiện hữu của file; kiểm tra không trùng selector ở cả 6 khối trước khi thêm.
3. Mọi chuỗi động qua `esc()`, giá qua `fmt()`.

## 11. Biến môi trường

Prototype không dùng biến môi trường và không chứa API key/secret nào. Khi có Backend: base URL API khai báo tại `API_CONFIG.baseUrl` trong Service Layer (giá trị public, không phải secret); secret chỉ nằm ở Backend.

## 12. Kiểm thử

Chưa có test suite tự động (không có linter/type-check/unit test trong prototype thuần HTML/CSS/JS). Quy trình kiểm tra hiện tại sau mỗi thay đổi:

1. Kiểm tra cú pháp JS (trích xuất khối script, chạy qua bộ kiểm tra cú pháp của Node).
2. Kiểm tra cân bằng ngoặc của từng khối CSS.
3. Build & audit bằng công cụ xuất bản của nền tảng: chụp màn hình desktop + mobile, kiểm tra console error, tràn ngang, ảnh hỏng.
4. Probe thủ công các luồng chính: mở trang chủ → PLP (lọc/sắp xếp) → PDP (chọn size, thêm giỏ) → drawer giỏ (áp mã `VELNORA10`) → trang giỏ → checkout (validate, lưu nháp) → reload kiểm tra khôi phục giỏ/wishlist/mã giảm → trang dịch vụ & FAQ → đăng nhập (báo chưa kết nối backend).
