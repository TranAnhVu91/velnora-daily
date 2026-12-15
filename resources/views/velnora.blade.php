<!doctype html>
<!--
  ============================================================================
  VELNORA DAILY — Storefront Laravel (catalog Product API + giỏ hàng Cart API + wishlist Wishlist API thật)
  ============================================================================
  KIẾN TRÚC FILE: toàn bộ storefront nằm trong một index.html tự chứa (định dạng
  của nền tảng xuất bản) + thư mục assets/. Bên trong file, code được tổ chức
  thành các lớp/module rõ ràng bằng banner section — đây là bản đồ để điều hướng
  và là khuôn để tách file khi chuyển sang dự án Laravel/Blade theo PRD:

  CSS (6 khối style trong head, thứ tự cascade cố định — không đảo thứ tự):
    1. Design tokens + base + layout + component dùng chung (card, drawer, form…)
    2. Trang: PLP / PDP / Cart / Checkout / Account / trang thông tin
    3. Typography scale (token chữ cho toàn site)
    4. Trang Dịch vụ khách hàng (scoped .cs-*)
    5. Homepage editorial (scoped .hp-*) + vá QA typography
    6. Spacing Design System (token --space-* — lớp chuẩn hoá chạy cuối)

  JS (1 khối script classic ở cuối body, bật "use strict"):
    DATA LAYER      PRODUCTS / COLLECTIONS / CATEGORIES nạp từ Product API lúc khởi động
    SERVICE LAYER   API_CONFIG + CatalogService fetch /api/v1 — điểm tích hợp
                    Backend duy nhất; view/component không tự truy cập nguồn dữ liệu
    STORAGE SERVICE STORAGE_KEYS + StorageService — một cửa duy nhất cho localStorage
    STATE           state trong phiên (cart / wishlist / recent / promo / filters)
    CORE            Giỏ hàng & wishlist, tính tiền totals(), kiểm tra tồn cartIssues()
    UI DÙNG CHUNG   Overlays/focus-trap, toast, drawer, quick view, search, mega menu
    FEATURES        Auth (chỉ validate frontend) · Account · Home · PLP · PDP ·
                    Cart · Checkout (đặt hàng thật COD/chuyển khoản chờ xác nhận) · About/Contact · CS pages
    ROUTER          Hash router (#/…) + điều hướng chủ động (navigateTo / goToProduct /
                    goToServicePage) + INIT ở cuối file

  QUY ƯỚC: hàm render view đặt tên view*, hàm dựng HTML hậu tố *HTML, hàm gắn sự
  kiện bind*, tiền tệ định dạng qua fmt(), thoát HTML qua esc(), tìm kiếm không dấu
  qua norm(). Xem README.md ở thư mục gốc để biết hướng dẫn đầy đủ và lộ trình
  tích hợp Backend.
  ============================================================================
-->
<html lang="vi">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
    <meta name="color-scheme" content="light" />
    <meta name="description" content="VELNORA DAILY — Thời trang nữ tối giản cao cấp. Những thiết kế vượt thời gian, thanh lịch và tinh tế cho tủ đồ hiện đại." />
    <meta property="og:type" content="website" />
    <meta property="og:site_name" content="VELNORA DAILY" />
    <meta property="og:title" content="VELNORA DAILY — Thời Trang Nữ Tối Giản Cao Cấp" />
    <meta property="og:description" content="Simplicity is the New Elegance — những thiết kế tinh giản, thanh lịch và vượt thời gian cho cuộc sống thường ngày." />
    <meta property="og:image" content="assets/hero-main.jpg" />
    <link rel="icon" type="image/png" href="assets/logo-mark.png" />
    <title>VELNORA DAILY — Thời Trang Nữ Tối Giản Cao Cấp</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,400;0,500;0,600;1,400;1,500;1,600&display=swap" rel="stylesheet" />
    <style>
      /* ============ DESIGN TOKENS ============ */
      :root{
        /* === COLOR — bảng màu chính thức VELNORA DAILY: Ivory / Cream / Beige / Champagne / Dark Brown === */
        --background:#FAF8F4; --header:#F7F3ED; --cream:#F1EAE0; --beige:#D8C7B4;
        /* Màu nền thống nhất TOÀN BỘ Homepage: đúng màu cream của cột trái Hero (#F1EAE0 = --cream) — biến duy nhất cho mọi section trang chủ */
        --homepage-background:#F1EAE0;
        --champagne:#A58B72; --text:#44372D; --muted:#71665B; --border:#DED4C8;
        /* Champagne phân hai vai trò rõ ràng: --champagne-deep (#A58B72) cho nhấn/hover/viền trên nền sáng;
           --champagne-gold (#E8D5B5) chỉ dùng trên nền nâu đậm (header/footer) cho logo & chữ nhấn */
        --champagne-deep:#A58B72; --champagne-hover:#7D6853; --champagne-gold:#E8D5B5; --footer-bg:#655748; --ivory-cream:#F5EBDD;
        /* Hằng số cố định cho các mảng nền sáng (hero cream, caption, logo) — không đảo theo dark mode */
        --ink:#44372D; --ink-muted:#71665B;
        /* Sắc độ phụ: chỉ pha trộn / độ trong suốt từ chính bảng màu trên */
        --champagne-30:rgba(165,139,114,.3); --champagne-18:rgba(165,139,114,.18);
        --bg-80:rgba(250,248,244,.8); --text-45:rgba(68,55,45,.45);
        /* Semantic color */
        --bg:var(--background); --surface:var(--background); --surface-2:var(--cream);
        --text-strong:var(--text);
        --line:var(--border); --btn-bg:var(--text); --btn-text:var(--background);
        --header-bg:rgba(247,243,237,.92); --overlay:var(--text-45);
        --error:#9A3B26; --success:#55663F; /* trạng thái validation: đỏ đất / xanh rêu trầm, đủ tương phản trên nền kem, không neon */
        /* === TYPOGRAPHY SYSTEM — chỉ 2 font: Be Vietnam Pro (primary: UI/body/product/form/cart/checkout/account/footer)
           + Playfair Display (display: hero/page/section/collection/editorial/brand-story heading & slogan).
           Cả hai đều hỗ trợ đầy đủ dấu tiếng Việt qua Google Fonts (subset vietnamese tự động theo unicode-range).
           Mọi kích thước/weight/line-height/letter-spacing lấy từ tokens dưới đây; component không tự khai báo ngoài hệ thống.
           Desktop scale → Mobile scale (áp tại max-width:767px trong khối Typography cuối head):
           Hero 64→40 · Page H1 48→34 · H2 36→28 · H3 28→24 · H4 22→20 · H5 18→17 ·
           Body L 18→16 · Body 16→15 · Body S 14→13 · Caption 12 · Nav 13 · Button 13 · Product 15→14 · Price 16→15 === */
        --font-primary:"Be Vietnam Pro",system-ui,-apple-system,"Segoe UI",sans-serif;
        --font-display:"Playfair Display",Georgia,serif;
        /* Alias tương thích cho code cũ/inline đang trỏ var(--font-sans)/var(--font-serif) — cùng trỏ về 2 font chuẩn */
        --font-sans:var(--font-primary); --font-serif:var(--font-display);
        --text-xs:12px; --text-sm:14px; --text-base:16px; --text-lg:18px;
        --text-xl:22px; --text-2xl:28px; --text-3xl:36px; --text-4xl:48px; --text-hero:64px;
        --text-h5:18px; --text-product:15px; --text-price:16px; --text-nav:13px; --text-btn:13px;
        --font-regular:400; --font-medium:500; --font-semibold:600; --font-bold:700;
        --lh-hero:1.08; --lh-h1:1.15; --lh-h2:1.2; --lh-h3:1.25; --lh-h4:1.35; --lh-h5:1.4;
        --lh-body-lg:1.7; --lh-body:1.65; --lh-small:1.6; --lh-caption:1.5; --lh-btn:1.3;
        --ls-hero:-1.5px; --ls-h1:-1px; --ls-h2:-.5px; --ls-nav:.8px; --ls-btn:1px; --ls-label:1.5px;
        /* Alias thang cũ — chỉ còn là ánh xạ sang tokens mới, không còn giá trị riêng */
        --fs-display:var(--text-hero); --fs-h1:var(--text-4xl); --fs-h2:var(--text-3xl); --fs-h3:var(--text-2xl);
        --fs-lead:var(--text-lg); --fs-body:var(--text-base); --fs-sm:var(--text-sm); --fs-xs:var(--text-xs);
        --lh-display:var(--lh-hero); --lh-head:var(--lh-h1);
        --ls-caps:var(--ls-label);
        /* === SPACING — thang 4pt: 4/8/12/16/24/32/48/64/80/96/120 === */
        --s1:4px; --s2:8px; --s3:12px; --s4:16px; --s5:24px; --s6:32px; --s7:48px; --s8:64px; --s9:80px; --s10:96px; --s11:120px;
        /* === SPACING SYSTEM — token chuẩn (đơn vị cơ sở 4px, theo brief chuẩn hóa khoảng cách) ===
           --space-* là hệ tên chuẩn dùng cho lớp chuẩn hóa spacing ở cuối head; thang --s* hiện hữu
           giữ nguyên giá trị và ánh xạ 1-1 lên cùng lưới 4px: s1=space-1 · s2=space-2 · s3=space-3 ·
           s4=space-4 · s5=space-6 · s6=space-8 · s7=space-12 · s8=space-16 · s9=space-20 · s10=space-24.
           Hai bước chỉ có ở thang chuẩn: space-5 (20px — lề container mobile, padding card mobile)
           và space-10 (40px — section nhỏ). Không giá trị spacing nào nằm ngoài lưới 4px. */
        --space-0:0px; --space-1:4px; --space-2:8px; --space-3:12px; --space-4:16px; --space-5:20px;
        --space-6:24px; --space-8:32px; --space-10:40px; --space-12:48px; --space-16:64px; --space-20:80px; --space-24:96px;
        /* Semantic spacing — nhịp section 3 cấp và lề container dùng chung mọi trang (xem lớp chuẩn hóa cuối head):
           section lớn = space-24 desktop / 56px mobile (giá trị trung gian trong dải 48–64 của brief);
           section vừa = space-16 / space-12; section nhỏ = space-10 / space-8. */
        --section-lg:var(--space-24); --section-md:var(--space-16); --section-sm:var(--space-10);
        --container-px:var(--space-5);
        /* === BORDER / RADIUS — tối giản, 0–4px === */
        --r:2px; --r-lg:4px; --bd:1px solid var(--line); --bd-strong:1px solid var(--champagne);
        /* === SHADOW — rất nhẹ, chỉ suy ra từ màu Dark Brown === */
        --shadow-sm:0 6px 24px rgba(68,55,45,.06); --shadow:0 24px 60px rgba(68,55,45,.14); --shadow-lg:0 32px 80px rgba(68,55,45,.16);
        /* === BUTTON === */
        --btn-h:52px; --btn-h-sm:42px; --btn-px:var(--s6);
        /* === LAYOUT — container 1440px, gutter 24px (mobile) / 48px (desktop); breakpoints: 640 / 768 / 1024 / 1280 / 1440 === */
        --wrap:1440px; --gutter:var(--s5); --header-h:68px;
        /* === TRANSITION / Z-INDEX === */
        --ease:cubic-bezier(.22,.61,.36,1); --t-fast:.2s var(--ease); --t:.35s var(--ease); --t-slow:.7s var(--ease);
        --z-mega:55; --z-header:60; --z-scrim:80; --z-drawer:90; --z-modal:95; --z-toast:120;
      }
      @media(min-width:1024px){ :root{ --gutter:var(--s7); --header-h:76px; } }
      /* LIGHT-ONLY: toàn bộ storefront dùng một hệ sáng kem/nâu duy nhất ở mọi hệ điều hành.
         Không còn khối prefers-color-scheme: dark đảo nền sang nâu — header nâu #44372D và footer taupe #726558
         là hai mảng tối cố định theo nhận diện đã duyệt, không phụ thuộc color-scheme. */
      /* ============ BASE ============ */
      html{scroll-behavior:smooth}
      body{margin:0;background:var(--bg);color:var(--text);font-family:var(--font-sans);font-weight:400;font-size:15px;line-height:1.65;-webkit-font-smoothing:antialiased;padding-bottom:max(env(safe-area-inset-bottom,0px),var(--bottom-padding,0px))}
      h1,h2,h3,h4,p,ul,ol,figure,blockquote{margin:0;padding:0}
      ul,ol{list-style:none}
      a{color:inherit;text-decoration:none}
      button{font-family:inherit;cursor:pointer;background:none;border:none;color:inherit;padding:0;box-sizing:border-box}
      button,[role="button"],select,summary,input:not([type="checkbox"],[type="radio"]){min-height:2.25rem}
      img{display:block;max-width:100%}
      input,select,textarea{font-family:inherit;font-size:15px;color:var(--text);box-sizing:border-box}
      :focus-visible{outline:1px solid var(--champagne);outline-offset:3px}
      ::selection{background:var(--champagne-hover);color:#fff}
      .wrap{max-width:var(--wrap);margin:0 auto;padding-left:var(--s5);padding-right:var(--s5)}
      @media(min-width:1024px){.wrap{padding-left:var(--s7);padding-right:var(--s7)}}
      .serif{font-family:var(--font-serif)}
      .eyebrow{font-size:11px;letter-spacing:.32em;text-transform:uppercase;color:var(--muted);font-weight:500}
      /* ============ BUTTONS ============ */
      .btn{display:inline-flex;align-items:center;justify-content:center;gap:var(--s2);min-height:var(--btn-h);padding:0 var(--btn-px);box-sizing:border-box;font-size:12px;letter-spacing:var(--ls-btn);text-transform:uppercase;font-weight:500;border:1px solid var(--btn-bg);border-radius:var(--r);background:var(--btn-bg);color:var(--btn-text);transition:var(--t);white-space:nowrap}
      .btn:hover{background:var(--champagne-hover);border-color:var(--champagne-hover);color:var(--background);opacity:1}
      .btn:active{transform:translateY(1px);opacity:.85}
      .btn.ghost{background:transparent;color:var(--text-strong);border-color:var(--text-strong)}
      .btn.ghost:hover{background:var(--text-strong);color:var(--bg);opacity:1}
      .btn.light{background:var(--background);border-color:var(--background);color:var(--ink)}
      .btn.block{width:100%}
      .btn:disabled{opacity:.35;cursor:not-allowed}
      .btn.sm{min-height:var(--btn-h-sm);padding:0 var(--s5);font-size:11px}
      .link-u{font-size:12px;letter-spacing:.22em;text-transform:uppercase;font-weight:500;border-bottom:1px solid var(--champagne);padding-bottom:3px;transition:var(--t);display:inline-block}
      .link-u:hover{border-color:var(--text-strong);color:var(--text-strong)}
      .icon-btn{position:relative;display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:50%;transition:var(--t)}
      .icon-btn:hover{background:var(--champagne-18)}
      .icon-btn:active{transform:scale(.93)}
      .icon-btn svg{width:20px;height:20px;stroke:currentColor;fill:none;stroke-width:1.4;stroke-linecap:round;stroke-linejoin:round}
      .count-dot{position:absolute;top:4px;right:2px;min-width:17px;height:17px;padding:0 4px;border-radius:9px;background:var(--text);color:var(--background);font-size:10px;font-weight:600;display:flex;align-items:center;justify-content:center}
      .count-dot[hidden]{display:none}
      @media(max-width:1023px){.header-in{grid-template-columns:auto 1fr auto;padding:0 14px}.logo{justify-self:center}.logo img{height:38px}}
      @media(max-width:639px){#btn-account{display:none}.header-actions .icon-btn{width:40px;height:40px}.logo img{height:31px}}
      /* ============ ANNOUNCEMENT + HEADER ============ */
      .announce{background:var(--header);color:var(--ink);text-align:center;font-family:var(--font-sans);font-size:11px;letter-spacing:.22em;text-transform:uppercase;padding:8px 44px;position:relative;font-weight:500;border-bottom:1px solid var(--border);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
      @media(max-width:639px){.announce{font-size:10px;letter-spacing:.12em;padding:7px 38px}}
      .announce button{position:absolute;right:6px;top:50%;transform:translateY(-50%);width:36px;height:36px;display:flex;align-items:center;justify-content:center;color:var(--ink)}
      .announce button svg{width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:1.5}
      /* Phương án A: thanh menu nâu đậm #44372D cố định ở mọi trạng thái (sticky/mobile, không phụ thuộc prefers-color-scheme) */
      header.site{position:sticky;top:0;z-index:60;background:#44372D;color:#F5EBDD;border-bottom:1px solid rgba(232,213,181,.28)}
      .header-in{display:grid;grid-template-columns:1fr auto 1fr;align-items:center;height:var(--header-h);max-width:var(--wrap);margin:0 auto;padding:0 var(--gutter)}
      /* Header desktop theo ảnh tham chiếu: lề hai bên ~8.5% chiều rộng, menu serif nhỏ một dòng */
      @media(min-width:1024px){
        .header-in{max-width:none;padding:0 clamp(48px,8.5vw,168px)}
        nav.main{gap:34px}
        nav.main a,nav.main button.navlink{font-size:12px;letter-spacing:1.5px}
      }
      header.site.scrolled{box-shadow:0 10px 30px rgba(38,29,22,.3)}
      nav.main{display:none;gap:var(--s5)}
      @media(min-width:1024px){nav.main{display:flex}}
      nav.main a,nav.main button.navlink{font-family:var(--font-sans);font-size:11.5px;letter-spacing:1.5px;text-transform:uppercase;font-weight:500;padding:10px 0;position:relative;color:#F5EBDD;white-space:nowrap;transition:color var(--t)}
      nav.main a::after,nav.main button.navlink::after{content:"";position:absolute;left:0;bottom:4px;width:0;height:1px;background:#E8D5B5;transition:var(--t)}
      nav.main a:hover::after,nav.main button.navlink:hover::after{width:100%}
      nav.main a:hover,nav.main button.navlink:hover,nav.main a:focus-visible,nav.main button.navlink:focus-visible{color:#E8D5B5}
      nav.main a.active,nav.main button.navlink.active{color:#E8D5B5}
      nav.main a.active::after,nav.main button.navlink.active::after{width:100%}
      .logo{display:flex;align-items:center;justify-content:center;line-height:0;background:transparent}
      .logo img{height:50px;width:auto;background:transparent;border:none;box-shadow:none}
      /* Logo header: bản Champagne Gold #E8D5B5 nền trong suốt dùng ở mọi trạng thái trên nền nâu #44372D — không khung, không viền, không bóng */
      /* Icon + badge trên thanh menu nâu: Ivory Cream #F5EBDD, hover/focus Champagne Gold #E8D5B5 */
      header.site .icon-btn{color:#F5EBDD}
      header.site .icon-btn:hover{background:rgba(232,213,181,.16);color:#E8D5B5}
      header.site .icon-btn:focus-visible{outline-color:#E8D5B5;color:#E8D5B5}
      header.site :focus-visible{outline-color:#E8D5B5}
      header.site .count-dot{background:#E8D5B5;color:#44372D}
      .foot-logo{display:inline-block;line-height:0;margin-bottom:var(--s4)}
      .foot-logo img{width:248px;max-width:72vw;height:auto}
      .about-logo{display:block;width:min(380px,76vw);height:auto;margin:0 auto var(--s6)}
      .header-actions{display:flex;justify-content:flex-end;align-items:center;gap:2px}
      .burger{display:inline-flex}
      @media(min-width:1024px){.burger{display:none}}
      /* Mega menu */
      /* Mega menu: nền kem sáng cố định + chữ nâu để tương phản rõ với thanh menu nâu ở mọi color-scheme */
      .mega{position:absolute;left:0;right:0;top:100%;background:#FAF8F4;color:#44372D;border-bottom:1px solid #DED4C8;box-shadow:0 24px 40px rgba(68,55,45,.14);opacity:0;visibility:hidden;transform:translateY(6px);transition:var(--t);z-index:55}
      .mega.open{opacity:1;visibility:visible;transform:none}
      .mega-in{max-width:var(--wrap);margin:0 auto;padding:var(--s7) var(--s7);display:grid;grid-template-columns:1fr 1fr 1.4fr;gap:var(--s8)}
      /* Mega menu hai cột (một cột danh sách + ảnh giới thiệu): dùng cho cả TRANG PHỤC và BỘ SƯU TẬP sau khi tách */
      .mega-in.two{grid-template-columns:1fr 1.6fr}
      .mega h4{font-size:11px;letter-spacing:.28em;text-transform:uppercase;color:#71665B;font-weight:500;margin-bottom:var(--s4)}
      .mega li{margin-bottom:var(--s2)}
      .mega li a{font-family:var(--font-serif);font-size:21px;color:#44372D}
      .mega li a:hover{color:#44372D;text-decoration:underline;text-decoration-color:var(--champagne);text-underline-offset:5px}
      .mega figure{position:relative;overflow:hidden}
      .mega figure img{width:100%;height:260px;object-fit:cover;transition:opacity .25s ease}
      .mega figure img.mega-fading{opacity:.3}
      .mega figcaption{position:absolute;left:var(--s5);bottom:var(--s5);color:#fff;font-family:var(--font-serif);font-size:24px;text-shadow:0 1px 12px rgba(0,0,0,.35);transition:opacity .25s ease}
      /* ============ DRAWERS / MODALS / OVERLAY ============ */
      .scrim{position:fixed;inset:0;background:var(--overlay);opacity:0;visibility:hidden;transition:var(--t);z-index:80}
      .scrim.open{opacity:1;visibility:visible}
      .drawer{position:fixed;top:0;bottom:0;width:min(420px,92vw);background:var(--bg);z-index:90;display:none;flex-direction:column}
      .drawer.right{right:0}
      .drawer.left{left:0}
      .drawer.open{display:flex}
      .drawer.right.open{animation:din-r .4s var(--ease) both}
      .drawer.left.open{animation:din-l .4s var(--ease) both}
      @keyframes din-r{from{transform:translateX(56px);opacity:.3}to{transform:none;opacity:1}}
      @keyframes din-l{from{transform:translateX(-56px);opacity:.3}to{transform:none;opacity:1}}
      .drawer-head{display:flex;align-items:center;justify-content:space-between;padding:var(--s5);border-bottom:1px solid var(--line)}
      .drawer-head h3{font-family:var(--font-serif);font-size:24px;font-weight:500;color:var(--text-strong)}
      .drawer-body{flex:1;overflow-y:auto;padding:var(--s5)}
      .drawer-foot{padding:var(--s5);border-top:1px solid var(--line)}
      .modal{position:fixed;inset:0;z-index:95;display:none;align-items:center;justify-content:center;padding:var(--s4)}
      .modal.open{display:flex}
      .modal-box{background:var(--bg);width:100%;max-height:92vh;overflow-y:auto;border-radius:var(--r);box-shadow:var(--shadow);position:relative;animation:fin .35s var(--ease) both}
      .modal-x{position:absolute;top:10px;right:10px;z-index:3;background:var(--bg);border-radius:50%}
      /* Mobile menu */
      .mnav a{display:flex;justify-content:space-between;align-items:center;padding:15px 0;border-bottom:1px solid var(--line);font-family:var(--font-serif);font-size:24px;color:var(--text-strong)}
      .mnav a span{font-family:var(--font-sans);font-size:11px;letter-spacing:.2em;color:var(--muted)}
      /* Menu mobile: nền kem sáng cố định + chữ nâu, hài hòa với thanh menu nâu ở mọi color-scheme */
      #menu-drawer{background:#FAF8F4;color:#44372D}
      #menu-drawer .drawer-head{border-bottom-color:#DED4C8}
      #menu-drawer .drawer-head h3{color:#44372D}
      #menu-drawer .icon-btn{color:#44372D}
      #menu-drawer .icon-btn:hover{background:rgba(165,139,114,.18);color:#44372D}
      #menu-drawer .mnav a{color:#44372D;border-bottom-color:#DED4C8}
      #menu-drawer .mnav a span{color:#71665B}
      #menu-drawer .drawer-body>p{color:#71665B!important}
      /* Search overlay */
      .search-panel{position:fixed;inset:0;z-index:96;background:var(--bg);overflow-y:auto;display:none}
      .search-panel.open{display:block}
      .search-panel .wrap{padding-top:var(--s7)}
      .search-field{display:flex;align-items:center;gap:var(--s4);border-bottom:1px solid var(--text-strong);padding-bottom:var(--s3)}
      .search-field input{flex:1;border:none;background:none;font-family:var(--font-serif);font-size:clamp(28px,5vw,44px);font-weight:500;color:var(--text-strong);outline:none;min-height:56px}
      .search-field input::placeholder{color:var(--champagne)}
      .chip-row{display:flex;flex-wrap:wrap;gap:var(--s2);margin-top:var(--s5)}
      .kw-chip{border:1px solid var(--line);border-radius:99px;padding:9px 18px;font-size:13px;min-height:40px;transition:var(--t)}
      .kw-chip:hover{border-color:var(--text-strong)}
      /* ============ PRODUCT CARD ============ */
      .pgrid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:var(--s6) var(--s4)}
      .pgrid>*{min-width:0}
      @media(max-width:639px){.toolbar{flex-wrap:wrap}.toolbar .count{order:3;width:100%}.toolbar select{max-width:56vw}}
      @media(min-width:768px){.pgrid{grid-template-columns:repeat(3,1fr);gap:var(--s7) var(--s5)}}
      @media(min-width:1280px){.pgrid.cols4{grid-template-columns:repeat(4,1fr)}}
      .card{position:relative}
      .card-media{position:relative;overflow:hidden;background:var(--surface-2);aspect-ratio:3/4}
      .card-link{position:absolute;inset:0;display:block}
      .card-media img{width:100%;height:100%;object-fit:cover;transition:opacity .6s var(--ease),transform 1.2s var(--ease)}
      .card-media img.alt{position:absolute;inset:0;opacity:0}
      .card:hover .card-media img.main{transform:scale(1.04)}
      .card:hover .card-media img.alt{opacity:1}
      .badges{position:absolute;top:var(--s3);left:var(--s3);z-index:2;display:flex;flex-direction:column;gap:6px;align-items:flex-start}
      .badges.inline{position:static;flex-direction:row;flex-wrap:wrap}
      .badge{background:var(--bg);color:var(--text-strong);font-size:10px;letter-spacing:.2em;text-transform:uppercase;padding:5px 10px;font-weight:500}
      .badge.sale{background:var(--text);color:var(--background)}
      .wish-btn{position:absolute;top:6px;right:6px;z-index:2;width:44px;height:44px;display:flex;align-items:center;justify-content:center}
      .wish-btn svg{width:20px;height:20px;stroke:var(--text-strong);fill:none;stroke-width:1.4;transition:var(--t);filter:drop-shadow(0 0 4px rgba(250,248,244,.7))}
      .wish-btn.active svg{fill:var(--text-strong)}
      .qv-btn{position:absolute;left:0;right:0;bottom:0;z-index:2;background:var(--header-bg);backdrop-filter:blur(8px);text-align:center;padding:13px;font-size:11px;letter-spacing:.24em;text-transform:uppercase;font-weight:500;transform:translateY(100%);transition:var(--t);width:100%;min-height:44px}
      .card:hover .qv-btn,.card:focus-within .qv-btn{transform:none}
      @media(hover:none){.qv-btn{transform:none}}
      @media(max-width:767px){.qv-btn{transform:none}}
      .card-info{padding-top:var(--s3);text-align:left}
      .card-info h3{font-size:14.5px;font-weight:500;color:var(--text-strong);cursor:pointer;line-height:1.4}
      .card-info h3:hover{text-decoration:underline;text-underline-offset:3px}
      .card-cat{font-size:11px;letter-spacing:.14em;text-transform:uppercase;color:var(--muted);margin-top:2px}
      .price{margin-top:5px;font-size:15.5px;color:var(--text-strong);font-weight:600}
      .price s{color:var(--muted);margin-left:8px;font-weight:400;font-size:13.5px}
      .price .off{color:var(--error);font-size:12.5px;margin-left:6px}
      .dots{display:flex;gap:4px;margin-top:7px}
      .dots button{width:30px;height:30px;display:flex;align-items:center;justify-content:center;border-radius:50%}
      .dots button i{width:13px;height:13px;border-radius:50%;border:1px solid var(--champagne-30);display:block}
      .dots button:hover i{outline:1px solid var(--champagne);outline-offset:2px}
      /* ============ SECTIONS / HOME ============ */
      section{padding:var(--s9) 0}
      @media(max-width:767px){section{padding:var(--s8) 0}}
      .sec-head{text-align:center;max-width:640px;margin:0 auto var(--s8)}
      .sec-head h2{font-family:var(--font-serif);font-size:clamp(32px,4.4vw,48px);font-weight:500;color:var(--text-strong);line-height:1.12;margin-top:var(--s3)}
      .sec-head p{color:var(--muted);margin-top:var(--s3)}
      /* — Hero editorial: ảnh người mẫu lớn bên phải, typography serif khổ lớn lệch sang mép ảnh — */
      .hero-ed{position:relative;padding:0;background:var(--cream);overflow:hidden;display:flex;flex-direction:column;box-sizing:border-box}
      .hero-ed-text{box-sizing:border-box}
      .hero-ed-media{position:relative;order:2;overflow:hidden;background:var(--cream);aspect-ratio:4/3.3}
      .hero-ed-media img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:center 8%}
      .hero-ed .v-text{display:none}
      .hero-ed-text{position:relative;z-index:3;order:1;padding:var(--s8) var(--s5) var(--s7)}
      .hero-eyebrow{display:flex;align-items:center;gap:var(--s5)}
      .hero-eyebrow i{display:block;width:76px;height:1px;background:var(--champagne);opacity:.55;flex:none}
      @media(max-width:479px){.hero-eyebrow i{display:none}}
      .hero-ed-text h1{font-family:var(--font-serif);font-weight:500;font-size:clamp(52px,13.5vw,76px);line-height:1.03;color:var(--ink);margin:var(--s5) 0 var(--s4);max-width:100%}
      .hero-ed-text h1 .h-line{display:block}
      .hero-ed-text h1 em{font-style:italic;font-weight:400}
      .hero-tagline{font-family:var(--font-serif);font-style:italic;font-weight:400;font-size:clamp(25px,6vw,34px);line-height:1.3;color:var(--ink);margin:0 0 var(--s4)}
      .hero-lead{font-family:var(--font-sans);font-weight:400;font-size:clamp(15px,4.4vw,16.5px);line-height:1.7;color:color-mix(in srgb, var(--ink) 78%, var(--cream));max-width:44ch}
      .hero-cta{display:flex;align-items:center;gap:var(--s5) var(--s6);flex-wrap:wrap;margin-top:var(--s6)}
      .hero-values{display:flex;align-items:center;gap:var(--s4);flex-wrap:wrap;margin-top:var(--s8);font-size:10.5px;letter-spacing:.2em;text-transform:uppercase;line-height:1.9;color:var(--ink-muted)}
      .hero-values .hv{white-space:nowrap}
      @media(max-width:767px){
        /* Mobile: ảnh người mẫu xuất hiện ngay đầu hero, nội dung chữ theo sau — vẫn đủ toàn bộ nội dung */
        .hero-ed-media{order:0;aspect-ratio:4/2.9}
        .hero-ed-text{order:1;padding:var(--s7) var(--s5) var(--s6)}
        .hero-ed-text h1{font-size:clamp(44px,12vw,60px)}
        .hero-values{font-size:9.5px;letter-spacing:.16em;gap:var(--s2) var(--s3)}
        .hero-values::before{display:none}
      }
      .hero-values::before{content:"";width:52px;height:1px;background:var(--champagne);opacity:.7;flex:none}
      .v-text{position:absolute;top:var(--s5);right:var(--s4);z-index:2;writing-mode:vertical-rl;font-size:10.5px;letter-spacing:.34em;text-transform:uppercase;color:rgba(68,55,45,.7)}
      /* Hero luôn nằm trên nền cream: ghim chữ Dark Brown cố định để không bị đảo màu ở dark mode */
      .hero-ed .eyebrow{color:var(--ink-muted)}
      .hero-ed .btn{background:var(--ink);border-color:var(--ink);color:var(--background);border-radius:0}
      .hero-ed .btn:hover{background:var(--champagne-hover);border-color:var(--champagne-hover);color:var(--background)}
      .hero-ed .link-u{color:var(--ink);border-bottom-color:color-mix(in srgb, var(--ink) 45%, transparent)}
      .hero-ed .link-u:hover{border-bottom-color:var(--ink)}
      /* — Hero ≥ tablet: ảnh người mẫu tuyệt đối bên phải, mép trái ảnh mờ dần hoà vào nền cream — */
      @media(min-width:768px){
        .hero-ed{display:grid;grid-template-columns:45% 55%;min-height:600px}
        .hero-ed-media{order:2;aspect-ratio:auto;height:100%}
        .hero-ed-media img{object-position:center top}
        .hero-ed .v-text{display:block;top:50%;transform:translateY(-50%);right:14px;color:rgba(68,55,45,.55)}
        .hero-ed-text{order:1;display:flex;flex-direction:column;justify-content:center;padding:var(--s8) var(--s6) var(--s7) var(--s7)}
        .hero-ed-text h1{font-size:clamp(50px,6vw,80px)}
        .hero-values{flex-wrap:wrap}
      }
      @media(min-width:1024px){
        .hero-ed{min-height:clamp(600px,calc(100svh - 112px),780px)}
        /* Tỷ lệ Master Prompt: 45% chữ / 55% ảnh, hai cột tách bạch không chồng lấn */
        .hero-ed-text{padding:var(--s7) var(--s6) var(--s7) clamp(40px,5.5vw,104px);justify-content:center}
        .hero-ed-text h1{font-size:clamp(3.5rem,5vw,6rem);line-height:1.02;margin:var(--s4) 0 var(--s3)}
        .hero-tagline{font-size:clamp(26px,2.2vw,34px)}
        .hero-lead{font-size:16px;max-width:46ch}
        .hero-cta{margin-top:var(--s5)}
        .hero-values{margin-top:var(--s7);font-size:10px;letter-spacing:.16em}
      }
      @media(min-width:1280px){ .hero-values{flex-wrap:wrap;row-gap:6px;max-width:100%} }
      /* — Section rhythm: band + reveal — */
      .home-sec{padding:var(--s10) 0}
      @media(max-width:767px){.home-sec{padding:var(--s9) 0}}
      .band{background:var(--surface-2)}
      .reveal{opacity:0;transform:translateY(16px);transition:opacity .8s var(--ease),transform .8s var(--ease)}
      .reveal.in{opacity:1;transform:none}
      /* — Featured Collections: lưới lệch nhịp, caption kiểu tạp chí dưới ảnh — */
      .fc-grid{display:grid;grid-template-columns:1fr;gap:var(--s8)}
      .fc-card{display:block;min-width:0}
      a.fc-card{color:inherit}
      .fc-media{overflow:hidden;background:var(--surface-2);aspect-ratio:3/3.3}
      .fc-media img{width:100%;height:100%;object-fit:cover;transition:transform 1.4s var(--ease)}
      .fc-card:hover .fc-media img,.fc-card:focus-visible .fc-media img{transform:scale(1.045)}
      .fc-cap{display:flex;gap:var(--s4);padding-top:var(--s4);align-items:flex-start}
      .fc-no{font-family:var(--font-serif);font-style:italic;font-size:36px;line-height:.95;color:var(--champagne);flex:none}
      .fc-cap h3{font-family:var(--font-serif);font-size:27px;font-weight:500;color:var(--text-strong);line-height:1.15}
      .fc-cap p{font-size:13.5px;color:var(--muted);margin:4px 0 var(--s2)}
      @media(min-width:768px){
        .fc-grid{grid-template-columns:repeat(2,1fr);gap:var(--s8) var(--s5)}
        .fc-b{margin-top:var(--s8)}
      }
      @media(min-width:1100px){
        .fc-grid{grid-template-columns:repeat(12,1fr);gap:var(--s9) var(--s6)}
        .fc-a{grid-column:1/8;grid-row:1}.fc-a .fc-media{aspect-ratio:4/4.2}
        .fc-b{grid-column:8/13;grid-row:1;margin-top:var(--s11)}.fc-b .fc-media{aspect-ratio:3/3.8}
        .fc-c{grid-column:1/6;grid-row:2;margin-top:var(--s6)}.fc-c .fc-media{aspect-ratio:3/3.8}
        .fc-d{grid-column:6/13;grid-row:2}.fc-d .fc-media{aspect-ratio:4/3.5}
      }
      /* — Best Sellers trình bày kiểu "The Edit": đánh số thứ tự trên từng card — */
      .edit-grid{counter-reset:pc}
      .edit-grid .card{padding-top:28px}
      .edit-grid .card::before{counter-increment:pc;content:"N°0" counter(pc);position:absolute;top:2px;left:0;font-size:11px;letter-spacing:.26em;color:var(--muted)}
      .editorial{display:grid;grid-template-columns:1fr;gap:0;background:var(--beige)}
      @media(min-width:900px){.editorial{grid-template-columns:1.1fr 1fr}}
      .editorial img{width:100%;height:100%;min-height:380px;object-fit:cover}
      .editorial .ed-body{display:flex;flex-direction:column;justify-content:center;padding:var(--s8) var(--s6)}
      @media(min-width:900px){.editorial .ed-body{padding:var(--s10)}}
      .editorial h2{font-family:var(--font-serif);font-size:clamp(36px,4.6vw,58px);font-weight:500;line-height:1.08;color:var(--text-strong);margin:var(--s4) 0}
      .editorial p{color:var(--muted);max-width:44ch}
      .editorial .btn{align-self:flex-start;margin-top:var(--s6)}
      .editorial h2 em{font-style:italic;font-weight:400}
      .ed-media{position:relative}
      .ed-media img{position:relative;z-index:1}
      .ed-media .v-text{left:var(--s4);right:auto;z-index:2}
      @media(min-width:900px){.ed-media::after{content:"";position:absolute;inset:0;transform:translate(18px,18px);border:1px solid var(--champagne);opacity:.5}}
      .editorial .ed-quote{font-family:var(--font-serif);font-style:italic;font-size:21px;line-height:1.45;color:var(--text-strong);max-width:40ch;margin-top:var(--s5)}
      .editorial .ed-sign{font-size:12px;letter-spacing:.14em;text-transform:uppercase;color:var(--muted);margin-top:var(--s4)}
      /* Nội dung phụ trên nền beige pha đậm từ Dark Brown để đủ tương phản đọc */
      .editorial p,.editorial .ed-sign{color:color-mix(in srgb, var(--ink) 84%, var(--background))}
      .editorial .eyebrow{color:color-mix(in srgb, var(--ink) 68%, var(--background))}
      /* About — section Câu chuyện: ảnh không còn kéo chiều cao div, tỷ lệ thuận cột chữ */
      .about-story{grid-template-columns:1fr}
      .about-story .about-story-media{position:relative;aspect-ratio:4/3;overflow:hidden}
      .about-story .about-story-media img{position:absolute;inset:0;width:100%;height:100%;min-height:0;object-fit:cover;object-position:top center}
      .about-story .ed-body{padding:32px 24px}
      .about-story h2{font-size:clamp(30px,3.2vw,40px);line-height:1.15;margin:var(--s3) 0 var(--s5)}
      .about-story .ed-body p{font-size:15px;line-height:1.68;max-width:58ch}
      .about-story .ed-body p+p{margin-top:var(--s4)}
      .about-story .about-story-sign{font-family:var(--font-display);font-style:italic;font-size:19px;line-height:1.5;color:var(--text-strong);margin-top:var(--s5)}
      .about-story .btn{margin-top:var(--s6)}
      @media(min-width:900px){
        .about-story{grid-template-columns:.88fr 1.12fr}
        .about-story .about-story-media{aspect-ratio:auto;height:100%}
        .about-story .ed-body{padding:52px 56px}
      }
      .philosophy{display:grid;grid-template-columns:1fr;gap:var(--s7);text-align:left}
      @media(min-width:900px){.philosophy{grid-template-columns:repeat(3,1fr)}}
      .philosophy>div{border-top:1px solid var(--champagne);padding-top:var(--s5)}
      .philosophy .num{font-family:var(--font-serif);font-size:40px;line-height:1;color:var(--champagne)}
      .philosophy h3{font-family:var(--font-serif);font-size:26px;font-weight:500;color:var(--text-strong);margin:var(--s3) 0 var(--s2)}
      .philosophy p{color:var(--muted);font-size:14.5px;max-width:36ch}
      .newsletter{background:var(--surface-2);padding:var(--s10) 0}
      .newsletter h2{font-family:var(--font-serif);font-size:clamp(34px,4.4vw,52px);font-weight:500;color:var(--text-strong);margin-top:var(--s3);line-height:1.08}
      .newsletter h2 em{font-style:italic;font-weight:400}
      .newsletter p{color:var(--muted);max-width:48ch}
      .nl-form{display:flex;max-width:520px;margin-top:var(--s5);border-bottom:1px solid var(--text-strong)}
      .nl-form input{flex:1;border:none;background:none;padding:12px 4px;outline:none;font-size:15px;min-width:0}
      .nl-form button{font-size:12px;letter-spacing:.22em;text-transform:uppercase;font-weight:500;padding:0 var(--s3);min-height:48px;transition:var(--t)}
      .nl-form button:hover{color:color-mix(in srgb, var(--champagne) 68%, var(--ink))}
      .form-err{color:var(--error);font-size:13px;margin-top:var(--s2);min-height:18px}
      .form-ok{color:var(--success);font-size:14px;margin-top:var(--s3)}
      /* ============ HOMEPAGE — ĐỒNG BỘ MỘT MÀU NỀN KEM TỪ HERO (chỉ áp trong scope .homepage của view trang chủ) ============
         Ghim lại các token nền/chữ theo bảng sáng cố định ngay trong .homepage để prefers-color-scheme: dark
         không còn đảo các section trang chủ sang nâu đậm/nâu xám; các trang khác (PLP/PDP/cart/about…) không nằm trong scope này nên không đổi. */
      .homepage{
        --bg:#FAF8F4; --surface:#FAF8F4; --surface-2:var(--homepage-background);
        --text:#44372D; --text-strong:#44372D; --muted:#75685D;
        --line:#DED4C8; --btn-bg:#44372D; --btn-text:#FAF8F4;
        --header-bg:rgba(241,234,224,.88);
        --error:#9A3B26; --success:#55663F;
        background:var(--homepage-background);color:#44372D;
      }
      .homepage section{background:var(--homepage-background)}
      .homepage .hero-ed{background:var(--homepage-background)}
      .homepage .hero-ed-media{background:var(--homepage-background)}
      .homepage .band{background:var(--homepage-background)}
      .homepage .newsletter{background:var(--homepage-background)}
      /* Brand Story: cả khung editorial lẫn panel chữ bên phải ảnh về cùng nền kem; bỏ mảng beige/taupe cũ */
      .homepage .editorial{background:var(--homepage-background)}
      .homepage .editorial p,.homepage .editorial .ed-sign{color:#75685D}
      .homepage .editorial .eyebrow{color:#75685D}
      /* Khung ảnh sản phẩm / collection: nền đệm sau ảnh cũng là kem thống nhất (ảnh tự thân không đổi) */
      .homepage .card-media,.homepage .fc-media{background:var(--homepage-background)}
      /* Chữ trên nền kem: heading nâu đậm, body nâu xám, divider nâu nhạt mờ */
      .homepage .sec-head h2,.homepage .editorial h2,.homepage .newsletter h2,.homepage .card-info h3,.homepage .price,.homepage .fc-cap h3{color:#44372D}
      .homepage .sec-head p,.homepage .card-cat,.homepage .fc-cap p,.homepage .newsletter p{color:#75685D}
      .homepage .eyebrow{color:#75685D}
      .homepage .philosophy>div{border-top-color:rgba(165,139,114,.45)}
      /* ============ HOMEPAGE REDESIGN — New Arrivals / Best Sellers / Collections / Brand Story ============
         Toàn bộ quy tắc dưới đây scoped trong .homepage và dùng class hp-* riêng của trang chủ:
         card sản phẩm, lưới collection và khối editorial dùng chung với PLP/PDP/About không bị ảnh hưởng. */
      .homepage .hp-sec{border-top:1px solid rgba(165,139,114,.30)}
      /* — Header section: một cột dọc căn giữa màn hình — nhãn, tiêu đề, mô tả và liên kết xếp chồng, căn giữa — */
      .homepage .hp-head{display:flex;flex-direction:column;align-items:center;text-align:center;gap:var(--s5);margin:0 auto var(--s8);max-width:760px}
      .homepage .hp-head h2{font-family:var(--font-serif);font-size:clamp(36px,4.6vw,54px);font-weight:500;line-height:1.08;color:#44372D;margin-top:var(--s3)}
      .homepage .hp-head h2 em{font-style:italic;font-weight:400}
      .homepage .hp-head-side{display:flex;flex-direction:column;align-items:center;text-align:center}
      .homepage .hp-head-side p{color:#75685D;max-width:54ch}
      .homepage .hp-head-side .link-u{margin-top:var(--s4)}
      /* — Lưới sản phẩm trang chủ: 2 cột mobile, 4 cột từ 1024px — */
      .homepage .hp-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:var(--s7) var(--s4)}
      .homepage .hp-grid>*{min-width:0}
      @media(min-width:1024px){
        .homepage .hp-grid{grid-template-columns:repeat(4,1fr);gap:var(--s8) var(--s5)}
        /* New Arrivals: nhịp lệch tạp chí — card chẵn hạ thấp 56px trên desktop */
        .homepage .hp-stagger .card:nth-child(2),.homepage .hp-stagger .card:nth-child(4){margin-top:56px}
      }
      /* — Best Sellers: dải beige sâu hơn trong cùng họ kem, số thứ hạng serif italic lớn màu champagne — */
      .homepage section.hp-best{background:#E9DFD0}
      .homepage .hp-best .card-media{background:#E9DFD0}
      .homepage .hp-rank .card{padding-top:42px}
      .homepage .hp-rank .card::before{font-family:var(--font-serif);font-style:italic;font-size:25px;letter-spacing:.03em;color:#A58B72;top:2px}
      /* — Collections: nhãn song ngữ + số thiết kế trong caption, mũi tên trượt khi hover/focus — */
      .homepage .fc-vi{font-size:11px;letter-spacing:.18em;text-transform:uppercase;font-weight:500;color:#75685D;margin:6px 0 0}
      .homepage .fc-cap .link-u::after{content:"→";display:inline-block;margin-left:8px;transition:transform .35s var(--ease)}
      .homepage .fc-card:hover .link-u::after,.homepage .fc-card:focus-visible .link-u::after{transform:translateX(5px)}
      @media(min-width:1100px){.homepage .fc-cap h3{font-size:29px}}
      /* — Brand Story: câu trích dẫn serif italic + chữ ký thương hiệu — */
      .homepage .hp-story .ed-quote{font-size:clamp(22px,2.4vw,27px);margin-top:var(--s6)}
      .homepage .hp-story .ed-sign{color:#44372D;font-weight:500}
      /* ============ FOOTER — nền Taupe ấm cố định (#726558 như bản hiện tại), chữ Ivory Cream, điểm nhấn Champagne Gold ============ */
      footer.site{
        --foot-ink:#F5EBDD; --foot-gold:#E8D5B5;
        --foot-soft:rgba(245,235,221,.88); --foot-line:rgba(255,255,255,.16);
        background:var(--footer-bg);color:var(--foot-ink);border-top:1px solid var(--foot-line);margin-top:0;
      }
      .foot-grid{display:grid;grid-template-columns:1fr;gap:var(--s8);padding:var(--s10) 0 var(--s9)}
      @media(min-width:640px) and (max-width:1023px){
        .foot-grid{grid-template-columns:1fr 1fr;gap:var(--s8) var(--s7)}
        .foot-news{grid-column:1/-1;max-width:520px}
      }
      @media(min-width:1024px){.foot-grid{grid-template-columns:1.45fr .95fr 1.05fr 1.35fr;gap:var(--s7)}}
      footer.site h4{font-size:11.5px;letter-spacing:.18em;text-transform:uppercase;font-weight:600;color:var(--foot-gold);margin-bottom:var(--s5)}
      footer.site li{margin-bottom:12px;font-size:14px;line-height:1.55;color:var(--foot-soft)}
      footer.site li a{font-size:14px;color:var(--foot-soft);transition:color .25s var(--ease)}
      footer.site li a:hover{color:var(--foot-gold)}
      /* Logo footer: bản đầy đủ nhuộm Champagne Gold, nền trong suốt — không khung, không viền, không bóng */
      .foot-logo{display:inline-block;line-height:0;background:transparent}
      .foot-logo img{width:232px;max-width:70vw;height:auto;background:transparent;border:none;box-shadow:none;padding:0;border-radius:0}
      .foot-brand p{color:var(--foot-soft);font-size:14px;line-height:1.7;max-width:38ch;margin-top:var(--s5)}
      .foot-brand .foot-slogan{font-family:var(--font-serif);font-style:italic;font-weight:500;font-size:19px;line-height:1.4;color:var(--foot-gold);margin-top:var(--s4)}
      .foot-brand .foot-tag{color:var(--foot-ink);margin-top:6px}
      .foot-nl-desc{color:var(--foot-soft);font-size:14px;line-height:1.65;max-width:38ch}
      /* Newsletter trong footer: cùng hàng, kẻ mảnh dưới form, placeholder đọc rõ trên nền taupe */
      footer.site .nl-form{border-bottom:1px solid rgba(245,235,221,.45);max-width:100%;margin-top:var(--s5)}
      footer.site .nl-form input{color:var(--foot-ink);padding:12px 2px}
      footer.site .nl-form input::placeholder{color:rgba(245,235,221,.68);opacity:1}
      footer.site .nl-form button{color:var(--foot-ink);white-space:nowrap;transition:color .25s var(--ease)}
      footer.site .nl-form button:hover{color:var(--foot-gold)}
      footer.site .form-err{color:#F8D3C2;min-height:0}
      footer.site .form-ok{color:var(--foot-gold)}
      footer.site .form-err:empty,footer.site .form-ok:empty{display:none}
      .foot-bottom{border-top:1px solid var(--foot-line);padding:var(--s5) 0;display:flex;flex-wrap:wrap;gap:var(--s3) var(--s5);justify-content:space-between;align-items:center;font-size:12.5px;color:var(--foot-soft)}
      /* Cột Dịch Vụ Khách Hàng ở footer: đích cuộn của breadcrumb — nhận focus được và được nhấn sáng nhẹ khi vừa cuộn tới */
      .foot-services{scroll-margin-top:calc(var(--header-h) + 24px);border-radius:2px;transition:background-color .45s var(--ease),box-shadow .45s var(--ease)}
      .foot-services:focus{outline:none}
      .foot-services.svc-flash{background:rgba(232,213,181,.10);box-shadow:0 0 0 12px rgba(232,213,181,.10)}
      .pay-tags{display:flex;flex-wrap:wrap;gap:var(--s2)}
      .pay-tags span{border:1px solid rgba(245,235,221,.35);color:var(--foot-ink);padding:5px 12px;font-size:11px;letter-spacing:.1em;text-transform:uppercase;display:inline-flex;align-items:center;min-height:26px}
      @media(max-width:639px){
        .foot-brand{text-align:center}
        .foot-brand p{margin-left:auto;margin-right:auto}
        .foot-bottom{justify-content:center;text-align:center}
        .pay-tags{justify-content:center}
      }
    </style>
    <style>
      /* ============ PLP ============ */
      .crumbs{font-size:12.5px;color:var(--muted);letter-spacing:.06em;display:flex;gap:8px;flex-wrap:wrap;align-items:center}
      .crumbs a:hover{color:var(--text-strong)}
      .crumbs .sep{color:var(--champagne)}
      /* Mục giữa breadcrumb trang dịch vụ: nút thật, bấm để cuộn xuống cột Dịch Vụ Khách Hàng ở footer */
      .crumbs .crumb-svc{font-size:inherit;letter-spacing:inherit;color:inherit;text-decoration:underline;text-underline-offset:3px;text-decoration-color:transparent;transition:color .25s var(--ease),text-decoration-color .25s var(--ease)}
      .crumbs .crumb-svc:hover{color:var(--text-strong);text-decoration-color:currentColor}
      .crumbs .crumb-svc:focus-visible{outline:2px solid var(--champagne);outline-offset:3px;color:var(--text-strong)}
      .page-head{padding:var(--s7) 0 var(--s6);text-align:center}
      .page-head h1{font-family:var(--font-serif);font-size:clamp(36px,5vw,56px);font-weight:500;color:var(--text-strong);margin-top:var(--s3);line-height:1.1}
      .page-head p{color:var(--muted);max-width:52ch;margin:var(--s3) auto 0}
      .page-head .crumbs{justify-content:center}
      .toolbar{display:flex;align-items:center;justify-content:space-between;gap:var(--s4);padding:var(--s4) 0;border-top:1px solid var(--line);border-bottom:1px solid var(--line);position:sticky;top:var(--header-h);background:var(--bg);z-index:40}
      .toolbar .count{font-size:13px;color:var(--muted);letter-spacing:.06em}
      .toolbar select{border:1px solid var(--line);background:var(--surface);border-radius:var(--r);padding:0 36px 0 14px;font-size:13.5px;min-height:44px;appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23A58B72' stroke-width='2'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 12px center;cursor:pointer}
      .filter-btn{display:inline-flex;align-items:center;gap:8px;border:1px solid var(--line);background:var(--surface);padding:0 18px;min-height:44px;font-size:12px;letter-spacing:.16em;text-transform:uppercase;font-weight:500;border-radius:var(--r)}
      .filter-btn svg{width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:1.5}
      .plp-layout{display:grid;grid-template-columns:1fr;gap:var(--s7);padding:var(--s7) 0 var(--s10)}
      @media(min-width:1024px){.plp-layout{grid-template-columns:250px 1fr}}
      aside.filters{display:none}
      @media(min-width:1024px){aside.filters{display:block}}
      .fgroup{border-bottom:1px solid var(--line);padding:var(--s5) 0}
      .fgroup:first-child{padding-top:0}
      .fgroup h4{font-size:11px;letter-spacing:.26em;text-transform:uppercase;font-weight:500;color:var(--text-strong);margin-bottom:var(--s4)}
      .fcheck{display:flex;align-items:center;gap:12px;padding:9px 2px;cursor:pointer;font-size:14px;min-height:40px}
      .fcheck input{appearance:none;width:17px;height:17px;border:1px solid var(--champagne);border-radius:1px;flex:none;cursor:pointer;position:relative;margin:0}
      .fcheck input:checked{background:var(--text-strong);border-color:var(--text-strong)}
      .fcheck input:checked::after{content:"";position:absolute;left:5px;top:2px;width:5px;height:9px;border:solid var(--bg);border-width:0 1.5px 1.5px 0;transform:rotate(42deg)}
      .fcheck .n{margin-left:auto;color:var(--muted);font-size:12.5px}
      .size-row{display:flex;flex-wrap:wrap;gap:var(--s2)}
      .size-chip{min-width:46px;height:44px;padding:0 10px;border:1px solid var(--line);font-size:13px;display:inline-flex;align-items:center;justify-content:center;transition:var(--t);border-radius:var(--r);background:var(--surface)}
      .size-chip:hover{border-color:var(--text-strong)}
      .size-chip.sel{background:var(--text-strong);color:var(--bg);border-color:var(--text-strong)}
      .size-chip:disabled{opacity:.32;text-decoration:line-through;cursor:not-allowed}
      .sw-row{display:flex;flex-wrap:wrap;gap:8px}
      .sw{width:42px;height:42px;border-radius:50%;border:1px solid var(--champagne-30);padding:4px;background:none;position:relative}
      .sw i{display:block;width:100%;height:100%;border-radius:50%}
      .sw.sel{border-color:var(--text-strong);box-shadow:0 0 0 1px var(--text-strong)}
      .active-filters{display:flex;flex-wrap:wrap;gap:var(--s2);margin-bottom:var(--s5)}
      .af-chip{display:inline-flex;align-items:center;gap:8px;background:var(--surface-2);padding:6px 6px 6px 14px;font-size:13px;min-height:44px}
      .af-chip button{width:32px;height:32px;display:flex;align-items:center;justify-content:center;font-size:16px}
      .empty{text-align:center;padding:var(--s10) var(--s5);border:1px solid var(--line)}
      .empty h3{font-family:var(--font-serif);font-size:30px;font-weight:500;color:var(--text-strong)}
      .empty p{color:var(--muted);margin:var(--s2) auto var(--s5);max-width:40ch}
      .loadmore{text-align:center;margin-top:var(--s8)}
      /* — PLP Giai đoạn 3: header editorial + tab danh mục + toolbar + lưới tuỳ biến — */
      .page-head .plp-eyebrow{margin-top:var(--s4)}
      .page-head .plp-count-line{margin-top:var(--s4);font-size:12px;letter-spacing:.22em;text-transform:uppercase;color:var(--champagne-deep);font-weight:600}
      .plp-tabs{display:flex;flex-wrap:wrap;gap:2px var(--s5);justify-content:center;margin-top:var(--s6);padding-top:var(--s4);border-top:1px solid var(--line)}
      .plp-tabs a{font-size:11.5px;letter-spacing:.18em;text-transform:uppercase;font-weight:500;color:var(--muted);padding:10px 2px;min-height:44px;display:inline-flex;align-items:center;position:relative;transition:color var(--t)}
      .plp-tabs a::after{content:"";position:absolute;left:0;right:0;bottom:4px;height:1px;background:var(--text-strong);transform:scaleX(0);transition:transform var(--t)}
      .plp-tabs a:hover{color:var(--text-strong)}
      .plp-tabs a[aria-current="page"]{color:var(--text-strong)}
      .plp-tabs a[aria-current="page"]::after{transform:none}
      .toolbar .filter-btn{flex:none}
      @media(min-width:1024px){.toolbar .filter-btn{display:none}}
      .toolbar-right{display:flex;align-items:center;gap:var(--s4);margin-left:auto}
      .grid-toggle{display:none;align-items:center;border:1px solid var(--line);border-radius:var(--r);overflow:hidden}
      @media(min-width:1024px){.grid-toggle{display:inline-flex}}
      .grid-toggle button{min-width:44px;height:44px;padding:0 10px;font-size:12.5px;color:var(--muted);transition:var(--t)}
      .grid-toggle button[aria-pressed="true"]{background:var(--text-strong);color:var(--bg)}
      .grid-toggle button + button{border-left:1px solid var(--line)}
      @media(min-width:1024px){
        aside.filters{position:sticky;top:calc(var(--header-h) + 76px);align-self:start}
        .plp-pgrid[data-cols="2"]{grid-template-columns:repeat(2,1fr)}
        .plp-pgrid[data-cols="3"]{grid-template-columns:repeat(3,1fr)}
        .plp-pgrid[data-cols="4"]{grid-template-columns:repeat(4,1fr)}
      }
      .clear-all-chip{background:transparent;border:1px dashed var(--champagne);color:var(--text-strong)}
      .price-inputs{display:flex;align-items:center;gap:var(--s2)}
      .price-inputs input{flex:1;min-width:0;border:1px solid var(--line);background:var(--surface);border-radius:var(--r);padding:0 10px;min-height:44px;font-size:13.5px}
      .price-inputs span{color:var(--muted);flex:none}
      .color-list{display:flex;flex-direction:column}
      .color-list .sw{width:auto;height:44px;border-radius:0;border:none;padding:0 2px;display:flex;align-items:center;gap:12px;box-shadow:none;justify-content:flex-start}
      .color-list .sw i{width:20px;height:20px;flex:none;border:1px solid var(--champagne-30)}
      .color-list .sw .sw-name{font-size:14px;color:var(--text)}
      .color-list .sw.sel{box-shadow:none}
      .color-list .sw.sel i{outline:2px solid var(--text-strong);outline-offset:2px}
      .color-list .sw.sel .sw-name{font-weight:600;color:var(--text-strong)}
      .card-meta{font-size:12px;color:var(--muted);margin-top:3px;letter-spacing:.04em}
      .card-stock{font-size:12px;margin-top:4px;color:var(--champagne-deep);font-weight:600;letter-spacing:.04em}
      .card-stock.out{color:var(--error)}
      .card-media .soldout-veil{position:absolute;inset:0;z-index:1;background:rgba(250,248,244,.45);display:flex;align-items:center;justify-content:center;font-size:11px;letter-spacing:.26em;text-transform:uppercase;font-weight:600;color:var(--text-strong)}
      .lm-progress{max-width:340px;margin:0 auto var(--s4)}
      .lm-progress p{font-size:12.5px;color:var(--muted);letter-spacing:.08em;margin-bottom:8px}
      .lm-bar{height:3px;background:var(--champagne-18)}
      .lm-bar i{display:block;height:100%;background:var(--champagne);transition:width .5s var(--ease)}
      #filter-preview{font-size:13px;color:var(--muted);margin-bottom:12px;text-align:center}
      #filter-preview b{color:var(--text-strong)}
      .empty .empty-suggest{margin-top:var(--s2)}
      /* ============ PDP ============ */
      .pdp{display:grid;grid-template-columns:1fr;gap:var(--s6);padding:var(--s6) 0 var(--s9)}
      @media(min-width:1024px){.pdp{grid-template-columns:1.38fr 1fr;gap:var(--s9)}}
      @media(min-width:1024px){.pdp-info{position:sticky;top:calc(var(--header-h) + 24px);align-self:start}}
      .gallery-wrap{display:flex;flex-direction:column}
      .gallery-main{position:relative;background:var(--surface-2);overflow:hidden;flex:1;min-width:0}
      .gallery-main img{width:100%;aspect-ratio:3/3.6;object-fit:cover}
      @media(min-width:1024px){.gallery-main img{aspect-ratio:3/3.35}}
      .gallery-main:focus-visible{outline:1px solid var(--champagne);outline-offset:3px}
      .gallery-main.can-zoom{cursor:zoom-in}
      .gallery-main.can-zoom img{transition:transform .45s var(--ease)}
      .gallery-main.can-zoom.zooming img{transform:scale(1.65)}
      .g-zoom{position:absolute;top:12px;right:12px;z-index:3;width:44px;height:44px;background:var(--bg);border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 4px 16px rgba(68,55,45,.14)}
      .g-zoom svg{width:18px;height:18px;stroke:currentColor;fill:none;stroke-width:1.5;stroke-linecap:round}
      .g-dots{position:absolute;left:0;right:0;bottom:10px;z-index:2;display:flex;justify-content:center;gap:2px}
      .g-dots button{width:44px;height:28px;display:flex;align-items:center;justify-content:center}
      .g-dots button i{width:7px;height:7px;border-radius:99px;background:rgba(68,55,45,.35);transition:var(--t);display:block}
      .g-dots button.sel i{width:20px;background:var(--text-strong)}
      @media(min-width:1024px){.g-dots{display:none}}
      @media(max-width:1023px){.g-count{display:none}}
      .gallery-cap{font-size:12.5px;color:var(--muted);margin-top:var(--s3);max-width:56ch}
      .g-arrow{position:absolute;top:50%;transform:translateY(-50%);width:44px;height:44px;background:var(--bg);border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 4px 16px rgba(0,0,0,.12)}
      .g-arrow svg{width:18px;height:18px;stroke:currentColor;fill:none;stroke-width:1.6}
      .g-prev{left:12px}.g-next{right:12px}
      .g-count{position:absolute;right:12px;bottom:12px;background:rgba(68,55,45,.65);color:#fff;font-size:11.5px;padding:4px 10px;letter-spacing:.1em}
      .thumbs{display:flex;gap:var(--s2);margin-top:var(--s2);order:2}
      .thumbs button{width:76px;height:96px;overflow:hidden;border:1px solid transparent;padding:0;background:var(--surface-2);flex:none}
      .thumbs button.sel{border-color:var(--text-strong)}
      .thumbs img{width:100%;height:100%;object-fit:cover}
      @media(min-width:1024px){
        .gallery-wrap{flex-direction:row;gap:var(--s3)}
        .thumbs{flex-direction:column;margin-top:0;order:0}
        .thumbs button{width:84px;height:106px}
      }
      .pdp-info h1{font-family:var(--font-serif);font-size:clamp(30px,3.6vw,42px);font-weight:500;color:var(--text-strong);line-height:1.15;margin-top:var(--s3)}
      .pdp-price{font-size:20px;font-weight:600;color:var(--text-strong);margin-top:var(--s3);display:flex;gap:12px;align-items:baseline;flex-wrap:wrap}
      .pdp-price s{color:var(--muted);font-size:16px}
      .pdp-price .off{color:var(--error);font-size:14px}
      .pdp-desc{color:var(--muted);margin-top:var(--s4);max-width:52ch}
      .opt-label{font-size:11px;letter-spacing:.24em;text-transform:uppercase;font-weight:500;color:var(--text-strong);margin:var(--s6) 0 var(--s3);display:flex;justify-content:space-between;align-items:center}
      .opt-label button{font-size:12px;letter-spacing:.06em;text-transform:none;text-decoration:underline;text-underline-offset:3px;color:var(--muted);min-height:36px;font-weight:400}
      .opt-label .val{text-transform:none;letter-spacing:.04em;color:var(--muted);font-weight:400;font-size:13px}
      .field-err{color:var(--error);font-size:13px;margin-top:var(--s2);display:none}
      .field-err.show{display:block}
      .qty{display:inline-flex;border:1px solid var(--line);border-radius:var(--r);background:var(--surface)}
      .qty button{width:46px;height:50px;font-size:18px;display:flex;align-items:center;justify-content:center}
      .qty span{min-width:34px;display:flex;align-items:center;justify-content:center;font-size:15px}
      .buy-row{display:flex;gap:var(--s3);margin-top:var(--s6);flex-wrap:wrap}
      .buy-row .btn{flex:1;min-width:150px}
      .ship-notes{margin-top:var(--s6);border-top:1px solid var(--line)}
      .ship-notes li{display:flex;gap:12px;padding:10px 0;font-size:13.5px;color:var(--muted);align-items:flex-start}
      .ship-notes li span{min-width:0;overflow-wrap:break-word}
      .ship-notes svg{width:18px;height:18px;flex:none;stroke:var(--champagne);fill:none;stroke-width:1.4;margin-top:2px}
      .acc{border-top:1px solid var(--line);margin-top:var(--s7)}
      .acc-item{border-bottom:1px solid var(--line)}
      .acc-btn{width:100%;display:flex;justify-content:space-between;align-items:center;padding:18px 2px;font-size:12px;letter-spacing:.22em;text-transform:uppercase;font-weight:500;color:var(--text-strong);min-height:56px;text-align:left}
      .acc-btn svg{width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:1.5;transition:var(--t);flex:none}
      .acc-item.open .acc-btn svg{transform:rotate(45deg)}
      .acc-panel{max-height:0;overflow:hidden;transition:max-height .45s var(--ease)}
      .acc-panel-in{padding:0 2px 20px;color:var(--muted);font-size:14.5px;max-width:56ch}
      .acc-panel-in table{width:100%;border-collapse:collapse;font-size:13.5px}
      .acc-panel-in td,.acc-panel-in th{border:1px solid var(--line);padding:8px 10px;text-align:center}
      /* — PDP Giai đoạn 3: meta, điểm nổi bật, size lớn, tồn kho, lightbox — */
      .pd-catline{font-size:11px;letter-spacing:.22em;text-transform:uppercase;color:var(--muted);font-weight:500;margin-top:var(--s3)}
      .pd-catline a:hover{color:var(--text-strong);text-decoration:underline;text-underline-offset:3px}
      .pdp-info h1{margin-top:var(--s2)}
      .pd-sku{font-size:12.5px;color:var(--muted);margin-top:var(--s2);letter-spacing:.04em}
      .pd-sku span:first-of-type{color:var(--text-strong);font-weight:600}
      .pd-avail{font-size:13.5px;margin-top:10px;font-weight:500}
      .pd-highlights{margin-top:var(--s5);border-top:1px solid var(--line)}
      .pd-highlights li{display:flex;gap:var(--s4);padding:10px 2px;border-bottom:1px solid var(--line);font-size:13.5px}
      .pd-highlights li b{flex:none;width:86px;font-size:11px;letter-spacing:.18em;text-transform:uppercase;font-weight:600;color:var(--champagne-deep);padding-top:3px}
      .pd-highlights li span{color:var(--muted)}
      .pdp-info .size-chip.pd-chip{min-width:64px;min-height:54px;padding:6px 14px;flex-direction:column;gap:1px;line-height:1.2;font-size:15px;position:relative}
      .pdp-info .size-chip.pd-chip small{font-size:10px;letter-spacing:.04em;color:var(--muted);font-weight:500}
      .pdp-info .size-chip.pd-chip.sel small{color:var(--bg)}
      .pdp-info .size-chip.pd-chip:disabled{opacity:.45}
      .pdp-info .size-chip.pd-chip:disabled small{color:var(--error)}
      .pdp-info .size-chip.pd-chip:disabled::after{content:"";position:absolute;left:8px;right:8px;top:50%;height:1px;background:var(--error);transform:rotate(-13deg);pointer-events:none}
      .size-row.err-ring{outline:1px solid var(--error);outline-offset:8px}
      .size-row:focus-visible{outline:1px solid var(--champagne);outline-offset:6px}
      .pd-stock{font-size:13px;color:var(--muted);margin-top:10px;min-height:20px}
      .pd-stock.ok{color:var(--success)}
      .pd-stock.low{color:var(--error);font-weight:600}
      .pd-qtyrow{display:flex;align-items:center;gap:var(--s5);flex-wrap:wrap}
      .pd-total{font-size:14.5px;color:var(--muted)}
      .pd-total b{color:var(--text-strong);font-size:17px;font-weight:600}
      .pd-side-btn{border:1px solid var(--line);width:52px;height:52px;border-radius:var(--r);flex:none}
      .lightbox{position:fixed;inset:0;z-index:110;background:rgba(250,248,244,.98);display:none;flex-direction:column}
      .lightbox.open{display:flex;animation:fin .3s var(--ease) both}
      .lb-head{display:flex;justify-content:space-between;align-items:center;padding:12px var(--s5)}
      .lb-count{font-size:12.5px;letter-spacing:.14em;color:var(--muted)}
      .lb-stage{flex:1;display:flex;align-items:center;justify-content:center;position:relative;padding:0 72px;min-height:0}
      .lb-stage img{max-height:100%;max-width:100%;object-fit:contain}
      .lb-stage .g-arrow{position:absolute}
      .lb-cap{text-align:center;padding:14px var(--s5) calc(14px + max(env(safe-area-inset-bottom,0px),var(--bottom-padding,0px)));color:var(--muted);font-size:13px}
      @media(max-width:639px){.lb-stage{padding:0 6px}.lb-stage .g-arrow{top:auto;bottom:-6px;transform:none}.lb-stage .g-prev{left:12px}.lb-stage .g-next{right:12px}}
      /* ============ CART / FORMS ============ */
      .cart-item{display:grid;grid-template-columns:84px minmax(0,1fr);gap:var(--s4);padding:var(--s4) 0;border-bottom:1px solid var(--line)}
      .cart-item>*{min-width:0}
      .cart-item h4,.cart-item .meta{overflow-wrap:break-word}
      .cart-item img{width:84px;height:106px;object-fit:cover;background:var(--surface-2)}
      .cart-item h4{font-size:14.5px;font-weight:400;color:var(--text-strong);line-height:1.4}
      .cart-item .meta{font-size:12.5px;color:var(--muted);margin-top:2px}
      .cart-item .row2{display:flex;justify-content:space-between;align-items:center;margin-top:10px;gap:var(--s2);flex-wrap:wrap}
      .qty.sm button{width:38px;height:38px;font-size:16px}
      .qty.sm span{min-width:26px;font-size:14px}
      .rm-btn{font-size:12px;color:var(--muted);text-decoration:underline;text-underline-offset:3px;min-height:36px}
      .ship-bar{height:4px;background:var(--champagne-18);margin-top:8px}
      .ship-bar i{display:block;height:100%;background:var(--champagne);transition:width .5s var(--ease)}
      .sum-row{display:flex;justify-content:space-between;gap:var(--s3);padding:7px 0;font-size:14.5px}
      .sum-row>span{min-width:0}
      .sum-row>span:last-child{text-align:right;flex:none}
      .sum-row.total{border-top:1px solid var(--line);margin-top:8px;padding-top:14px;font-size:16.5px;color:var(--text-strong);font-weight:500}
      .cart-layout{display:grid;grid-template-columns:minmax(0,1fr);gap:var(--s7);padding:var(--s6) 0 var(--s10)}
      .cart-layout>*{min-width:0}
      @media(min-width:1024px){.cart-layout{grid-template-columns:minmax(0,1.5fr) minmax(0,1fr)}}
      .summary-box{background:var(--surface);border:1px solid var(--line);padding:var(--s6);height:fit-content;min-width:0;box-sizing:border-box}
      .summary-box h3{font-family:var(--font-serif);font-size:25px;font-weight:500;color:var(--text-strong);margin-bottom:var(--s4)}
      .field{margin-bottom:var(--s4);min-width:0}
      .field label{display:block;font-size:11px;letter-spacing:.2em;text-transform:uppercase;font-weight:500;margin-bottom:8px;color:var(--text-strong)}
      .field input,.field select,.field textarea{width:100%;border:1px solid var(--line);background:var(--surface);border-radius:var(--r);padding:12px 14px;outline:none;transition:var(--t);min-height:48px}
      .field textarea{min-height:110px;resize:vertical}
      .field input:focus,.field select:focus,.field textarea:focus{border-color:var(--text-strong)}
      .field .err{display:none;color:var(--error);font-size:12.5px;margin-top:5px}
      .field.invalid input,.field.invalid textarea,.field.invalid select{border-color:var(--error)}
      .field.invalid .err{display:block}
      .grid2{display:grid;grid-template-columns:minmax(0,1fr);gap:0 var(--s4)}
      .grid2>*{min-width:0}
      @media(min-width:640px){.grid2{grid-template-columns:repeat(2,minmax(0,1fr))}}
      .radio-card{display:flex;gap:14px;border:1px solid var(--line);padding:16px;margin-bottom:12px;cursor:pointer;align-items:flex-start;min-height:56px;background:var(--surface);box-sizing:border-box}
      .radio-card>span{min-width:0;overflow-wrap:break-word}
      .radio-card input{margin-top:4px;accent-color:var(--text);width:17px;height:17px;flex:none}
      .radio-card.sel{border-color:var(--text-strong)}
      .radio-card b{font-weight:500;color:var(--text-strong);display:block;font-size:14.5px}
      .radio-card small{color:var(--muted);font-size:13px}
      .promo-row{display:flex;gap:var(--s2);margin-bottom:16px}
      .promo-row .btn{flex:none}
      .promo-row input{flex:1;border:1px solid var(--line);background:var(--surface);padding:0 14px;border-radius:var(--r);min-width:0;min-height:44px;text-transform:uppercase;letter-spacing:.12em}
      .promo-row input.invalid{border-color:var(--error)}
      .promo-row input[readonly]{color:var(--text-strong);font-weight:600}
      /* Quick view */
      .qv-grid{display:grid;grid-template-columns:1fr}
      @media(min-width:700px){.qv-grid{grid-template-columns:1fr 1fr}}
      .qv-grid img.qv-img{width:100%;height:100%;max-height:560px;object-fit:cover;background:var(--surface-2)}
      .qv-grid a.qv-media{display:block;line-height:0}
      .qv-info h3 a:hover{text-decoration:underline;text-underline-offset:4px}
      .qv-info{padding:var(--s6)}
      /* Quick View actions (phương án A): Thêm Vào Giỏ full hàng; Xem Chi Tiết + yêu thích hàng dưới */
      .qv-info .buy-row{display:grid;grid-template-columns:minmax(0,1fr) auto}
      .qv-info .buy-row #qv-add{grid-column:1/-1;width:100%}
      .qv-info .buy-row #qv-detail{min-width:0;width:100%}
      /* Toast */
      #toasts{position:fixed;bottom:calc(max(env(safe-area-inset-bottom,0px),var(--bottom-padding,0px)) + 18px);left:50%;transform:translateX(-50%);z-index:120;display:flex;flex-direction:column;gap:8px;align-items:center;width:max-content;max-width:92vw;pointer-events:none}
      .nav-error{position:fixed;left:50%;transform:translateX(-50%);bottom:calc(max(env(safe-area-inset-bottom,0px),var(--bottom-padding,0px)) + 18px);z-index:130;background:#7A2E22;color:#FAF8F4;padding:12px 16px;border-radius:var(--r);display:flex;gap:14px;align-items:center;max-width:92vw;box-shadow:var(--shadow);font-size:13.5px;line-height:1.45}
      .nav-error button{flex:none;background:transparent;border:1px solid rgba(250,248,244,.65);color:#FAF8F4;padding:6px 12px;border-radius:var(--r);font-size:12px;letter-spacing:.08em;text-transform:uppercase;cursor:pointer;min-height:36px}
      .toast button{pointer-events:auto}
      .toast{background:var(--text);color:var(--background);padding:13px 22px;font-size:13.5px;letter-spacing:.03em;display:flex;gap:10px;align-items:center;box-shadow:var(--shadow);animation:tin .35s var(--ease);max-width:92vw;text-align:center}
      @keyframes tin{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
      .toast.out{opacity:0;transition:opacity .3s}
      .toast button{color:var(--champagne-gold);font-size:12px;letter-spacing:.14em;text-transform:uppercase;font-weight:600;text-decoration:underline;text-underline-offset:3px;min-height:32px;padding:0 2px}
      /* PDP: thanh mua hàng cố định trên mobile */
      .pd-sticky{position:fixed;left:0;right:0;bottom:0;z-index:70;background:var(--bg);border-top:1px solid var(--line);display:none;align-items:center;gap:var(--s3);padding:10px var(--s4) calc(10px + max(env(safe-area-inset-bottom,0px),var(--bottom-padding,0px)));transform:translateY(110%);visibility:hidden;transition:transform .35s var(--ease),visibility .35s}
      .pd-sticky.on{transform:none;visibility:visible}
      .pd-sticky img{width:44px;height:56px;object-fit:cover;background:var(--surface-2);flex:none}
      .pd-sticky .ps-info{min-width:0;flex:1}
      .pd-sticky .ps-name{display:block;font-size:12px;color:var(--muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
      .pd-sticky .ps-price{font-weight:600;color:var(--text-strong);font-size:15.5px;white-space:nowrap;line-height:1.3}
      .pd-sticky .ps-price small{display:block;font-weight:400;color:var(--muted);font-size:11px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
      .pd-sticky .btn{flex:none}
      @media(max-width:1023px){.pd-sticky{display:flex}}
      @media(max-width:399px){.pd-sticky .ps-name{display:none}}
      /* — PDP Master Prompt: palette riêng cho trang sản phẩm (Warm Ivory #F2ECE2 / Deep Chocolate #44362D /
         Warm Taupe #75685D / Soft Beige #E9E0D4 / Ivory White #F5EBDD) — chỉ áp trong .pdp-page,
         không đổi header/footer/Homepage. Champagne Gold #E8D5B5 chỉ dùng trang trí trên nền tối;
         trên nền sáng, điểm nhấn chức năng giữ champagne trầm #A58B72 để đủ tương phản đọc. — */
      .pdp-page{--bg:#F2ECE2;--surface:#F2ECE2;--surface-2:#E9E0D4;--text:#44362D;--text-strong:#44362D;--muted:#75685D;--line:#DED4C8;--btn-text:#F5EBDD;--header-bg:rgba(242,236,226,.9);background:#F2ECE2;color:#44362D}
      .pdp-page .pd-sticky{background:#F2ECE2}
      /* Khối nội dung sâu dưới Main Product Section: câu chuyện / phom dáng / phối đồ / thông số / accordion */
      .pd-details{border-top:1px solid var(--line);padding:var(--s8) 0 var(--s6)}
      .pd-details-head{margin-bottom:var(--s7)}
      .pd-details-head h2{font-family:var(--font-serif);font-size:clamp(28px,3.4vw,40px);font-weight:500;color:var(--text-strong);line-height:1.15;margin-top:var(--s3)}
      .pd-details-grid{display:grid;grid-template-columns:1fr;gap:var(--s7)}
      @media(min-width:1024px){.pd-details-grid{grid-template-columns:1.12fr 1fr;gap:var(--s10)}}
      .pd-story h3,.pd-specs h3{font-family:var(--font-serif);font-size:22px;font-weight:500;color:var(--text-strong);margin:var(--s6) 0 var(--s3)}
      .pd-story h3:first-child,.pd-specs h3:first-child{margin-top:0}
      .pd-story p{color:var(--muted);max-width:58ch}
      .pd-story p a{color:var(--text-strong);text-decoration:underline;text-decoration-color:var(--champagne);text-underline-offset:3px}
      .spec-table{width:100%;border-collapse:collapse}
      .spec-table th,.spec-table td{padding:11px 2px;border-bottom:1px solid var(--line);font-size:14px;text-align:left;vertical-align:top;line-height:1.55}
      .spec-table th{width:36%;font-size:11px;letter-spacing:.16em;text-transform:uppercase;font-weight:600;color:var(--champagne-deep);padding-top:14px;padding-right:var(--s4)}
      .spec-table td{color:var(--muted)}
      .spec-table td b{color:var(--text-strong);font-weight:500}
      .pd-spec-note{font-size:12.5px;color:var(--muted);margin-top:var(--s3)}
      .pd-details .acc{margin-top:var(--s8)}
      /* Đánh giá khách hàng: chưa có dữ liệu thật — trạng thái trống trung thực, không sao/số lượng giả */
      /* Đánh giá sản phẩm (PDP + Account) */
      .pd-reviews-summary{display:flex;gap:var(--s6);flex-wrap:wrap;align-items:flex-start;border:1px solid var(--line);background:var(--surface);padding:var(--s5);margin-bottom:var(--s5)}
      .pd-reviews-avg{font-family:var(--font-display);font-size:44px;line-height:1;color:var(--text-strong)}
      .rv-stars{color:var(--champagne-deep);letter-spacing:2px;font-size:15px;white-space:nowrap}
      .rv-dist{flex:1;min-width:220px}
      .rv-dist-row{display:flex;align-items:center;gap:10px;width:100%;background:none;border:none;padding:3px 0;cursor:pointer;font:inherit;color:var(--muted);font-size:13px;text-align:left}
      .rv-dist-row .bar{flex:1;height:6px;background:var(--surface-2);border:1px solid var(--line)}
      .rv-dist-row .bar i{display:block;height:100%;background:var(--champagne-deep)}
      .rv-dist-row.on{color:var(--text-strong);font-weight:600}
      .rv-controls{display:flex;gap:var(--s3);flex-wrap:wrap;align-items:center;margin-bottom:var(--s4)}
      .rv-controls label{font-size:13px;color:var(--muted)}
      .rv-controls select{padding:8px 10px;border:1px solid var(--line);background:var(--surface);color:var(--text-strong);font:inherit;font-size:13px;max-width:100%}
      .pd-review{border-top:1px solid var(--line);padding:20px 0;overflow-wrap:break-word}
      .pd-review .rv-head{display:flex;gap:10px;flex-wrap:wrap;align-items:baseline}
      .pd-review .rv-verified{font-size:11px;letter-spacing:.06em;text-transform:uppercase;color:var(--success);font-weight:600}
      .pd-review .rv-date{font-size:12px;color:var(--muted)}
      .pd-review .rv-title{font-weight:600;color:var(--text-strong);margin-top:6px}
      .pd-review .rv-body{color:var(--muted);margin-top:6px;line-height:1.65;white-space:pre-line}
      .rv-imgs{display:flex;gap:10px;flex-wrap:wrap;margin-top:12px}
      .rv-imgs img{width:84px;height:106px;object-fit:cover;border:1px solid var(--line)}
      .rv-helpful{margin-top:12px;background:none;border:1px solid var(--line);padding:7px 14px;font:inherit;font-size:12px;letter-spacing:.04em;cursor:pointer;color:var(--text-strong)}
      .rv-helpful.on{border-color:var(--champagne-deep);color:var(--champagne-deep);font-weight:600}
      .rv-write{border:1px solid var(--line);background:var(--surface);padding:var(--s5);margin-top:var(--s6)}
      .rv-write h3{font-family:var(--font-display);font-size:22px;font-weight:500;color:var(--text-strong);margin-bottom:8px}
      .rv-write p{color:var(--muted);font-size:14px;line-height:1.65}
      .rv-star-pick{display:flex;gap:4px;margin:6px 0 2px}
      .rv-star-pick button{background:none;border:none;font-size:28px;line-height:1;padding:4px;cursor:pointer;color:var(--line)}
      .rv-star-pick button.on{color:var(--champagne-deep)}
      .rv-pager{display:flex;gap:var(--s3);align-items:center;justify-content:center;margin-top:var(--s5);flex-wrap:wrap}
      .rv-pager span{font-size:13px;color:var(--muted)}
      .pd-reviews-empty{max-width:600px;margin:0 auto;text-align:center;border:1px solid var(--line);background:var(--surface);padding:var(--s7) var(--s5)}
      .pd-reviews-empty .serif{font-size:23px;font-weight:500;color:var(--text-strong);margin-bottom:var(--s2)}
      .pd-reviews-empty p{color:var(--muted);font-size:14px;max-width:46ch;margin:0 auto}
      /* Checkout */
      .co-sec{font-family:var(--font-serif);font-size:24px;font-weight:500;color:var(--text-strong);margin:var(--s6) 0 var(--s4)}
      .co-sec:first-child{margin-top:0}
      .co-note{font-size:13px;color:var(--muted);background:var(--surface-2);border:1px solid var(--line);padding:12px 14px;margin-top:var(--s3)}
      .bank-qr{display:flex;gap:20px;align-items:flex-start;border:1px solid var(--line);background:var(--surface);padding:18px;margin-top:var(--s3);flex-wrap:wrap}
      .bank-qr-img{width:220px;max-width:100%;height:auto;border:1px solid var(--line);background:#fff}
      .bank-qr-svg{width:220px;max-width:100%;border:1px solid var(--line);background:#fff;line-height:0}
      .bank-qr-svg svg{width:100%;height:auto;display:block}
      .bank-qr-info{flex:1;min-width:240px;font-size:14px;line-height:1.7}
      .bank-qr-info b{color:var(--text-strong)}
      .copy-btn{border:1px solid var(--line);background:var(--surface);color:var(--text-strong);font:inherit;font-size:12px;padding:3px 10px;margin-left:8px;cursor:pointer}
      .copy-btn:hover{border-color:var(--text-strong)}
      .expect-note{font-size:12.5px;color:var(--muted);text-align:center;margin-top:10px}
      /* ============ CART & CHECKOUT — nâng cấp riêng (drawer/trang giỏ/checkout dùng chung) ============ */
      @media(min-width:1024px){.summary-box{position:sticky;top:calc(var(--header-h) + 16px)}}
      .cart-item .unit-price{font-size:12.5px;color:var(--muted);margin-top:2px}
      .cart-item .line-total{color:var(--text-strong);font-weight:600;font-size:15px;text-align:right}
      .cart-item .line-total small{display:block;font-weight:400;font-size:11.5px;color:var(--muted);letter-spacing:.06em;text-transform:uppercase}
      .stock-warn{font-size:12.5px;color:var(--error);font-weight:600;margin-top:8px;line-height:1.5}
      .stock-note{font-size:12.5px;color:var(--champagne-deep);font-weight:600;margin-top:8px}
      .cart-item-actions{display:flex;gap:var(--s4);align-items:center;flex-wrap:wrap;margin-top:2px}
      .wishmove-btn{font-size:12px;color:var(--muted);text-decoration:underline;text-underline-offset:3px;min-height:36px}
      .wishmove-btn:hover{color:var(--text-strong)}
      .cart-alert{border:1px solid var(--error);color:var(--error);background:rgba(154,59,38,.05);padding:14px 16px;font-size:13.5px;line-height:1.6;margin-bottom:var(--s5)}
      .cart-alert b{color:var(--error)}
      /* Mã giảm giá (dùng chung cart drawer / trang giỏ / checkout): một hàng duy nhất — ô nhập + nút Áp Dụng/Gỡ,
         không tiêu đề, không gợi ý mã, không nền khối; lỗi báo bằng toast ngắn + viền đỏ trên ô nhập. */
      #cart-drawer .drawer-foot{max-height:74vh;overflow-y:auto;overscroll-behavior:contain}
      /* Cart drawer: bỏ đúng 2 đường kẻ ngang — viền dưới mỗi sản phẩm trong drawer và viền trên của chân drawer
         (khối mã giảm/tóm tắt). Chỉ áp trong #cart-drawer: trang giỏ, wishlist drawer và các drawer khác giữ nguyên viền;
         đường dưới tiêu đề drawer (.drawer-head), thanh tiến trình freeship, viền ô nhập/nút và gạch giá gốc không đổi. */
      #cart-drawer .cart-item{border-bottom:none}
      #cart-drawer .drawer-foot{border-top:none}
      .drawer-promo{margin-bottom:14px}
      .drawer-promo .promo-row{margin-bottom:0}
      .ship-progress{margin-top:10px}
      .ship-progress p{font-size:13px;color:var(--muted)}
      .ship-progress p b{color:var(--text-strong)}
      /* Thanh tổng tiền cố định ở đáy — chỉ mobile/tablet nhỏ, có safe-area, không che nội dung nhờ padding của layout */
      .sticky-bar{position:fixed;left:0;right:0;bottom:0;z-index:65;background:var(--bg);border-top:1px solid var(--line);display:none;align-items:center;gap:var(--s4);padding:10px var(--s4) calc(10px + max(env(safe-area-inset-bottom,0px),var(--bottom-padding,0px)));box-shadow:0 -8px 24px rgba(68,55,45,.08)}
      .sticky-bar .sb-info{min-width:0;flex:1}
      .sticky-bar .sb-info span{display:block;font-size:11px;letter-spacing:.14em;text-transform:uppercase;color:var(--muted)}
      .sticky-bar .sb-info b{font-size:17px;color:var(--text-strong);font-weight:600;white-space:nowrap}
      .sticky-bar .btn{flex:none}
      @media(max-width:1023px){.sticky-bar{display:flex}.cart-layout.has-bar{padding-bottom:calc(var(--s10) + 56px)}}
      /* Checkout: chỉ báo bước + khối kiểm tra lại + tóm tắt lỗi */
      .co-steps{display:flex;gap:0;margin:0 auto var(--s6);max-width:760px;border:1px solid var(--line);background:var(--surface)}
      .co-steps li{flex:1;min-width:0;display:flex;align-items:center;gap:10px;justify-content:center;padding:12px 8px;box-sizing:border-box;font-size:11.5px;letter-spacing:.1em;text-transform:uppercase;font-weight:500;color:var(--muted);text-align:center;min-height:52px}
      .co-steps li + li{border-left:1px solid var(--line)}
      .co-steps li span{width:26px;height:26px;flex:none;border:1px solid var(--champagne);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;letter-spacing:0;color:var(--champagne-deep)}
      .co-steps li[aria-current="step"]{color:var(--text-strong)}
      .co-steps li[aria-current="step"] span{background:var(--text-strong);border-color:var(--text-strong);color:var(--bg)}
      @media(max-width:639px){.co-steps li{font-size:10px;letter-spacing:.05em;gap:6px;padding:10px 4px}.co-steps li span{width:22px;height:22px;font-size:11px}}
      .co-acct{font-size:13.5px;color:var(--muted);text-align:center;margin-top:var(--s3)}
      .co-acct button{color:var(--text-strong);text-decoration:underline;text-underline-offset:3px;font-size:13.5px;min-height:36px;padding:0 2px}
      .err-summary{display:none;border:1px solid var(--error);background:rgba(154,59,38,.05);padding:14px 16px;margin-bottom:var(--s5);font-size:13.5px}
      .err-summary.show{display:block}
      .err-summary b{color:var(--error);display:block;margin-bottom:6px}
      .err-summary li{margin:3px 0;color:var(--text)}
      .err-summary button{color:var(--error);text-decoration:underline;text-underline-offset:3px;font-size:13.5px;min-height:32px;padding:0}
      .review-box{border:1px solid var(--line);background:var(--surface);padding:var(--s5);margin-top:var(--s7)}
      .review-box h2{margin-top:0}
      .review-sec{border-top:1px solid var(--line);padding:14px 0}
      .review-sec:first-of-type{border-top:none;padding-top:2px}
      .review-sec-head{display:flex;justify-content:space-between;align-items:baseline;gap:var(--s3)}
      .review-sec-head h3{font-size:12px;letter-spacing:.18em;text-transform:uppercase;font-weight:600;color:var(--text-strong)}
      .review-sec-head button,.review-sec-head a.review-edit{font-size:12px;letter-spacing:.08em;text-transform:uppercase;font-weight:600;color:var(--champagne-deep);text-decoration:underline;text-underline-offset:3px;min-height:36px;padding:0 2px;flex:none;display:inline-flex;align-items:center}
      .review-sec p,.review-sec li{font-size:13.5px;color:var(--muted);line-height:1.6}
      .review-sec p b,.review-sec li b{color:var(--text-strong);font-weight:500}
      .review-items li{display:flex;justify-content:space-between;gap:12px;padding:4px 0}
      .review-items li span:first-child{min-width:0;overflow-wrap:break-word}
      .review-items li span:last-child{color:var(--text-strong);white-space:nowrap;flex:none}
      .terms-row{display:flex;gap:12px;align-items:flex-start;margin-top:var(--s4);cursor:pointer;font-size:13.5px;color:var(--muted);line-height:1.55}
      .terms-row span{min-width:0;overflow-wrap:break-word}
      .terms-row input{appearance:none;width:19px;height:19px;border:1px solid var(--champagne);border-radius:1px;flex:none;cursor:pointer;position:relative;margin:2px 0 0;min-height:19px}
      .terms-row input:checked{background:var(--text-strong);border-color:var(--text-strong)}
      .terms-row input:checked::after{content:"";position:absolute;left:6px;top:3px;width:5px;height:9px;border:solid var(--bg);border-width:0 1.5px 1.5px 0;transform:rotate(42deg)}
      .terms-row a{color:var(--text-strong);text-decoration:underline;text-underline-offset:3px}
      .co-items{border-top:1px solid var(--line);margin-top:14px;padding-top:12px;max-height:260px;overflow-y:auto}
      .co-items .ci-row{display:flex;gap:12px;padding:7px 0;align-items:flex-start}
      .co-items .ci-row>div{min-width:0}
      .co-items .ci-name,.co-items .ci-meta{overflow-wrap:break-word}
      .co-items img{width:46px;height:58px;object-fit:cover;background:var(--surface-2);flex:none}
      .co-items .ci-name{font-size:13px;color:var(--text-strong);line-height:1.45}
      .co-items .ci-meta{font-size:12px;color:var(--muted)}
      .co-items .ci-price{margin-left:auto;font-size:13.5px;color:var(--text-strong);white-space:nowrap}
      .draft-row{display:flex;align-items:center;justify-content:space-between;gap:var(--s3);flex-wrap:wrap;margin-top:var(--s2)}
      .draft-row p{font-size:12.5px;color:var(--muted)}
      .draft-row button{font-size:12px;color:var(--error);text-decoration:underline;text-underline-offset:3px;min-height:36px}
      fieldset.co-fieldset{border:none;margin:0;padding:0;min-width:0}
      fieldset.co-fieldset legend{font-family:var(--font-serif);font-size:24px;font-weight:500;color:var(--text-strong);margin:var(--s6) 0 var(--s4);padding:0}
      fieldset.co-fieldset legend.first{margin-top:0}
      /* Giỏ hàng: chọn lại biến thể */
      .cart-item .variant-row{display:flex;gap:var(--s2);margin-top:10px;flex-wrap:wrap}
      .cart-item .variant-row select{border:1px solid var(--line);background:var(--surface);border-radius:var(--r);min-height:40px;padding:0 8px;font-size:13px;max-width:46vw}
      .cart-item h4 a:hover{text-decoration:underline;text-underline-offset:3px}
      /* Wishlist: nút thêm nhanh dưới card */
      .wl-item .wl-add{width:100%;margin-top:var(--s3)}
      /* Wishlist drawer: dùng chung khung .cart-item của cart drawer, thêm hàng chọn size + hành động */
      .wish-item .size-row{margin-top:10px}
      .wish-item .size-chip{min-width:42px;height:40px}
      .wish-item .w-actions{display:flex;align-items:center;gap:var(--s3);margin-top:12px;flex-wrap:wrap}
      .wish-item .w-actions .btn{flex:1;min-width:150px}
      .wish-item .price{font-size:15px}
      /* Authentication pages — #/login · #/register · #/forgot-password:
         trang độc lập, form tập trung một cột, dùng chung tokens/field/button với toàn site */
      .auth-wrap{max-width:560px;margin:0 auto;padding:var(--s6) 0 var(--s10);min-width:0}
      .auth-head{text-align:center;margin-bottom:var(--s6)}
      .auth-head h1{font-family:var(--font-display);font-size:var(--text-4xl);font-weight:var(--font-medium);line-height:var(--lh-h1);letter-spacing:var(--ls-h1);color:var(--text-strong);margin-top:var(--s3)}
      .auth-head .auth-sub{color:var(--muted);font-size:var(--text-sm);line-height:var(--lh-small);max-width:46ch;margin:var(--s3) auto 0}
      .auth-flash{border:1px solid var(--champagne);background:var(--surface-2);padding:12px 14px;font-size:var(--text-sm);color:var(--text-strong);line-height:var(--lh-small);margin-bottom:var(--s5)}
      .auth-check{display:flex;gap:10px;align-items:flex-start;font-size:var(--text-sm);font-weight:var(--font-regular);letter-spacing:0;text-transform:none;color:var(--muted);cursor:pointer;line-height:var(--lh-small);margin-bottom:0}
      /* Nhãn checkbox nằm trong .field (đồng ý điều khoản): thắng quy tắc label viết hoa của .field */
      .field label.auth-check{display:flex;font-size:var(--text-sm);font-weight:var(--font-regular);letter-spacing:0;text-transform:none;color:var(--muted);margin-bottom:0}
      .auth-check input{width:17px;height:17px;flex:none;margin:2px 0 0;padding:0;accent-color:var(--text-strong);cursor:pointer}
      .auth-check a{color:var(--text-strong);text-decoration:underline;text-underline-offset:3px}
      .auth-row-between{display:flex;justify-content:space-between;align-items:center;gap:var(--s4);flex-wrap:wrap;margin-bottom:var(--s4)}
      .auth-hint{font-size:var(--text-xs);color:var(--muted);margin-top:6px;line-height:var(--lh-caption)}
      .auth-switch{text-align:center;font-size:var(--text-sm);color:var(--muted);margin-top:var(--s5);line-height:var(--lh-small)}
      .auth-switch a{color:var(--text-strong);font-weight:var(--font-semibold);text-decoration:underline;text-underline-offset:3px}
      .auth-alt{text-align:center;margin-top:var(--s5)}
      .auth-status{color:var(--muted)}
      /* Info pages */
      .prose{max-width:760px;margin:0 auto;padding:var(--s6) 0 var(--s10)}
      .prose h2{font-family:var(--font-serif);font-size:28px;font-weight:500;color:var(--text-strong);margin:var(--s6) 0 var(--s3)}
      .prose p{color:var(--muted);margin-bottom:var(--s3)}
      .prose table{width:100%;border-collapse:collapse;margin:var(--s4) 0;font-size:14px}
      .prose td,.prose th{border:1px solid var(--line);padding:10px;text-align:center}
      .prose th{font-weight:500;color:var(--text-strong);background:var(--surface)}
      .prose ul,.prose ol{color:var(--muted);margin:0 0 var(--s3);padding-left:22px}
      .prose li{margin-bottom:6px}
      .prose li::marker{color:var(--champagne-deep)}
      .prose a{color:var(--champagne-deep);text-decoration:underline;text-underline-offset:3px}
      .prose a:hover{color:var(--text-strong)}
      .prose .note{background:var(--surface);border:1px solid var(--line);padding:var(--s4) var(--s5);margin:var(--s5) 0}
      .prose .note p:last-child{margin-bottom:0}
      .prose .note strong{color:var(--text-strong);font-weight:600}
      .faq-list{border-top:1px solid var(--line);margin-top:var(--s2)}
      .faq-list .acc-btn{text-transform:none;letter-spacing:.01em;font-size:15.5px;font-weight:500;gap:16px}
      .prose a.btn{text-decoration:none;color:var(--btn-text)}
      .prose a.btn:hover{background:var(--champagne-hover);border-color:var(--champagne-hover);color:var(--background)}
      .prose a.btn.ghost{color:var(--text-strong)}
      .prose a.btn.ghost:hover{background:var(--text-strong);color:var(--bg)}
      @media (max-width:560px){
        .prose td,.prose th{padding:8px 4px;font-size:12.5px}
      }
      .fade-in{animation:fin .7s var(--ease) both}
      @keyframes fin{from{opacity:0;transform:translateY(14px)}to{opacity:1;transform:none}}
      @media (prefers-reduced-motion: reduce){
        *,*::before,*::after{animation-duration:.01ms!important;transition-duration:.01ms!important;scroll-behavior:auto!important}
      }
    </style>
    <style>
      /* ================================================================
         GLOBAL TYPOGRAPHY SYSTEM — lớp chuẩn hóa cuối cùng (chỉ typography:
         font-family / font-size / font-weight / line-height / letter-spacing).
         Không đổi màu, bố cục, kích thước ảnh hay logic. Mọi giá trị lấy từ
         tokens ở :root; thang mobile áp qua việc định nghĩa lại tokens tại
         max-width:767px nên mọi component tự co theo đúng scale đã duyệt.
         ================================================================ */
      @media(max-width:767px){
        :root{
          --text-sm:13px; --text-base:15px; --text-lg:16px; --text-xl:20px;
          --text-2xl:24px; --text-3xl:28px; --text-4xl:34px; --text-hero:40px;
          --text-h5:17px; --text-product:14px; --text-price:15px;
        }
      }
      /* — Nền tảng: body + form controls dùng Be Vietnam Pro / Body Regular — */
      body{font-family:var(--font-primary);font-weight:var(--font-regular);font-size:var(--text-base);line-height:var(--lh-body);letter-spacing:0}
      input,select,textarea{font-family:var(--font-primary);font-size:var(--text-base);line-height:1.5}
      button{font-family:var(--font-primary)}
      .serif{font-family:var(--font-display)}
      /* — Phân cấp heading mặc định theo thẻ — */
      h1{font-family:var(--font-display);font-size:var(--text-4xl);font-weight:var(--font-medium);line-height:var(--lh-h1);letter-spacing:var(--ls-h1)}
      h2{font-family:var(--font-display);font-size:var(--text-3xl);font-weight:var(--font-medium);line-height:var(--lh-h2);letter-spacing:var(--ls-h2)}
      h3{font-family:var(--font-display);font-size:var(--text-2xl);font-weight:var(--font-medium);line-height:var(--lh-h3);letter-spacing:0}
      h4{font-family:var(--font-primary);font-size:var(--text-xl);font-weight:var(--font-semibold);line-height:var(--lh-h4);letter-spacing:0}
      h5{font-family:var(--font-primary);font-size:var(--text-h5);font-weight:var(--font-semibold);line-height:var(--lh-h5);letter-spacing:0}
      p,li{line-height:inherit}
      /* — Nhãn uppercase / eyebrow / caption — */
      .eyebrow{font-family:var(--font-primary);font-size:var(--text-xs);font-weight:var(--font-medium);letter-spacing:var(--ls-label);line-height:var(--lh-caption)}
      /* — Button & link dạng nút: 13px / 600 / ls 1px ở mọi nơi — */
      .btn{font-family:var(--font-primary);font-size:var(--text-btn);font-weight:var(--font-semibold);letter-spacing:var(--ls-btn);line-height:var(--lh-btn)}
      .btn.sm{font-size:var(--text-btn)}
      .link-u{font-size:var(--text-btn);font-weight:var(--font-semibold);letter-spacing:var(--ls-btn);line-height:var(--lh-btn)}
      .count-dot{font-size:11px;font-weight:var(--font-semibold)}
      /* — Header: announcement + navigation 13px / 500 / ls 0.8px — */
      .announce{font-family:var(--font-primary);font-size:var(--text-xs);font-weight:var(--font-medium);letter-spacing:var(--ls-label);line-height:var(--lh-caption)}
      @media(max-width:639px){.announce{font-size:10px;letter-spacing:.2px}}
      nav.main a,nav.main button.navlink{font-family:var(--font-primary);font-size:var(--text-nav);font-weight:var(--font-medium);letter-spacing:var(--ls-nav);line-height:1.4}
      .mega h4{font-family:var(--font-primary);font-size:var(--text-xs);font-weight:var(--font-semibold);letter-spacing:var(--ls-label);line-height:var(--lh-caption)}
      .mega li a{font-family:var(--font-primary);font-size:var(--text-product);font-weight:var(--font-medium);line-height:var(--lh-small)}
      .mega figcaption{font-family:var(--font-display);font-size:var(--text-2xl);font-weight:var(--font-medium);line-height:var(--lh-h3)}
      .mnav a{font-family:var(--font-primary);font-size:var(--text-lg);font-weight:var(--font-medium);line-height:1.4}
      .mnav a span{font-family:var(--font-primary);font-size:var(--text-xs);letter-spacing:var(--ls-label)}
      /* — Search overlay — */
      .search-field input{font-family:var(--font-primary);font-size:var(--text-xl);font-weight:var(--font-medium);line-height:var(--lh-h4)}
      .kw-chip{font-size:var(--text-nav);font-weight:var(--font-medium);line-height:1.4}
      /* — Drawer / modal / toast / thông báo — */
      .drawer-head h3{font-family:var(--font-primary);font-size:var(--text-h5);font-weight:var(--font-semibold);line-height:var(--lh-h5)}
      .toast{font-size:var(--text-sm);line-height:var(--lh-small);letter-spacing:0}
      .toast button{font-size:var(--text-xs);font-weight:var(--font-semibold);letter-spacing:var(--ls-btn)}
      .nav-error{font-size:var(--text-sm);line-height:var(--lh-small)}
      .nav-error button{font-size:var(--text-xs);font-weight:var(--font-semibold);letter-spacing:var(--ls-btn)}
      .lb-count{font-size:var(--text-xs);letter-spacing:var(--ls-btn);line-height:var(--lh-caption)}
      .lb-cap{font-size:var(--text-sm);line-height:var(--lh-small)}
      /* — Product Card: tên 15→14px/500, giá 16→15px/600 — */
      .badge{font-size:var(--text-xs);font-weight:var(--font-medium);letter-spacing:var(--ls-btn);line-height:var(--lh-caption)}
      .qv-btn{font-size:var(--text-btn);font-weight:var(--font-semibold);letter-spacing:var(--ls-btn);line-height:var(--lh-btn)}
      .card-info h3{font-family:var(--font-primary);font-size:var(--text-product);font-weight:var(--font-medium);line-height:1.5}
      .card-cat{font-size:var(--text-xs);letter-spacing:var(--ls-btn);line-height:var(--lh-caption)}
      .price{font-size:var(--text-price);font-weight:var(--font-semibold);line-height:1.5}
      .price s{font-size:var(--text-sm);font-weight:var(--font-regular)}
      .price .off{font-size:var(--text-xs);font-weight:var(--font-semibold)}
      .card-meta,.card-stock{font-size:var(--text-xs);line-height:var(--lh-caption);letter-spacing:0}
      .card-stock{font-weight:var(--font-semibold)}
      .card-media .soldout-veil{font-size:var(--text-xs);font-weight:var(--font-semibold);letter-spacing:var(--ls-label)}
      .edit-grid .card::before{font-size:var(--text-xs);letter-spacing:var(--ls-label)}
      /* — Homepage: hero / section / collection / editorial / newsletter — */
      .hero-ed-text h1{font-family:var(--font-display);font-size:var(--text-hero);font-weight:var(--font-medium);line-height:var(--lh-hero);letter-spacing:var(--ls-hero)}
      .hero-ed-text h1 em{font-weight:var(--font-regular)}
      .hero-tagline{font-family:var(--font-display);font-size:var(--text-2xl);font-weight:var(--font-regular);line-height:1.3}
      .hero-lead{font-family:var(--font-primary);font-size:var(--text-lg);font-weight:var(--font-regular);line-height:var(--lh-body-lg)}
      .hero-values{font-size:var(--text-xs);font-weight:var(--font-medium);letter-spacing:var(--ls-label);line-height:var(--lh-caption)}
      .v-text{font-size:var(--text-xs);letter-spacing:2px;line-height:var(--lh-caption)}
      /* — Hero VELNORA (scoped .velnora-hero-*): một font Be Vietnam Pro, không italic/serif — */
      .homepage .velnora-hero,.homepage .velnora-hero .hero-ed-media{background:#F5F1EB}
      .velnora-hero .velnora-hero-eyebrow,.velnora-hero .velnora-hero-title,.velnora-hero .velnora-hero-message,.velnora-hero .velnora-hero-desc,.velnora-hero .velnora-hero-cta .btn,.velnora-hero .velnora-hero-cta .link-u,.velnora-hero .velnora-hero-values,.velnora-hero .velnora-hero-vtext{font-family:var(--font-primary);font-style:normal}
      .velnora-hero .velnora-hero-eyebrow{font-size:12px;font-weight:500;letter-spacing:.09em;text-transform:uppercase;color:#806D5B}
      .velnora-hero .velnora-hero-eyebrow i{background:#D8CFC3;opacity:1}
      .velnora-hero .velnora-hero-title{font-size:clamp(38px,11vw,46px);font-weight:600;line-height:1.14;letter-spacing:-.01em;text-transform:uppercase;color:#40352D}
      .velnora-hero .velnora-hero-message{display:inline-block;background:#EEE7DD;color:#40352D;font-size:clamp(20px,5.4vw,22px);font-weight:600;line-height:1.35;letter-spacing:.01em;padding:10px 14px}
      .velnora-hero .velnora-hero-desc{font-size:16px;font-weight:400;line-height:1.7;color:#74695F;max-width:52ch}
      .velnora-hero .velnora-hero-cta .btn{background:#40352D;border-color:#40352D;color:#FFFFFF;font-size:13px;font-weight:600;letter-spacing:.08em;text-transform:uppercase}
      .velnora-hero .velnora-hero-cta .btn:hover{background:#806D5B;border-color:#806D5B;color:#FFFFFF}
      .velnora-hero .velnora-hero-cta .link-u{color:#40352D;border-bottom:1px solid #806D5B;font-size:13px;font-weight:600;letter-spacing:.08em;text-transform:uppercase}
      .velnora-hero .velnora-hero-values{font-size:12px;font-weight:500;letter-spacing:.03em;line-height:1.7;color:#74695F;gap:var(--s2) var(--s3)}
      .velnora-hero .velnora-hero-values::before{display:none}
      .velnora-hero .velnora-hero-vtext{color:rgba(64,53,45,.55);letter-spacing:.3em}
      @media(max-width:1100px){.velnora-hero .velnora-hero-eyebrow i{display:none}}
      @media(max-width:767px){
        .velnora-hero .velnora-hero-cta{flex-direction:column;align-items:stretch}
        .velnora-hero .velnora-hero-cta .btn{width:100%}
        .velnora-hero .velnora-hero-cta .link-u{align-self:flex-start}
      }
      @media(min-width:768px){
        .velnora-hero .velnora-hero-title{font-size:clamp(40px,5vw,52px)}
        .velnora-hero .velnora-hero-desc{font-size:17px}
      }
      @media(min-width:1024px){
        .velnora-hero .velnora-hero-eyebrow{font-size:13px;letter-spacing:.14em}
        .velnora-hero .velnora-hero-title{font-size:clamp(46px,4.4vw,60px)}
        .velnora-hero .velnora-hero-message{font-size:clamp(21px,1.7vw,24px)}
        .velnora-hero .velnora-hero-desc{font-size:18px}
        .velnora-hero .velnora-hero-cta .btn,.velnora-hero .velnora-hero-cta .link-u{font-size:14px}
        .velnora-hero .velnora-hero-values{font-size:12.5px}
      }
      .sec-head h2,.editorial h2,.newsletter h2{font-family:var(--font-display);font-size:var(--text-3xl);font-weight:var(--font-medium);line-height:var(--lh-h2);letter-spacing:var(--ls-h2)}
      .sec-head p,.newsletter p{font-size:var(--text-base);line-height:var(--lh-body)}
      .fc-no{font-family:var(--font-display);font-size:var(--text-3xl);line-height:1}
      .fc-cap h3{font-family:var(--font-display);font-size:var(--text-2xl);font-weight:var(--font-medium);line-height:var(--lh-h3)}
      .fc-cap p{font-size:var(--text-sm);line-height:var(--lh-small)}
      .editorial .ed-quote{font-family:var(--font-display);font-size:var(--text-xl);line-height:1.45}
      .editorial .ed-sign{font-size:var(--text-xs);letter-spacing:var(--ls-label);line-height:var(--lh-caption)}
      .editorial p{font-size:var(--text-base);line-height:var(--lh-body)}
      .philosophy .num{font-family:var(--font-display);font-size:var(--text-3xl);line-height:1}
      .philosophy h3{font-family:var(--font-display);font-size:var(--text-2xl);font-weight:var(--font-medium);line-height:var(--lh-h3)}
      .philosophy p{font-size:var(--text-sm);line-height:var(--lh-small)}
      .nl-form input{font-size:var(--text-base)}
      .nl-form button{font-size:var(--text-btn);font-weight:var(--font-semibold);letter-spacing:var(--ls-btn);line-height:var(--lh-btn)}
      .form-err{font-size:var(--text-sm);line-height:var(--lh-caption)}
      .form-ok{font-size:var(--text-sm);line-height:var(--lh-small)}
      /* — Footer — */
      footer.site h4{font-family:var(--font-primary);font-size:var(--text-btn);font-weight:var(--font-semibold);letter-spacing:var(--ls-label);line-height:var(--lh-btn)}
      footer.site li,footer.site li a{font-size:var(--text-sm);line-height:var(--lh-small)}
      .foot-brand p{font-size:var(--text-sm);line-height:var(--lh-body)}
      .foot-brand .foot-slogan{font-family:var(--font-display);font-size:var(--text-lg);font-weight:var(--font-medium);line-height:var(--lh-h5)}
      .foot-nl-desc{font-size:var(--text-sm);line-height:var(--lh-body)}
      .foot-bottom{font-size:var(--text-xs);line-height:var(--lh-caption)}
      .pay-tags span{font-size:var(--text-xs);letter-spacing:var(--ls-btn);line-height:var(--lh-caption)}
      /* — PLP: breadcrumb / page title / toolbar / filter / pagination — */
      .crumbs{font-size:var(--text-sm);line-height:var(--lh-small);letter-spacing:0}
      .page-head h1{font-family:var(--font-display);font-size:var(--text-4xl);font-weight:var(--font-medium);line-height:var(--lh-h1);letter-spacing:var(--ls-h1)}
      .page-head p{font-size:var(--text-base);line-height:var(--lh-body)}
      .page-head .plp-count-line{font-size:var(--text-xs);font-weight:var(--font-semibold);letter-spacing:var(--ls-label);line-height:var(--lh-caption)}
      .plp-tabs a{font-size:var(--text-nav);font-weight:var(--font-medium);letter-spacing:var(--ls-nav);line-height:1.4}
      .toolbar .count{font-size:var(--text-nav);letter-spacing:0;line-height:1.4}
      .toolbar select{font-size:var(--text-sm)}
      .filter-btn{font-size:var(--text-btn);font-weight:var(--font-semibold);letter-spacing:var(--ls-btn);line-height:var(--lh-btn)}
      .grid-toggle button{font-size:var(--text-nav)}
      .fgroup h4{font-family:var(--font-primary);font-size:var(--text-xs);font-weight:var(--font-semibold);letter-spacing:var(--ls-label);line-height:var(--lh-caption)}
      .fcheck{font-size:var(--text-sm);line-height:var(--lh-small)}
      .fcheck .n{font-size:var(--text-xs)}
      .size-chip{font-size:var(--text-nav);font-weight:var(--font-medium);line-height:1.4}
      .af-chip{font-size:var(--text-nav);line-height:1.4}
      .price-inputs input{font-size:var(--text-sm)}
      .color-list .sw .sw-name{font-size:var(--text-sm)}
      .lm-progress p{font-size:var(--text-xs);letter-spacing:0;line-height:var(--lh-caption)}
      #filter-preview{font-size:var(--text-nav);line-height:1.4}
      .empty h3{font-family:var(--font-display);font-size:var(--text-2xl);font-weight:var(--font-medium);line-height:var(--lh-h3)}
      .empty p{font-size:var(--text-base);line-height:var(--lh-body)}
      /* — PDP: tên sản phẩm Be Vietnam Pro 15→14px/500, giá 16→15px/600 (như card/quick view/cart) — */
      .pd-catline{font-size:var(--text-xs);font-weight:var(--font-medium);letter-spacing:var(--ls-label);line-height:var(--lh-caption)}
      .pdp-info h1{font-family:var(--font-primary);font-size:var(--text-product);font-weight:var(--font-medium);line-height:1.5;letter-spacing:0}
      .pdp-price{font-size:var(--text-price);font-weight:var(--font-semibold);line-height:1.5}
      .pdp-price s{font-size:var(--text-sm);font-weight:var(--font-regular)}
      .pdp-price .off{font-size:var(--text-xs);font-weight:var(--font-semibold)}
      .pd-sku{font-size:var(--text-xs);line-height:var(--lh-caption);letter-spacing:0}
      .pdp-desc{font-size:var(--text-base);line-height:var(--lh-body)}
      .pd-avail{font-size:var(--text-sm);font-weight:var(--font-medium);line-height:var(--lh-small)}
      .opt-label{font-size:var(--text-xs);font-weight:var(--font-semibold);letter-spacing:var(--ls-label);line-height:var(--lh-caption)}
      .opt-label button{font-size:var(--text-nav);font-weight:var(--font-regular);letter-spacing:0;line-height:1.4}
      .opt-label .val{font-size:var(--text-nav);font-weight:var(--font-regular);letter-spacing:0}
      .field-err{font-size:var(--text-sm);line-height:var(--lh-caption)}
      .qty button{font-size:var(--text-base)}
      .qty span{font-size:var(--text-sm);font-weight:var(--font-medium)}
      .qty.sm span{font-size:var(--text-nav);font-weight:var(--font-medium)}
      .ship-notes li{font-size:var(--text-sm);line-height:var(--lh-small)}
      .acc-btn{font-size:var(--text-btn);font-weight:var(--font-semibold);letter-spacing:var(--ls-btn);line-height:var(--lh-btn)}
      .acc-panel-in{font-size:var(--text-sm);line-height:var(--lh-small)}
      .acc-panel-in table{font-size:var(--text-sm)}
      .pd-highlights li{font-size:var(--text-sm);line-height:var(--lh-small)}
      .pd-highlights li b{font-size:var(--text-xs);font-weight:var(--font-semibold);letter-spacing:var(--ls-label);line-height:var(--lh-caption)}
      .pdp-info .size-chip.pd-chip{font-size:var(--text-product);font-weight:var(--font-medium);line-height:1.4}
      .pdp-info .size-chip.pd-chip small{font-size:var(--text-xs);font-weight:var(--font-medium);letter-spacing:0;line-height:var(--lh-caption)}
      .pd-stock{font-size:var(--text-nav);line-height:1.5}
      .pd-total{font-size:var(--text-sm)}
      .pd-total b{font-size:var(--text-price);font-weight:var(--font-semibold)}
      .gallery-cap{font-size:var(--text-xs);line-height:var(--lh-caption)}
      .g-count{font-size:var(--text-xs);letter-spacing:0;line-height:var(--lh-caption)}
      .pd-sticky .ps-name{font-size:var(--text-product);font-weight:var(--font-medium);line-height:1.5}
      .pd-sticky .ps-price{font-size:var(--text-price);font-weight:var(--font-semibold);line-height:1.4}
      .pd-sticky .ps-price small{font-size:var(--text-xs);font-weight:var(--font-regular)}
      .pd-details-head h2{font-family:var(--font-display);font-size:var(--text-3xl);font-weight:var(--font-medium);line-height:var(--lh-h2);letter-spacing:var(--ls-h2)}
      .pd-story h3,.pd-specs h3{font-family:var(--font-display);font-size:var(--text-2xl);font-weight:var(--font-medium);line-height:var(--lh-h3)}
      .pd-story p{font-size:var(--text-base);line-height:var(--lh-body)}
      .spec-table th,.spec-table td{font-size:var(--text-sm);line-height:var(--lh-small)}
      .spec-table th{font-size:var(--text-xs);font-weight:var(--font-semibold);letter-spacing:var(--ls-label);line-height:var(--lh-caption)}
      .spec-table td b{font-weight:var(--font-medium)}
      .pd-spec-note{font-size:var(--text-xs);line-height:var(--lh-caption)}
      .pd-reviews-empty .serif{font-family:var(--font-display);font-size:var(--text-xl);font-weight:var(--font-medium);line-height:var(--lh-h4)}
      .pd-reviews-empty p{font-size:var(--text-sm);line-height:var(--lh-small)}
      /* — Cart / Checkout / Form — */
      .cart-item h4{font-family:var(--font-primary);font-size:var(--text-product);font-weight:var(--font-medium);line-height:1.5}
      .cart-item .meta{font-size:var(--text-sm);line-height:var(--lh-small)}
      .cart-item .unit-price{font-size:var(--text-xs);line-height:var(--lh-caption)}
      .cart-item .line-total{font-size:var(--text-price);font-weight:var(--font-semibold);line-height:1.5}
      .cart-item .line-total small{font-size:var(--text-xs);font-weight:var(--font-regular);letter-spacing:var(--ls-btn);line-height:var(--lh-caption)}
      .rm-btn,.wishmove-btn{font-size:var(--text-nav);line-height:1.4}
      .stock-warn,.stock-note{font-size:var(--text-xs);font-weight:var(--font-semibold);line-height:var(--lh-caption)}
      .cart-alert{font-size:var(--text-sm);line-height:var(--lh-small)}
      .ship-progress p{font-size:var(--text-sm);line-height:var(--lh-small)}
      .sum-row{font-size:var(--text-sm);line-height:var(--lh-small)}
      .sum-row.total{font-size:var(--text-base);font-weight:var(--font-semibold);line-height:var(--lh-body)}
      .summary-box h3{font-family:var(--font-primary);font-size:var(--text-h5);font-weight:var(--font-semibold);line-height:var(--lh-h5)}
      .field label{font-size:var(--text-xs);font-weight:var(--font-semibold);letter-spacing:var(--ls-label);line-height:var(--lh-caption)}
      .field .err{font-size:var(--text-sm);line-height:var(--lh-caption)}
      .radio-card b{font-size:var(--text-sm);font-weight:var(--font-medium);line-height:var(--lh-small)}
      .radio-card small{font-size:var(--text-sm);line-height:var(--lh-small)}
      .promo-row input{font-size:var(--text-nav);font-weight:var(--font-medium);letter-spacing:var(--ls-btn)}
      .sticky-bar .sb-info span{font-size:var(--text-xs);letter-spacing:var(--ls-label);line-height:var(--lh-caption)}
      .sticky-bar .sb-info b{font-size:var(--text-price);font-weight:var(--font-semibold)}
      .co-sec{font-family:var(--font-primary);font-size:var(--text-h5);font-weight:var(--font-semibold);line-height:var(--lh-h5);letter-spacing:0}
      fieldset.co-fieldset legend{font-family:var(--font-primary);font-size:var(--text-h5);font-weight:var(--font-semibold);line-height:var(--lh-h5);letter-spacing:0}
      .co-note{font-size:var(--text-sm);line-height:var(--lh-small)}
      .expect-note{font-size:var(--text-xs);line-height:var(--lh-caption)}
      .co-steps li{font-size:var(--text-xs);font-weight:var(--font-medium);letter-spacing:var(--ls-btn);line-height:1.4}
      .co-steps li span{font-size:var(--text-xs)}
      @media(max-width:639px){.co-steps li{font-size:11px;letter-spacing:.5px}}
      .co-acct,.co-acct button{font-size:var(--text-sm);line-height:var(--lh-small)}
      .err-summary{font-size:var(--text-sm);line-height:var(--lh-small)}
      .err-summary button{font-size:var(--text-sm)}
      .review-sec-head h3{font-family:var(--font-primary);font-size:var(--text-xs);font-weight:var(--font-semibold);letter-spacing:var(--ls-label);line-height:var(--lh-caption)}
      .review-sec-head button,.review-sec-head a.review-edit{font-size:var(--text-xs);font-weight:var(--font-semibold);letter-spacing:var(--ls-btn)}
      .review-sec p,.review-sec li{font-size:var(--text-sm);line-height:var(--lh-small)}
      .review-sec p b,.review-sec li b{font-weight:var(--font-medium)}
      .terms-row{font-size:var(--text-sm);line-height:var(--lh-small)}
      .co-items .ci-name{font-size:var(--text-product);font-weight:var(--font-medium);line-height:1.5}
      .co-items .ci-meta{font-size:var(--text-xs);line-height:var(--lh-caption)}
      .co-items .ci-price{font-size:var(--text-price);font-weight:var(--font-semibold);line-height:1.5}
      .draft-row p{font-size:var(--text-xs);line-height:var(--lh-caption)}
      .draft-row button{font-size:var(--text-xs)}
      .cart-item .variant-row select{font-size:var(--text-nav)}
      .wish-item .price{font-size:var(--text-price)}
      /* — Trang thông tin / FAQ / service — */
      .prose{font-size:var(--text-base);line-height:var(--lh-body)}
      .prose h2{font-family:var(--font-display);font-size:var(--text-3xl);font-weight:var(--font-medium);line-height:var(--lh-h2);letter-spacing:var(--ls-h2)}
      .prose table{font-size:var(--text-sm)}
      .prose th{font-weight:var(--font-medium)}
      .faq-list .acc-btn{font-family:var(--font-primary);font-size:var(--text-base);font-weight:var(--font-medium);letter-spacing:0;line-height:var(--lh-small);text-transform:none}
      /* — Vá QA Typography Audit: ô bảng trong .prose về Body Small token (trước đây 12.5px ở media query gốc);
         hàng giá .price cho phép xuống dòng để nhãn giảm giá không tràn khỏi thẻ ở lưới 2 cột mobile;
         dòng biến thể ở sticky buy bar PDP cho phép xuống dòng ở màn hình hẹp thay vì bị cắt ellipsis — */
      .prose td,.prose th{font-size:var(--text-sm);line-height:var(--lh-small)}
      .price{display:flex;flex-wrap:wrap;align-items:baseline}
      @media(max-width:479px){.pd-sticky .ps-price small{white-space:normal}}
    </style>
    <style>
      /* ================================================================
         CUSTOMER ACCOUNT CENTER — route #/account (tương đương /account).
         Tách hoàn toàn khỏi Authentication (#/login · #/register ·
         #/forgot-password): trang này KHÔNG chứa nút/link/form Đăng nhập,
         Đăng ký, Quên mật khẩu — chỉ quản lý tài khoản và nút Đăng Xuất ở
         cuối sidebar. Router chặn khách chưa đăng nhập: vào #/account sẽ
         chuyển sang #/login trước khi render bất kỳ dữ liệu tài khoản nào.
         Hồ sơ/địa chỉ/đơn hàng lấy từ Customer API thật theo phiên đăng nhập.
         Wishlist đồng bộ qua Wishlist API (guest token / tài khoản).
         Mọi màu/typography lấy từ tokens chung; không thêm font/màu mới.
         ================================================================ */
      .acct-layout{display:grid;grid-template-columns:1fr;gap:var(--s6);padding:var(--s6) 0 var(--s10);align-items:start}
      .acct-layout>*{min-width:0}
      @media(min-width:1024px){.acct-layout{grid-template-columns:264px minmax(0,1fr);gap:var(--s8)}}
      /* — Sidebar desktop / accordion mobile — */
      .acct-side{border:1px solid var(--line);background:var(--surface)}
      .acct-mtoggle{width:100%;display:flex;align-items:center;justify-content:space-between;gap:var(--s3);padding:16px var(--s5);font-size:var(--text-btn);font-weight:var(--font-semibold);letter-spacing:var(--ls-btn);text-transform:uppercase;color:var(--text-strong);text-align:left;min-height:52px}
      .acct-mtoggle .cur{font-weight:var(--font-medium);letter-spacing:0;text-transform:none;color:var(--muted);font-size:var(--text-sm);white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
      .acct-mtoggle svg{width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:1.6;flex:none;transition:transform var(--t)}
      .acct-mtoggle[aria-expanded="true"] svg{transform:rotate(180deg)}
      @media(min-width:1024px){.acct-mtoggle{display:none}}
      .acct-nav{display:none;border-top:1px solid var(--line)}
      .acct-nav.open{display:block}
      @media(min-width:1024px){.acct-nav{display:block;border-top:none}}
      .acct-nav a{display:flex;align-items:center;justify-content:space-between;gap:var(--s3);padding:14px var(--s5);font-size:var(--text-sm);font-weight:var(--font-medium);color:var(--muted);border-bottom:1px solid var(--line);min-height:48px;transition:color var(--t),background var(--t)}
      .acct-nav a:last-child{border-bottom:none}
      .acct-nav a:hover{color:var(--text-strong)}
      .acct-nav a[aria-current="page"]{color:var(--text-strong);font-weight:var(--font-semibold);background:var(--surface-2);box-shadow:inset 2px 0 0 var(--text-strong)}
      .acct-nav a .n{font-size:var(--text-xs);color:var(--champagne-deep);font-weight:var(--font-semibold)}
      .acct-side-foot{border-top:1px solid var(--line);padding:var(--s4) var(--s5)}
      .acct-logout{width:100%;display:flex;align-items:center;gap:10px;font-size:var(--text-sm);font-weight:var(--font-medium);color:var(--muted);min-height:44px;text-align:left}
      .acct-logout svg{width:17px;height:17px;stroke:currentColor;fill:none;stroke-width:1.5;flex:none}
      .acct-logout[disabled]{opacity:.55;cursor:not-allowed}
      .acct-side-note{font-size:var(--text-xs);color:var(--muted);line-height:var(--lh-caption);margin-top:2px}
      /* — Khối trạng thái phiên / chưa kết nối backend — */
      .acct-status{border:1px solid var(--line);background:var(--surface-2);padding:var(--s5);margin-bottom:var(--s6)}
      .acct-status h2{font-family:var(--font-primary);font-size:var(--text-h5);font-weight:var(--font-semibold);line-height:var(--lh-h5);color:var(--text-strong);letter-spacing:0}
      .acct-status p{font-size:var(--text-sm);color:var(--muted);line-height:var(--lh-small);margin-top:6px;max-width:62ch}
      .acct-status .row{display:flex;gap:var(--s3);flex-wrap:wrap;margin-top:var(--s4)}
      /* — Tiêu đề section trong khu vực nội dung — */
      .acct-sec-head{margin-bottom:var(--s5)}
      .acct-sec-head h2{font-family:var(--font-display);font-size:var(--text-2xl);font-weight:var(--font-medium);line-height:var(--lh-h3);color:var(--text-strong)}
      .acct-sec-head p{font-size:var(--text-sm);color:var(--muted);margin-top:6px;max-width:62ch;line-height:var(--lh-small)}
      /* — Thẻ thống kê tổng quan — */
      .stat-grid{display:grid;grid-template-columns:1fr;gap:var(--s4)}
      @media(min-width:640px){.stat-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
      @media(min-width:1280px){.stat-grid{grid-template-columns:repeat(4,minmax(0,1fr))}}
      .stat-card{border:1px solid var(--line);background:var(--surface);padding:var(--s5);min-width:0}
      .stat-card .k{font-size:var(--text-xs);letter-spacing:var(--ls-label);text-transform:uppercase;font-weight:var(--font-semibold);color:var(--champagne-deep);line-height:var(--lh-caption)}
      .stat-card .v{font-size:var(--text-lg);font-weight:var(--font-semibold);color:var(--text-strong);margin-top:8px;line-height:1.35;overflow-wrap:break-word}
      .stat-card .v.dash{color:var(--muted);font-weight:var(--font-medium)}
      .stat-card .d{font-size:var(--text-xs);color:var(--muted);margin-top:4px;line-height:var(--lh-caption)}
      .acct-subhead{font-family:var(--font-primary);font-size:var(--text-h5);font-weight:var(--font-semibold);color:var(--text-strong);line-height:var(--lh-h5);margin:var(--s7) 0 var(--s4)}
      .acct-subhead:first-child{margin-top:0}
      /* — Thông báo khoá/chờ đăng nhập trong form — */
      .lock-note{border:1px solid var(--line);background:var(--surface-2);padding:12px 14px;font-size:var(--text-sm);color:var(--muted);line-height:var(--lh-small);margin-bottom:var(--s5)}
      .lock-note b{color:var(--text-strong);font-weight:var(--font-medium)}
      .acct-form-status{font-size:var(--text-sm);line-height:var(--lh-small);margin-top:var(--s4);min-height:20px}
      .acct-form-status.err{color:var(--error)}
      .acct-form-status.ok{color:var(--success)}
      .acct-form-actions{display:flex;gap:var(--s3);flex-wrap:wrap;margin-top:var(--s5)}
      /* — Avatar placeholder trung tính (không ảnh người giả) — */
      .avatar-row{display:flex;align-items:center;gap:var(--s5);margin-bottom:var(--s6);flex-wrap:wrap}
      .avatar-ph{width:76px;height:76px;border-radius:50%;border:1px solid var(--line);background:var(--surface-2);display:flex;align-items:center;justify-content:center;flex:none}
      .avatar-ph svg{width:32px;height:32px;stroke:var(--champagne-deep);fill:none;stroke-width:1.3;stroke-linecap:round;stroke-linejoin:round}
      .avatar-row p{font-size:var(--text-sm);color:var(--muted);max-width:44ch;line-height:var(--lh-small)}
      /* — Ô mật khẩu có nút hiện/ẩn — */
      .pw-wrap{position:relative}
      .pw-wrap input{padding-right:52px}
      .pw-toggle{position:absolute;right:4px;top:50%;transform:translateY(-50%);width:44px;height:44px;display:flex;align-items:center;justify-content:center;color:var(--muted)}
      .pw-toggle:hover{color:var(--text-strong)}
      .pw-toggle svg{width:19px;height:19px;stroke:currentColor;fill:none;stroke-width:1.5;stroke-linecap:round;stroke-linejoin:round}
      /* — Lịch sử đơn: thanh công cụ lọc/tìm kiếm (UI) — */
      .order-tools{margin-bottom:var(--s5)}
      .order-search{display:flex;gap:var(--s2);flex-wrap:wrap}
      .order-search input{flex:1;min-width:200px;border:1px solid var(--line);background:var(--surface);border-radius:var(--r);padding:0 14px;min-height:48px;font-size:var(--text-sm)}
      .order-search input:focus{border-color:var(--text-strong);outline:none}
      .of-row{display:flex;flex-wrap:wrap;gap:var(--s2);margin-top:var(--s4)}
      .of-chip{border:1px solid var(--line);background:var(--surface);border-radius:99px;padding:9px 16px;font-size:var(--text-nav);font-weight:var(--font-medium);min-height:40px;transition:var(--t);color:var(--muted)}
      .of-chip:hover{border-color:var(--text-strong);color:var(--text-strong)}
      .of-chip[aria-pressed="true"]{background:var(--text-strong);border-color:var(--text-strong);color:var(--bg)}
      .order-sort-note{font-size:var(--text-xs);color:var(--muted);margin-top:var(--s3);letter-spacing:0}
      /* — Địa chỉ — */
      .addr-form{border:1px solid var(--line);background:var(--surface);padding:var(--s5);margin-top:var(--s5)}
      .addr-form h3{font-family:var(--font-primary);font-size:var(--text-h5);font-weight:var(--font-semibold);color:var(--text-strong);line-height:var(--lh-h5);margin-bottom:var(--s4)}
      /* — Wishlist trong tài khoản: hàng sản phẩm dùng lại khung .cart-item — */
      .acct-wl-note{font-size:var(--text-xs);color:var(--muted);line-height:var(--lh-caption);margin-top:var(--s4)}
      .acct-wl-actions{display:flex;gap:var(--s3);flex-wrap:wrap;margin-top:12px}
      .acct-wl-actions .btn{flex:1;min-width:150px}
      /* — Dữ liệu tài khoản thật: thẻ đơn/địa chỉ, nhãn trạng thái, timeline — */
      .acct-card{border:1px solid var(--line);background:var(--surface);padding:var(--s5);margin-bottom:var(--s4);min-width:0;overflow-wrap:break-word}
      .acct-card-head{display:flex;justify-content:space-between;align-items:flex-start;gap:var(--s4);flex-wrap:wrap;margin-bottom:var(--s3)}
      .acct-card-head h3{font-family:var(--font-primary);font-size:var(--text-h5);font-weight:var(--font-semibold);color:var(--text-strong);line-height:var(--lh-h5)}
      .acct-card p{font-size:var(--text-sm);color:var(--muted);line-height:var(--lh-small)}
      .acct-card .row{display:flex;gap:var(--s3);flex-wrap:wrap;margin-top:var(--s4)}
      .status-pill{display:inline-block;border:1px solid var(--champagne);color:var(--text-strong);background:var(--surface-2);padding:4px 10px;font-size:var(--text-xs);font-weight:var(--font-semibold);letter-spacing:.04em;line-height:1.4;white-space:nowrap}
      .acct-kv{display:grid;grid-template-columns:1fr;gap:6px var(--s5);font-size:var(--text-sm);color:var(--muted);line-height:var(--lh-small)}
      @media(min-width:640px){.acct-kv{grid-template-columns:repeat(2,minmax(0,1fr))}}
      .acct-kv b{color:var(--text-strong);font-weight:var(--font-medium)}
      .acct-timeline{margin:0;padding:0}
      .acct-timeline li{position:relative;padding:0 0 var(--s4) 22px;font-size:var(--text-sm);color:var(--muted);line-height:var(--lh-small)}
      .acct-timeline li::before{content:"";position:absolute;left:4px;top:7px;width:7px;height:7px;border-radius:50%;background:var(--champagne)}
      .acct-timeline li b{color:var(--text-strong);font-weight:var(--font-medium)}
      .order-tools select{border:1px solid var(--line);background:var(--surface);border-radius:var(--r);padding:0 12px;min-height:48px;font-size:var(--text-sm);max-width:100%}
    </style>
    <style>
      /* ================================================================
         CUSTOMER SERVICE CENTER — redesign 8 trang dịch vụ khách hàng
         (#/page/buying-guide · returns · shipping · size-guide · privacy
         · faq · terms và #/contact). CSS scoped hoàn toàn trong .cs-page
         với bảng màu riêng theo brief: nền #F8F5F0 / #F1E8DF, primary
         #79695C (hover #665447), heading #382C26, body #716860, border
         #E5DCD2. Không đổi token/màu của Header, Footer, Homepage, PLP,
         PDP, giỏ hàng, checkout hay tài khoản. Typography vẫn chỉ dùng
         Playfair Display (heading, weight 400) + Be Vietnam Pro (body)
         đã có trong Design System. Radius 10–14px, transition 200–300ms.
         ================================================================ */
      .cs-page{--cs-bg:#F8F5F0;--cs-bg2:#F1E8DF;--cs-primary:#79695C;--cs-primary-hover:#665447;--cs-heading:#382C26;--cs-body:#716860;--cs-border:#E5DCD2;background:var(--cs-bg);color:var(--cs-body)}
      .cs-page *,.cs-page *::before,.cs-page *::after{box-sizing:border-box}
      .cs-wrap{max-width:1200px;margin:0 auto;padding-left:20px;padding-right:20px;width:100%}
      @media(min-width:1024px){.cs-wrap{padding-left:48px;padding-right:48px}}
      /* — Hero chung: nền beige, breadcrumb trên cùng, serif lớn, ảnh thời trang bên phải — */
      .cs-hero{background:var(--cs-bg2);border-bottom:1px solid var(--cs-border)}
      .cs-hero .crumbs{padding-top:22px;color:var(--cs-body)}
      .cs-hero .crumbs a:hover{color:var(--cs-heading)}
      .cs-hero .crumbs .sep{color:var(--cs-primary)}
      .cs-hero .crumbs [aria-current="page"]{color:var(--cs-heading);font-weight:500}
      .cs-hero-in{display:grid;grid-template-columns:1fr;gap:26px;padding:26px 0 42px;align-items:center}
      @media(min-width:900px){.cs-hero-in{grid-template-columns:1.12fr .88fr;gap:48px;padding:34px 0 52px}}
      .cs-eyebrow{font-size:11px;letter-spacing:.28em;text-transform:uppercase;color:var(--cs-primary);font-weight:600;line-height:1.5}
      .cs-hero h1{font-family:var(--font-display);font-weight:400;font-size:clamp(36px,4.6vw,50px);line-height:1.12;letter-spacing:-.5px;color:var(--cs-heading);margin:14px 0 12px}
      .cs-lead{font-size:16.5px;line-height:1.7;color:var(--cs-body);max-width:52ch}
      .cs-hero-media{border-radius:14px;overflow:hidden;background:var(--cs-bg)}
      .cs-hero-media img{width:100%;height:190px;object-fit:cover;object-position:center 22%}
      @media(min-width:900px){.cs-hero-media img{height:238px}}
      /* — Nội dung chính — */
      .cs-main{padding:50px 0 64px}
      @media(max-width:767px){.cs-main{padding:38px 0 52px}}
      .cs-intro{font-size:16.5px;line-height:1.75;max-width:70ch;color:var(--cs-body)}
      .cs-intro strong{color:var(--cs-heading);font-weight:600}
      .cs-sec{margin:0 0 52px}
      .cs-sec:last-of-type{margin-bottom:40px}
      .cs-sec-head{margin-bottom:22px}
      .cs-sec-head .cs-kicker{font-size:11px;letter-spacing:.26em;text-transform:uppercase;color:var(--cs-primary);font-weight:600;display:block;margin-bottom:8px}
      .cs-sec h2,.cs-prose h2{font-family:var(--font-display);font-weight:400;font-size:clamp(26px,3vw,32px);line-height:1.25;color:var(--cs-heading)}
      .cs-sec p{line-height:1.75;margin-bottom:12px;max-width:72ch}
      .cs-sec p:last-child{margin-bottom:0}
      .cs-sec a,.cs-prose a{color:var(--cs-primary);text-decoration:underline;text-underline-offset:3px;transition:color .25s}
      .cs-sec a:hover,.cs-prose a:hover{color:var(--cs-heading)}
      /* — Danh sách gạch đầu dòng / có icon — */
      .cs-bullets{margin:0;padding:0}
      .cs-bullets li{position:relative;padding-left:22px;line-height:1.7;margin-bottom:9px;max-width:72ch}
      .cs-bullets li::before{content:"";position:absolute;left:2px;top:.68em;width:9px;height:1.5px;background:var(--cs-primary)}
      .cs-bullets li strong,.cs-sec p strong{color:var(--cs-heading);font-weight:600}
      .cs-checklist{margin:0;padding:0;display:flex;flex-direction:column;gap:12px}
      .cs-checklist li{display:flex;gap:12px;align-items:flex-start;line-height:1.65;font-size:15px}
      .cs-checklist .cs-li-ic{flex:none;width:24px;height:24px;border-radius:50%;background:var(--cs-bg2);color:var(--cs-primary);display:flex;align-items:center;justify-content:center;margin-top:1px}
      .cs-checklist .cs-li-ic svg{width:13px;height:13px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
      .cs-checklist .cs-li-ic.no{background:transparent;border:1px solid var(--cs-border);color:var(--cs-body)}
      /* — Quy trình dạng bước (mua hàng / đổi trả / xử lý đơn) — */
      .cs-steps{display:grid;grid-template-columns:1fr;gap:16px}
      @media(min-width:640px){.cs-steps{grid-template-columns:repeat(2,minmax(0,1fr))}}
      @media(min-width:1024px){.cs-steps{grid-template-columns:repeat(4,minmax(0,1fr))}.cs-steps.cols3{grid-template-columns:repeat(3,minmax(0,1fr))}}
      .cs-step{background:#fff;border:1px solid var(--cs-border);border-radius:12px;padding:24px 22px;transition:border-color .25s}
      .cs-step:hover{border-color:var(--cs-primary)}
      .cs-step .cs-step-no{font-size:11px;letter-spacing:.24em;text-transform:uppercase;color:var(--cs-primary);font-weight:600}
      .cs-step h3{font-family:var(--font-display);font-weight:400;font-size:21px;line-height:1.3;color:var(--cs-heading);margin:7px 0 10px}
      .cs-step ul{margin:0;padding:0}
      .cs-step ul li{position:relative;font-size:14px;line-height:1.6;padding-left:15px;margin-bottom:6px}
      .cs-step ul li::before{content:"";position:absolute;left:0;top:.62em;width:7px;height:1.5px;background:var(--cs-primary)}
      .cs-step p{font-size:14.5px;line-height:1.65;margin:0;max-width:none}
      .cs-ic{width:48px;height:48px;border-radius:50%;background:var(--cs-bg2);color:var(--cs-primary);display:flex;align-items:center;justify-content:center;margin-bottom:16px}
      .cs-ic svg{width:22px;height:22px;stroke:currentColor;fill:none;stroke-width:1.5;stroke-linecap:round;stroke-linejoin:round}
      .cs-step .cs-ic{margin-bottom:14px}
      /* — Thẻ thông tin (giao hàng / liên hệ) — */
      .cs-cards{display:grid;grid-template-columns:1fr;gap:16px}
      @media(min-width:768px){.cs-cards{grid-template-columns:repeat(2,minmax(0,1fr))}}
      .cs-card{background:#fff;border:1px solid var(--cs-border);border-radius:12px;padding:26px 24px}
      .cs-card h3{font-family:var(--font-display);font-weight:400;font-size:21px;line-height:1.3;color:var(--cs-heading);margin:0 0 9px}
      .cs-card p{font-size:14.5px;line-height:1.68;margin:0;max-width:none}
      .cs-card p strong{color:var(--cs-heading);font-weight:600}
      /* — Hộp lưu ý / chờ xác nhận — */
      .cs-note{background:var(--cs-bg2);border:1px solid var(--cs-border);border-radius:12px;padding:22px 24px}
      .cs-note p{line-height:1.72;margin:0;max-width:76ch}
      .cs-note strong{color:var(--cs-heading);font-weight:600}
      .cs-note a{color:var(--cs-primary);text-decoration:underline;text-underline-offset:3px}
      /* — Bảng size: cuộn ngang trong khung riêng trên mobile, không tràn trang — */
      .cs-table-wrap{overflow-x:auto;border:1px solid var(--cs-border);border-radius:12px;background:#fff;-webkit-overflow-scrolling:touch}
      .cs-table{width:100%;min-width:540px;border-collapse:collapse;font-size:14.5px}
      .cs-table th{background:var(--cs-bg2);color:var(--cs-heading);font-weight:600;text-align:center;padding:14px 12px;border-bottom:1px solid var(--cs-border)}
      .cs-table td{text-align:center;padding:13px 12px;border-bottom:1px solid var(--cs-border);color:var(--cs-body)}
      .cs-table tr:last-child td{border-bottom:none}
      .cs-table td:first-child,.cs-table th:first-child{font-weight:600;color:var(--cs-heading)}
      .cs-table-cap{font-size:13px;color:var(--cs-body);margin-top:12px;line-height:1.6}
      /* — Nút trong phạm vi Customer Service — */
      .cs-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:50px;padding:0 28px;background:var(--cs-primary);border:1px solid var(--cs-primary);border-radius:10px;color:#fff;font-size:13px;letter-spacing:1px;text-transform:uppercase;font-weight:600;transition:background .25s,border-color .25s,color .25s;white-space:nowrap}
      .cs-btn:hover{background:var(--cs-primary-hover);border-color:var(--cs-primary-hover);color:#fff}
      .cs-btn.ghost{background:transparent;color:var(--cs-heading);border-color:var(--cs-primary)}
      .cs-btn.ghost:hover{background:var(--cs-primary);color:#fff}
      .cs-btn.block{width:100%}
      .cs-cta-row{display:flex;gap:12px;flex-wrap:wrap;margin-top:26px}
      /* — FAQ: tìm kiếm + chip chủ đề + accordion (dùng lại .acc-* của PDP) — */
      .cs-search{display:flex;align-items:center;gap:12px;background:#fff;border:1px solid var(--cs-border);border-radius:12px;padding:0 18px;min-height:56px;transition:border-color .25s}
      .cs-search:focus-within{border-color:var(--cs-primary)}
      .cs-search svg{width:20px;height:20px;stroke:var(--cs-primary);fill:none;stroke-width:1.6;stroke-linecap:round;flex:none}
      .cs-search input{flex:1;min-width:0;border:none;background:none;outline:none;font-size:15.5px;color:var(--cs-heading);min-height:52px}
      .cs-search input::placeholder{color:var(--cs-body)}
      .cs-chips{display:flex;flex-wrap:wrap;gap:8px;margin-top:16px}
      .cs-chip{border:1px solid var(--cs-border);background:#fff;border-radius:99px;padding:9px 18px;font-size:13px;font-weight:500;min-height:42px;color:var(--cs-body);transition:background .25s,border-color .25s,color .25s}
      .cs-chip:hover{border-color:var(--cs-primary);color:var(--cs-heading)}
      .cs-chip[aria-pressed="true"]{background:var(--cs-primary);border-color:var(--cs-primary);color:#fff}
      .cs-faq-group{margin-top:42px}
      .cs-faq-group>h2{font-family:var(--font-display);font-weight:400;font-size:24px;line-height:1.3;color:var(--cs-heading);margin-bottom:6px}
      .cs-page .faq-list{border-top:1px solid var(--cs-border);margin-top:10px}
      .cs-page .faq-list .acc-item{border-bottom:1px solid var(--cs-border)}
      .cs-page .faq-list .acc-btn{color:var(--cs-heading)}
      .cs-page .faq-list .acc-panel-in{color:var(--cs-body);max-width:72ch}
      .cs-page .faq-list .acc-panel-in a{color:var(--cs-primary);text-decoration:underline;text-underline-offset:3px}
      .cs-faq-empty{border:1px dashed var(--cs-primary);border-radius:12px;padding:30px 26px;text-align:center;margin-top:34px;background:#fff}
      .cs-faq-empty h3{font-family:var(--font-display);font-weight:400;font-size:23px;color:var(--cs-heading);margin-bottom:8px}
      .cs-faq-empty p{max-width:52ch;margin:0 auto 18px;line-height:1.65}
      /* — Văn bản pháp lý (bảo mật / điều khoản): giữ nguyên nội dung, chỉ trình bày lại — */
      .cs-prose{max-width:840px}
      .cs-prose h2{margin:42px 0 12px}
      .cs-prose h2:first-child{margin-top:0}
      .cs-prose p{line-height:1.75;margin-bottom:12px}
      .cs-prose ul{margin:0 0 14px;padding:0}
      .cs-prose ul li{position:relative;padding-left:22px;line-height:1.7;margin-bottom:8px}
      .cs-prose ul li::before{content:"";position:absolute;left:2px;top:.68em;width:9px;height:1.5px;background:var(--cs-primary)}
      .cs-prose ul li strong{color:var(--cs-heading);font-weight:600}
      .cs-prose .note{background:var(--cs-bg2);border:1px solid var(--cs-border);border-radius:12px;padding:22px 24px;margin:26px 0}
      .cs-prose .note p{margin:0}
      /* — Trang Liên hệ: hai cột thông tin / biểu mẫu — */
      .cs-contact-grid{display:grid;grid-template-columns:1fr;gap:40px;align-items:start}
      @media(min-width:1024px){.cs-contact-grid{grid-template-columns:5fr 7fr;gap:56px}}
      .cs-info-item{display:flex;gap:16px;padding:19px 0;border-bottom:1px solid var(--cs-border)}
      .cs-info-item:first-child{padding-top:2px}
      .cs-info-item .cs-ic{margin:0;flex:none}
      .cs-info-item .cs-info-label{font-size:11px;letter-spacing:.22em;text-transform:uppercase;color:var(--cs-primary);font-weight:600;margin-bottom:4px}
      .cs-info-item .cs-info-value{font-size:15.5px;font-weight:500;color:var(--cs-heading);line-height:1.55}
      .cs-info-item .cs-info-value a:hover{text-decoration:underline;text-underline-offset:3px}
      .cs-info-item .cs-info-sub{font-size:13.5px;color:var(--cs-body);margin-top:2px;line-height:1.55}
      .cs-form-card{background:#fff;border:1px solid var(--cs-border);border-radius:14px;padding:30px 28px}
      @media(max-width:639px){.cs-form-card{padding:24px 18px}}
      .cs-form-card h2{font-family:var(--font-display);font-weight:400;font-size:26px;line-height:1.3;color:var(--cs-heading);margin-bottom:6px}
      .cs-form-card .cs-form-sub{font-size:14px;line-height:1.65;margin-bottom:22px}
      .cs-page .field input,.cs-page .field select,.cs-page .field textarea{border-color:var(--cs-border);border-radius:10px;background:#fff}
      .cs-page .field input:focus,.cs-page .field select:focus,.cs-page .field textarea:focus{border-color:var(--cs-primary)}
      .cs-form-note{font-size:12.5px;line-height:1.6;color:var(--cs-body);margin-top:12px}
    </style>
    <style>
      /* ================================================================
         SPACING SYSTEM — lớp chuẩn hóa khoảng cách cuối cùng (chỉ spacing:
         margin / padding / gap). Không đổi màu, typography, nội dung hay logic.
         Mọi giá trị lấy từ token --space-* / --section-* / --container-px ở :root
         (lưới 4px). Vấn đề đã xử lý tại layout cha thay vì cộng margin vào từng con:
         1) Lề container lệch nhịp giữa các trang (.wrap 24px / .cs-wrap 20px ở mobile,
            CS thiếu bước tablet) → một thang chung 20 / 32 / 48px.
         2) Section mobile quá cao (.home-sec 80px, newsletter 96px) vượt dải
            48–64px của section lớn/vừa trên mobile → giảm theo cấp section.
         3) Gap lưới sản phẩm desktop 48px (hàng) vượt dải card/product grid → 32px.
         4) Khoảng cách heading → nội dung lệch nhau giữa các hệ trang (22/42px…)
            → đưa về bội số 4px gần nhất trong dải quy chuẩn.
         5) Card cùng nhóm khác padding ở mobile (32px) → thống nhất space-5 (20px).
         ================================================================ */
      /* — Bước lề container theo breakpoint: mobile 20 · tablet 32 · desktop 48 — */
      @media(min-width:768px){ :root{ --container-px:var(--space-8); } }
      @media(min-width:1024px){ :root{ --container-px:var(--space-12); } }
      @media(max-width:767px){ :root{ --section-lg:56px; --section-md:var(--space-12); --section-sm:var(--space-8); } }
      /* — 3.1 Page Container: .wrap (storefront) và .cs-wrap (dịch vụ khách hàng)
            dùng chung một trục lề; max-width giữ theo vai trò đã duyệt
            (1440px cho lưới cửa hàng, 1200px cho trang nội dung đọc dài). — */
      .wrap,.cs-wrap{padding-left:var(--container-px);padding-right:var(--container-px)}
      .mega-in{padding-left:var(--container-px);padding-right:var(--container-px)}
      /* — 3.2 Section Spacing: section thường = cấp vừa; section trang chủ = cấp lớn;
            hero (.hero-ed, padding:0 theo class) và section nội dung CS (.cs-sec,
            nhịp bằng margin riêng) không thuộc hai quy tắc này. — */
      section:not(.cs-sec):not(.cs-faq-group):not(.home-sec):not(.hero-ed):not(.newsletter){padding-top:var(--space-20);padding-bottom:var(--space-20)}
      .home-sec{padding-top:var(--section-lg);padding-bottom:var(--section-lg)}
      .newsletter{padding-top:var(--section-md);padding-bottom:var(--section-md)}
      .cs-main{padding-top:var(--space-12);padding-bottom:var(--section-md)}
      .foot-grid{padding-top:var(--section-md);padding-bottom:var(--space-10)}
      @media(max-width:767px){
        section:not(.cs-sec):not(.cs-faq-group):not(.home-sec):not(.hero-ed):not(.newsletter){padding-top:var(--section-md);padding-bottom:var(--section-md)}
        .cs-main{padding-top:var(--space-10);padding-bottom:var(--space-12)}
        .foot-grid{padding-top:var(--space-12);padding-bottom:var(--space-8)}
      }
      /* — Đầu trang nội bộ (PLP/PDP/cart/checkout/account…): H1 và mô tả theo 3.3 — */
      .page-head{padding-top:var(--space-12);padding-bottom:var(--space-10)}
      .page-head p{margin-top:var(--space-4)}
      @media(max-width:767px){.page-head{padding-top:var(--space-8);padding-bottom:var(--space-6)}}
      .cs-hero-in{padding-top:var(--space-6);padding-bottom:var(--space-10)}
      @media(min-width:900px){.cs-hero-in{padding-top:var(--space-8);padding-bottom:var(--space-12)}}
      /* — 3.3 Heading → nội dung: khối tiêu đề section cách nội dung space-12 desktop /
            space-8 mobile; tiêu đề mục CS cách nội dung space-6 (22px → 24px). — */
      .sec-head{margin-bottom:var(--space-12)}
      .homepage .hp-head{margin-bottom:var(--space-12)}
      .cs-sec-head{margin-bottom:var(--space-6)}
      .cs-prose h2{margin-top:var(--space-10);margin-bottom:var(--space-3)}
      @media(max-width:767px){
        .sec-head,.homepage .hp-head{margin-bottom:var(--space-8)}
      }
      /* — 3.5 Grid & Flex gap: product grid cột 16–24 / hàng 24–32;
            card grid 20–32; nhóm nút 12–16; trường form 20 (dải 16–24). — */
      .pgrid{gap:var(--space-6) var(--space-4)}
      @media(min-width:768px){.pgrid{gap:var(--space-8) var(--space-5)}}
      .homepage .hp-grid{gap:var(--space-8) var(--space-4)}
      @media(min-width:1024px){.homepage .hp-grid{gap:var(--space-10) var(--space-6)}}
      @media(max-width:767px){.fc-grid{gap:var(--space-10)}}
      .hero-cta{gap:var(--space-4) var(--space-6)}
      .field{margin-bottom:var(--space-5)}
      /* — 3.4 Card & Component: padding desktop theo token (24–32), mobile thống nhất 20px — */
      .cs-step{padding:var(--space-6)}
      .cs-card{padding:var(--space-6)}
      @media(max-width:767px){
        .summary-box,.stat-card,.addr-form,.acct-status,.cs-card,.cs-step,.cs-note,.cs-form-card{padding:var(--space-5)}
      }
    </style>
  </head>
  <body>
    <div class="announce" id="announce">
      Miễn phí vận chuyển cho đơn hàng từ 1.500.000₫
      <button type="button" id="announce-x" aria-label="Đóng thông báo"><svg viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
    </div>

    <header class="site">
      <div class="header-in">
        <div style="display:flex;align-items:center;gap:4px">
          <button type="button" class="icon-btn burger" id="burger" aria-label="Mở menu"><svg viewBox="0 0 24 24"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
          <nav class="main" aria-label="Điều hướng chính">
            <a href="#/shop?collection=new" data-nav="new">Hàng Mới</a>
            <button type="button" class="navlink" id="nav-clothing" aria-haspopup="true" aria-expanded="false">Trang Phục</button>
            <button type="button" class="navlink" id="nav-collections" data-nav="collections" aria-haspopup="true" aria-expanded="false">Bộ Sưu Tập</button>
            <a href="#/about" data-nav="about">Về VELNORA DAILY</a>
          </nav>
        </div>
        <a class="logo" href="#/" aria-label="VELNORA DAILY — Trang chủ"><img src="assets/logo-wordmark-champagne.png" alt="VELNORA DAILY" width="760" height="196" fetchpriority="high" /></a>
        <div class="header-actions">
          <button type="button" class="icon-btn" id="btn-search" aria-label="Tìm kiếm"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.8-3.8"/></svg></button>
          <button type="button" class="icon-btn" id="btn-account" aria-label="Tài khoản"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 5-5.5 8-5.5s6.5 1.5 8 5.5"/></svg></button>
          <button type="button" class="icon-btn" id="btn-wish" aria-label="Danh sách yêu thích" aria-haspopup="dialog"><svg viewBox="0 0 24 24"><path d="M12 20.7C6.4 17 3 13.6 3 9.9 3 7.2 5 5 7.6 5c1.7 0 3.4.9 4.4 2.4C13 5.9 14.7 5 16.4 5 19 5 21 7.2 21 9.9c0 3.7-3.4 7.1-9 10.8Z"/></svg><span class="count-dot" id="wish-count" hidden>0</span></button>
          <button type="button" class="icon-btn" id="btn-cart" aria-label="Giỏ hàng"><svg viewBox="0 0 24 24"><path d="M5 8h14l-1.2 12.2a1.5 1.5 0 0 1-1.5 1.3H7.7a1.5 1.5 0 0 1-1.5-1.3L5 8Z"/><path d="M8.5 10V6.5a3.5 3.5 0 0 1 7 0V10"/></svg><span class="count-dot" id="cart-count" hidden>0</span></button>
        </div>
      </div>
      <!-- Mega menu TRANG PHỤC: chỉ gồm DANH MỤC thời trang, không chứa bộ sưu tập -->
      <div class="mega" id="mega" aria-hidden="true">
        <div class="mega-in two">
          <div>
            <h4>Danh mục</h4>
            <ul id="mega-cats"></ul>
          </div>
          <figure>
            <a href="#/shop" id="mega-cat-preview-link"><img id="mega-cat-preview-img" src="assets/hero-main.jpg" alt="Trang phục VELNORA DAILY" loading="lazy" /></a>
            <figcaption id="mega-cat-preview-caption">Trang Phục</figcaption>
          </figure>
        </div>
      </div>
      <!-- Mega menu BỘ SƯU TẬP: toàn bộ danh mục bộ sưu tập nằm tại đây -->
      <div class="mega" id="mega-collections" aria-hidden="true">
        <div class="mega-in two">
          <div>
            <h4>Bộ sưu tập</h4>
            <ul id="mega-cols"></ul>
          </div>
          <figure>
            <a href="#/collections" id="mega-col-preview-link"><img id="mega-col-preview-img" src="assets/col-timeless.jpg" alt="Bộ sưu tập VELNORA DAILY" loading="lazy" /></a>
            <figcaption id="mega-col-preview-caption">Bộ Sưu Tập</figcaption>
          </figure>
        </div>
      </div>
    </header>

    <main id="app" tabindex="-1"></main>

    <footer class="site">
      <div class="wrap">
        <div class="foot-grid">
          <div class="foot-brand">
            <a class="foot-logo" href="#/" aria-label="VELNORA DAILY — Trang chủ"><img src="assets/logo-full-champagne.png" alt="Logo VELNORA DAILY" width="1000" height="574" loading="lazy" /></a>
            <p>VELNORA DAILY là thương hiệu thời trang nữ tối giản; những thiết kế thanh lịch, dễ ứng dụng và vượt thời gian cho cuộc sống thường ngày.</p>
            <p class="foot-slogan">“Simplicity is the New Elegance.”</p>
            <p class="foot-tag">Đẹp từ những điều giản đơn.</p>
          </div>
          <div class="foot-services" id="footer-services" tabindex="-1" aria-label="Dịch Vụ Khách Hàng ở chân trang">
            <h4>Dịch Vụ Khách Hàng</h4>
            <ul>
              <li><a href="#/page/buying-guide">Hướng dẫn mua hàng</a></li>
              <li><a href="#/order-lookup">Tra cứu đơn hàng</a></li>
              <li><a href="#/page/returns">Chính sách đổi trả</a></li>
              <li><a href="#/page/shipping">Chính sách giao hàng</a></li>
              <li><a href="#/page/size-guide">Hướng dẫn chọn size</a></li>
              <li><a href="#/page/privacy">Chính sách bảo mật</a></li>
              <li><a href="#/page/faq">Câu hỏi thường gặp</a></li>
              <li><a href="#/page/terms">Điều khoản sử dụng</a></li>
              <li><a href="#/contact">Liên hệ</a></li>
            </ul>
          </div>
          <div>
            <h4>Liên Hệ</h4>
            <ul>
              <li>Email: <a href="mailto:velnoradaily.fashion@gmail.com">velnoradaily.fashion@gmail.com</a></li>
              <li>Địa chỉ: xã Đức Trọng, tỉnh Lâm Đồng</li>
              <li>Facebook: <a href="https://www.facebook.com/velnoradaily.fashion" target="_blank" rel="noopener noreferrer">velnoradaily.fashion</a></li>
              <li>Instagram: <a href="https://www.instagram.com/velnoradaily.fashion" target="_blank" rel="noopener noreferrer">@velnoradaily.fashion</a></li>
              <li>Threads: <a href="https://www.threads.com/@velnoradaily.fashion" target="_blank" rel="noopener noreferrer">@velnoradaily.fashion</a></li>
              <li>TikTok: <a href="https://www.tiktok.com/@velnoradaily.fashion" target="_blank" rel="noopener noreferrer">@velnoradaily.fashion</a></li>
            </ul>
          </div>
          <div class="foot-news">
            <h4>Đăng Ký Nhận Tin</h4>
            <p class="foot-nl-desc">Đăng ký nhận thông tin bộ sưu tập mới và ưu đãi từ VELNORA DAILY.</p>
            <form class="nl-form" id="foot-nl-form" novalidate>
              <input type="email" id="foot-nl-email" placeholder="Địa chỉ email của bạn" aria-label="Địa chỉ email đăng ký nhận tin" />
              <button type="submit">Đăng Ký</button>
            </form>
            <p class="form-err" id="foot-nl-err" role="alert"></p>
            <p class="form-ok" id="foot-nl-ok" role="status"></p>
          </div>
        </div>
        <div class="foot-bottom">
          <span>© 2026 VELNORA DAILY. Bảo lưu mọi quyền.</span>
          <div>
            <p style="font-size:12px;letter-spacing:.08em;margin-bottom:6px">Phương thức thanh toán dự kiến khi cửa hàng chính thức mở bán:</p>
            <div class="pay-tags"><span>COD</span><span>Chuyển khoản</span><span>Visa</span><span>Mastercard</span><span>MoMo</span></div>
          </div>
        </div>
      </div>
    </footer>

    <!-- Scrim -->
    <div class="scrim" id="scrim"></div>

    <!-- Mobile menu drawer -->
    <aside class="drawer left" id="menu-drawer" aria-label="Menu di động">
      <div class="drawer-head"><h3>Menu</h3><button type="button" class="icon-btn" data-close aria-label="Đóng menu"><svg viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg></button></div>
      <div class="drawer-body">
        <nav class="mnav">
          <a href="#/shop?collection=new">Hàng Mới <span>New In</span></a>
          <a href="#/shop">Tất Cả Sản Phẩm <span>Shop All</span></a>
          <a href="#/shop?cat=Áo khoác">Áo Khoác <span>Outerwear</span></a>
          <a href="#/shop?cat=Váy">Váy <span>Dresses</span></a>
          <a href="#/shop?cat=Áo len">Áo Len <span>Knitwear</span></a>
          <a href="#/collections">Bộ Sưu Tập <span>Collections</span></a>
          <a href="#/about">Về VELNORA DAILY <span>About</span></a>
          <a href="#/contact">Liên Hệ <span>Contact</span></a>
          <a href="#/wishlist" id="mnav-wish">Yêu Thích <span>Wishlist</span></a>
          <a href="#" id="mnav-account">Tài Khoản <span>Account</span></a>
        </nav>
        <p style="margin-top:28px;color:var(--muted);font-size:14px">Miễn phí vận chuyển dự kiến cho đơn hàng từ 1.500.000₫.<br/>Đổi size theo chính sách dự kiến, chờ xác nhận chính thức.</p>
      </div>
    </aside>

    <!-- Cart drawer -->
    <aside class="drawer right" id="cart-drawer" aria-label="Giỏ hàng">
      <div class="drawer-head"><h3>Giỏ Hàng <span id="cart-drawer-count" style="font-family:var(--font-sans);font-size:13px;color:var(--muted)"></span></h3><button type="button" class="icon-btn" data-close aria-label="Đóng giỏ hàng"><svg viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg></button></div>
      <div class="drawer-body" id="cart-drawer-body"></div>
      <div class="drawer-foot" id="cart-drawer-foot"></div>
    </aside>

    <!-- Wishlist drawer: trượt từ phải, cùng cơ chế overlay/focus với cart drawer -->
    <aside class="drawer right" id="wish-drawer" role="dialog" aria-modal="true" aria-label="Sản phẩm yêu thích">
      <div class="drawer-head"><h3>Sản Phẩm Yêu Thích <span id="wish-drawer-count" style="font-family:var(--font-sans);font-size:13px;color:var(--muted)"></span></h3><button type="button" class="icon-btn" data-close aria-label="Đóng danh sách yêu thích"><svg viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg></button></div>
      <div class="drawer-body" id="wish-drawer-body"></div>
      <div class="drawer-foot" id="wish-drawer-foot"></div>
    </aside>

    <!-- Filter drawer (mobile) -->
    <aside class="drawer left" id="filter-drawer" aria-label="Bộ lọc sản phẩm">
      <div class="drawer-head"><h3>Bộ Lọc</h3><button type="button" class="icon-btn" data-close aria-label="Đóng bộ lọc"><svg viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg></button></div>
      <div class="drawer-body" id="filter-drawer-body"></div>
      <div class="drawer-foot">
        <p id="filter-preview" role="status"></p>
        <div style="display:flex;gap:12px">
        <button type="button" class="btn ghost" id="filter-clear" style="flex:1">Xoá Lọc</button>
        <button type="button" class="btn" id="filter-apply" style="flex:1">Áp Dụng</button>
        </div>
      </div>
    </aside>

    <!-- Search panel -->
    <div class="search-panel" id="search-panel" role="dialog" aria-label="Tìm kiếm sản phẩm">
      <div class="wrap">
        <div style="display:flex;justify-content:flex-end"><button type="button" class="icon-btn" id="search-x" aria-label="Đóng tìm kiếm"><svg viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg></button></div>
        <form class="search-field" id="search-form">
          <svg viewBox="0 0 24 24" style="width:30px;height:30px;stroke:var(--champagne);fill:none;stroke-width:1.3;flex:none"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.8-3.8"/></svg>
          <input type="search" id="search-input" placeholder="Tìm kiếm…" autocomplete="off" aria-label="Từ khoá tìm kiếm" />
        </form>
        <p class="eyebrow" style="margin-top:36px">Tìm kiếm phổ biến</p>
        <div class="chip-row" id="search-chips"></div>
        <div id="search-results" style="margin-top:44px;padding-bottom:80px"></div>
      </div>
    </div>

    <!-- Quick view modal -->
    <div class="modal" id="qv-modal" role="dialog" aria-modal="true" aria-label="Xem nhanh sản phẩm">
      <div class="modal-box" style="max-width:880px">
        <button type="button" class="icon-btn modal-x" data-close aria-label="Đóng xem nhanh"><svg viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
        <div id="qv-body"></div>
      </div>
    </div>

    <!-- Size guide modal -->
    <div class="modal" id="size-modal" role="dialog" aria-modal="true" aria-label="Bảng hướng dẫn chọn size">
      <div class="modal-box" style="max-width:560px;padding:36px">
        <button type="button" class="icon-btn modal-x" data-close aria-label="Đóng bảng size"><svg viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
        <p class="eyebrow">Hướng dẫn</p>
        <h3 style="font-family:var(--font-primary);font-size:var(--text-xl);font-weight:600;line-height:1.35;color:var(--text-strong);margin:8px 0 6px">Bảng Size</h3>
        <p style="color:var(--muted);font-size:14px">Số đo cơ thể (cm). Nếu bạn ở giữa hai size, VELNORA DAILY khuyên chọn size lớn hơn để có phom dáng thoải mái.</p>
        <div class="prose" style="padding:0"><table>
          <tr><th>Size</th><th>Ngực</th><th>Eo</th><th>Mông</th><th>Chiều cao gợi ý</th></tr>
          <tr><td>S</td><td>82–86</td><td>64–68</td><td>88–92</td><td>155–162</td></tr>
          <tr><td>M</td><td>86–90</td><td>68–72</td><td>92–96</td><td>160–167</td></tr>
          <tr><td>L</td><td>90–95</td><td>72–77</td><td>96–101</td><td>165–172</td></tr>
        </table></div>
        <h4 style="font-family:var(--font-primary);font-size:var(--text-h5);font-weight:600;line-height:1.4;color:var(--text-strong);margin:20px 0 6px">Cách Đo</h4>
        <p style="color:var(--muted);font-size:14px">Dùng thước dây mềm, đo sát cơ thể nhưng không siết chặt: <b style="color:var(--text-strong)">ngực</b> ở điểm đầy nhất, <b style="color:var(--text-strong)">eo</b> ở điểm nhỏ nhất, <b style="color:var(--text-strong)">mông</b> ở điểm nở nhất — giữ thước song song với mặt đất. Nếu số đo nằm giữa hai size, hãy chọn size lớn hơn để có phom dáng thoải mái.</p>
        <p style="color:var(--muted);font-size:12px;margin-top:14px">Bảng số đo là số đo tham khảo — sẽ được xác nhận chính thức trước khi mở bán.</p>
        <p style="color:var(--muted);font-size:14px;margin-top:10px">Cần tư vấn thêm? Liên hệ qua email <b style="color:var(--text-strong)">velnoradaily.fashion@gmail.com</b> hoặc mạng xã hội — dự kiến đổi size miễn phí trong 14 ngày theo chính sách công bố khi cửa hàng chính thức mở bán.</p>
      </div>
    </div>

    <!-- Lightbox ảnh sản phẩm (PDP): toàn màn hình, đóng/prev/next/Escape/mũi tên phím -->
    <div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Xem ảnh sản phẩm toàn màn hình">
      <div class="lb-head"><span class="lb-count" id="lb-count" role="status"></span><button type="button" class="icon-btn" id="lb-close" aria-label="Đóng xem ảnh"><svg viewBox="0 0 24 24"><path d="M18 6 6 18M6 6l12 12"/></svg></button></div>
      <div class="lb-stage">
        <img id="lb-img" src="assets/editorial.jpg" alt="" />
        <button type="button" class="g-arrow g-prev" id="lb-prev" aria-label="Ảnh trước"><svg viewBox="0 0 24 24"><path d="m14 6-6 6 6 6"/></svg></button>
        <button type="button" class="g-arrow g-next" id="lb-next" aria-label="Ảnh tiếp"><svg viewBox="0 0 24 24"><path d="m10 6 6 6-6 6"/></svg></button>
      </div>
      <p class="lb-cap" id="lb-cap"></p>
    </div>

    <div id="toasts" aria-live="polite"></div>

    <script>
    "use strict";
    /* ================= DATA LAYER (mock data — thay bằng API sau này) =================
       Product: { id, slug, name, category, collections[], price, compareAt,
                  colors[{name,hex}], sizes[{label,stock}], badge, sold, isNew,
                  created (thứ tự mới), images[], desc, material, fit }        */
    var COLORS = {}; /* nạp từ GET /api/v1/colors: {slug:{name,hex,slug}} */
    var PRODUCTS = []; /* nạp từ GET /api/v1/products (published) — không còn mock */
    var COLLECTIONS = []; /* nạp từ GET /api/v1/collections */
    var CATEGORIES = []; /* tên danh mục nạp từ GET /api/v1/categories */
    var CATEGORY_OBJS = [];
    var ALL_SIZES = []; /* nạp từ GET /api/v1/sizes (XS–XL theo dữ liệu thật) */
    var catalogState = { status:"loading", error:null };
    var PRICE_RANGES = [
      { key:"p1", label:"Dưới 1.000.000₫", test:function(p){ return p < 1000000; } },
      { key:"p2", label:"1.000.000₫ – 1.500.000₫", test:function(p){ return p >= 1000000 && p < 1500000; } },
      { key:"p3", label:"1.500.000₫ – 2.500.000₫", test:function(p){ return p >= 1500000 && p < 2500000; } },
      { key:"p4", label:"Trên 2.500.000₫", test:function(p){ return p >= 2500000; } }
    ];
    var FREE_SHIP = 1500000, SHIP_FEE = 35000; /* Mức hiện hành duy nhất trên prototype: giao tiêu chuẩn 35.000₫, miễn phí từ 1.500.000₫ — giao nhanh chưa có mức phí được duyệt nên không hiển thị số phí */

    /* ================= SERVICE LAYER — Product/Cart/Auth/Customer API thật =================
       Kiến trúc dữ liệu của prototype gồm 3 lớp rõ ràng:
         1) DATA LAYER (trên): mock data PRODUCTS / COLLECTIONS — thay bằng dữ liệu API sau này.
         2) SERVICE LAYER (mục này): CatalogService là điểm truy cập catalog DUY NHẤT cho
            view/component; API_CONFIG khai báo sẵn endpoint dự kiến của backend Laravel
            theo PRD. Backend chưa tồn tại nên baseUrl để trống và CatalogService đang đọc
            mock data cục bộ — KHÔNG có lời gọi mạng và KHÔNG có API giả. Khi backend sẵn
            sàng, chỉ thay thân các hàm service bằng fetch(API_CONFIG.baseUrl + endpoint)
            (giữ nguyên chữ ký hàm) là toàn bộ view hoạt động, không phải sửa component.
         3) STORAGE SERVICE (ngay dưới): mọi truy cập localStorage đi qua một cửa duy nhất.
       Logic nghiệp vụ thuần (tính tiền, giảm giá, phí giao, kiểm tra tồn) nằm ở các hàm
       dùng chung totals() / cartIssues() / stockOf() trong mục CART — view không tự tính. */
    var API_CONFIG = {
      baseUrl: "", /* cùng origin với Laravel: /api/v1/... */
      endpoints: {
        products: "/api/v1/products", productDetail: "/api/v1/products/:slug",
        categories: "/api/v1/categories", collections: "/api/v1/collections",
        colors: "/api/v1/colors", sizes: "/api/v1/sizes", cart: "/api/v1/cart",
        auth: "/api/v1/auth", customer: "/api/v1/customer",
        checkout: "/api/v1/checkout", orderLookup: "/api/v1/orders/lookup", orders: "/api/v1/orders",
        wishlist: "/api/v1/wishlist", reviews: "/api/v1/reviews"
      }
    };
    function apiFetch(path, params, options){
      options = options || {};
      var qs = [];
      if (params) Object.keys(params).forEach(function(k){
        var v = params[k];
        if (v !== null && v !== undefined && v !== "") qs.push(encodeURIComponent(k) + "=" + encodeURIComponent(v));
      });
      var url = API_CONFIG.baseUrl + path + (qs.length ? "?" + qs.join("&") : "");
      var headers = { "Accept":"application/json" };
      if (options.body !== undefined && !options.formData) headers["Content-Type"] = "application/json";
      var guestToken = StorageService.get(STORAGE_KEYS.guestToken, "");
      if (guestToken && !options.noGuestToken) headers["X-Guest-Token"] = guestToken;
      /* Bearer token tài khoản (lưu localStorage — xem AuthService/giới hạn XSS ở docs) */
      var authToken = StorageService.get(STORAGE_KEYS.authToken, "");
      if (authToken && !options.noAuth) headers["Authorization"] = "Bearer " + authToken;
      if (options.headers) Object.keys(options.headers).forEach(function(k){ headers[k] = options.headers[k]; });
      return fetch(url, { method:options.method || "GET", headers:headers,
        body:options.body !== undefined ? (options.formData ? options.body : JSON.stringify(options.body)) : undefined }).then(function(res){
        return res.json().catch(function(){ return null; }).then(function(body){
          if (!res.ok || !body || body.success !== true) {
            var msg = (body && body.message) || ("API trả lỗi " + res.status);
            if (body && body.errors) {
              var first = Object.keys(body.errors)[0];
              if (first && body.errors[first] && body.errors[first][0]) msg = body.errors[first][0];
            }
            var err = new Error(msg);
            err.status = res.status; err.errors = body && body.errors; throw err;
          }
          return body;
        });
      });
    }
    function moneyNum(v){ var n = parseFloat(v); return isNaN(n) ? 0 : Math.round(n); }
    function mapVariant(v){
      return {
        id:v.id, sku:v.sku || "", colorId:v.color_id || (v.color && v.color.id) || null,
        color:(v.color && v.color.name) || "", colorSlug:(v.color && v.color.slug) || "",
        sizeId:v.size_id || (v.size && v.size.id) || null,
        size:(v.size && (v.size.code || v.size.name)) || "",
        price:moneyNum(v.price), compareAt:v.compare_at_price ? moneyNum(v.compare_at_price) : null,
        stock:(v.quantity_available === null || v.quantity_available === undefined) ? (v.in_stock ? 1 : 0) : +v.quantity_available,
        inStock:!!v.in_stock
      };
    }
    /* Map 1 sản phẩm API -> cấu trúc UI hiện có (giữ nguyên card/PDP/cart).
       sizes[].stock = tổng tồn khả dụng của size đó trên mọi màu (cho card/filter);
       tồn chính xác theo màu+size nằm ở variants[] và được dùng khi chọn biến thể. */
    function mapProduct(a){
      var variants = (a.variants || []).map(mapVariant);
      var colors = [], seenC = {};
      variants.forEach(function(v){
        if (v.color && !seenC[v.color]) { seenC[v.color] = 1; colors.push({ id:v.colorId, name:v.color, slug:v.colorSlug, hex:(COLORS[v.colorSlug] && COLORS[v.colorSlug].hex) || "#D8C7B4" }); }
      });
      (a.colors || []).forEach(function(c){
        if (!seenC[c.name]) { seenC[c.name] = 1; colors.push({ id:c.id, name:c.name, slug:c.slug, hex:c.hex_code || "#D8C7B4" }); }
      });
      var sizeMap = {}, sizeOrder = [];
      variants.forEach(function(v){
        if (!v.size) return;
        if (!sizeMap[v.size]) { sizeMap[v.size] = { label:v.size, stock:0 }; sizeOrder.push(v.size); }
        sizeMap[v.size].stock += v.stock;
      });
      var order = { XS:0, S:1, M:2, L:3, XL:4 };
      sizeOrder.sort(function(x,y){ return (order[x] == null ? 9 : order[x]) - (order[y] == null ? 9 : order[y]); });
      var cats = a.categories || [];
      var primary = cats.filter(function(c){ return c.is_primary; })[0] || cats[0] || null;
      var cols = (a.collections || []).map(function(c){ return c.slug; });
      var images = (a.images || []).slice().sort(function(x,y){ return (y.is_primary?1:0)-(x.is_primary?1:0) || (x.sort_order||0)-(y.sort_order||0); })
        .map(function(im){ return im.url || im.image_path; }).filter(Boolean);
      if (!images.length && a.primary_image) images = [a.primary_image.url || a.primary_image.image_path].filter(Boolean);
      var published = a.published_at ? Date.parse(a.published_at) : 0;
      return {
        id:a.id, slug:a.slug, sku:a.sku || "", name:a.name,
        category:primary ? primary.name : "", categorySlug:primary ? primary.slug : "",
        categories:cats.map(function(c){ return c.name; }),
        collections:cols,
        price:moneyNum(a.price), compareAt:a.compare_at_price ? moneyNum(a.compare_at_price) : null,
        colors:colors, sizes:sizeOrder.map(function(k){ return sizeMap[k]; }), variants:variants,
        badge:a.is_featured ? "best" : null, isFeatured:!!a.is_featured,
        isNew:false, /* đánh dấu theo published_at trong markNewArrivals() */
        sold:0, created:published || a.id, publishedAt:a.published_at || null,
        images:images.length ? images : ["assets/editorial.jpg"],
        desc:a.description || a.short_description || "", shortDesc:a.short_description || "",
        mat:a.material || "", material:(a.material || "") + (a.care_instructions ? ". " + a.care_instructions : ""),
        fit:a.short_description || "Phom dáng thanh lịch, dễ ứng dụng mỗi ngày.",
        brand:(a.brand && a.brand.name) || "", inStock:a.in_stock,
        ratingAvg:(a.rating_avg === undefined ? null : a.rating_avg), reviewsCount:a.reviews_count || 0,
        reviews:a.reviews || null, relatedApi:a.related_products || null,
        metaTitle:a.meta_title || null, metaDescription:a.meta_description || null
      };
    }
    /* New Arrivals: 6 sản phẩm published mới nhất theo published_at,
       không phụ thuộc bộ sưu tập nào. */
    function markNewArrivals(){
      var sorted = PRODUCTS.slice().sort(function(x,y){ return (y.created||0)-(x.created||0) || y.id-x.id; });
      var top = {};
      sorted.slice(0,6).forEach(function(p){ top[p.id] = 1; });
      PRODUCTS.forEach(function(p){ p.isNew = !!top[p.id]; });
    }
    function upsertProducts(list){
      list.forEach(function(p){
        var i = -1;
        for (var j = 0; j < PRODUCTS.length; j++) if (PRODUCTS[j].id === p.id) { i = j; break; }
        if (i >= 0) PRODUCTS[i] = Object.assign({}, PRODUCTS[i], p); else PRODUCTS.push(p);
      });
      markNewArrivals();
    }
    var CatalogService = {
      getAll: function(){ return PRODUCTS; },
      getById: function(id){ for (var i = 0; i < PRODUCTS.length; i++) if (PRODUCTS[i].id === id) return PRODUCTS[i]; return null; },
      getCollections: function(){ return COLLECTIONS; },
      getCategories: function(){ return CATEGORIES; },
      /* Nạp catalog thật: sản phẩm published + danh mục/bộ sưu tập/màu/size.
         Lỗi mạng/API -> catalogState.error, giao diện báo lỗi + nút thử lại,
         tuyệt đối không âm thầm dùng mock như dữ liệu thật. */
      loadCatalog: function(){
        catalogState = { status:"loading", error:null };
        return Promise.all([
          apiFetch(API_CONFIG.endpoints.colors),
          apiFetch(API_CONFIG.endpoints.sizes),
          apiFetch(API_CONFIG.endpoints.categories),
          apiFetch(API_CONFIG.endpoints.collections),
          apiFetch(API_CONFIG.endpoints.products, { per_page:100, sort:"newest" })
        ]).then(function(r){
          COLORS = {};
          (r[0].data || []).forEach(function(c){ COLORS[c.slug] = { name:c.name, hex:c.hex_code || "#D8C7B4", slug:c.slug }; });
          ALL_SIZES = (r[1].data || []).map(function(z){ return z.code || z.name; });
          CATEGORY_OBJS = r[2].data || [];
          CATEGORIES = CATEGORY_OBJS.map(function(c){ return c.name; });
          var COLLECTION_VI = { "everyday-essentials":"Thiết Yếu Mỗi Ngày", "minimalist-office":"Công Sở Tối Giản", "casual-elegance":"Thanh Lịch Thường Ngày", "timeless-collection":"Vượt Thời Gian" };
          COLLECTIONS = (r[3].data || []).map(function(c){
            return { id:c.id, key:c.slug, name:c.name, vi:COLLECTION_VI[c.slug] || c.name, desc:c.description || "",
                     img:c.image_url || c.image_path || "assets/col-essentials.jpg",
                     count:(c.products_count === undefined ? null : c.products_count) };
          });
          PRODUCTS = (r[4].data || []).map(mapProduct);
          markNewArrivals();
          MATERIALS = [];
          PRODUCTS.forEach(function(p){ if (p.mat && MATERIALS.indexOf(p.mat) < 0) MATERIALS.push(p.mat); });
          catalogState = { status:"ready", error:null };
          return PRODUCTS;
        }).catch(function(err){
          catalogState = { status:"error", error:err };
          throw err;
        });
      },
      /* PLP/search: ưu tiên tham số lọc/sắp xếp của API, trả danh sách đã map + meta */
      fetchProducts: function(params){
        return apiFetch(API_CONFIG.endpoints.products, params).then(function(body){
          var list = (body.data || []).map(mapProduct);
          upsertProducts(list);
          list.forEach(function(p){ var m = PRODUCTS.filter(function(x){ return x.id === p.id; })[0]; if (m) p.isNew = m.isNew; });
          return { list:list, meta:body.meta || {} };
        });
      },
      fetchProductDetail: function(slug){
        return apiFetch(API_CONFIG.endpoints.productDetail.replace(":slug", encodeURIComponent(slug))).then(function(body){
          var p = mapProduct(body.data);
          if (body.data.related_products) upsertProducts(body.data.related_products.map(mapProduct));
          p.detailLoaded = true;
          upsertProducts([p]);
          return byId(p.id);
        });
      }
    };
    function catalogLoadingHTML(msg){
      return '<div class="wrap"><div class="empty" style="margin:80px 0" role="status" aria-live="polite"><p class="eyebrow">VELNORA DAILY</p><h3 style="margin-top:10px">' + esc(msg || "Đang tải sản phẩm…") + '</h3><p>Vui lòng chờ trong giây lát.</p></div></div>';
    }
    function catalogErrorHTML(){
      return '<div class="wrap"><div class="empty" style="margin:80px 0" role="alert"><p class="eyebrow">Không tải được dữ liệu</p><h3 style="margin-top:10px">Chưa kết nối được tới hệ thống sản phẩm</h3><p>Danh sách sản phẩm thật chưa tải được. Vui lòng kiểm tra kết nối rồi thử lại — trang không hiển thị dữ liệu mẫu thay thế.</p><p class="empty-suggest"><button type="button" class="btn" data-catalog-retry>Thử Lại</button></p></div></div>';
    }
    function bindCatalogRetry(scope){
      (scope || document).querySelectorAll("[data-catalog-retry]").forEach(function(b){
        b.addEventListener("click", function(){ bootCatalog(true); });
      });
    }

    /* ================= STORAGE SERVICE — một cửa duy nhất cho localStorage =================
       Toàn bộ key tập trung tại STORAGE_KEYS (giữ nguyên chuỗi key hiện hành để dữ liệu
       người dùng đã lưu không bị mất). Mọi hàm đều nuốt lỗi an toàn: localStorage bị chặn
       (private mode, hết quota) thì app vẫn chạy với state trong phiên. Không lưu dữ liệu
       nhạy cảm (mật khẩu, thông tin thanh toán) — chỉ giỏ hàng, wishlist, mã giảm, nháp
       checkout, liên hệ và newsletter như hành vi hiện tại. */
    var STORAGE_KEYS = {
      cart: "velnora_daily_cart", wishlist: "velnora_daily_wishlist", promo: "velnora_daily_promo",
      guestToken: "velnora_daily_guest_token", authToken: "velnora_daily_auth_token",
      announceClosed: "velnora_daily_announce_closed", checkoutDraft: "velnora_daily_checkout_draft",
      contact: "velnora_daily_contact", newsletter: "velnora_daily_newsletter"
    };
    var StorageService = {
      get: function(key, fallback){ try { var v = localStorage.getItem(key); return v === null ? fallback : v; } catch (e) { return fallback; } },
      set: function(key, value){ try { localStorage.setItem(key, value); return true; } catch (e) { return false; } },
      remove: function(key){ try { localStorage.removeItem(key); } catch (e) {} },
      getJSON: function(key, fallback){ try { var v = JSON.parse(localStorage.getItem(key)); return v === null || v === undefined ? fallback : v; } catch (e) { return fallback; } },
      setJSON: function(key, value){ return StorageService.set(key, JSON.stringify(value)); }
    };

    /* ================= STATE (in-memory cho phiên làm việc) ================= */
    var state = {
      cart: [],            // dòng giỏ từ Cart API {itemId, productId, variantId, color, size, qty, price, stock, issue}
      cartTotals: null,    // tổng tiền server tính (subtotal/discount/shipping/grand)
      cartStatus: "loading", // loading | ready | error
      wishlist: [],        // [productId] — từ Wishlist API (guest token / tài khoản)
      wishlistItems: {},   // {productId: item API} — giá/tồn/trạng thái tươi từ server
      wishlistStatus: "loading", // loading | ready | error
      recent: [],          // [productId] đã xem gần đây
      promo: null,         // {code, valid, message} từ Cart API
      filters: null        // khởi tạo ở PLP
    };
    /* byId giữ nguyên chữ ký cho mọi view/component đang dùng; thân hàm uỷ quyền cho
       CatalogService để sau này đổi nguồn dữ liệu tại một điểm duy nhất. */
    function byId(id){ return CatalogService.getById(id); }
    /* Giỏ hàng, mã giảm và wishlist đều nằm ở API (server); localStorage chỉ
       giữ guest token + auth token + nháp checkout/liên hệ/newsletter. */
    function variantOf(p, color, size){
      if (!p || !p.variants) return null;
      for (var i = 0; i < p.variants.length; i++)
        if (p.variants[i].color === color && p.variants[i].size === size) return p.variants[i];
      return null;
    }
    function cartLinePrice(i){
      if (i && i.price) return i.price;
      var p = i && byId(i.productId);
      var v = p && variantOf(p, i.color, i.size);
      return v ? v.price : (p ? p.price : 0);
    }
    /* Dữ liệu cũ thời localStorage (giỏ/mã giảm/wishlist) được trả về để
       migrate một lần lên API rồi xóa khỏi trình duyệt. */
    function restorePersisted(){
      return {
        legacyCart: StorageService.getJSON(STORAGE_KEYS.cart, []),
        legacyPromo: StorageService.getJSON(STORAGE_KEYS.promo, null),
        legacyWishlist: StorageService.getJSON(STORAGE_KEYS.wishlist, [])
      };
    }
    /* ================= CART SERVICE — Cart API thật =================
       Guest: server cấp guest token (chỉ token nằm ở localStorage).
       Mọi thao tác đọc/ghi giỏ + mã giảm đi qua API; giá/tổng do server tính. */
    function applyCartData(data){
      if (!data) return;
      if (data.guest_token) StorageService.set(STORAGE_KEYS.guestToken, data.guest_token);
      state.cartTotals = data.totals || null;
      if (data.totals) {
        if (data.totals.free_shipping_threshold) FREE_SHIP = moneyNum(data.totals.free_shipping_threshold);
        if (data.totals.shipping_method && data.totals.shipping_method.base_fee) SHIP_FEE = moneyNum(data.totals.shipping_method.base_fee);
      }
      state.promo = data.coupon ? { code:data.coupon.code, valid:data.coupon.valid !== false, message:data.coupon.message || null, discountType:data.coupon.discount_type || null } : null;
      state.cart = (data.items || []).map(function(it){
        var prod = it.product || {}, v = it.variant || {};
        if (prod.id && !byId(prod.id)) {
          /* Sản phẩm không còn trong catalog published: dựng bản ghi tối thiểu
             từ dữ liệu giỏ để vẫn hiển thị + cảnh báo, không crash. */
          PRODUCTS.push({ id:prod.id, slug:prod.slug || "", sku:v.sku || "", name:prod.name || "Sản phẩm",
            category:prod.category || "", categories:[], collections:[], price:moneyNum(it.unit_price),
            compareAt:it.compare_at_price ? moneyNum(it.compare_at_price) : null,
            colors:(it.available_variants || []).map(function(av){ return { name:av.color, hex:"#D8C7B4" }; })
              .filter(function(c, i, a){ return c.name && a.findIndex(function(x){ return x.name === c.name; }) === i; }),
            sizes:[], variants:(it.available_variants || []).map(function(av){
              return { id:av.id, sku:av.sku, color:av.color, size:av.size, price:moneyNum(av.price),
                compareAt:av.compare_at_price ? moneyNum(av.compare_at_price) : null, stock:av.quantity_available || 0 };
            }),
            badge:null, isNew:false, images:prod.image_url ? [prod.image_url] : ["assets/editorial.jpg"],
            desc:"", mat:"", material:"", fit:"", brand:"" });
        }
        return { itemId:it.id, productId:prod.id, slug:prod.slug, variantId:it.product_variant_id,
          sku:v.sku || "", color:(v.color && v.color.name) || "", size:(v.size && (v.size.code || v.size.name)) || "",
          qty:it.quantity, price:moneyNum(it.unit_price),
          compareAt:it.compare_at_price ? moneyNum(it.compare_at_price) : null,
          stock:it.quantity_available || 0, issue:it.issue || null,
          availableVariants:it.available_variants || [] };
      });
      state.cartStatus = "ready";
    }
    var CartService = {
      load: function(){
        return apiFetch(API_CONFIG.endpoints.cart).then(function(body){ applyCartData(body.data); return body.data; });
      },
      add: function(variantId, qty){
        return apiFetch(API_CONFIG.endpoints.cart + "/items", null,
          { method:"POST", body:{ product_variant_id:variantId, quantity:qty } })
          .then(function(body){ applyCartData(body.data); return body.data; });
      },
      update: function(itemId, payload){
        return apiFetch(API_CONFIG.endpoints.cart + "/items/" + itemId, null,
          { method:"PATCH", body:payload })
          .then(function(body){ applyCartData(body.data); return body.data; });
      },
      remove: function(itemId){
        return apiFetch(API_CONFIG.endpoints.cart + "/items/" + itemId, null, { method:"DELETE" })
          .then(function(body){ applyCartData(body.data); return body.data; });
      },
      applyCoupon: function(code){
        return apiFetch(API_CONFIG.endpoints.cart + "/coupon", null,
          { method:"POST", body:{ code:code } })
          .then(function(body){ applyCartData(body.data); return body.data; });
      },
      removeCoupon: function(){
        return apiFetch(API_CONFIG.endpoints.cart + "/coupon", null, { method:"DELETE" })
          .then(function(body){ applyCartData(body.data); return body.data; });
      }
    };
    /* Migrate giỏ localStorage cũ lên API một lần rồi xóa key cũ.
       Dòng không còn biến thể hợp lệ bị bỏ qua kèm thông báo; mã mẫu cũ
       (VELNORA10) không có trong database sẽ báo không còn hiệu lực. */
    function migrateLegacyCart(legacy){
      var items = Array.isArray(legacy.legacyCart) ? legacy.legacyCart : [];
      var promo = legacy.legacyPromo;
      if (!items.length && !promo) return Promise.resolve();
      var chain = Promise.resolve(), dropped = 0;
      items.forEach(function(i){
        chain = chain.then(function(){
          var prod = i && byId(i.productId);
          var v = null;
          if (i && i.variantId && prod) v = prod.variants.filter(function(x){ return x.id === i.variantId; })[0] || null;
          if (!v && prod && i.size) v = variantOf(prod, i.color, i.size);
          if (!v || !(i.qty > 0)) { dropped++; return null; }
          return CartService.add(v.id, Math.min(+i.qty, Math.max(1, v.stock))).catch(function(){ dropped++; });
        });
      });
      return chain.then(function(){
        var promoChain = Promise.resolve();
        if (promo && promo.code) {
          promoChain = CartService.applyCoupon(promo.code).then(function(){
            toast("Đã áp dụng mã giảm giá " + promo.code);
          }).catch(function(){
            toast("Mã giảm giá cũ " + promo.code + " không còn hiệu lực trong hệ thống hiện tại");
          });
        }
        return promoChain.then(function(){
          StorageService.remove(STORAGE_KEYS.cart);
          StorageService.remove(STORAGE_KEYS.promo);
          if (dropped > 0) toast("Đã loại bỏ " + dropped + " mục giỏ cũ không còn mua được");
          else if (items.length) toast("Đã chuyển giỏ hàng của bạn lên hệ thống mới");
        });
      });
    }
    /* ================= WISHLIST SERVICE — Wishlist API thật =================
       Guest dùng CHUNG guest token với Cart; đăng nhập gộp vào tài khoản.
       state.wishlist giữ [productId] cho tim/badge; state.wishlistItems giữ
       dữ liệu tươi (giá/tồn/trạng thái) từ server cho drawer/trang/account. */
    function applyWishlistData(data){
      if (!data) return;
      if (data.guest_token) StorageService.set(STORAGE_KEYS.guestToken, data.guest_token);
      state.wishlist = [];
      state.wishlistItems = {};
      (data.items || []).forEach(function(it){
        var prod = it.product || {};
        if (!prod.id) return;
        state.wishlist.push(prod.id);
        state.wishlistItems[prod.id] = it;
        if (!byId(prod.id)) {
          /* Sản phẩm ngừng bán/không còn trong catalog published: dựng bản ghi
             tối thiểu từ dữ liệu wishlist để vẫn hiển thị + cảnh báo rõ. */
          var colors = [], seenC = {};
          (it.variants || []).forEach(function(v){
            var cname = v.color && v.color.name;
            if (cname && !seenC[cname]) { seenC[cname] = 1; colors.push({ name:cname, hex:(v.color && v.color.hex_code) || "#D8C7B4" }); }
          });
          var sizeMap = {}, sizeOrder = [];
          (it.variants || []).forEach(function(v){
            var code = v.size && (v.size.code || v.size.name);
            if (!code) return;
            if (!sizeMap[code]) { sizeMap[code] = { label:code, stock:0 }; sizeOrder.push(code); }
            sizeMap[code].stock += v.quantity_available || 0;
          });
          PRODUCTS.push({ id:prod.id, slug:prod.slug || "", sku:"", name:prod.name || "Sản phẩm",
            category:prod.category || "", categories:[], collections:[], price:moneyNum(prod.price),
            compareAt:prod.compare_at_price ? moneyNum(prod.compare_at_price) : null,
            colors:colors.length ? colors : [{ name:"", hex:"#D8C7B4" }],
            sizes:sizeOrder.map(function(k){ return sizeMap[k]; }),
            variants:(it.variants || []).map(function(v){
              return { id:v.id, sku:v.sku || "", color:(v.color && v.color.name) || "",
                size:(v.size && (v.size.code || v.size.name)) || "", price:moneyNum(v.price),
                compareAt:v.compare_at_price ? moneyNum(v.compare_at_price) : null,
                stock:v.quantity_available || 0 };
            }),
            badge:null, isNew:false, images:prod.image_url ? [prod.image_url] : ["assets/editorial.jpg"],
            desc:"", mat:"", material:"", fit:"", brand:"" });
        }
      });
      state.wishlistStatus = "ready";
    }
    var WishlistService = {
      load: function(){
        return apiFetch(API_CONFIG.endpoints.wishlist).then(function(body){ applyWishlistData(body.data); return body.data; });
      },
      add: function(productId){
        return apiFetch(API_CONFIG.endpoints.wishlist + "/items", null,
          { method:"POST", body:{ product_id:productId } })
          .then(function(body){ applyWishlistData(body.data); return body.data; });
      },
      remove: function(productId){
        return apiFetch(API_CONFIG.endpoints.wishlist + "/items/" + productId, null, { method:"DELETE" })
          .then(function(body){ applyWishlistData(body.data); return body.data; });
      },
      clear: function(){
        return apiFetch(API_CONFIG.endpoints.wishlist, null, { method:"DELETE" })
          .then(function(body){ applyWishlistData(body.data); return body.data; });
      }
    };
    /* Đồng bộ mọi bề mặt wishlist sau khi state thay đổi (badge/tim/drawer/trang/account). */
    function refreshWishUI(){
      syncBadges();
      document.querySelectorAll("[data-wish]").forEach(function(b){
        var on = inWishlist(+b.getAttribute("data-wish"));
        b.classList.toggle("active", on); b.setAttribute("aria-pressed", on);
      });
      var pd = document.getElementById("pd-wish");
      if (pd && currentRoute.name === "product") {
        var onPd = inWishlist(currentRoute.id);
        pd.setAttribute("aria-pressed", onPd);
        var svg = pd.querySelector("svg"); if (svg) svg.style.fill = onPd ? "currentColor" : "none";
      }
      var qv = document.getElementById("qv-wish");
      if (qv && typeof qvState !== "undefined" && qvState && qvState.id) {
        var onQv = inWishlist(qvState.id);
        qv.classList.toggle("active", onQv); qv.setAttribute("aria-pressed", onQv);
        var qsvg = qv.querySelector("svg"); if (qsvg) qsvg.style.fill = onQv ? "currentColor" : "none";
      }
      if (document.getElementById("wish-drawer").classList.contains("open")) renderWishDrawer();
      if (currentRoute.name === "wishlist") render();
      if (currentRoute.name === "account" && currentRoute.tab === "wishlist") render();
    }
    /* Migrate wishlist localStorage cũ lên API một lần rồi xóa key cũ.
       Mục không còn mua được (đã ngừng bán) bị bỏ qua kèm thông báo. */
    function migrateLegacyWishlist(legacy){
      var ids = Array.isArray(legacy) ? legacy.filter(function(id, i){ return legacy.indexOf(id) === i; }) : [];
      if (!ids.length) { StorageService.remove(STORAGE_KEYS.wishlist); return Promise.resolve(); }
      var chain = Promise.resolve(), dropped = 0, moved = 0;
      ids.forEach(function(id){
        chain = chain.then(function(){
          if (inWishlist(id)) { moved++; return null; }
          return WishlistService.add(id).then(function(){ moved++; }).catch(function(){ dropped++; });
        });
      });
      return chain.then(function(){
        StorageService.remove(STORAGE_KEYS.wishlist);
        if (dropped > 0) toast("Đã loại bỏ " + dropped + " mục yêu thích cũ không còn trong danh mục hiện tại");
        else if (moved) toast("Đã chuyển danh sách yêu thích của bạn lên hệ thống mới");
      });
    }
    /* Bỏ dấu tiếng Việt + lowercase để tìm kiếm "vay lua" vẫn khớp "Váy lụa" */
    function norm(s){
      return String(s || "").toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").replace(/đ/g, "d").replace(/Đ/g, "d");
    }
    function stockOf(p, size, color){
      if (color) { var v = variantOf(p, color, size); return v ? v.stock : 0; }
      for (var i = 0; i < p.sizes.length; i++) if (p.sizes[i].label === size) return p.sizes[i].stock;
      return 0;
    }
    function fmt(n){ return n.toString().replace(/\B(?=(\d{3})+(?!\d))/g,".") + "₫"; }
    function discountPct(p){ return p.compareAt ? Math.round((1 - p.price/p.compareAt)*100) : 0; }
    function esc(s){ return String(s).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;"); }
    function toast(msg){
      var box = document.getElementById("toasts"), t = document.createElement("div");
      t.className = "toast"; t.textContent = msg; box.appendChild(t);
      setTimeout(function(){ t.classList.add("out"); setTimeout(function(){ t.remove(); }, 350); }, 2600);
    }
    function toastUndo(msg, onUndo){
      var box = document.getElementById("toasts"), t = document.createElement("div");
      t.className = "toast";
      var span = document.createElement("span"); span.textContent = msg; t.appendChild(span);
      var b = document.createElement("button"); b.type = "button"; b.textContent = "Hoàn tác";
      b.addEventListener("click", function(){ onUndo(); t.remove(); });
      t.appendChild(b); box.appendChild(t);
      setTimeout(function(){ t.classList.add("out"); setTimeout(function(){ t.remove(); }, 350); }, 4200);
    }
    /* ================= OVERLAYS — focus trap + trả focus về phần tử đã mở ================= */
    var scrim = document.getElementById("scrim");
    var lastTrigger = null;
    function focusablesIn(el){
      return Array.prototype.slice.call(el.querySelectorAll('a[href],button:not([disabled]),input,select,textarea,[tabindex]:not([tabindex="-1"])')).filter(function(n){ return n.offsetParent !== null || n === document.activeElement; });
    }
    function openLayer(el){
      lastTrigger = document.activeElement;
      el.classList.add("open"); scrim.classList.add("open"); document.body.style.overflow = "hidden";
      var f = focusablesIn(el);
      /* Ô mã giảm trong cart drawer mang data-no-autofocus: mở giỏ không tự bật bàn phím/focus vào ô mã,
         focus khởi đầu giữ như cũ (nút đóng); ô mã vẫn nằm trong vòng Tab của focus trap. */
      var target = el.querySelector("input:not([data-no-autofocus]),select,textarea") || f[0];
      if (target) setTimeout(function(){ target.focus(); }, 60);
    }
    function closeLayers(){
      var wasOpen = !!document.querySelector(".drawer.open,.modal.open,.search-panel.open,.lightbox.open");
      document.querySelectorAll(".drawer.open,.modal.open,.lightbox.open").forEach(function(el){ el.classList.remove("open"); });
      document.getElementById("search-panel").classList.remove("open");
      scrim.classList.remove("open"); document.body.style.overflow = "";
      if (wasOpen && lastTrigger && document.contains(lastTrigger)) { lastTrigger.focus(); lastTrigger = null; }
    }
    document.addEventListener("keydown", function(e){
      if (e.key !== "Tab") return;
      var open = document.querySelector(".modal.open,.drawer.open,.search-panel.open,.lightbox.open");
      if (!open) return;
      var f = focusablesIn(open); if (!f.length) return;
      var first = f[0], last = f[f.length - 1];
      if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
      else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
    });
    scrim.addEventListener("click", closeLayers);
    document.addEventListener("keydown", function(e){ if (e.key === "Escape") closeLayers(); });
    document.querySelectorAll("[data-close]").forEach(function(b){ b.addEventListener("click", closeLayers); });
    (function(){
      var ann = document.getElementById("announce");
      if (StorageService.get(STORAGE_KEYS.announceClosed, "") === "1") ann.style.display = "none";
      document.getElementById("announce-x").addEventListener("click", function(){
        ann.style.display = "none";
        StorageService.set(STORAGE_KEYS.announceClosed, "1");
      });
    })();
    var siteHeader = document.querySelector("header.site");
    window.addEventListener("scroll", function(){ siteHeader.classList.toggle("scrolled", window.scrollY > 8); }, { passive:true });
    document.getElementById("burger").addEventListener("click", function(){ openLayer(document.getElementById("menu-drawer")); });
    document.getElementById("mnav-account").addEventListener("click", function(e){
      e.preventDefault(); closeLayers();
      /* Cùng quy tắc với icon người trên header: đã đăng nhập → #/account;
         chưa đăng nhập → #/login (ghi nhớ đích quay lại là trang tài khoản) */
      setTimeout(function(){
        if (isAuthed()) navigateTo("#/account");
        else goToAuthPage("login", "#/account");
      }, 60);
    });
    document.getElementById("mnav-wish").addEventListener("click", function(e){
      e.preventDefault(); closeLayers();
      setTimeout(function(){ renderWishDrawer(); openLayer(document.getElementById("wish-drawer")); }, 60);
    });
    document.querySelectorAll("#menu-drawer a").forEach(function(a){ a.addEventListener("click", closeLayers); });
    /* Mega menu — hai dropdown tách bạch theo yêu cầu điều hướng:
       TRANG PHỤC (#mega) chỉ chứa DANH MỤC thời trang;
       BỘ SƯU TẬP (#mega-collections) chứa toàn bộ danh mục bộ sưu tập.
       Bấm vào chính nút menu vẫn đi tới trang tổng quan tương ứng (#/shop / #/collections). */
    /* Hover preview mega menu: di chuột/focus tới mục nào thì ảnh + caption
       bên cạnh đổi theo mục đó (cả TRANG PHỤC lẫn BỘ SƯU TẬP). */
    var megaPreviewToken = {};
    function setMegaPreview(prefix, img, caption, href){
      var imgEl = document.getElementById(prefix + "-img");
      var capEl = document.getElementById(prefix + "-caption");
      var linkEl = document.getElementById(prefix + "-link");
      if (!imgEl || !capEl) return;
      if (linkEl && href) linkEl.setAttribute("href", href);
      capEl.textContent = caption;
      imgEl.alt = caption + " — VELNORA DAILY";
      if (!img || imgEl.getAttribute("src") === img) { imgEl.classList.remove("mega-fading"); return; }
      var token = (megaPreviewToken[prefix] = (megaPreviewToken[prefix] || 0) + 1);
      imgEl.classList.add("mega-fading");
      setTimeout(function(){
        if (megaPreviewToken[prefix] !== token) return;
        imgEl.src = img;
        imgEl.onload = function(){ if (megaPreviewToken[prefix] === token) imgEl.classList.remove("mega-fading"); };
        imgEl.onerror = function(){ if (megaPreviewToken[prefix] === token) imgEl.classList.remove("mega-fading"); };
        /* Ảnh đã preload nên thường xong ngay; gỡ fade dự phòng sau 300ms */
        setTimeout(function(){ if (megaPreviewToken[prefix] === token) imgEl.classList.remove("mega-fading"); }, 300);
      }, 120);
    }
    function bindMegaPreview(listEl, prefix){
      if (!listEl) return;
      var links = listEl.querySelectorAll("a[data-preview-caption]");
      links.forEach(function(a){
        function apply(){ setMegaPreview(prefix, a.getAttribute("data-preview-img"), a.getAttribute("data-preview-caption"), a.getAttribute("href")); }
        a.addEventListener("mouseenter", apply);
        a.addEventListener("focus", apply);
        var src = a.getAttribute("data-preview-img");
        if (src) { var pre = new Image(); pre.src = src; }
      });
      /* Mặc định khi mở menu: preview của mục đầu tiên */
      if (links.length) setMegaPreview(prefix, links[0].getAttribute("data-preview-img"), links[0].getAttribute("data-preview-caption"), links[0].getAttribute("href"));
    }
    function renderCatalogMenus(){
      var mc = document.getElementById("mega-cats");
      if (mc) {
        mc.innerHTML = CATEGORIES.map(function(c){
          var rep = PRODUCTS.filter(function(p){ return p.categories.indexOf(c) >= 0 && p.images && p.images[0]; })[0];
          var img = rep ? rep.images[0] : "assets/hero-main.jpg";
          return '<li><a href="#/shop?cat=' + encodeURIComponent(c) + '" data-preview-img="' + esc(img) + '" data-preview-caption="' + esc(c) + '">' + esc(c) + '</a></li>';
        }).join("");
        bindMegaPreview(mc, "mega-cat-preview");
      }
      var mcol = document.getElementById("mega-cols");
      if (mcol) {
        var newest = PRODUCTS.slice().sort(function(x,y){ return (y.created||0)-(x.created||0) || y.id-x.id; })
          .filter(function(p){ return p.images && p.images[0]; })[0];
        var newImg = newest ? newest.images[0] : "assets/col-timeless.jpg";
        mcol.innerHTML = '<li><a href="#/shop?collection=new" data-preview-img="' + esc(newImg) + '" data-preview-caption="Hàng Mới">Hàng Mới</a></li>' + COLLECTIONS.map(function(c){
          return '<li><a href="#/shop?collection=' + encodeURIComponent(c.key) + '" data-preview-img="' + esc(c.img) + '" data-preview-caption="' + esc(c.vi) + '">' + esc(c.vi) + '</a></li>';
        }).join("");
        bindMegaPreview(mcol, "mega-col-preview");
      }
    }
    function closeOtherMegas(except){
      document.querySelectorAll(".mega.open").forEach(function(m){
        if (m === except) return;
        m.classList.remove("open"); m.setAttribute("aria-hidden","true");
      });
      [["nav-clothing","mega"],["nav-collections","mega-collections"]].forEach(function(pair){
        if (pair[1] === (except && except.id)) return;
        var b = document.getElementById(pair[0]); if (b) b.setAttribute("aria-expanded","false");
      });
    }
    function bindMega(btnId, megaId, dest){
      var btn = document.getElementById(btnId), panel = document.getElementById(megaId), timer = null;
      if (!btn || !panel) return;
      function show(){ clearTimeout(timer); closeOtherMegas(panel); panel.classList.add("open"); panel.setAttribute("aria-hidden","false"); btn.setAttribute("aria-expanded","true"); }
      function hide(){ timer = setTimeout(function(){ panel.classList.remove("open"); panel.setAttribute("aria-hidden","true"); btn.setAttribute("aria-expanded","false"); }, 180); }
      function hideNow(){ clearTimeout(timer); panel.classList.remove("open"); panel.setAttribute("aria-hidden","true"); btn.setAttribute("aria-expanded","false"); }
      btn.addEventListener("mouseenter", show); btn.addEventListener("mouseleave", hide);
      btn.addEventListener("click", function(){ navigateTo(dest); });
      panel.addEventListener("mouseenter", show); panel.addEventListener("mouseleave", hide);
      panel.querySelectorAll("a").forEach(function(a){ a.addEventListener("click", hideNow); });
      btn.addEventListener("keydown", function(e){ if (e.key === "Escape") hideNow(); });
      panel.addEventListener("focusout", function(e){ if (!panel.contains(e.relatedTarget) && e.relatedTarget !== btn) hide(); });
    }
    bindMega("nav-clothing", "mega", "#/shop");
    bindMega("nav-collections", "mega-collections", "#/collections");
    /* ================= CART / WISHLIST CORE ================= */
    function cartCount(){ return state.cart.reduce(function(a,i){ return a + i.qty; }, 0); }
    function cartSubtotal(){ return state.cart.reduce(function(a,i){ return a + cartLinePrice(i) * i.qty; }, 0); }
    function syncBadges(){
      var cc = document.getElementById("cart-count"), wc = document.getElementById("wish-count");
      cc.textContent = cartCount(); cc.hidden = cartCount() === 0;
      wc.textContent = state.wishlist.length; wc.hidden = state.wishlist.length === 0;
    }
    function inWishlist(id){ return state.wishlist.indexOf(id) >= 0; }
    var wishPending = {};
    /* Bấm tim: phản hồi ngay (optimistic), gọi Wishlist API, lỗi thì rollback
       về trạng thái trước + thông báo — không giả lập thành công. */
    function toggleWishlist(id, ev){
      if (ev) { ev.stopPropagation(); ev.preventDefault(); }
      if (wishPending[id]) return Promise.resolve(false);
      var was = inWishlist(id);
      var prevItem = state.wishlistItems[id];
      if (was) { state.wishlist.splice(state.wishlist.indexOf(id), 1); delete state.wishlistItems[id]; }
      else state.wishlist.push(id);
      refreshWishUI();
      wishPending[id] = true;
      var call = was ? WishlistService.remove(id) : WishlistService.add(id);
      return call.then(function(){
        delete wishPending[id];
        toast(was ? "Đã xoá khỏi danh sách yêu thích" : "Đã thêm vào danh sách yêu thích");
        refreshWishUI();
        return true;
      }).catch(function(err){
        delete wishPending[id];
        if (was) { state.wishlist.push(id); if (prevItem) state.wishlistItems[id] = prevItem; }
        else { var i = state.wishlist.indexOf(id); if (i >= 0) state.wishlist.splice(i, 1); }
        refreshWishUI();
        toast(err.message || "Chưa cập nhật được danh sách yêu thích, vui lòng thử lại");
        return false;
      });
    }
    /* Thêm vào giỏ qua Cart API; trả Promise<boolean> cho caller chờ kết quả thật. */
    function addToCart(productId, color, size, qty){
      if (!size) return Promise.resolve(false);
      var p = byId(productId); if (!p) return Promise.resolve(false);
      var v = variantOf(p, color, size);
      if (!v) { toast("Biến thể màu " + color + " · size " + size + " không có sẵn"); return Promise.resolve(false); }
      if (v.stock <= 0) { toast("Size " + size + " màu " + color + " hiện đã hết hàng"); return Promise.resolve(false); }
      return CartService.add(v.id, qty).then(function(){
        syncBadges(); renderCartDrawer();
        return true;
      }).catch(function(err){
        toast(err.message || "Chưa thêm được vào giỏ hàng, vui lòng thử lại");
        return false;
      });
    }
    function heartSVG(){ return '<svg viewBox="0 0 24 24"><path d="M12 20.7C6.4 17 3 13.6 3 9.9 3 7.2 5 5 7.6 5c1.7 0 3.4.9 4.4 2.4C13 5.9 14.7 5 16.4 5 19 5 21 7.2 21 9.9c0 3.7-3.4 7.1-9 10.8Z"/></svg>'; }
    function badgeHTML(p, inline){
      var b = [];
      if (p.isNew) b.push('<span class="badge">New</span>');
      if (p.compareAt) b.push('<span class="badge sale">-' + discountPct(p) + '%</span>');
      if (p.badge === "best") b.push('<span class="badge">Best Seller</span>');
      if (!b.length) return "";
      return '<span class="badges' + (inline ? " inline" : "") + '">' + b.join("") + '</span>';
    }
    function priceHTML(p){
      var h = '<div class="price">' + fmt(p.price);
      if (p.compareAt) h += "<s>" + fmt(p.compareAt) + "</s>" + '<span class="off">-' + discountPct(p) + "%</span>";
      return h + "</div>";
    }
    function cardHTML(p){
      var noHoverSwap = window.matchMedia && window.matchMedia("(hover: none)").matches;
      var dots = p.colors.map(function(c){ return '<button type="button" data-dot="' + p.id + '" data-color="' + esc(c.name) + '" aria-label="Xem ' + esc(p.name) + ' màu ' + esc(c.name) + '" title="' + esc(c.name) + '"><i style="background:' + c.hex + '"></i></button>'; }).join("");
      /* Trạng thái tồn suy ra từ dữ liệu size thật: hết hàng toàn bộ / chỉ còn một size có hàng */
      var inStockSizes = p.sizes.filter(function(s){ return s.stock > 0; });
      var totalStock = p.sizes.reduce(function(a, s){ return a + s.stock; }, 0);
      var stockLine = totalStock === 0
        ? '<p class="card-stock out">Hết hàng</p>'
        : (inStockSizes.length === 1 ? '<p class="card-stock">Chỉ còn size ' + inStockSizes[0].label + '</p>' : "");
      return '<article class="card">' +
        '<div class="card-media">' +
          '<a class="card-link" href="#/product/' + p.id + '" aria-label="Xem ' + esc(p.name) + '">' +
          '<img class="main" src="' + p.images[0] + '" alt="' + esc(p.name) + ' — ' + esc(p.category) + ', ' + esc(p.mat || "") + '" width="600" height="800" loading="lazy" decoding="async" />' +
          (p.images[1] && !noHoverSwap ? '<img class="alt" src="' + p.images[1] + '" alt="" width="600" height="800" loading="lazy" decoding="async" />' : "") +
          '</a>' +
          (totalStock === 0 ? '<span class="soldout-veil">Hết hàng</span>' : "") +
          badgeHTML(p) +
          '<button type="button" class="wish-btn' + (inWishlist(p.id) ? " active" : "") + '" data-wish="' + p.id + '" aria-pressed="' + inWishlist(p.id) + '" aria-label="Yêu thích ' + esc(p.name) + '">' + heartSVG() + '</button>' +
          '<button type="button" class="qv-btn" data-qv="' + p.id + '">Xem Nhanh</button>' +
        '</div>' +
        '<div class="card-info"><h3><a href="#/product/' + p.id + '">' + esc(p.name) + '</a></h3>' +
        '<div class="card-cat">' + esc(p.category) + '</div>' +
        (p.mat ? '<p class="card-meta">' + esc(p.mat) + '</p>' : "") + priceHTML(p) + stockLine +
        '<div class="dots">' + dots + '</div></div></article>';
    }
    function bindCards(scope){
      scope.querySelectorAll("[data-wish]").forEach(function(b){ b.addEventListener("click", function(e){ toggleWishlist(+b.getAttribute("data-wish"), e); }); });
      scope.querySelectorAll("[data-qv]").forEach(function(b){ b.addEventListener("click", function(e){ e.stopPropagation(); openQuickView(+b.getAttribute("data-qv")); }); });
      scope.querySelectorAll("[data-dot]").forEach(function(b){ b.addEventListener("click", function(){
        goToProduct(+b.getAttribute("data-dot"), b.getAttribute("data-color"), null);
      }); });
    }
    /* ================= CART DRAWER ================= */
    function refCode(p, i){ return (i && i.sku) || p.sku || ""; }
    /* Dòng giỏ có vấn đề tồn kho mẫu: size đã hết hàng hoặc số lượng vượt tồn hiện có.
       Các dòng này bị chặn ở mọi nút thanh toán cho tới khi khách sửa size/số lượng hoặc xoá. */
    function cartIssues(){
      var out = [];
      state.cart.forEach(function(i, idx){
        if (i.issue) { var p = byId(i.productId); out.push({ idx:idx, name:p ? p.name : "Sản phẩm", msg:i.issue }); }
      });
      return out;
    }
    function cartItemHTML(i, idx, compact){
      var p = byId(i.productId); if (!p) return "";
      var stock = (i.stock !== undefined && i.stock !== null) ? i.stock : stockOf(p, i.size, i.color);
      var warn = "";
      if (stock <= 0) warn = '<p class="stock-warn" role="alert">Size ' + esc(i.size) + ' đã hết hàng — vui lòng chọn size khác hoặc xoá khỏi giỏ.</p>';
      else if (i.qty > stock) warn = '<p class="stock-warn" role="alert">Chỉ còn ' + stock + ' sản phẩm ở size ' + esc(i.size) + ' — vui lòng giảm số lượng.</p>';
      else if (stock <= 3) warn = '<p class="stock-note">Size ' + esc(i.size) + ' chỉ còn ' + stock + ' sản phẩm.</p>';
      var variant = "";
      if (!compact){
        var colorOpts = p.colors.map(function(c){ return '<option value="' + esc(c.name) + '"' + (c.name === i.color ? " selected" : "") + '>' + esc(c.name) + '</option>'; }).join("");
        var sizeOpts = p.sizes.map(function(s){ var st = stockOf(p, s.label, i.color); return '<option value="' + s.label + '"' + (s.label === i.size ? " selected" : "") + (st === 0 ? " disabled" : "") + '>Size ' + s.label + (st === 0 ? " (hết hàng)" : "") + '</option>'; }).join("");
        variant = '<div class="variant-row"><select data-vcolor="' + idx + '" aria-label="Đổi màu ' + esc(p.name) + '">' + colorOpts + '</select>' +
          '<select data-vsize="' + idx + '" aria-label="Đổi size ' + esc(p.name) + '">' + sizeOpts + '</select></div>';
      }
      return '<div class="cart-item"><a href="#/product/' + p.id + '" aria-label="Xem ' + esc(p.name) + '"><img src="' + p.images[0] + '" alt="' + esc(p.name) + '" width="84" height="106" loading="lazy" decoding="async" /></a>' +
        '<div><h4><a href="#/product/' + p.id + '">' + esc(p.name) + '</a></h4>' +
        '<div class="meta">Màu: ' + esc(i.color) + ' · Size: ' + esc(i.size) + ' · SKU: ' + esc(refCode(p, i)) + '</div>' +
         '<div class="unit-price">Đơn giá: ' + fmt(cartLinePrice(i)) + (i.compareAt ? ' <s>' + fmt(i.compareAt) + '</s>' : "") + '</div>' + variant + warn +
        '<div class="row2"><div class="qty sm"><button type="button" data-dec="' + idx + '" aria-label="Giảm số lượng ' + esc(p.name) + '">−</button><span aria-live="polite">' + i.qty + '</span><button type="button" data-inc="' + idx + '" aria-label="Tăng số lượng ' + esc(p.name) + '">+</button></div>' +
        '<span class="line-total"><small>Thành tiền</small>' + fmt(cartLinePrice(i) * i.qty) + '</span></div>' +
        '<div class="cart-item-actions"><button type="button" class="rm-btn" data-rm="' + idx + '">Xoá</button>' +
        (compact ? "" : '<button type="button" class="wishmove-btn" data-wishmove="' + idx + '">Chuyển sang yêu thích</button>') + '</div></div></div>';
    }
    function bindCartItems(scope){
      function busy(on){ scope.querySelectorAll("button,select").forEach(function(el){ el.disabled = !!on; }); }
      function run(promise, after){
        busy(true);
        return promise.then(function(){
          syncBadges(); refreshCartUI();
          if (after) after();
        }).catch(function(err){
          toast(err.message || "Chưa cập nhật được giỏ hàng, vui lòng thử lại");
          return CartService.load().then(function(){ syncBadges(); refreshCartUI(); }).catch(function(){ refreshCartUI(); });
        });
      }
      scope.querySelectorAll("[data-inc]").forEach(function(b){ b.addEventListener("click", function(){
        var it = state.cart[+b.getAttribute("data-inc")]; if (!it) return;
        if (it.qty >= it.stock) { toast("Size " + it.size + " chỉ còn " + it.stock + " sản phẩm"); return; }
        run(CartService.update(it.itemId, { quantity:it.qty + 1 }));
      }); });
      scope.querySelectorAll("[data-dec]").forEach(function(b){ b.addEventListener("click", function(){
        var it = state.cart[+b.getAttribute("data-dec")]; if (!it) return;
        if (it.qty <= 1) run(CartService.remove(it.itemId));
        else run(CartService.update(it.itemId, { quantity:it.qty - 1 }));
      }); });
      scope.querySelectorAll("[data-rm]").forEach(function(b){ b.addEventListener("click", function(){
        var it = state.cart[+b.getAttribute("data-rm")]; if (!it) return;
        var removed = { variantId:it.variantId, qty:it.qty };
        run(CartService.remove(it.itemId), function(){
          toastUndo("Đã xoá sản phẩm khỏi giỏ hàng", function(){
            run(CartService.add(removed.variantId, removed.qty));
          });
        });
      }); });
      scope.querySelectorAll("[data-wishmove]").forEach(function(b){ b.addEventListener("click", function(){
        var it = state.cart[+b.getAttribute("data-wishmove")]; if (!it) return;
        var wasWished = inWishlist(it.productId);
        var removed = { variantId:it.variantId, qty:it.qty, productId:it.productId };
        var wishReady = wasWished ? Promise.resolve() : WishlistService.add(it.productId);
        busy(true);
        wishReady.then(function(){
          refreshWishUI();
          run(CartService.remove(it.itemId), function(){
            toastUndo("Đã chuyển sản phẩm sang danh sách yêu thích", function(){
              var undoWish = wasWished ? Promise.resolve() : WishlistService.remove(removed.productId).catch(function(){});
              undoWish.then(function(){
                refreshWishUI();
                run(CartService.add(removed.variantId, removed.qty));
              });
            });
          });
        }).catch(function(err){
          busy(false);
          toast(err.message || "Chưa chuyển được sang danh sách yêu thích, vui lòng thử lại");
        });
      }); });
      scope.querySelectorAll("[data-vcolor],[data-vsize]").forEach(function(sel){ sel.addEventListener("change", function(){
        var isColor = sel.hasAttribute("data-vcolor");
        var idx = +(sel.getAttribute("data-vcolor") || sel.getAttribute("data-vsize"));
        var it = state.cart[idx]; if (!it) return;
        var prod = byId(it.productId);
        var nextColor = isColor ? sel.value : it.color;
        var nextSize = isColor ? it.size : sel.value;
        var nv = prod && variantOf(prod, nextColor, nextSize);
        if (!nv) {
          var av = (it.availableVariants || []).filter(function(x){ return x.color === nextColor && x.size === nextSize; })[0];
          if (av) nv = { id:av.id, stock:av.quantity_available };
        }
        if (!nv || nv.stock <= 0) { toast("Biến thể màu " + nextColor + " · size " + nextSize + " hiện không có hàng"); refreshCartUI(); return; }
        run(CartService.update(it.itemId, { product_variant_id:nv.id }), function(){
          toast("Đã cập nhật biến thể trong giỏ hàng");
        });
      }); });
    }
    function refreshCartUI(){ renderCartDrawer(); if (currentRoute.name === "cart" || currentRoute.name === "checkout") render(); }
    /* Mã giảm giá trong cart drawer: cùng một state.promo + persist() với trang giỏ và checkout —
       áp/gỡ ở bất kỳ đâu đều đồng bộ, giữ qua reload và tính lại qua totals() như các nơi khác. */
    function drawerPromoHTML(t){
      if (state.promo){
        return '<div class="drawer-promo"><div class="promo-row"><input id="dc-promo-in" value="' + esc(state.promo.code) + '" readonly aria-label="Mã giảm giá đang áp dụng" />' +
          '<button type="button" class="btn sm ghost" id="dc-promo-remove" aria-label="Gỡ mã giảm giá ' + esc(state.promo.code) + '">Gỡ</button></div></div>';
      }
      return '<div class="drawer-promo"><div class="promo-row"><input id="dc-promo-in" data-no-autofocus placeholder="Nhập mã giảm giá" aria-label="Nhập mã giảm giá" autocomplete="off" autocapitalize="characters" />' +
        '<button type="button" class="btn sm ghost" id="dc-promo-btn">Áp Dụng</button></div></div>';
    }
    /* Logic áp mã giảm giá DÙNG CHUNG cho cart drawer, trang giỏ và checkout (trước đây
       mỗi nơi giữ một bản sao): validate ô nhập + cập nhật state.promo + persist + toast.
       Trả về true khi áp thành công; việc vẽ lại UI sau khi áp do từng nơi tự xử lý
       (drawer: refreshCartUI + focus nút Gỡ; trang giỏ/checkout: render lại qua done()).
       Mã sai: toast ngắn + viền lỗi trên ô nhập, không đụng vào state/tổng tiền hiện tại. */
    function attemptApplyPromo(input){
      function markErr(){ input.classList.add("invalid"); input.setAttribute("aria-invalid", "true"); }
      var v = input.value.trim().toUpperCase();
      if (!v){ markErr(); toast("Vui lòng nhập mã giảm giá"); input.focus(); return Promise.resolve(false); }
      return CartService.applyCoupon(v).then(function(){
        toast("Đã áp dụng mã giảm giá " + v);
        return true;
      }).catch(function(err){
        markErr(); toast(err.message || "Mã giảm giá không hợp lệ"); input.focus(); input.select();
        return false;
      });
    }
    function bindDrawerPromo(){
      var rm = document.getElementById("dc-promo-remove");
      if (rm){ rm.addEventListener("click", function(){
        CartService.removeCoupon().then(function(){
          toast("Đã gỡ mã giảm giá"); syncBadges(); refreshCartUI();
          var inp = document.getElementById("dc-promo-in"); if (inp) inp.focus();
        }).catch(function(err){ toast(err.message || "Chưa gỡ được mã giảm giá"); });
      }); return; }
      var btn = document.getElementById("dc-promo-btn"); if (!btn) return;
      var input = document.getElementById("dc-promo-in");
      function applyPromo(){
        btn.disabled = true;
        attemptApplyPromo(input).then(function(ok){
          btn.disabled = false;
          if (!ok) return;
          syncBadges(); refreshCartUI();
          var r = document.getElementById("dc-promo-remove"); if (r) r.focus();
        });
      }
      btn.addEventListener("click", applyPromo);
      input.addEventListener("keydown", function(e){ if (e.key === "Enter"){ e.preventDefault(); applyPromo(); } });
      input.addEventListener("input", function(){ input.classList.remove("invalid"); input.removeAttribute("aria-invalid"); });
    }
    function renderCartDrawer(){
      var body = document.getElementById("cart-drawer-body"), foot = document.getElementById("cart-drawer-foot");
      if (state.cartStatus === "error"){
        body.innerHTML = '<div class="empty" style="border:none;padding:48px 8px" role="alert"><h3>Chưa tải được giỏ hàng</h3><p>Giỏ hàng trên hệ thống chưa tải được. Vui lòng kiểm tra kết nối rồi thử lại.</p><button type="button" class="btn" id="dc-retry">Thử Lại</button></div>';
        foot.innerHTML = "";
        var rb = document.getElementById("dc-retry");
        if (rb) rb.addEventListener("click", function(){
          state.cartStatus = "loading"; renderCartDrawer();
          CartService.load().then(function(){ syncBadges(); renderCartDrawer(); if (currentRoute.name === "cart" || currentRoute.name === "checkout") render(); })
            .catch(function(){ state.cartStatus = "error"; renderCartDrawer(); });
        });
        return;
      }
      document.getElementById("cart-drawer-count").textContent = cartCount() ? "(" + cartCount() + " sản phẩm)" : "";
      if (!state.cart.length){
        body.innerHTML = '<div class="empty" style="border:none;padding:48px 8px"><h3>Giỏ hàng trống</h3><p>Khám phá những thiết kế mới nhất của VELNORA DAILY.</p><button type="button" class="btn" id="dc-shop">Tiếp Tục Mua Sắm</button></div>';
        foot.innerHTML = "";
        var b = document.getElementById("dc-shop"); if (b) b.addEventListener("click", function(){ navigateTo("#/shop"); });
        return;
      }
      body.innerHTML = state.cart.map(function(i, idx){ return cartItemHTML(i, idx, true); }).join("");
      bindCartItems(body);
      var t = totals("standard"), issues = cartIssues();
      var effSub = t.sub - t.disc, remain = FREE_SHIP - effSub;
      var shipMsg = remain > 0 ? "Còn <b>" + fmt(remain) + "</b> nữa để được miễn phí vận chuyển (giao tiêu chuẩn)" : "Bạn đã được <b>miễn phí vận chuyển</b> cho giao tiêu chuẩn";
      foot.innerHTML =
        (issues.length ? '<p class="stock-warn" role="alert" style="margin:0 0 10px">Có ' + issues.length + ' sản phẩm cần kiểm tra lại tồn kho trước khi thanh toán — mở Xem Giỏ Hàng để sửa size hoặc số lượng.</p>' : "") +
        drawerPromoHTML(t) +
        '<p style="font-size:14px;color:var(--muted)">' + shipMsg + '</p>' +
        '<div class="ship-bar"><i style="width:' + Math.min(100, effSub / FREE_SHIP * 100) + '%"></i></div>' +
        '<div class="sum-row" style="margin-top:12px"><span>Tạm tính</span><span>' + fmt(t.sub) + '</span></div>' +
        (t.disc ? '<div class="sum-row"><span>Giảm giá (' + esc(state.promo.code) + ')</span><span>−' + fmt(t.disc) + '</span></div>' : "") +
        (state.promo && !state.promo.valid ? '<p class="stock-warn" role="alert" style="margin:6px 0">' + esc(state.promo.message || "Mã giảm giá không còn hiệu lực") + '</p>' : "") +
        (state.promo && !state.promo.valid ? '<p class="stock-warn" role="alert" style="margin:6px 0">' + esc(state.promo.message || "Mã giảm giá không còn hiệu lực") + '</p>' : "") +
        '<div class="sum-row"><span>Phí vận chuyển (dự kiến)</span><span>' + (t.ship === 0 ? "Miễn phí" : fmt(t.ship)) + '</span></div>' +
        '<div class="sum-row total"><span>Tổng cộng</span><span>' + fmt(t.total) + '</span></div>' +
        '<button type="button" class="btn block" id="dc-checkout"' + (issues.length ? " disabled" : "") + '>Tiến Hành Thanh Toán</button>' +
        '<button type="button" class="btn ghost block" id="dc-view" style="margin-top:10px">Xem Giỏ Hàng</button>' +
        '<p style="font-size:12px;color:var(--muted);margin-top:10px;text-align:center">Phí giao dự kiến ' + fmt(SHIP_FEE) + ' · Miễn phí từ ' + fmt(FREE_SHIP) + ' — mức dự kiến, xác nhận chính thức khi đặt hàng.</p>';
      var dcBtn = document.getElementById("dc-checkout");
      if (dcBtn && !issues.length) dcBtn.addEventListener("click", function(){ navigateTo("#/checkout"); });
      document.getElementById("dc-view").addEventListener("click", function(){ navigateTo("#/cart"); });
      bindDrawerPromo();
    }
    document.getElementById("btn-cart").addEventListener("click", function(){ renderCartDrawer(); openLayer(document.getElementById("cart-drawer")); });
    /* ================= WISHLIST DRAWER =================
       Bấm icon trái tim trên header mở drawer này (thay cho chuyển thẳng tới trang wishlist).
       Dữ liệu từ Wishlist API (state.wishlist + state.wishlistItems tươi từ server). */
    var wishSel = {}; // {productId: {color, size}} — lựa chọn tạm trong drawer, chưa phải dữ liệu lưu trữ
    function wishItemHTML(p){
      var apiItem = state.wishlistItems[p.id] || {};
      var sel = wishSel[p.id] || (wishSel[p.id] = { color:p.colors[0].name, size:null });
      var colorOpts = p.colors.map(function(c){ return '<option value="' + esc(c.name) + '"' + (c.name === sel.color ? " selected" : "") + '>' + esc(c.name) + '</option>'; }).join("");
      return '<div class="cart-item wish-item"><a href="#/product/' + p.id + '" data-wlink aria-label="Xem ' + esc(p.name) + '"><img src="' + p.images[0] + '" alt="' + esc(p.name) + '" width="84" height="106" loading="lazy" decoding="async" /></a>' +
        '<div><h4><a href="#/product/' + p.id + '" data-wlink>' + esc(p.name) + '</a></h4>' +
        '<div class="meta">' + esc(p.category) + '</div>' + priceHTML(p) +
        (apiItem.issue ? '<p class="stock-warn" role="alert">' + esc(apiItem.issue) + '</p>' : "") +
        '<div class="variant-row"><select data-wcolor="' + p.id + '" aria-label="Chọn màu ' + esc(p.name) + '">' + colorOpts + '</select></div>' +
        '<div class="size-row" data-wsizes="' + p.id + '" role="group" aria-label="Chọn size ' + esc(p.name) + '">' + sizeChipsHTML(p, sel.size, sel.color) + '</div>' +
        '<p class="field-err" data-werr="' + p.id + '" role="alert">Vui lòng chọn size trước khi thêm vào giỏ.</p>' +
        '<div class="w-actions"><button type="button" class="btn sm" data-wadd="' + p.id + '"' + (apiItem.issue ? " disabled" : "") + '>Thêm Vào Giỏ</button>' +
        '<button type="button" class="rm-btn" data-wrm="' + p.id + '">Xoá khỏi yêu thích</button></div></div></div>';
    }
    function renderWishDrawer(){
      var body = document.getElementById("wish-drawer-body"), foot = document.getElementById("wish-drawer-foot");
      if (state.wishlistStatus === "error"){
        body.innerHTML = '<div class="empty" style="border:none;padding:48px 8px" role="alert"><h3>Chưa tải được danh sách yêu thích</h3><p>Danh sách yêu thích trên hệ thống chưa tải được. Vui lòng kiểm tra kết nối rồi thử lại.</p><button type="button" class="btn" id="dw-retry">Thử Lại</button></div>';
        foot.innerHTML = "";
        var rb = document.getElementById("dw-retry");
        if (rb) rb.addEventListener("click", function(){
          state.wishlistStatus = "loading"; renderWishDrawer();
          WishlistService.load().then(function(){ refreshWishUI(); })
            .catch(function(){ state.wishlistStatus = "error"; renderWishDrawer(); });
        });
        return;
      }
      if (state.wishlistStatus === "loading"){
        body.innerHTML = '<div class="empty" style="border:none;padding:48px 8px" role="status"><h3>Đang tải danh sách yêu thích…</h3></div>';
        foot.innerHTML = "";
        return;
      }
      var items = state.wishlist.map(byId).filter(Boolean);
      document.getElementById("wish-drawer-count").textContent = items.length ? "(" + items.length + " sản phẩm)" : "";
      if (!items.length){
        body.innerHTML = '<div class="empty" style="border:none;padding:48px 8px"><h3>Danh sách yêu thích trống</h3><p>Nhấn vào biểu tượng trái tim trên sản phẩm để lưu lại những thiết kế bạn yêu thích.</p><button type="button" class="btn" id="dw-shop">Tiếp Tục Mua Sắm</button></div>';
        foot.innerHTML = "";
        var b = document.getElementById("dw-shop"); if (b) b.addEventListener("click", function(){ navigateTo("#/shop"); });
        return;
      }
      body.innerHTML = items.map(wishItemHTML).join("");
      foot.innerHTML = '<a class="btn ghost block" href="#/wishlist" id="dw-all">Xem Tất Cả Sản Phẩm Yêu Thích</a>';
      document.getElementById("dw-all").addEventListener("click", closeLayers);
      body.querySelectorAll("[data-wlink]").forEach(function(a){ a.addEventListener("click", closeLayers); });
      body.querySelectorAll("[data-wcolor]").forEach(function(sel){ sel.addEventListener("change", function(){
        var id = +sel.getAttribute("data-wcolor");
        if (wishSel[id]) { wishSel[id].color = sel.value; wishSel[id].size = null; }
        renderWishDrawer();
      }); });
      body.querySelectorAll("[data-wsizes]").forEach(function(row){
        row.querySelectorAll(".size-chip").forEach(function(chip){ chip.addEventListener("click", function(){
          var id = +row.getAttribute("data-wsizes");
          if (!wishSel[id]) wishSel[id] = { color:byId(id).colors[0].name, size:null };
          wishSel[id].size = chip.getAttribute("data-size");
          row.querySelectorAll(".size-chip").forEach(function(x){ x.classList.toggle("sel", x === chip); x.setAttribute("aria-pressed", x === chip); });
          var err = body.querySelector('[data-werr="' + id + '"]'); if (err) err.classList.remove("show");
        }); });
      });
      body.querySelectorAll("[data-wrm]").forEach(function(btn){ btn.addEventListener("click", function(){
        var id = +btn.getAttribute("data-wrm");
        delete wishSel[id];
        toggleWishlist(id);
      }); });
      body.querySelectorAll("[data-wadd]").forEach(function(btn){ btn.addEventListener("click", function(){
        var id = +btn.getAttribute("data-wadd"), sel = wishSel[id];
        if (!sel || !sel.size) {
          var err = body.querySelector('[data-werr="' + id + '"]'); if (err) err.classList.add("show");
          toast("Vui lòng chọn size trước khi thêm vào giỏ");
          return;
        }
        addToCart(id, sel.color, sel.size, 1).then(function(ok){
          if (!ok) return;
          toast("Đã thêm vào giỏ hàng");
          closeLayers(); renderCartDrawer(); openLayer(document.getElementById("cart-drawer"));
        });
      }); });
    }
    document.getElementById("btn-wish").addEventListener("click", function(){ renderWishDrawer(); openLayer(document.getElementById("wish-drawer")); });
    /* ================= QUICK VIEW ================= */
    var qvState = { id:null, color:null, size:null };
    function sizeChipsHTML(p, sel, color){
      return p.sizes.map(function(s){
        var st = color ? stockOf(p, s.label, color) : s.stock;
        return '<button type="button" class="size-chip' + (sel === s.label ? " sel" : "") + '" data-size="' + s.label + '" aria-pressed="' + (sel === s.label) + '"' + (st === 0 ? " disabled aria-label=\"Size " + s.label + " — hết hàng\"" : "") + '>' + s.label + '</button>';
      }).join("");
    }
    function colorSwatchesHTML(p, selName){
      return p.colors.map(function(c){
        return '<button type="button" class="sw' + (selName === c.name ? " sel" : "") + '" data-color="' + esc(c.name) + '" aria-pressed="' + (selName === c.name) + '" aria-label="Màu ' + esc(c.name) + '" title="' + esc(c.name) + '"><i style="background:' + c.hex + '"></i></button>';
      }).join("");
    }
    function openQuickView(id){
      var p = byId(id); if (!p) return;
      /* Panel tìm kiếm (z-index 96) nằm trên modal (z-index 95): phải đóng panel trước,
         nếu không Quick View mở ra sẽ bị panel che kín và không bấm được gì. */
      document.getElementById("search-panel").classList.remove("open");
      qvState = { id:id, color:p.colors[0].name, size:null };
      /* Ảnh/tên giữ href trỏ PDP làm dự phòng ngữ nghĩa; điều hướng thật do handler chủ động
         ở cuối openQuickView gọi goToProduct với màu/size đang chọn — không chờ hashchange. */
      document.getElementById("qv-body").innerHTML =
        '<div class="qv-grid"><a class="qv-media" id="qv-img-link" href="#/product/' + p.id + '" aria-label="Xem chi tiết ' + esc(p.name) + '"><img class="qv-img" src="' + p.images[0] + '" alt="' + esc(p.name) + '" /></a>' +
        '<div class="qv-info">' + badgeHTML(p, true) +
        '<h3 style="font-family:var(--font-primary);font-size:var(--text-product);font-weight:500;color:var(--text-strong);line-height:1.5;margin-top:10px"><a id="qv-name-link" href="#/product/' + p.id + '">' + esc(p.name) + '</a></h3>' +
        priceHTML(p) +
        '<p style="color:var(--muted);font-size:14px;margin-top:12px">' + esc(p.desc) + '</p>' +
        '<div class="opt-label">Màu sắc <span class="val" id="qv-color-name">' + esc(qvState.color) + '</span></div>' +
        '<div class="sw-row" id="qv-colors">' + colorSwatchesHTML(p, qvState.color) + '</div>' +
        '<div class="opt-label">Kích thước <button type="button" id="qv-guide">Bảng size</button></div>' +
        '<div class="size-row" id="qv-sizes">' + sizeChipsHTML(p, null, qvState.color) + '</div>' +
        '<p class="field-err" id="qv-err">Vui lòng chọn kích thước trước khi thêm vào giỏ.</p>' +
        '<div class="buy-row"><button type="button" class="btn" id="qv-add">Thêm Vào Giỏ</button>' +
        '<button type="button" class="btn" id="qv-detail">Xem Chi Tiết Sản Phẩm</button>' +
        '<button type="button" class="icon-btn pd-side-btn' + (inWishlist(p.id) ? " active" : "") + '" id="qv-wish" aria-label="Yêu thích ' + esc(p.name) + '" aria-pressed="' + inWishlist(p.id) + '">' + heartSVG().replace("<svg", '<svg style="width:21px;height:21px;stroke:currentColor;fill:' + (inWishlist(p.id) ? "currentColor" : "none") + ';stroke-width:1.4"') + '</button></div>' +
        '</div></div>';
      var body = document.getElementById("qv-body");
      function bindQvSizes(){
        body.querySelectorAll("#qv-sizes .size-chip").forEach(function(b){ b.addEventListener("click", function(){
          qvState.size = b.getAttribute("data-size");
          body.querySelectorAll("#qv-sizes .size-chip").forEach(function(x){ x.classList.toggle("sel", x === b); x.setAttribute("aria-pressed", x === b); });
          document.getElementById("qv-err").classList.remove("show");
          var v = variantOf(p, qvState.color, qvState.size);
          var pr = body.querySelector(".price");
          if (v && pr) pr.innerHTML = fmt(v.price) + (v.compareAt ? ' <s>' + fmt(v.compareAt) + '</s><span class="off">-' + Math.round((1 - v.price/v.compareAt)*100) + '%</span>' : "");
        }); });
      }
      bindQvSizes();
      body.querySelectorAll("#qv-colors .sw").forEach(function(b){ b.addEventListener("click", function(){
        qvState.color = b.getAttribute("data-color");
        qvState.size = null;
        body.querySelectorAll("#qv-colors .sw").forEach(function(x){ x.classList.toggle("sel", x === b); x.setAttribute("aria-pressed", x === b); });
        document.getElementById("qv-color-name").textContent = qvState.color;
        document.getElementById("qv-sizes").innerHTML = sizeChipsHTML(p, null, qvState.color);
        bindQvSizes();
      }); });
      document.getElementById("qv-guide").addEventListener("click", function(){ openLayer(document.getElementById("size-modal")); });
      document.getElementById("qv-wish").addEventListener("click", function(){ toggleWishlist(p.id); });
      document.getElementById("qv-add").addEventListener("click", function(){
        if (!qvState.size) { document.getElementById("qv-err").classList.add("show"); return; }
        addToCart(qvState.id, qvState.color, qvState.size, 1).then(function(ok){
          if (!ok) return;
          closeLayers(); renderCartDrawer(); openLayer(document.getElementById("cart-drawer"));
          toast("Đã thêm vào giỏ hàng");
        });
      });
      /* Điều hướng PDP chủ động qua goToProduct — hàm duy nhất cho cả ba control:
         nút XEM CHI TIẾT SẢN PHẨM (type=button), ảnh và tên sản phẩm. Handler tự
         preventDefault để trình duyệt không thực hiện điều hướng hash gốc, rồi gọi
         goToProduct đóng Quick View và render PDP trực tiếp kèm màu/size đang chọn. */
      document.getElementById("qv-detail").addEventListener("click", function(){
        goToProduct(qvState.id, qvState.color, qvState.size);
      });
      ["qv-img-link","qv-name-link"].forEach(function(elId){
        var el = document.getElementById(elId); if (!el) return;
        el.addEventListener("click", function(e){
          e.preventDefault();
          goToProduct(qvState.id, qvState.color, qvState.size);
        });
      });
      openLayer(document.getElementById("qv-modal"));
    }
    /* ================= SEARCH ================= */
    var searchPanel = document.getElementById("search-panel"), searchInput = document.getElementById("search-input");
    document.getElementById("search-chips").innerHTML = ["Trench coat","Váy lụa","Áo len","Sơ mi trắng","Linen","Chân váy xếp ly","Blazer"].map(function(k){ return '<button type="button" class="kw-chip" data-kw="' + k + '">' + k + '</button>'; }).join("");
    document.querySelectorAll("[data-kw]").forEach(function(b){ b.addEventListener("click", function(){ searchInput.value = b.getAttribute("data-kw"); runSearch(); searchInput.focus(); }); });
    var searchSeq = 0, searchTimer = null;
    function runSearch(){
      var q = searchInput.value, box = document.getElementById("search-results");
      var seq = ++searchSeq;
      if (!q.trim()) { box.innerHTML = ""; return; }
      box.innerHTML = '<p class="eyebrow" style="margin-bottom:24px" role="status">Đang tìm “' + esc(q.trim()) + '”…</p>';
      clearTimeout(searchTimer);
      searchTimer = setTimeout(function(){
        CatalogService.fetchProducts({ keyword:q.trim(), per_page:12, sort:"newest" }).then(function(r){
          if (seq !== searchSeq) return;
          if (!r.list.length) {
            var sug = PRODUCTS.filter(function(p){ return p.badge === "best" || p.isNew; }).slice(0,4);
            box.innerHTML = '<div class="empty"><h3>Không tìm thấy kết quả</h3><p>Không có sản phẩm nào khớp với “' + esc(q) + '”. Bạn có thể thử từ khoá không dấu (ví dụ “vay lua”, “ao len”) hoặc xem các thiết kế được yêu thích dưới đây.</p></div>' +
              '<p class="eyebrow" style="margin:28px 0 20px">Gợi ý cho bạn</p><div class="pgrid cols4">' + sug.map(cardHTML).join("") + '</div>';
            bindCards(box); return;
          }
          box.innerHTML = '<p class="eyebrow" style="margin-bottom:24px">' + (r.meta.total != null ? r.meta.total : r.list.length) + ' kết quả cho “' + esc(q) + '”</p><div class="pgrid cols4">' + r.list.map(cardHTML).join("") + '</div>';
          bindCards(box);
        }).catch(function(){
          if (seq !== searchSeq) return;
          box.innerHTML = '<div class="empty" role="alert"><h3>Chưa tìm được sản phẩm</h3><p>Hệ thống sản phẩm chưa phản hồi. Vui lòng thử lại sau ít phút.</p></div>';
        });
      }, 300);
    }
    searchInput.addEventListener("input", runSearch);
    document.getElementById("search-form").addEventListener("submit", function(e){
      e.preventDefault();
      var q = searchInput.value.trim(); if (!q) return;
      navigateTo("#/search?q=" + encodeURIComponent(q));
    });
    document.getElementById("btn-search").addEventListener("click", function(){
      document.getElementById("search-results").innerHTML = '<p class="eyebrow" style="margin-bottom:24px">Gợi ý cho bạn</p><div class="pgrid cols4">' + PRODUCTS.filter(function(p){ return p.badge === "best"; }).map(cardHTML).join("") + '</div>';
      bindCards(document.getElementById("search-results"));
      openLayer(searchPanel);
    });
    document.getElementById("search-x").addEventListener("click", closeLayers);
    /* ================= AUTHENTICATION — #/login · #/register · #/forgot-password · #/reset-password =================
       Bốn trang xác thực ĐỘC LẬP, tách hoàn toàn khỏi Customer Account Center
       (#/account): không modal, không tab, không nhúng form xác thực vào trang
       tài khoản. Nối Auth API thật (Sanctum Bearer token):
       - Token lưu localStorage (key velnora_daily_auth_token) theo kiến trúc
         hiện tại của storefront. GIỚI HẠN: localStorage đọc được bởi mọi
         script chạy trên trang (rủi ro XSS) — xem docs/api/auth-customer-module.md.
         Không lưu mật khẩu ở bất cứ đâu.
       - Boot: khôi phục phiên qua GET /auth/me; token hỏng/hết hạn/tài khoản
         bị khoá (401/403) -> xoá token, quay về guest. Lỗi mạng tạm thời giữ
         token để lần tải sau thử lại, giao diện tạm coi như guest.
       - Đăng nhập/đăng ký gửi kèm guest_token để server gộp giỏ guest; sau
         merge xoá guest token và tải lại giỏ tài khoản.
       - authReturnTo/authFlash chỉ sống trong bộ nhớ phiên trang. */
    var AUTH = { loggedIn:false, user:null, ready:false };
    var authReturnTo = null;
    var authFlash = "";
    var accountCache = { overview:null, addresses:null, defaultAddress:null };
    function isAuthed(){ return !!(AUTH.loggedIn && AUTH.user); }
    function resetAccountCache(){ accountCache = { overview:null, addresses:null, defaultAddress:null }; }
    var AuthService = {
      token: function(){ return StorageService.get(STORAGE_KEYS.authToken, ""); },
      setSession: function(data){
        if (data && data.token) StorageService.set(STORAGE_KEYS.authToken, data.token);
        AUTH.user = (data && data.user) || AUTH.user;
        AUTH.loggedIn = !!AUTH.user;
        AUTH.ready = true;
        resetAccountCache();
      },
      clearSession: function(){
        StorageService.remove(STORAGE_KEYS.authToken);
        AUTH.loggedIn = false; AUTH.user = null; AUTH.ready = true;
        resetAccountCache();
      },
      restore: function(){
        if (!AuthService.token()) { AUTH.ready = true; return Promise.resolve(false); }
        return apiFetch(API_CONFIG.endpoints.auth + "/me").then(function(body){
          AUTH.user = body.data; AUTH.loggedIn = true; AUTH.ready = true;
          return true;
        }).catch(function(err){
          AUTH.ready = true;
          if (err && (err.status === 401 || err.status === 403)) AuthService.clearSession();
          return false;
        });
      },
      /* Sau login/register: lưu phiên, bỏ guest token đã merge, đồng bộ giỏ + wishlist */
      afterAuth: function(data){
        AuthService.setSession(data);
        StorageService.remove(STORAGE_KEYS.guestToken);
        var cartReady = (data && data.cart)
          ? (applyCartData(data.cart), Promise.resolve(data.cart))
          : CartService.load().catch(function(){ return null; });
        var wishReady = (data && data.wishlist)
          ? (applyWishlistData(data.wishlist), Promise.resolve(data.wishlist))
          : WishlistService.load().catch(function(){ state.wishlistStatus = "error"; return null; });
        return Promise.all([cartReady, wishReady]).then(function(){ refreshWishUI(); renderCartDrawer(); });
      },
      login: function(payload){
        return apiFetch(API_CONFIG.endpoints.auth + "/login", null, { method:"POST", body:payload, noAuth:true })
          .then(function(body){ return AuthService.afterAuth(body.data).then(function(){ return body; }); });
      },
      register: function(payload){
        return apiFetch(API_CONFIG.endpoints.auth + "/register", null, { method:"POST", body:payload, noAuth:true })
          .then(function(body){ return AuthService.afterAuth(body.data).then(function(){ return body; }); });
      },
      forgotPassword: function(email){
        return apiFetch(API_CONFIG.endpoints.auth + "/forgot-password", null,
          { method:"POST", body:{ email:email }, noAuth:true });
      },
      resetPassword: function(payload){
        return apiFetch(API_CONFIG.endpoints.auth + "/reset-password", null,
          { method:"POST", body:payload, noAuth:true });
      },
      changePassword: function(payload){
        return apiFetch(API_CONFIG.endpoints.auth + "/change-password", null, { method:"POST", body:payload });
      },
      /* Đăng xuất: thu hồi token ở server (kể cả khi lỗi mạng vẫn xoá phiên
         cục bộ), xoá dữ liệu tài khoản khỏi UI, giỏ quay về guest mới. */
      logout: function(){
        var done = function(){
          AuthService.clearSession();
          StorageService.remove(STORAGE_KEYS.guestToken);
          authReturnTo = null; authFlash = "";
          return CartService.load().catch(function(){ state.cart = []; state.cartTotals = null; state.promo = null; })
            .then(function(){ return WishlistService.load().catch(function(){ state.wishlist = []; state.wishlistItems = {}; state.wishlistStatus = "error"; }); })
            .then(function(){ refreshWishUI(); renderCartDrawer(); });
        };
        if (!AuthService.token()) return done();
        return apiFetch(API_CONFIG.endpoints.auth + "/logout", null, { method:"POST" })
          .then(done, done);
      }
    };
    /* Lỗi 401/403 khi đang dùng dữ liệu tài khoản: phiên đã hết -> về login */
    function handleAccountAuthError(err, returnTo){
      if (err && (err.status === 401 || err.status === 403)) {
        AuthService.clearSession();
        StorageService.remove(STORAGE_KEYS.guestToken);
        state.wishlist = []; state.wishlistItems = {}; state.wishlistStatus = "loading";
        CartService.load().then(function(){ return WishlistService.load(); })
          .then(function(){ refreshWishUI(); renderCartDrawer(); })
          .catch(function(){ state.wishlistStatus = "error"; refreshWishUI(); });
        goToAuthPage("login", returnTo || "#/account",
          "Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.");
        return true;
      }
      return false;
    }
    function goToAuthPage(mode, returnTo, flash){
      if (returnTo) authReturnTo = returnTo;
      if (flash) authFlash = flash;
      navigateTo("#/" + mode);
    }
    function doLogout(){
      var btn = document.getElementById("acct-logout");
      if (btn) btn.disabled = true;
      AuthService.logout().then(function(){
        navigateTo("#/");
        toast("Bạn đã đăng xuất.");
      });
    }
    /* Icon người trên header: đã đăng nhập → #/account; chưa đăng nhập → #/login
       (ghi nhớ đích quay lại là trang tài khoản sau khi đăng nhập thật). */
    document.getElementById("btn-account").addEventListener("click", function(){
      if (isAuthed()) navigateTo("#/account");
      else goToAuthPage("login", "#/account");
    });
    function viewAuth(mode, params){
      params = params || {};
      if (["register","forgot","reset"].indexOf(mode) < 0) mode = "login";
      var flash = authFlash; authFlash = "";
      var eyeSVG = '<svg viewBox="0 0 24 24"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
      var eyeOffSVG = '<svg viewBox="0 0 24 24"><path d="M4 4l16 16M9.9 5.9A9.4 9.4 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17.6 17.6 0 0 1-3.3 3.9M6.1 8A16.9 16.9 0 0 0 2.5 12S6 18.5 12 18.5c1.2 0 2.3-.3 3.3-.7"/></svg>';
      function pwField(id, label, ac, hint){
        return '<div class="field"><label for="' + id + '">' + label + '</label><div class="pw-wrap">' +
          '<input id="' + id + '" type="password" autocomplete="' + ac + '" placeholder="••••••••" aria-describedby="' + id + '-err" />' +
          '<button type="button" class="pw-toggle" data-pwt="' + id + '" aria-label="Hiện mật khẩu" aria-pressed="false">' + eyeSVG + '</button></div>' +
          '<span class="err" id="' + id + '-err" role="alert"></span>' + (hint ? '<p class="auth-hint">' + hint + '</p>' : "") + '</div>';
      }
      function txtField(id, label, type, ac, ph, value){
        return '<div class="field"><label for="' + id + '">' + label + '</label>' +
          '<input id="' + id + '" type="' + type + '" autocomplete="' + ac + '" placeholder="' + ph + '" value="' + esc(value || "") + '" aria-describedby="' + id + '-err" />' +
          '<span class="err" id="' + id + '-err" role="alert"></span></div>';
      }
      var title, sub, fields, submitLabel, foot;
      if (mode === "register"){
        title = "Đăng Ký";
        sub = "Tạo tài khoản để theo dõi đơn hàng, lưu địa chỉ giao hàng và quản lý thông tin của bạn tại VELNORA DAILY.";
        fields = txtField("au-name", "Họ và tên", "text", "name", "Họ tên của bạn") +
          txtField("au-email", "Email", "email", "email", "ban@example.com") +
          txtField("au-phone", "Số điện thoại", "tel", "tel", "Ví dụ: 0901234567") +
          pwField("au-pass", "Mật khẩu", "new-password", "Ít nhất 8 ký tự, gồm cả chữ và số.") +
          pwField("au-pass2", "Xác nhận mật khẩu", "new-password", "") +
          '<div class="field" id="au-terms-field"><label class="auth-check"><input type="checkbox" id="au-terms" aria-describedby="au-terms-err" /><span>Tôi đồng ý với <a href="#/page/terms">Điều khoản sử dụng</a> của VELNORA DAILY.</span></label><span class="err" id="au-terms-err" role="alert"></span></div>';
        submitLabel = "Tạo Tài Khoản";
        foot = '<p class="auth-switch">Đã có tài khoản? <a href="#/login">Đăng nhập</a></p>';
      } else if (mode === "forgot"){
        title = "Quên Mật Khẩu";
        sub = "Nhập email bạn đã dùng để đăng ký — VELNORA DAILY sẽ gửi liên kết đặt lại mật khẩu an toàn tới email đó. Mật khẩu hiện tại của bạn không thay đổi cho tới khi bạn hoàn tất đặt lại.";
        fields = txtField("au-email", "Email đăng ký", "email", "email", "ban@example.com");
        submitLabel = "Gửi Liên Kết Đặt Lại Mật Khẩu";
        foot = '<p class="auth-alt"><a class="link-u" href="#/login">Quay lại đăng nhập</a></p>';
      } else if (mode === "reset"){
        title = "Đặt Lại Mật Khẩu";
        sub = "Nhập mật khẩu mới cho tài khoản của bạn. Liên kết đặt lại chỉ dùng được một lần và hết hạn sau 60 phút; sau khi đặt lại, mọi phiên đăng nhập cũ sẽ bị đăng xuất.";
        fields = txtField("au-email", "Email đăng ký", "email", "email", "ban@example.com", params.email || "") +
          pwField("au-pass", "Mật khẩu mới", "new-password", "Ít nhất 8 ký tự, gồm cả chữ và số.") +
          pwField("au-pass2", "Xác nhận mật khẩu mới", "new-password", "") +
          '<span class="err" id="au-token-err" role="alert" style="display:block;color:var(--error);font-size:var(--text-sm);margin-bottom:var(--s4)"></span>';
        submitLabel = "Đặt Lại Mật Khẩu";
        foot = '<p class="auth-alt"><a class="link-u" href="#/forgot-password">Yêu cầu liên kết mới</a></p>';
        if (!params.token) flash = flash || "Liên kết đặt lại mật khẩu thiếu mã xác thực hoặc đã hết hạn. Vui lòng yêu cầu liên kết mới.";
      } else {
        title = "Đăng Nhập";
        sub = "Đăng nhập để quản lý tài khoản, theo dõi đơn hàng và địa chỉ giao hàng của bạn.";
        fields = txtField("au-id", "Email hoặc số điện thoại", "text", "username", "Email hoặc số điện thoại của bạn") +
          pwField("au-pass", "Mật khẩu", "current-password", "") +
          '<div class="auth-row-between"><label class="auth-check"><input type="checkbox" id="au-remember" /><span>Ghi nhớ đăng nhập</span></label><a class="link-u" href="#/forgot-password">Quên mật khẩu?</a></div>' +
          '<p class="auth-hint" style="margin-top:-8px;margin-bottom:var(--s5)">Phiên đăng nhập mặc định 7 ngày; ghi nhớ đăng nhập kéo dài tới 30 ngày trên thiết bị này.</p>';
        submitLabel = "Đăng Nhập";
        foot = '<p class="auth-switch">Chưa có tài khoản? <a href="#/register">Đăng ký tài khoản</a></p>';
      }
      app.innerHTML = '<div class="wrap"><div class="auth-wrap fade-in">' +
        '<nav class="crumbs" aria-label="Breadcrumb" style="justify-content:center"><a href="#/">Trang chủ</a><span class="sep">/</span><span aria-current="page">' + title + '</span></nav>' +
        '<div class="auth-head"><p class="eyebrow" style="margin-top:var(--s5)">VELNORA DAILY · Tài khoản</p><h1>' + title + '</h1><p class="auth-sub">' + sub + '</p></div>' +
        (flash ? '<div class="auth-flash" role="alert">' + esc(flash) + '</div>' : "") +
        '<form id="auth-form" novalidate>' + fields +
        '<button type="submit" class="btn block" id="auth-submit">' + submitLabel + '</button>' +
        '<p class="acct-form-status auth-status" id="auth-status" role="status"></p></form>' +
        foot + '</div></div>';
      /* — Hiện/ẩn mật khẩu — */
      app.querySelectorAll("[data-pwt]").forEach(function(btn){ btn.addEventListener("click", function(){
        var inp = document.getElementById(btn.getAttribute("data-pwt")); if (!inp) return;
        var show = inp.type === "password";
        inp.type = show ? "text" : "password";
        btn.setAttribute("aria-pressed", String(show));
        btn.setAttribute("aria-label", show ? "Ẩn mật khẩu" : "Hiện mật khẩu");
        btn.innerHTML = show ? eyeOffSVG : eyeSVG;
        inp.focus();
      }); });
      var form = document.getElementById("auth-form"), status = document.getElementById("auth-status"),
          submitBtn = document.getElementById("auth-submit");
      function vField(id, ok, msg){
        var inp = document.getElementById(id); if (!inp) return ok;
        var f = inp.closest(".field"); if (f) f.classList.toggle("invalid", !ok);
        inp.setAttribute("aria-invalid", String(!ok));
        var err = document.getElementById(id + "-err"); if (err) err.textContent = ok ? "" : (msg || "");
        return ok;
      }
      function emailOk(v){ return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v); }
      function phoneOk(v){ return /^0(3|5|7|8|9)\d{8}$/.test(v.replace(/[\s.]/g, "").replace(/^\+84/, "0")); }
      function pwOk(v){ return v.length >= 8 && /[A-Za-zÀ-ỹ]/.test(v) && /\d/.test(v); }
      function fail(msg){
        status.className = "acct-form-status err"; status.textContent = msg;
        var bad = form.querySelector(".field.invalid input"); if (bad) bad.focus();
      }
      function setBusy(on, label){
        submitBtn.disabled = on;
        submitBtn.textContent = on ? label : submitLabel;
        if (on) { status.className = "acct-form-status auth-status"; status.textContent = label; }
      }
      /* Lỗi validation từ server hiển thị tại đúng trường + thông điệp tổng */
      var serverFieldMap = {
        login:"au-id", email:"au-email", name:"au-name", phone:"au-phone",
        password:"au-pass", new_password:"au-pass",
        password_confirmation:"au-pass2", new_password_confirmation:"au-pass2",
        current_password:"au-pass", terms:"au-terms"
      };
      function showServerError(err, fallback){
        var mapped = false;
        if (err && err.errors) Object.keys(err.errors).forEach(function(key){
          var msg = err.errors[key] && err.errors[key][0];
          if (!msg) return;
          if (key === "token") {
            var te = document.getElementById("au-token-err");
            if (te) { te.textContent = msg; mapped = true; }
            return;
          }
          var id = serverFieldMap[key];
          if (id && document.getElementById(id)) { vField(id, false, msg); mapped = true; }
        });
        fail((err && err.message && err.status !== 422) ? err.message
          : (mapped ? "Một số thông tin chưa hợp lệ — vui lòng kiểm tra các trường được đánh dấu."
                    : ((err && err.message) || fallback)));
      }
      function guestToken(){ return StorageService.get(STORAGE_KEYS.guestToken, "") || undefined; }
      function authSuccess(body, verb){
        var dest = authReturnTo || "#/account";
        authReturnTo = null;
        toast(verb + " thành công. Xin chào, " + ((AUTH.user && AUTH.user.name) || "bạn") + "!");
        navigateTo(dest);
      }
      form.addEventListener("submit", function(e){
        e.preventDefault();
        var ok = true;
        if (mode === "login"){
          var idv = document.getElementById("au-id").value.trim();
          ok = vField("au-id", emailOk(idv) || phoneOk(idv), "Vui lòng nhập email hợp lệ hoặc số điện thoại gồm 10 chữ số bắt đầu bằng 03, 05, 07, 08 hoặc 09.") && ok;
          ok = vField("au-pass", document.getElementById("au-pass").value.length > 0, "Vui lòng nhập mật khẩu.") && ok;
          if (!ok) return fail("Một số thông tin chưa hợp lệ — vui lòng kiểm tra các trường được đánh dấu.");
          setBusy(true, "Đang đăng nhập…");
          AuthService.login({
            login: idv, password: document.getElementById("au-pass").value,
            remember: document.getElementById("au-remember").checked,
            guest_token: guestToken(), device_name: "storefront"
          }).then(function(body){ authSuccess(body, "Đăng nhập"); })
            .catch(function(err){ setBusy(false); showServerError(err, "Chưa đăng nhập được. Vui lòng thử lại."); });
        } else if (mode === "register"){
          ok = vField("au-name", document.getElementById("au-name").value.trim().length >= 2, "Vui lòng nhập họ tên (ít nhất 2 ký tự).") && ok;
          ok = vField("au-email", emailOk(document.getElementById("au-email").value.trim()), "Vui lòng nhập email hợp lệ.") && ok;
          ok = vField("au-phone", phoneOk(document.getElementById("au-phone").value.trim()), "Số điện thoại cần gồm 10 chữ số và bắt đầu bằng 03, 05, 07, 08 hoặc 09.") && ok;
          var pw = document.getElementById("au-pass").value;
          ok = vField("au-pass", pwOk(pw), "Mật khẩu cần ít nhất 8 ký tự, gồm cả chữ và số.") && ok;
          ok = vField("au-pass2", pw.length > 0 && document.getElementById("au-pass2").value === pw, "Mật khẩu xác nhận chưa khớp.") && ok;
          var terms = document.getElementById("au-terms"), termsOk = !!terms.checked;
          var tf = document.getElementById("au-terms-field"); if (tf) tf.classList.toggle("invalid", !termsOk);
          terms.setAttribute("aria-invalid", String(!termsOk));
          var te2 = document.getElementById("au-terms-err"); if (te2) te2.textContent = termsOk ? "" : "Vui lòng đồng ý với Điều khoản sử dụng để tiếp tục.";
          ok = termsOk && ok;
          if (!ok) return fail("Một số thông tin chưa hợp lệ — vui lòng kiểm tra các trường được đánh dấu.");
          setBusy(true, "Đang tạo tài khoản…");
          AuthService.register({
            name: document.getElementById("au-name").value.trim(),
            email: document.getElementById("au-email").value.trim(),
            phone: document.getElementById("au-phone").value.trim(),
            password: pw, password_confirmation: document.getElementById("au-pass2").value,
            terms: true, guest_token: guestToken(), device_name: "storefront"
          }).then(function(body){ authSuccess(body, "Đăng ký"); })
            .catch(function(err){ setBusy(false); showServerError(err, "Chưa tạo được tài khoản. Vui lòng thử lại."); });
        } else if (mode === "reset"){
          ok = vField("au-email", emailOk(document.getElementById("au-email").value.trim()), "Vui lòng nhập email hợp lệ.") && ok;
          var npw = document.getElementById("au-pass").value;
          ok = vField("au-pass", pwOk(npw), "Mật khẩu mới cần ít nhất 8 ký tự, gồm cả chữ và số.") && ok;
          ok = vField("au-pass2", npw.length > 0 && document.getElementById("au-pass2").value === npw, "Mật khẩu xác nhận chưa khớp.") && ok;
          if (!params.token) {
            var te3 = document.getElementById("au-token-err");
            if (te3) te3.textContent = "Liên kết đặt lại mật khẩu thiếu mã xác thực. Vui lòng yêu cầu liên kết mới.";
            return fail("Liên kết đặt lại mật khẩu không hợp lệ. Vui lòng yêu cầu liên kết mới.");
          }
          if (!ok) return fail("Một số thông tin chưa hợp lệ — vui lòng kiểm tra các trường được đánh dấu.");
          setBusy(true, "Đang đặt lại mật khẩu…");
          AuthService.resetPassword({
            token: params.token, email: document.getElementById("au-email").value.trim(),
            password: npw, password_confirmation: document.getElementById("au-pass2").value
          }).then(function(){
            goToAuthPage("login", authReturnTo, "Đã đặt lại mật khẩu thành công. Vui lòng đăng nhập bằng mật khẩu mới.");
          }).catch(function(err){ setBusy(false); showServerError(err, "Chưa đặt lại được mật khẩu. Vui lòng thử lại."); });
        } else {
          ok = vField("au-email", emailOk(document.getElementById("au-email").value.trim()), "Vui lòng nhập email hợp lệ.");
          if (!ok) return fail("Vui lòng kiểm tra lại email đăng ký.");
          setBusy(true, "Đang gửi liên kết…");
          AuthService.forgotPassword(document.getElementById("au-email").value.trim())
            .then(function(body){
              setBusy(false);
              status.className = "acct-form-status ok";
              status.textContent = body.message || "Nếu email này đã đăng ký tài khoản, liên kết đặt lại mật khẩu đã được gửi tới email đó.";
            })
            .catch(function(err){ setBusy(false); showServerError(err, "Chưa gửi được yêu cầu. Vui lòng thử lại."); });
        }
      });
    }
    /* ================= CUSTOMER ACCOUNT CENTER — #/account =================
       Dữ liệu thật từ Customer API (overview/profile/addresses/orders) theo
       tài khoản đang đăng nhập; router chặn khách chưa đăng nhập sang
       #/login. Trang này KHÔNG chứa form đăng nhập/đăng ký/quên mật khẩu.
       Wishlist vẫn là dữ liệu localStorage của trình duyệt này, CHƯA đồng bộ
       với tài khoản (ghi rõ trên giao diện). Đơn hàng từ Checkout API; khách tự hủy được khi còn chờ xác nhận/đã xác nhận. */
    var ACCT_TABS = [
      { key:"overview", label:"Tổng quan tài khoản", href:"#/account" },
      { key:"profile", label:"Thông tin cá nhân", href:"#/account/profile" },
      { key:"orders", label:"Lịch sử đơn hàng", href:"#/account/orders" },
      { key:"addresses", label:"Sổ địa chỉ", href:"#/account/addresses" },
      { key:"wishlist", label:"Sản phẩm yêu thích", href:"#/account/wishlist" },
      { key:"reviews", label:"Đánh giá của tôi", href:"#/account/reviews" },
      { key:"password", label:"Đổi mật khẩu", href:"#/account/password" }
    ];
    var acctRenderSeq = 0;
    function acctTabLabel(key){
      if (key === "order") return "Chi tiết đơn hàng";
      for (var i = 0; i < ACCT_TABS.length; i++) if (ACCT_TABS[i].key === key) return ACCT_TABS[i].label;
      return "Tổng quan tài khoản";
    }
    function fmtDate(iso){
      if (!iso) return "—";
      var d = new Date(iso);
      if (isNaN(d)) return "—";
      return ("0" + d.getDate()).slice(-2) + "/" + ("0" + (d.getMonth() + 1)).slice(-2) + "/" + d.getFullYear();
    }
    function fmtDateTime(iso){
      if (!iso) return "—";
      var d = new Date(iso);
      if (isNaN(d)) return "—";
      return fmtDate(iso) + " " + ("0" + d.getHours()).slice(-2) + ":" + ("0" + d.getMinutes()).slice(-2);
    }
    var ORDER_STATUS_LABELS = { pending:"Chờ xác nhận", confirmed:"Đã xác nhận", processing:"Đang xử lý",
      shipping:"Đang giao hàng", delivery_failed:"Giao hàng thất bại", delivered:"Đã giao hàng", completed:"Đã hoàn thành",
      cancelled:"Đã hủy", returned:"Đã trả hàng" };
    var PAYMENT_STATUS_LABELS = { unpaid:"Chưa thanh toán", pending:"Chờ thanh toán", processing:"Đang xử lý thanh toán",
      paid:"Đã thanh toán", failed:"Thanh toán thất bại", cancelled:"Đã hủy thanh toán",
      refund_pending:"Chờ hoàn tiền", refunded:"Đã hoàn tiền", partially_refunded:"Hoàn tiền một phần" };
    var FULFILLMENT_LABELS = { unfulfilled:"Chưa giao", partial:"Giao một phần", fulfilled:"Đã giao",
      shipping:"Đang giao", delivered:"Đã giao", cancelled:"Đã hủy" };
    function statusLabel(map, key){ return map[key] || key || "—"; }
    function acctLoadingHTML(msg){
      return '<div class="empty" role="status" aria-live="polite"><p class="eyebrow">VELNORA DAILY</p>' +
        '<h3 style="margin-top:10px">' + esc(msg || "Đang tải dữ liệu tài khoản…") + '</h3><p>Vui lòng chờ trong giây lát.</p></div>';
    }
    function acctErrorHTML(msg){
      return '<div class="empty" role="alert"><p class="eyebrow">Không tải được dữ liệu</p>' +
        '<h3 style="margin-top:10px">Chưa kết nối được tới hệ thống tài khoản</h3><p>' +
        esc(msg || "Dữ liệu tài khoản chưa tải được. Vui lòng kiểm tra kết nối rồi thử lại.") +
        '</p><p class="empty-suggest"><button type="button" class="btn" data-acct-retry>Thử Lại</button></p></div>';
    }
    function acctStatusHTML(){
      var u = AUTH.user || {};
      return '<div class="acct-status"><p class="eyebrow">Phiên đăng nhập</p>' +
        '<h2>' + esc(u.name || "Tài khoản của bạn") + '</h2>' +
        '<p>' + esc(u.email || "") + (u.phone ? " · " + esc(u.phone) : "") +
        (u.created_at ? " · Thành viên từ " + fmtDate(u.created_at) : "") + '</p>' +
        (u.email && !u.email_verified_at
          ? '<p>Email của bạn chưa được xác minh. Bạn vẫn mua hàng bình thường; VELNORA DAILY sẽ bổ sung xác minh email sau.</p>' : "") +
        '</div>';
    }
    function addressLineHTML(a){
      if (!a) return "";
      var parts = [a.address_line, a.ward, a.district, a.province].filter(Boolean);
      return esc(a.recipient_name || "") + (a.phone ? " · " + esc(a.phone) : "") +
        (parts.length ? "<br/>" + esc(parts.join(", ")) : "");
    }
    function orderCardHTML(o){
      return '<article class="acct-card"><div class="acct-card-head"><div>' +
        '<h3><a href="#/account/orders/' + o.id + '">' + esc(o.order_number) + '</a></h3>' +
        '<p>Đặt ngày ' + fmtDateTime(o.placed_at || o.created_at) +
        (o.total_quantity ? " · " + o.total_quantity + " sản phẩm" : "") + '</p></div>' +
        '<span class="status-pill">' + esc(statusLabel(ORDER_STATUS_LABELS, o.order_status)) + '</span></div>' +
        '<div class="acct-kv"><span>Thanh toán: <b>' + esc(statusLabel(PAYMENT_STATUS_LABELS, o.payment_status)) + '</b></span>' +
        '<span>Tổng cộng: <b>' + fmt(moneyNum(o.grand_total)) + '</b></span></div>' +
        '<div class="row"><a class="btn sm ghost" href="#/account/orders/' + o.id + '">Xem Chi Tiết</a></div></article>';
    }
    function acctOverviewHTML(data){
      function card(k, v, d, dash){
        return '<div class="stat-card"><p class="k">' + k + '</p><p class="v' + (dash ? " dash" : "") + '">' + v + '</p>' + (d ? '<p class="d">' + d + '</p>' : "") + '</div>';
      }
      var u = data.user || AUTH.user || {}, st = data.stats || {};
      var recent = (data.recent_orders || []).map(orderCardHTML).join("");
      return '<div class="acct-sec-head"><h2>Xin chào, ' + esc(u.name || "bạn") + '</h2>' +
        '<p>Đây là trung tâm quản lý tài khoản của bạn tại VELNORA DAILY. Mọi thông tin hiển thị tại đây chỉ thuộc về tài khoản của bạn.</p></div>' +
        '<h3 class="acct-subhead">Thông tin tài khoản</h3><div class="stat-grid">' +
        card("Họ và tên", esc(u.name || "—"), "", !u.name) +
        card("Email đăng ký", esc(u.email || "—"), u.email_verified_at ? "Đã xác minh" : "Chưa xác minh email", !u.email) +
        card("Số điện thoại", esc(u.phone || "—"), "", !u.phone) +
        card("Ngày tham gia", fmtDate(u.created_at), "", !u.created_at) +
        '</div>' +
        '<h3 class="acct-subhead">Tổng quan đơn hàng</h3><div class="stat-grid">' +
        card("Tổng số đơn hàng", String(st.orders_count != null ? st.orders_count : "—"), "", st.orders_count == null) +
        card("Đơn đang xử lý", String(st.processing_count != null ? st.processing_count : "—"), "", st.processing_count == null) +
        card("Đơn đã giao", String(st.delivered_count != null ? st.delivered_count : "—"), "", st.delivered_count == null) +
        card("Tổng chi tiêu (đơn đã giao)", st.total_spent != null ? fmt(moneyNum(st.total_spent)) : "—", "Tính trên các đơn đã giao/hoàn thành", st.total_spent == null) +
        '</div>' +
        '<h3 class="acct-subhead">Địa chỉ mặc định</h3>' +
        (data.default_address
          ? '<div class="acct-card"><p>' + addressLineHTML(data.default_address) + '</p>' +
            '<div class="row"><a class="btn sm ghost" href="#/account/addresses">Quản Lý Sổ Địa Chỉ</a></div></div>'
          : '<div class="acct-card"><p>Bạn chưa lưu địa chỉ giao hàng nào.</p>' +
            '<div class="row"><a class="btn sm ghost" href="#/account/addresses">Thêm Địa Chỉ</a></div></div>') +
        '<h3 class="acct-subhead">Đơn hàng gần đây</h3>' +
        (recent || '<div class="acct-card"><p>Bạn chưa có đơn hàng nào.</p></div>') +
        '<div class="acct-form-actions"><a class="btn ghost" href="#/account/orders">Xem Lịch Sử Đơn Hàng</a><a class="btn ghost" href="#/account/wishlist">Xem Sản Phẩm Yêu Thích</a></div>';
    }
    function acctProfileHTML(u){
      var p = (u && u.profile) || {};
      function field(id, label, value, attrs, err){
        return '<div class="field"><label for="' + id + '">' + label + '</label>' +
          '<input id="' + id + '" value="' + esc(value || "") + '" disabled ' + (attrs || "") +
          ' aria-describedby="' + id + '-err" /><span class="err" id="' + id + '-err" role="alert">' + (err || "") + '</span></div>';
      }
      return '<div class="acct-sec-head"><h2>Thông tin cá nhân</h2>' +
        '<p>Hồ sơ được lấy từ tài khoản đang đăng nhập của bạn. Bấm “Chỉnh sửa thông tin” để cập nhật; email đăng nhập hiện chưa đổi được tại đây.</p></div>' +
        '<div class="avatar-row"><span class="avatar-ph" aria-hidden="true"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 5-5.5 8-5.5s6.5 1.5 8 5.5"/></svg></span>' +
        '<div><p>Ảnh đại diện sẽ được cập nhật khi hệ thống hỗ trợ tải ảnh.</p>' +
        '<button type="button" class="btn sm ghost" disabled style="margin-top:10px" aria-disabled="true">Cập Nhật Ảnh Đại Diện</button></div></div>' +
        '<form id="acct-profile-form" novalidate><div class="grid2">' +
        field("ap-name", "Họ và tên", u.name, 'autocomplete="name" placeholder="Họ tên của bạn"', "Vui lòng nhập họ tên (ít nhất 2 ký tự).") +
        field("ap-email", "Email", u.email, 'type="email" autocomplete="email" placeholder="ban@example.com"', "Vui lòng nhập email hợp lệ.") +
        field("ap-phone", "Số điện thoại", u.phone, 'type="tel" autocomplete="tel" inputmode="tel" placeholder="Ví dụ: 0901234567"', "Số điện thoại cần gồm 10 chữ số và bắt đầu bằng 03, 05, 07, 08 hoặc 09.") +
        field("ap-dob", "Ngày sinh", p.date_of_birth, 'type="date" autocomplete="bday"', "Ngày sinh không hợp lệ.") +
        field("ap-last", "Họ", p.last_name, 'autocomplete="family-name" placeholder="Họ"', "") +
        field("ap-first", "Tên đệm và tên", p.first_name, 'autocomplete="given-name" placeholder="Tên đệm và tên"', "") +
        '<div class="field"><label for="ap-gender">Giới tính</label><select id="ap-gender" disabled aria-describedby="ap-gender-err">' +
          '<option value="">Chưa chọn</option>' +
          '<option value="female"' + (p.gender === "female" ? " selected" : "") + '>Nữ</option>' +
          '<option value="male"' + (p.gender === "male" ? " selected" : "") + '>Nam</option>' +
          '<option value="other"' + (p.gender === "other" ? " selected" : "") + '>Khác</option></select>' +
          '<span class="err" id="ap-gender-err" role="alert"></span></div>' +
        '</div>' +
        '<p class="acct-form-status" id="ap-status" role="status"></p>' +
        '<div class="acct-form-actions">' +
        '<button type="button" class="btn" id="ap-edit">Chỉnh Sửa Thông Tin</button>' +
        '<button type="submit" class="btn" id="ap-save" hidden>Lưu Thay Đổi</button>' +
        '<button type="button" class="btn ghost" id="ap-cancel" hidden>Hủy</button>' +
        '</div></form>';
    }
    var acctOrderFilter = "all", acctOrderQuery = "", acctOrderSort = "newest", acctOrderPage = 1;
    var ACCT_ORDER_FILTERS = [
      { key:"all", label:"Tất cả" }, { key:"pending", label:"Chờ xác nhận" },
      { key:"confirmed", label:"Đã xác nhận" }, { key:"processing", label:"Đang xử lý" },
      { key:"shipping", label:"Đang giao hàng" }, { key:"delivered", label:"Đã giao hàng" },
      { key:"completed", label:"Đã hoàn thành" }, { key:"cancelled", label:"Đã hủy" }
    ];
    function acctOrdersHTML(){
      return '<div class="acct-sec-head"><h2>Lịch sử đơn hàng</h2>' +
        '<p>Toàn bộ đơn hàng của chính tài khoản của bạn, kèm trạng thái thanh toán và giao hàng.</p></div>' +
        '<div class="order-tools"><form class="order-search" id="acct-order-search" role="search">' +
        '<input type="search" id="acct-order-q" placeholder="Tìm theo mã đơn hàng…" aria-label="Tìm kiếm theo mã đơn hàng" value="' + esc(acctOrderQuery) + '" />' +
        '<select id="acct-order-sort" aria-label="Sắp xếp đơn hàng">' +
          '<option value="newest"' + (acctOrderSort === "newest" ? " selected" : "") + '>Mới nhất</option>' +
          '<option value="oldest"' + (acctOrderSort === "oldest" ? " selected" : "") + '>Cũ nhất</option>' +
          '<option value="total_desc"' + (acctOrderSort === "total_desc" ? " selected" : "") + '>Tổng tiền cao nhất</option>' +
          '<option value="total_asc"' + (acctOrderSort === "total_asc" ? " selected" : "") + '>Tổng tiền thấp nhất</option></select>' +
        '<button type="submit" class="btn sm ghost">Tìm Kiếm</button></form>' +
        '<div class="of-row" role="group" aria-label="Lọc đơn hàng theo trạng thái">' +
        ACCT_ORDER_FILTERS.map(function(f){ return '<button type="button" class="of-chip" data-of="' + f.key + '" aria-pressed="' + (acctOrderFilter === f.key) + '">' + f.label + '</button>'; }).join("") +
        '</div></div>' +
        '<div id="acct-orders-list">' + acctLoadingHTML("Đang tải đơn hàng…") + '</div>';
    }
    function acctOrdersListHTML(body){
      var list = body.data || [], meta = body.meta || {};
      if (!list.length) {
        if (acctOrderQuery) return '<div class="empty"><h3>Không tìm thấy đơn hàng</h3><p>Không có đơn hàng nào khớp với mã “' + esc(acctOrderQuery) + '” trong tài khoản của bạn.</p></div>';
        if (acctOrderFilter !== "all") return '<div class="empty"><h3>Chưa có đơn hàng ở trạng thái này</h3><p>Bạn chưa có đơn hàng nào thuộc nhóm trạng thái đang chọn.</p></div>';
        return '<div class="empty"><h3>Bạn chưa có đơn hàng nào.</h3><p>Khi bạn đặt hàng, toàn bộ đơn hàng — kèm trạng thái thanh toán và giao hàng — sẽ hiển thị tại đây.</p><a class="btn" href="#/shop">Khám Phá Sản Phẩm</a></div>';
      }
      var pager = "";
      if (meta.last_page > 1) {
        pager = '<div class="acct-form-actions">' +
          '<button type="button" class="btn sm ghost" data-order-page="prev"' + (meta.current_page <= 1 ? " disabled" : "") + '>Trang Trước</button>' +
          '<span style="align-self:center;font-size:var(--text-sm);color:var(--muted)">Trang ' + meta.current_page + "/" + meta.last_page + " · " + meta.total + ' đơn</span>' +
          '<button type="button" class="btn sm ghost" data-order-page="next"' + (meta.current_page >= meta.last_page ? " disabled" : "") + '>Trang Sau</button></div>';
      }
      return list.map(orderCardHTML).join("") + pager;
    }
    function acctOrderDetailHTML(o){
      var items = (o.items || []).map(function(it){
        return '<div class="cart-item">' +
          (it.image_url ? '<img src="' + esc(it.image_url) + '" alt="' + esc(it.product_name || "") + '" width="84" height="106" loading="lazy" decoding="async" />' : '<span></span>') +
          '<div><h4>' + esc(it.product_name || "Sản phẩm") + '</h4>' +
          '<div class="meta">' + [it.color_name, it.size_name ? "Size " + it.size_name : "", it.sku ? "SKU " + it.sku : ""].filter(Boolean).map(esc).join(" · ") + '</div>' +
          '<div class="meta">' + fmt(moneyNum(it.unit_price)) + " × " + it.quantity + '</div>' +
          '<div class="line-total">' + fmt(moneyNum(it.line_total)) + '</div></div></div>';
      }).join("");
      var payments = (o.payments || []).map(function(pay){
        return '<p>' + esc((pay.method && pay.method.name) || pay.gateway || "Thanh toán") + ": <b>" +
          esc(statusLabel(PAYMENT_STATUS_LABELS, pay.status)) + "</b> · " + fmt(moneyNum(pay.amount)) +
          (pay.paid_at ? " · " + fmtDateTime(pay.paid_at) : "") + '</p>';
      }).join("");
      var shipments = (o.shipments || []).map(function(sh){
        var hist = (sh.histories || []).map(function(hh){
          return '<li><b>' + esc(statusLabel(ORDER_STATUS_LABELS, hh.to_status) !== hh.to_status ? statusLabel(ORDER_STATUS_LABELS, hh.to_status) : hh.to_status) + '</b>' +
            (hh.location ? " · " + esc(hh.location) : "") + (hh.note ? "<br/>" + esc(hh.note) : "") +
            '<br/>' + fmtDateTime(hh.created_at) + '</li>';
        }).join("");
        return '<div class="acct-card"><div class="acct-card-head"><h3>' + esc(sh.carrier || "Vận chuyển") + '</h3>' +
          '<span class="status-pill">' + esc(sh.shipping_status || "") + '</span></div>' +
          '<p>' + (sh.tracking_number ? "Mã vận đơn: <b>" + esc(sh.tracking_number) + "</b><br/>" : "") +
          (sh.shipped_at ? "Đã bàn giao: " + fmtDateTime(sh.shipped_at) + "<br/>" : "") +
          (sh.delivered_at ? "Đã giao: " + fmtDateTime(sh.delivered_at) : "") + '</p>' +
          (hist ? '<ul class="acct-timeline" style="margin-top:var(--s4)">' + hist + '</ul>' : "") + '</div>';
      }).join("");
      var timeline = (o.status_histories || []).map(function(hh){
        var typeLabel = hh.status_type === "payment" ? "Thanh toán" : (hh.status_type === "fulfillment" ? "Giao hàng" : "Đơn hàng");
        var toLabel = hh.status_type === "payment" ? statusLabel(PAYMENT_STATUS_LABELS, hh.to_status)
          : statusLabel(ORDER_STATUS_LABELS, hh.to_status);
        return '<li><b>' + esc(typeLabel) + ": " + esc(toLabel) + '</b>' +
          (hh.note ? "<br/>" + esc(hh.note) : "") + '<br/>' + fmtDateTime(hh.created_at) + '</li>';
      }).join("");
      return '<div class="acct-sec-head"><h2>Đơn hàng ' + esc(o.order_number) + '</h2>' +
        '<p>Đặt ngày ' + fmtDateTime(o.placed_at || o.created_at) + ' · ' +
        esc(statusLabel(ORDER_STATUS_LABELS, o.order_status)) + ' · ' +
        esc(statusLabel(PAYMENT_STATUS_LABELS, o.payment_status)) + '</p></div>' +
        '<h3 class="acct-subhead">Sản phẩm</h3>' + (items || '<div class="acct-card"><p>Đơn hàng không có dòng sản phẩm.</p></div>') +
        '<h3 class="acct-subhead">Tổng tiền</h3><div class="acct-card"><div class="acct-kv">' +
        '<span>Tạm tính: <b>' + fmt(moneyNum(o.subtotal)) + '</b></span>' +
        '<span>Giảm giá' + (o.coupon_code ? " (" + esc(o.coupon_code) + ")" : "") + ': <b>−' + fmt(moneyNum(o.discount_total)) + '</b></span>' +
        '<span>Phí giao hàng: <b>' + fmt(moneyNum(o.shipping_fee)) + '</b></span>' +
        '<span>Tổng cộng: <b>' + fmt(moneyNum(o.grand_total)) + '</b></span></div></div>' +
        '<h3 class="acct-subhead">Địa chỉ giao hàng</h3><div class="acct-card"><p>' +
        (o.shipping_address ? addressLineHTML(o.shipping_address) : "Chưa có địa chỉ giao hàng cho đơn này.") + '</p></div>' +
        '<h3 class="acct-subhead">Thanh toán</h3><div class="acct-card">' +
        (payments || '<p>' + esc(statusLabel(PAYMENT_STATUS_LABELS, o.payment_status)) +
          (o.payment_method ? " · " + esc(o.payment_method.name) : "") + '</p>') +
        bankTransferHTML(o.bank_transfer) + '</div>' +
        (shipments ? '<h3 class="acct-subhead">Vận chuyển</h3>' + shipments : "") +
        (timeline ? '<h3 class="acct-subhead">Tiến trình đơn hàng</h3><div class="acct-card"><ul class="acct-timeline">' + timeline + '</ul></div>' : "") +
        '<div class="acct-form-actions"><a class="btn ghost" href="#/account/orders">Quay Lại Lịch Sử Đơn Hàng</a>' +
        ((o.order_status === "pending" || o.order_status === "confirmed")
          ? '<button type="button" class="btn ghost" id="acct-order-cancel">Hủy Đơn Hàng</button>' : "") +
        '</div><p id="acct-order-cancel-status" role="alert" style="font-size:14px;margin-top:12px"></p>';
    }
    function acctAddressCardHTML(a){
      return '<article class="acct-card"><div class="acct-card-head"><h3>' + esc(a.label || "Địa chỉ giao hàng") + '</h3>' +
        (a.is_default ? '<span class="status-pill">Mặc định</span>' : "") + '</div>' +
        '<p>' + addressLineHTML(a) + '</p>' +
        '<div class="row">' +
        '<button type="button" class="btn sm ghost" data-addr-edit="' + a.id + '">Chỉnh Sửa</button>' +
        (a.is_default ? "" : '<button type="button" class="btn sm ghost" data-addr-default="' + a.id + '">Đặt Làm Mặc Định</button>') +
        '<button type="button" class="rm-btn" data-addr-del="' + a.id + '">Xoá địa chỉ</button>' +
        '</div></article>';
    }
    function acctAddressesHTML(addresses){
      var list = (addresses || []).map(acctAddressCardHTML).join("");
      return '<div class="acct-sec-head"><h2>Sổ địa chỉ</h2>' +
        '<p>Địa chỉ giao hàng được lưu và gắn với đúng tài khoản của bạn. Địa chỉ mặc định sẽ được điền sẵn khi thanh toán.</p></div>' +
        '<div id="acct-addr-list">' +
        (list || '<div class="empty" id="acct-addr-empty"><h3>Bạn chưa lưu địa chỉ giao hàng.</h3><p>Thêm địa chỉ để việc điền thông tin giao hàng ở bước thanh toán nhanh hơn.</p></div>') +
        '</div>' +
        '<div class="acct-form-actions"><button type="button" class="btn" id="acct-addr-add">Thêm Địa Chỉ</button></div>' +
        '<form class="addr-form" id="acct-addr-form" novalidate hidden>' +
        '<h3 id="aa-form-title">Thêm địa chỉ mới</h3><div class="grid2">' +
        '<div class="field"><label for="aa-label">Nhãn địa chỉ</label><input id="aa-label" placeholder="Ví dụ: Nhà riêng, Công ty" aria-describedby="aa-label-err" /><span class="err" id="aa-label-err" role="alert"></span></div>' +
        '<div class="field"><label for="aa-name">Họ tên người nhận</label><input id="aa-name" autocomplete="name" placeholder="Họ tên người nhận" aria-describedby="aa-name-err" /><span class="err" id="aa-name-err" role="alert">Vui lòng nhập họ tên người nhận.</span></div>' +
        '<div class="field"><label for="aa-phone">Số điện thoại</label><input id="aa-phone" type="tel" autocomplete="tel" inputmode="tel" placeholder="Ví dụ: 0901234567" aria-describedby="aa-phone-err" /><span class="err" id="aa-phone-err" role="alert">Số điện thoại cần gồm 10 chữ số và bắt đầu bằng 03, 05, 07, 08 hoặc 09.</span></div>' +
        '<div class="field"><label for="aa-province">Tỉnh / Thành phố</label><input id="aa-province" autocomplete="address-level1" placeholder="Ví dụ: Hà Nội" aria-describedby="aa-province-err" /><span class="err" id="aa-province-err" role="alert">Vui lòng nhập tỉnh / thành phố.</span></div>' +
        '<div class="field"><label for="aa-district">Quận / Huyện</label><input id="aa-district" autocomplete="address-level2" placeholder="Ví dụ: Hoàn Kiếm" aria-describedby="aa-district-err" /><span class="err" id="aa-district-err" role="alert"></span></div>' +
        '<div class="field"><label for="aa-ward">Phường / Xã</label><input id="aa-ward" autocomplete="address-level3" placeholder="Ví dụ: Tràng Tiền" aria-describedby="aa-ward-err" /><span class="err" id="aa-ward-err" role="alert"></span></div>' +
        '<div class="field"><label for="aa-detail">Địa chỉ chi tiết</label><input id="aa-detail" autocomplete="street-address" placeholder="Số nhà, tên đường…" aria-describedby="aa-detail-err" /><span class="err" id="aa-detail-err" role="alert">Vui lòng nhập địa chỉ chi tiết.</span></div>' +
        '<div class="field"><label for="aa-postal">Mã bưu chính (không bắt buộc)</label><input id="aa-postal" autocomplete="postal-code" placeholder="Ví dụ: 100000" aria-describedby="aa-postal-err" /><span class="err" id="aa-postal-err" role="alert"></span></div>' +
        '</div>' +
        '<div class="field"><label class="auth-check"><input type="checkbox" id="aa-default" /><span>Đặt làm địa chỉ mặc định</span></label></div>' +
        '<p class="acct-form-status" id="aa-status" role="status"></p>' +
        '<div class="acct-form-actions"><button type="submit" class="btn" id="aa-save">Lưu Địa Chỉ</button><button type="button" class="btn ghost" id="aa-cancel">Hủy</button></div></form>';
    }
    function acctWishlistHTML(){
      var items = state.wishlist.map(byId).filter(Boolean);
      var head = '<div class="acct-sec-head"><h2>Sản phẩm yêu thích</h2>' +
        '<p>Những thiết kế bạn đã nhấn biểu tượng trái tim — đồng bộ với tài khoản của bạn trên mọi thiết bị, cùng biểu tượng yêu thích trên Header, thẻ sản phẩm và ngăn Yêu Thích.</p></div>';
      if (state.wishlistStatus === "error") return head + '<div class="empty" role="alert"><h3>Chưa tải được danh sách yêu thích</h3><p>Vui lòng kiểm tra kết nối rồi thử lại.</p><p class="empty-suggest"><button type="button" class="btn" data-wish-retry>Thử Lại</button></p></div>';
      if (state.wishlistStatus === "loading") return head + '<div class="empty" role="status"><h3>Đang tải danh sách yêu thích…</h3></div>';
      if (!items.length) return head + '<div class="empty"><h3>Danh sách yêu thích của bạn đang trống.</h3><p>Nhấn vào biểu tượng trái tim trên sản phẩm để lưu lại những thiết kế bạn yêu thích.</p><a class="btn" href="#/shop">Khám Phá Sản Phẩm</a></div>';
      var rows = items.map(function(p){
        var totalStock = p.sizes.reduce(function(a, s){ return a + s.stock; }, 0);
        var inStockSizes = p.sizes.filter(function(s){ return s.stock > 0; });
        var stockLine = totalStock === 0 ? '<p class="card-stock out">Hết hàng</p>'
          : '<p class="card-stock" style="color:var(--success)">Còn hàng' + (inStockSizes.length === 1 ? " — chỉ còn size " + inStockSizes[0].label : "") + '</p>';
        return '<div class="cart-item"><a href="#/product/' + p.id + '" aria-label="Xem ' + esc(p.name) + '"><img src="' + p.images[0] + '" alt="' + esc(p.name) + '" width="84" height="106" loading="lazy" decoding="async" /></a>' +
          '<div><h4><a href="#/product/' + p.id + '">' + esc(p.name) + '</a></h4>' +
          '<div class="meta">' + esc(p.category) + (p.mat ? " · " + esc(p.mat) : "") + '</div>' + priceHTML(p) + stockLine +
          '<div class="acct-wl-actions"><button type="button" class="btn sm" data-awl-add="' + p.id + '">Thêm Vào Giỏ</button>' +
          '<a class="btn sm ghost" href="#/product/' + p.id + '">Xem Sản Phẩm</a>' +
          '<button type="button" class="rm-btn" data-awl-rm="' + p.id + '">Xoá khỏi yêu thích</button></div></div></div>';
      }).join("");
      return head + '<div>' + rows + '</div>' +
        '<p class="acct-wl-note">Danh sách yêu thích được lưu theo tài khoản của bạn và đồng bộ trên mọi thiết bị khi đăng nhập.</p>';
    }
    function pwFieldHTML(id, label, autocomplete){
      return '<div class="field"><label for="' + id + '">' + label + '</label><div class="pw-wrap">' +
        '<input id="' + id + '" type="password" autocomplete="' + autocomplete + '" placeholder="••••••••" aria-describedby="' + id + '-err" />' +
        '<button type="button" class="pw-toggle" data-pw="' + id + '" aria-label="Hiện mật khẩu" aria-pressed="false"><svg viewBox="0 0 24 24"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/></svg></button></div>' +
        '<span class="err" id="' + id + '-err" role="alert"></span></div>';
    }
    function acctPasswordHTML(){
      return '<div class="acct-sec-head"><h2>Đổi mật khẩu</h2>' +
        '<p>Sau khi đổi mật khẩu, các phiên đăng nhập khác sẽ bị đăng xuất; phiên hiện tại trên thiết bị này vẫn giữ nguyên. Mật khẩu bạn nhập không được lưu trên trình duyệt.</p></div>' +
        '<form id="acct-pw-form" novalidate style="max-width:520px">' +
        pwFieldHTML("apw-cur", "Mật khẩu hiện tại", "current-password") +
        pwFieldHTML("apw-new", "Mật khẩu mới", "new-password") +
        pwFieldHTML("apw-confirm", "Xác nhận mật khẩu mới", "new-password") +
        '<p class="auth-hint">Mật khẩu mới cần ít nhất 8 ký tự, gồm cả chữ và số.</p>' +
        '<p class="acct-form-status" id="apw-status" role="status"></p>' +
        '<div class="acct-form-actions"><button type="submit" class="btn" id="apw-submit">Đổi Mật Khẩu</button></div></form>';
    }
    /* ---------- Đánh giá sản phẩm (Review API) ---------- */
    function starRow(rating){
      var full = Math.round(+rating || 0), out = "";
      for (var i = 1; i <= 5; i++) out += i <= full ? "★" : "☆";
      return '<span class="rv-stars" role="img" aria-label="' + esc(String(rating)) + ' trên 5 sao">' + out + '</span>';
    }
    function reviewStatusLabel(st){
      return { approved:"Đã duyệt", pending:"Chờ duyệt", rejected:"Bị từ chối", hidden:"Đã ẩn" }[st] || st;
    }
    /* Form viết/sửa đánh giá dùng chung PDP + Account.
       opts: {prefix, item (sản phẩm chờ đánh giá) | review (đánh giá của tôi)} */
    function reviewFormHTML(opts){
      var r = opts.review || null, it = opts.item || null, px = opts.prefix;
      var rating = r ? r.rating : 0;
      var stars = [1,2,3,4,5].map(function(n){
        return '<button type="button" data-rv-star="' + n + '" class="' + (n <= rating ? "on" : "") + '" aria-label="' + n + ' sao" aria-pressed="' + (n === rating) + '">★</button>';
      }).join("");
      var head = it
        ? '<p style="margin-bottom:12px"><b style="color:var(--text-strong)">' + esc(it.product_name) + '</b>' +
          (it.color_name || it.size_name ? ' · ' + esc([it.color_name, it.size_name ? "Size " + it.size_name : ""].filter(Boolean).join(" · ")) : "") +
          (it.order_number ? ' · Đơn ' + esc(it.order_number) : "") + '</p>'
        : "";
      return '<form class="rv-form" id="' + px + '-form" novalidate>' + head +
        '<div class="field"><label id="' + px + '-rating-label">Số sao của bạn *</label>' +
        '<div class="rv-star-pick" role="group" aria-labelledby="' + px + '-rating-label">' + stars + '</div>' +
        '<p class="field-err" id="' + px + '-rating-err" role="alert"></p></div>' +
        '<div class="field"><label for="' + px + '-title">Tiêu đề</label>' +
        '<input id="' + px + '-title" type="text" maxlength="120" value="' + esc(r && r.title ? r.title : "") + '" placeholder="Tóm tắt cảm nhận của bạn" /></div>' +
        '<div class="field"><label for="' + px + '-content">Nội dung đánh giá *</label>' +
        '<textarea id="' + px + '-content" rows="4" maxlength="2000" placeholder="Chia sẻ trải nghiệm thật của bạn về chất liệu, phom dáng, size…">' + esc(r && r.content ? r.content : "") + '</textarea>' +
        '<p class="field-err" id="' + px + '-content-err" role="alert"></p></div>' +
        '<div class="field"><label for="' + px + '-images">Ảnh thực tế (tối đa 3 ảnh JPG/PNG/WebP, mỗi ảnh 5 MB' + (r ? " — chọn ảnh mới sẽ thay ảnh cũ" : "") + ')</label>' +
        '<input id="' + px + '-images" type="file" accept="image/jpeg,image/png,image/webp" multiple /></div>' +
        '<p class="acct-form-status" id="' + px + '-status" role="status"></p>' +
        '<div class="row" style="display:flex;gap:12px;flex-wrap:wrap;margin-top:8px">' +
        '<button type="submit" class="btn" id="' + px + '-submit">' + (r ? "Lưu Đánh Giá" : "Gửi Đánh Giá") + '</button></div>' +
        '<p style="font-size:12px;color:var(--muted);margin-top:10px">Đánh giá sẽ hiển thị công khai sau khi được kiểm duyệt.</p></form>';
    }
    function bindReviewForm(opts, onDone){
      var px = opts.prefix, form = document.getElementById(px + "-form");
      if (!form) return;
      var rating = opts.review ? opts.review.rating : 0;
      form.querySelectorAll("[data-rv-star]").forEach(function(b){
        b.addEventListener("click", function(){
          rating = +b.getAttribute("data-rv-star");
          form.querySelectorAll("[data-rv-star]").forEach(function(x){
            var n = +x.getAttribute("data-rv-star");
            x.classList.toggle("on", n <= rating);
            x.setAttribute("aria-pressed", n === rating);
          });
          document.getElementById(px + "-rating-err").textContent = "";
        });
      });
      form.addEventListener("submit", function(e){
        e.preventDefault();
        var title = document.getElementById(px + "-title"),
            content = document.getElementById(px + "-content"),
            images = document.getElementById(px + "-images"),
            status = document.getElementById(px + "-status"),
            submit = document.getElementById(px + "-submit");
        var ok = true;
        if (!rating) { document.getElementById(px + "-rating-err").textContent = "Vui lòng chọn số sao đánh giá."; ok = false; }
        var contentErr = document.getElementById(px + "-content-err");
        if (content.value.trim().length < 5) { contentErr.textContent = "Nội dung đánh giá cần ít nhất 5 ký tự."; ok = false; }
        else contentErr.textContent = "";
        if (images.files && images.files.length > 3) {
          status.className = "acct-form-status err";
          status.textContent = "Mỗi đánh giá tối đa 3 ảnh.";
          return;
        }
        if (!ok) return;
        var fd = new FormData();
        if (opts.item) fd.append("order_item_id", opts.item.order_item_id);
        fd.append("rating", rating);
        if (title.value.trim()) fd.append("title", title.value.trim());
        fd.append("content", content.value.trim());
        if (images.files) for (var i = 0; i < images.files.length; i++) fd.append("images[]", images.files[i]);
        submit.disabled = true;
        status.className = "acct-form-status"; status.textContent = "Đang gửi đánh giá…";
        var path = API_CONFIG.endpoints.customer + "/reviews" + (opts.review ? "/" + opts.review.id : "");
        apiFetch(path, null, { method:"POST", body:fd, formData:true }).then(function(body){
          toast(body.message || "Đã gửi đánh giá.");
          if (onDone) onDone(body.data);
        }).catch(function(err){
          submit.disabled = false;
          status.className = "acct-form-status err";
          status.textContent = err.message || "Chưa gửi được đánh giá. Vui lòng thử lại.";
        });
      });
    }
    function viewAccount(tab, orderId){
      var valid = { overview:1, profile:1, orders:1, order:1, addresses:1, wishlist:1, reviews:1, password:1 };
      if (!valid[tab]) tab = "overview";
      var label = acctTabLabel(tab);
      var navHTML = ACCT_TABS.map(function(t){
        var cur = (t.key === tab) || (tab === "order" && t.key === "orders");
        return '<a href="' + t.href + '"' + (cur ? ' aria-current="page"' : "") + '>' + t.label +
          (t.key === "wishlist" && state.wishlist.length ? '<span class="n">' + state.wishlist.length + '</span>' : "") + '</a>';
      }).join("");
      app.innerHTML = '<div class="wrap"><div class="page-head fade-in">' +
        '<nav class="crumbs" aria-label="Breadcrumb"><a href="#/">Trang chủ</a><span class="sep">/</span>' +
        (tab === "overview" ? '<span aria-current="page">Tài khoản</span>' : '<a href="#/account">Tài khoản</a><span class="sep">/</span><span aria-current="page">' + label + '</span>') +
        '</nav><h1>My Account</h1><p>Trung tâm quản lý tài khoản, đơn hàng, địa chỉ và sản phẩm yêu thích của bạn tại VELNORA DAILY.</p></div>' +
        '<div class="acct-layout"><div class="acct-side">' +
        '<button type="button" class="acct-mtoggle" id="acct-mtoggle" aria-expanded="false" aria-controls="acct-nav">Menu tài khoản <span class="cur">' + label + '</span><svg viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg></button>' +
        '<nav class="acct-nav" id="acct-nav" aria-label="Menu tài khoản">' + navHTML + '</nav>' +
        '<div class="acct-side-foot"><button type="button" class="acct-logout" id="acct-logout"><svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>Đăng Xuất</button>' +
        '<p class="acct-side-note">Đăng xuất sẽ kết thúc phiên đăng nhập hiện tại và đưa bạn về trang chủ.</p></div></div>' +
        '<div class="acct-main">' + acctStatusHTML() + '<div id="acct-content"></div></div></div></div>';
      var loBtn = document.getElementById("acct-logout");
      if (loBtn) loBtn.addEventListener("click", doLogout);
      var mt = document.getElementById("acct-mtoggle"), anav = document.getElementById("acct-nav");
      if (mt && anav) mt.addEventListener("click", function(){
        var open = anav.classList.toggle("open");
        mt.setAttribute("aria-expanded", open);
      });
      loadAccountTab(tab, orderId);
    }
    function loadAccountTab(tab, orderId){
      var seq = ++acctRenderSeq;
      var box = document.getElementById("acct-content");
      if (!box) return;
      function alive(){ return seq === acctRenderSeq && document.getElementById("acct-content") === box; }
      function showError(err, retry){
        if (!alive()) return;
        if (handleAccountAuthError(err, "#/account" + (tab !== "overview" ? "/" + tab : ""))) return;
        box.innerHTML = acctErrorHTML(err && err.message);
        var b = box.querySelector("[data-acct-retry]");
        if (b) b.addEventListener("click", retry);
      }
      function markField(input, ok, msg){
        var f = input.closest(".field"); if (f) f.classList.toggle("invalid", !ok);
        input.setAttribute("aria-invalid", String(!ok));
        if (msg !== undefined) { var e = document.getElementById(input.id + "-err"); if (e) e.textContent = msg || ""; }
        return ok;
      }
      function mapServerErrors(err, map, statusEl, fallback){
        var mapped = false;
        if (err && err.errors) Object.keys(err.errors).forEach(function(key){
          var id = map[key], msg = err.errors[key] && err.errors[key][0];
          var inp = id && document.getElementById(id);
          if (inp && msg) { markField(inp, false, msg); mapped = true; }
        });
        if (statusEl) {
          statusEl.className = "acct-form-status err";
          statusEl.textContent = (err && err.status !== 422 && err.message) ? err.message
            : (mapped ? "Một số thông tin chưa hợp lệ — vui lòng kiểm tra các trường được đánh dấu."
                      : ((err && err.message) || fallback));
        }
        return mapped;
      }

      if (tab === "wishlist") {
        box.innerHTML = acctWishlistHTML();
        box.querySelectorAll("[data-awl-rm]").forEach(function(b){ b.addEventListener("click", function(){
          toggleWishlist(+b.getAttribute("data-awl-rm"));
        }); });
        var wrb = box.querySelector("[data-wish-retry]");
        if (wrb) wrb.addEventListener("click", function(){
          state.wishlistStatus = "loading"; render();
          WishlistService.load().then(function(){ refreshWishUI(); })
            .catch(function(){ state.wishlistStatus = "error"; render(); });
        });
        box.querySelectorAll("[data-awl-add]").forEach(function(b){ b.addEventListener("click", function(){ openQuickView(+b.getAttribute("data-awl-add")); }); });
        return;
      }

      if (tab === "reviews") {
        box.innerHTML = acctLoadingHTML("Đang tải đánh giá của bạn…");
        Promise.all([
          apiFetch(API_CONFIG.endpoints.customer + "/reviewable-items"),
          apiFetch(API_CONFIG.endpoints.customer + "/reviews")
        ]).then(function(results){
          if (!alive()) return;
          var reviewable = results[0].data.items || [];
          var mine = results[1].data || [];
          var head = '<div class="acct-sec-head"><h2>Đánh giá của tôi</h2>' +
            '<p>Đánh giá các sản phẩm bạn đã mua và nhận hàng. Đánh giá mới hoặc vừa sửa sẽ hiển thị công khai sau khi được kiểm duyệt.</p></div>';
          var waitHTML = '<h3 style="font-family:var(--font-display);font-size:22px;font-weight:500;color:var(--text-strong);margin:8px 0 14px">Sản phẩm chờ đánh giá</h3>' +
            (reviewable.length
              ? reviewable.map(function(item, i){
                  return '<div class="acct-card">' + reviewFormHTML({ prefix:"acct-rv-new-" + i, item:item }) + '</div>';
                }).join("")
              : '<div class="empty"><h3>Chưa có sản phẩm nào chờ đánh giá</h3><p>Sản phẩm từ đơn hàng đã giao thành công sẽ xuất hiện tại đây để bạn chia sẻ trải nghiệm.</p><a class="btn" href="#/shop">Khám Phá Sản Phẩm</a></div>');
          var mineHTML = '<h3 style="font-family:var(--font-display);font-size:22px;font-weight:500;color:var(--text-strong);margin:28px 0 14px">Đánh giá đã viết</h3>' +
            (mine.length
              ? mine.map(function(r, i){
                  var prod = r.product || {};
                  return '<article class="acct-card"><div class="acct-card-head"><div><h3>' +
                    (prod.slug ? '<a href="#/product/' + prod.id + '">' + esc(prod.name || "Sản phẩm") + '</a>' : esc(prod.name || "Sản phẩm")) +
                    '</h3><p>' + starRow(r.rating) + ' · ' + esc(fmtDate(r.created_at)) +
                    (r.is_verified_purchase ? ' · <span style="color:var(--success);font-weight:600">Đã mua hàng</span>' : "") + '</p></div>' +
                    '<span class="status-pill">' + esc(reviewStatusLabel(r.status)) + '</span></div>' +
                    (r.title ? '<p style="font-weight:600;color:var(--text-strong)">' + esc(r.title) + '</p>' : "") +
                    '<p style="white-space:pre-line;margin-top:6px">' + esc(r.content || "") + '</p>' +
                    (r.images && r.images.length ? '<div class="rv-imgs">' + r.images.map(function(im){
                      return '<img src="' + esc(im.url) + '" alt="Ảnh đánh giá của bạn" width="84" height="106" loading="lazy" decoding="async" />';
                    }).join("") + '</div>' : "") +
                    (r.status === "pending" ? '<p style="margin-top:10px">Đánh giá đang chờ kiểm duyệt và chưa hiển thị công khai.</p>' : "") +
                    (r.moderation_reason ? '<p style="margin-top:10px;color:var(--error)">Lý do kiểm duyệt: ' + esc(r.moderation_reason) + '</p>' : "") +
                    '<div class="row"><button type="button" class="btn sm ghost" data-rv-edit="' + i + '">Sửa Đánh Giá</button>' +
                    '<button type="button" class="rm-btn" data-rv-del="' + r.id + '">Xoá đánh giá</button></div>' +
                    '<div id="acct-rv-edit-' + i + '" hidden style="margin-top:16px">' +
                    reviewFormHTML({ prefix:"acct-rv-edit-form-" + i, review:r }) + '</div></article>';
                }).join("")
              : '<div class="empty"><h3>Bạn chưa viết đánh giá nào</h3><p>Đánh giá đầu tiên của bạn sẽ xuất hiện tại đây sau khi gửi.</p></div>');
          box.innerHTML = head + waitHTML + mineHTML;
          reviewable.forEach(function(item, i){
            bindReviewForm({ prefix:"acct-rv-new-" + i, item:item }, function(){ loadAccountTab("reviews"); });
          });
          mine.forEach(function(r, i){
            bindReviewForm({ prefix:"acct-rv-edit-form-" + i, review:r }, function(){ loadAccountTab("reviews"); });
          });
          box.querySelectorAll("[data-rv-edit]").forEach(function(b){
            b.addEventListener("click", function(){
              var el = document.getElementById("acct-rv-edit-" + b.getAttribute("data-rv-edit"));
              if (el) el.hidden = !el.hidden;
            });
          });
          box.querySelectorAll("[data-rv-del]").forEach(function(b){
            b.addEventListener("click", function(){
              if (!window.confirm("Xoá đánh giá này? Sản phẩm sẽ có thể được đánh giá lại.")) return;
              b.disabled = true;
              apiFetch(API_CONFIG.endpoints.customer + "/reviews/" + b.getAttribute("data-rv-del"), null,
                { method:"DELETE", body:{} })
              .then(function(body){
                toast(body.message || "Đã xóa đánh giá.");
                loadAccountTab("reviews");
              }).catch(function(err){
                b.disabled = false;
                if (handleAccountAuthError(err, "#/account/reviews")) return;
                toast(err.message || "Chưa xóa được đánh giá. Vui lòng thử lại.");
              });
            });
          });
        }).catch(function(err){ showError(err, function(){ loadAccountTab(tab, orderId); }); });
        return;
      }

      if (tab === "password") {
        box.innerHTML = acctPasswordHTML();
        var eyeOn = '<svg viewBox="0 0 24 24"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
        var eyeOff = '<svg viewBox="0 0 24 24"><path d="M4 4l16 16M9.9 5.9A9.4 9.4 0 0 1 12 5.5c6 0 9.5 6.5 9.5 6.5a17.6 17.6 0 0 1-3.3 3.9M6.1 8A16.9 16.9 0 0 0 2.5 12S6 18.5 12 18.5c1.2 0 2.3-.3 3.3-.7"/></svg>';
        box.querySelectorAll("[data-pw]").forEach(function(btn){ btn.addEventListener("click", function(){
          var inp = document.getElementById(btn.getAttribute("data-pw")); if (!inp) return;
          var show = inp.type === "password";
          inp.type = show ? "text" : "password";
          btn.setAttribute("aria-pressed", show); btn.setAttribute("aria-label", show ? "Ẩn mật khẩu" : "Hiện mật khẩu");
          btn.innerHTML = show ? eyeOff : eyeOn;
          inp.focus();
        }); });
        document.getElementById("acct-pw-form").addEventListener("submit", function(e){
          e.preventDefault();
          var cur = document.getElementById("apw-cur"), nw = document.getElementById("apw-new"),
              cf = document.getElementById("apw-confirm"), st = document.getElementById("apw-status"),
              submit = document.getElementById("apw-submit");
          var ok = true;
          ok = markField(cur, cur.value.length > 0, "Vui lòng nhập mật khẩu hiện tại.") && ok;
          ok = markField(nw, nw.value.length >= 8 && /[A-Za-zÀ-ỹ]/.test(nw.value) && /\d/.test(nw.value),
            "Mật khẩu mới cần ít nhất 8 ký tự, gồm cả chữ và số.") && ok;
          if (nw.value && cur.value && nw.value === cur.value)
            ok = markField(nw, false, "Mật khẩu mới cần khác mật khẩu hiện tại.") && ok;
          ok = markField(cf, cf.value === nw.value && cf.value.length > 0, "Mật khẩu xác nhận chưa khớp.") && ok;
          if (!ok) { st.className = "acct-form-status err"; st.textContent = "Một số thông tin chưa hợp lệ — vui lòng kiểm tra các trường được đánh dấu."; return; }
          submit.disabled = true; st.className = "acct-form-status"; st.textContent = "Đang đổi mật khẩu…";
          AuthService.changePassword({
            current_password: cur.value, new_password: nw.value, new_password_confirmation: cf.value
          }).then(function(body){
            cur.value = ""; nw.value = ""; cf.value = "";
            [cur, nw, cf].forEach(function(i){ i.type = "password"; });
            submit.disabled = false;
            st.className = "acct-form-status ok";
            st.textContent = body.message || "Đã đổi mật khẩu thành công.";
            toast("Đã đổi mật khẩu thành công");
          }).catch(function(err){
            submit.disabled = false;
            if (handleAccountAuthError(err, "#/account/password")) return;
            mapServerErrors(err, { current_password:"apw-cur", new_password:"apw-new",
              new_password_confirmation:"apw-confirm" }, st, "Chưa đổi được mật khẩu. Vui lòng thử lại.");
          });
        });
        return;
      }

      if (tab === "overview") {
        box.innerHTML = acctLoadingHTML();
        apiFetch(API_CONFIG.endpoints.customer + "/overview").then(function(body){
          if (!alive()) return;
          accountCache.overview = body.data;
          accountCache.defaultAddress = body.data.default_address || null;
          if (body.data.user) AUTH.user = body.data.user;
          box.innerHTML = acctOverviewHTML(body.data);
        }).catch(function(err){ showError(err, function(){ loadAccountTab(tab, orderId); }); });
        return;
      }

      if (tab === "profile") {
        box.innerHTML = acctLoadingHTML("Đang tải thông tin cá nhân…");
        apiFetch(API_CONFIG.endpoints.customer + "/profile").then(function(body){
          if (!alive()) return;
          AUTH.user = body.data;
          box.innerHTML = acctProfileHTML(body.data);
          var form = document.getElementById("acct-profile-form");
          var ids = ["ap-name","ap-phone","ap-dob","ap-last","ap-first","ap-gender"];
          var fields = ids.map(function(id){ return document.getElementById(id); });
          var editBtn = document.getElementById("ap-edit"), saveBtn = document.getElementById("ap-save"),
              cancelBtn = document.getElementById("ap-cancel"), status = document.getElementById("ap-status");
          var original = {};
          fields.forEach(function(i){ original[i.id] = i.value; });
          function setEditing(on){
            fields.forEach(function(i){ i.disabled = !on; });
            editBtn.hidden = on; saveBtn.hidden = !on; cancelBtn.hidden = !on;
            if (on) fields[0].focus();
          }
          editBtn.addEventListener("click", function(){ setEditing(true); status.textContent = ""; status.className = "acct-form-status"; });
          cancelBtn.addEventListener("click", function(){
            fields.forEach(function(i){ i.value = original[i.id]; markField(i, true); });
            status.textContent = ""; setEditing(false); editBtn.focus();
          });
          form.addEventListener("submit", function(e){
            e.preventDefault();
            var name = document.getElementById("ap-name"), phone = document.getElementById("ap-phone"),
                dob = document.getElementById("ap-dob");
            var ok = true;
            ok = markField(name, name.value.trim().length >= 2) && ok;
            ok = markField(phone, phone.value.trim() === "" ||
              /^0(3|5|7|8|9)\d{8}$/.test(phone.value.trim().replace(/[\s.]/g, "").replace(/^\+84/, "0"))) && ok;
            var dobOk = dob.value === "";
            if (!dobOk){ var d = new Date(dob.value + "T00:00:00"); dobOk = !isNaN(d) && d <= new Date() && d.getFullYear() >= 1900; }
            ok = markField(dob, dobOk) && ok;
            if (!ok) { status.className = "acct-form-status err"; status.textContent = "Một số thông tin chưa hợp lệ — vui lòng kiểm tra các trường được đánh dấu."; return; }
            saveBtn.disabled = true; status.className = "acct-form-status"; status.textContent = "Đang lưu thay đổi…";
            apiFetch(API_CONFIG.endpoints.customer + "/profile", null, { method:"PUT", body:{
              name: name.value.trim(), phone: phone.value.trim() || null,
              first_name: document.getElementById("ap-first").value.trim() || null,
              last_name: document.getElementById("ap-last").value.trim() || null,
              date_of_birth: dob.value || null,
              gender: document.getElementById("ap-gender").value || null
            } }).then(function(res){
              AUTH.user = res.data; resetAccountCache();
              fields.forEach(function(i){ original[i.id] = i.value; });
              saveBtn.disabled = false; setEditing(false);
              status.className = "acct-form-status ok";
              status.textContent = res.message || "Đã cập nhật thông tin cá nhân.";
              toast("Đã cập nhật thông tin cá nhân");
            }).catch(function(err){
              saveBtn.disabled = false;
              if (handleAccountAuthError(err, "#/account/profile")) return;
              mapServerErrors(err, { name:"ap-name", phone:"ap-phone", date_of_birth:"ap-dob",
                first_name:"ap-first", last_name:"ap-last", gender:"ap-gender" },
                status, "Chưa lưu được thay đổi. Vui lòng thử lại.");
            });
          });
        }).catch(function(err){ showError(err, function(){ loadAccountTab(tab, orderId); }); });
        return;
      }

      if (tab === "orders") {
        box.innerHTML = acctOrdersHTML();
        var list = document.getElementById("acct-orders-list");
        function fetchOrders(){
          list.innerHTML = acctLoadingHTML("Đang tải đơn hàng…");
          var params = { sort:acctOrderSort, page:acctOrderPage, per_page:10 };
          if (acctOrderFilter !== "all") params.order_status = acctOrderFilter;
          if (acctOrderQuery) params.keyword = acctOrderQuery;
          apiFetch(API_CONFIG.endpoints.customer + "/orders", params).then(function(body){
            if (!alive()) return;
            list.innerHTML = acctOrdersListHTML(body);
            list.querySelectorAll("[data-order-page]").forEach(function(b){ b.addEventListener("click", function(){
              acctOrderPage += b.getAttribute("data-order-page") === "next" ? 1 : -1;
              if (acctOrderPage < 1) acctOrderPage = 1;
              fetchOrders();
            }); });
          }).catch(function(err){
            if (!alive()) return;
            if (handleAccountAuthError(err, "#/account/orders")) return;
            list.innerHTML = acctErrorHTML(err && err.message);
            var b = list.querySelector("[data-acct-retry]");
            if (b) b.addEventListener("click", fetchOrders);
          });
        }
        box.querySelectorAll("[data-of]").forEach(function(chip){ chip.addEventListener("click", function(){
          acctOrderFilter = chip.getAttribute("data-of"); acctOrderPage = 1;
          box.querySelectorAll("[data-of]").forEach(function(x){ x.setAttribute("aria-pressed", x === chip); });
          fetchOrders();
        }); });
        document.getElementById("acct-order-search").addEventListener("submit", function(e){
          e.preventDefault();
          acctOrderQuery = document.getElementById("acct-order-q").value.trim();
          acctOrderSort = document.getElementById("acct-order-sort").value;
          acctOrderPage = 1;
          fetchOrders();
        });
        document.getElementById("acct-order-sort").addEventListener("change", function(){
          acctOrderSort = this.value; acctOrderPage = 1; fetchOrders();
        });
        fetchOrders();
        return;
      }

      if (tab === "order") {
        box.innerHTML = acctLoadingHTML("Đang tải chi tiết đơn hàng…");
        apiFetch(API_CONFIG.endpoints.customer + "/orders/" + encodeURIComponent(orderId)).then(function(body){
          if (!alive()) return;
          box.innerHTML = acctOrderDetailHTML(body.data);
          bindCopyButtons(box);
          var cancelBtn = document.getElementById("acct-order-cancel");
          if (cancelBtn) cancelBtn.addEventListener("click", function(){
            if (!window.confirm("Bạn chắc chắn muốn hủy đơn hàng này? Tồn kho giữ chỗ sẽ được giải phóng.")) return;
            cancelBtn.disabled = true;
            apiFetch(API_CONFIG.endpoints.customer + "/orders/" + encodeURIComponent(orderId) + "/cancel", null,
              { method:"POST", body:{ reason:"Khách hàng hủy đơn" } }).then(function(){
              toast("Đã hủy đơn hàng");
              loadAccountTab(tab, orderId);
            }).catch(function(err){
              cancelBtn.disabled = false;
              var st = document.getElementById("acct-order-cancel-status");
              if (st) { st.style.color = "var(--error)"; st.textContent = err.message || "Chưa hủy được đơn hàng. Vui lòng thử lại."; }
            });
          });
        }).catch(function(err){
          if (err && err.status === 404 && alive()) {
            box.innerHTML = '<div class="empty"><h3>Không tìm thấy đơn hàng</h3><p>Đơn hàng này không tồn tại trong tài khoản của bạn.</p>' +
              '<a class="btn" href="#/account/orders">Quay Lại Lịch Sử Đơn Hàng</a></div>';
            return;
          }
          showError(err, function(){ loadAccountTab(tab, orderId); });
        });
        return;
      }

      if (tab === "addresses") {
        box.innerHTML = acctLoadingHTML("Đang tải sổ địa chỉ…");
        var loadAddresses = function(){
          return apiFetch(API_CONFIG.endpoints.customer + "/addresses").then(function(body){
            if (!alive()) return;
            accountCache.addresses = body.data || [];
            accountCache.defaultAddress = accountCache.addresses.filter(function(a){ return a.is_default; })[0] || null;
            box.innerHTML = acctAddressesHTML(accountCache.addresses);
            bindAddresses();
          }).catch(function(err){ showError(err, function(){ loadAccountTab(tab, orderId); }); });
        };
        function bindAddresses(){
          var aForm = document.getElementById("acct-addr-form"),
              aStatus = document.getElementById("aa-status"),
              editingId = null;
          function openForm(address){
            editingId = address ? address.id : null;
            document.getElementById("aa-form-title").textContent = address ? "Chỉnh sửa địa chỉ" : "Thêm địa chỉ mới";
            document.getElementById("aa-label").value = address ? (address.label || "") : "";
            document.getElementById("aa-name").value = address ? (address.recipient_name || "") : "";
            document.getElementById("aa-phone").value = address ? (address.phone || "") : "";
            document.getElementById("aa-province").value = address ? (address.province || "") : "";
            document.getElementById("aa-district").value = address ? (address.district || "") : "";
            document.getElementById("aa-ward").value = address ? (address.ward || "") : "";
            document.getElementById("aa-detail").value = address ? (address.address_line || "") : "";
            document.getElementById("aa-postal").value = address ? (address.postal_code || "") : "";
            document.getElementById("aa-default").checked = !!(address && address.is_default);
            aForm.querySelectorAll(".field.invalid").forEach(function(f){ f.classList.remove("invalid"); });
            aStatus.textContent = "";
            aForm.hidden = false;
            document.getElementById("aa-name").focus();
          }
          document.getElementById("acct-addr-add").addEventListener("click", function(){ openForm(null); });
          document.getElementById("aa-cancel").addEventListener("click", function(){
            aForm.reset(); aForm.hidden = true; editingId = null;
            document.getElementById("acct-addr-add").focus();
          });
          box.querySelectorAll("[data-addr-edit]").forEach(function(b){ b.addEventListener("click", function(){
            var id = +b.getAttribute("data-addr-edit");
            openForm((accountCache.addresses || []).filter(function(a){ return a.id === id; })[0] || null);
          }); });
          box.querySelectorAll("[data-addr-default]").forEach(function(b){ b.addEventListener("click", function(){
            b.disabled = true;
            apiFetch(API_CONFIG.endpoints.customer + "/addresses/" + b.getAttribute("data-addr-default") + "/default",
              null, { method:"POST" }).then(function(){
                toast("Đã đặt làm địa chỉ mặc định"); resetAccountCache(); return loadAddresses();
              }).catch(function(err){
                b.disabled = false;
                if (handleAccountAuthError(err, "#/account/addresses")) return;
                toast((err && err.message) || "Chưa đặt được địa chỉ mặc định. Vui lòng thử lại.");
              });
          }); });
          box.querySelectorAll("[data-addr-del]").forEach(function(b){ b.addEventListener("click", function(){
            var confirmed = true;
            try { confirmed = window.confirm("Bạn chắc chắn muốn xoá địa chỉ này?"); } catch (e) {}
            if (!confirmed) return;
            b.disabled = true;
            apiFetch(API_CONFIG.endpoints.customer + "/addresses/" + b.getAttribute("data-addr-del"),
              null, { method:"DELETE" }).then(function(){
                toast("Đã xoá địa chỉ giao hàng"); resetAccountCache(); return loadAddresses();
              }).catch(function(err){
                b.disabled = false;
                if (handleAccountAuthError(err, "#/account/addresses")) return;
                toast((err && err.message) || "Chưa xoá được địa chỉ. Vui lòng thử lại.");
              });
          }); });
          aForm.addEventListener("submit", function(e){
            e.preventDefault();
            function req(id, test){ var inp = document.getElementById(id); return markField(inp, test(inp.value.trim())); }
            var ok = true;
            ok = req("aa-name", function(v){ return v.length >= 2; }) && ok;
            ok = req("aa-phone", function(v){ return /^0(3|5|7|8|9)\d{8}$/.test(v.replace(/[\s.]/g, "").replace(/^\+84/, "0")); }) && ok;
            ok = req("aa-province", function(v){ return v.length > 0; }) && ok;
            ok = req("aa-detail", function(v){ return v.length > 0; }) && ok;
            if (!ok) { aStatus.className = "acct-form-status err"; aStatus.textContent = "Một số thông tin chưa hợp lệ — vui lòng kiểm tra các trường được đánh dấu."; return; }
            var saveBtn = document.getElementById("aa-save");
            saveBtn.disabled = true; aStatus.className = "acct-form-status"; aStatus.textContent = "Đang lưu địa chỉ…";
            var payload = {
              label: document.getElementById("aa-label").value.trim() || null,
              recipient_name: document.getElementById("aa-name").value.trim(),
              phone: document.getElementById("aa-phone").value.trim(),
              province: document.getElementById("aa-province").value.trim(),
              district: document.getElementById("aa-district").value.trim() || null,
              ward: document.getElementById("aa-ward").value.trim() || null,
              address_line: document.getElementById("aa-detail").value.trim(),
              postal_code: document.getElementById("aa-postal").value.trim() || null,
              country_code: "VN",
              is_default: document.getElementById("aa-default").checked
            };
            var path = API_CONFIG.endpoints.customer + "/addresses" + (editingId ? "/" + editingId : "");
            apiFetch(path, null, { method: editingId ? "PUT" : "POST", body:payload }).then(function(){
              toast(editingId ? "Đã cập nhật địa chỉ giao hàng" : "Đã thêm địa chỉ giao hàng");
              resetAccountCache();
              return loadAddresses();
            }).catch(function(err){
              saveBtn.disabled = false;
              if (handleAccountAuthError(err, "#/account/addresses")) return;
              mapServerErrors(err, { label:"aa-label", recipient_name:"aa-name", phone:"aa-phone",
                province:"aa-province", district:"aa-district", ward:"aa-ward",
                address_line:"aa-detail", postal_code:"aa-postal" },
                aStatus, "Chưa lưu được địa chỉ. Vui lòng thử lại.");
            });
          });
        }
        loadAddresses();
        return;
      }

      box.innerHTML = acctLoadingHTML();
    }
    /* ================= ROUTER ================= */
    var app = document.getElementById("app"), currentRoute = { name:"home" };
    function parseRouteString(hashStr){
      var h = String(hashStr == null ? "" : hashStr).replace(/^#\/?/, "");
      var parts = h.split("?"), path = parts[0], params = {};
      (parts[1] || "").split("&").forEach(function(kv){ if (!kv) return; var p = kv.split("="); params[decodeURIComponent(p[0])] = decodeURIComponent(p[1] || ""); });
      var seg = path.split("/").filter(Boolean);
      if (!seg.length) return { name:"home", params:params };
      if (seg[0] === "shop") return { name:"shop", params:params };
      if (seg[0] === "collections") return { name:"collections", params:params };
      if (seg[0] === "product") return { name:"product", params:params, id:+seg[1] };
      if (seg[0] === "search") return { name:"search", params:params };
      if (seg[0] === "wishlist") return { name:"wishlist", params:params };
      if (seg[0] === "cart") return { name:"cart", params:params };
      if (seg[0] === "checkout") return { name:"checkout", params:params };
      if (seg[0] === "about") return { name:"about", params:params };
      if (seg[0] === "contact") return { name:"contact", params:params };
      if (seg[0] === "account" && seg[1] === "orders" && seg[2]) return { name:"account", params:params, tab:"order", orderId:seg[2] };
      if (seg[0] === "account") return { name:"account", params:params, tab:seg[1] || "overview" };
      if (seg[0] === "login") return { name:"login", params:params };
      if (seg[0] === "register") return { name:"register", params:params };
      if (seg[0] === "forgot-password") return { name:"forgot", params:params };
      if (seg[0] === "reset-password") return { name:"reset", params:params };
      if (seg[0] === "page") return { name:"page", params:params, page:seg[1] };
      if (seg[0] === "order-success" || seg[0] === "order-lookup") return { name:"success", params:params };
      return { name:"notfound", params:params };
    }
    function parseHash(){ return parseRouteString(location.hash); }
    var ROUTE_META = {
      home:["VELNORA DAILY — Thời Trang Nữ Tối Giản Cao Cấp","VELNORA DAILY — Thời trang nữ tối giản cao cấp. Những thiết kế vượt thời gian, thanh lịch và tinh tế cho tủ đồ hiện đại."],
      shop:["Tất Cả Sản Phẩm — VELNORA DAILY","Khám phá toàn bộ thiết kế tối giản của VELNORA DAILY: trench coat, blazer, váy lụa, áo len, linen thanh lịch."],
      collections:["Bộ Sưu Tập — VELNORA DAILY","Các bộ sưu tập của VELNORA DAILY — thiết kế tối giản, thanh lịch cho mỗi ngày."],
      wishlist:["Danh Sách Yêu Thích — VELNORA DAILY","Những thiết kế bạn đã lưu lại tại VELNORA DAILY."],
      account:["Tài Khoản Của Tôi — VELNORA DAILY","Trung tâm tài khoản VELNORA DAILY: tổng quan, thông tin cá nhân, lịch sử đơn hàng, sổ địa chỉ và sản phẩm yêu thích."],
      login:["Đăng Nhập — VELNORA DAILY","Đăng nhập tài khoản VELNORA DAILY để quản lý đơn hàng, địa chỉ và sản phẩm yêu thích."],
      register:["Đăng Ký Tài Khoản — VELNORA DAILY","Tạo tài khoản VELNORA DAILY để theo dõi đơn hàng, lưu địa chỉ và mua sắm thuận tiện hơn."],
      forgot:["Quên Mật Khẩu — VELNORA DAILY","Nhận liên kết đặt lại mật khẩu tài khoản VELNORA DAILY qua email đăng ký."],
      reset:["Đặt Lại Mật Khẩu — VELNORA DAILY","Đặt lại mật khẩu tài khoản VELNORA DAILY bằng liên kết trong email."],
      cart:["Giỏ Hàng — VELNORA DAILY","Kiểm tra giỏ hàng, áp dụng mã giảm giá và xem phí vận chuyển tại VELNORA DAILY."],
      checkout:["Thanh Toán — VELNORA DAILY","Điền thông tin giao hàng và xem lại đơn hàng tại VELNORA DAILY."],
      success:["Đơn Hàng — VELNORA DAILY","Xác nhận đặt hàng và tra cứu đơn hàng tại VELNORA DAILY."],
      about:["Về VELNORA DAILY — Simplicity is the New Elegance","Câu chuyện thương hiệu VELNORA DAILY: thời trang nữ tối giản, thanh lịch và vượt thời gian, thiết kế tại Hà Nội."],
      contact:["Liên Hệ — VELNORA DAILY","Liên hệ VELNORA DAILY để được tư vấn chọn size, đơn hàng và đổi trả."],
      search:["Tìm Kiếm — VELNORA DAILY","Tìm kiếm sản phẩm tại VELNORA DAILY."],
      notfound:["Không tìm thấy trang — VELNORA DAILY","Trang bạn tìm không tồn tại trên website VELNORA DAILY."]
    };
    function syncMeta(r){
      var m = ROUTE_META[r.name] || ROUTE_META.home;
      if (r.name === "product") { var p = byId(r.id); if (p) m = [p.metaTitle || (p.name + " — VELNORA DAILY"), p.metaDescription || p.shortDesc || p.desc]; }
      if (r.name === "page") { var pg = PAGES[r.page]; if (pg) m = [pg.title + " — VELNORA DAILY", pg.desc || ROUTE_META.home[1]]; }
      document.title = m[0];
      var md = document.querySelector('meta[name="description"]'); if (md) md.setAttribute("content", m[1]);
      /* JSON-LD Product cho PDP từ dữ liệu API thật (tên, mô tả, ảnh, SKU, giá VND,
         tình trạng còn hàng theo tồn khả dụng) — AggregateRating chỉ khi có đánh giá đã duyệt thật, không canonical
         vì storefront dùng hash route và chưa có domain chính thức. */
      var prevLd = document.getElementById("pd-jsonld");
      if (r.name === "product") {
        var pp = byId(r.id);
        if (pp) {
          var ts = pp.sizes.reduce(function(a, s){ return a + s.stock; }, 0);
          var ld = { "@@context":"https://schema.org", "@type":"Product", name:pp.name, description:pp.desc, image:pp.images.slice(), category:pp.category, material:pp.mat, sku:pp.sku, mpn:pp.sku,
            brand:{ "@type":"Brand", name:pp.brand || "VELNORA DAILY" },
            offers:{ "@type":"Offer", priceCurrency:"VND", price:pp.price, availability: ts > 0 ? "https://schema.org/InStock" : "https://schema.org/OutOfStock" } };
          /* AggregateRating chỉ khi có đánh giá đã duyệt thật từ API */
          if (pp.reviewsCount > 0 && pp.ratingAvg) {
            ld.aggregateRating = { "@type":"AggregateRating", ratingValue:(+pp.ratingAvg).toFixed(1), reviewCount:pp.reviewsCount, bestRating:5, worstRating:1 };
          }
          var ldEl = prevLd || document.createElement("script");
          ldEl.type = "application/ld+json"; ldEl.id = "pd-jsonld"; ldEl.textContent = JSON.stringify(ld);
          if (!prevLd) document.head.appendChild(ldEl);
        } else if (prevLd) prevLd.remove();
      } else if (prevLd) prevLd.remove();
      document.querySelectorAll("nav.main [data-nav]").forEach(function(a){
        var key = a.getAttribute("data-nav"), on =
          (key === "new" && r.name === "shop" && r.params.collection === "new") ||
          (key === "collections" && r.name === "collections") ||
          (key === "about" && r.name === "about");
        a.classList.toggle("active", !!on);
      });
    }
    function viewNotFound(){
      app.innerHTML = '<div class="wrap"><div class="empty" style="margin:80px 0 96px"><p class="eyebrow">404</p><h3 style="margin-top:10px">Không tìm thấy trang</h3><p>Đường dẫn này không tồn tại hoặc đã thay đổi. Bạn có thể quay về trang chủ hoặc xem tất cả sản phẩm.</p><div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap"><a class="btn" href="#/">Về Trang Chủ</a><a class="btn ghost" href="#/shop">Xem Sản Phẩm</a></div></div></div>';
    }
    function render(routeOverride){
      /* Trước khi rời PLP: ghi lại vị trí cuộn để quay lại từ PDP khôi phục đúng chỗ */
      if (currentRoute.name === "shop" && typeof plpSaved !== "undefined" && plpSaved) plpSaved.scrollY = window.scrollY;
      /* routeOverride: điều hướng trực tiếp từ goToProduct — không phụ thuộc location.hash/hashchange */
      currentRoute = routeOverride || parseHash();
      closeLayers();
      var r = currentRoute;
      /* — CHỐT TÁCH ACCOUNT / AUTHENTICATION —
         Phiên thật từ AuthService (khôi phục qua /auth/me khi boot): vào
         #/account khi chưa đăng nhập chuyển thẳng sang #/login — KHÔNG
         render dữ liệu tài khoản trước khi chuyển — ghi nhớ đích quay lại
         (#/account/… kể cả chi tiết đơn). Đã đăng nhập mà vào trang auth
         (#/login · #/register · #/forgot-password · #/reset-password)
         thì chuyển về #/account. */
      if (r.name === "account" && !isAuthed()){
        authReturnTo = r.tab === "order" && r.orderId ? "#/account/orders/" + r.orderId
          : "#/account" + (r.tab && r.tab !== "overview" ? "/" + r.tab : "");
        authFlash = "Bạn cần đăng nhập để truy cập trang tài khoản của mình.";
        try { history.replaceState(null, "", "#/login"); } catch (e) {}
        handledHash = location.hash;
        r = { name:"login", params:{} }; currentRoute = r;
      } else if ((r.name === "login" || r.name === "register" || r.name === "forgot" || r.name === "reset") && isAuthed()){
        try { history.replaceState(null, "", "#/account"); } catch (e) {}
        handledHash = location.hash;
        r = { name:"account", params:{}, tab:"overview" }; currentRoute = r;
      }
      if (catalogState.status !== "ready" && ["home","collections","shop","product","search","wishlist","cart","checkout"].indexOf(r.name) >= 0) {
        app.innerHTML = catalogState.status === "error" ? catalogErrorHTML() : catalogLoadingHTML();
        bindCatalogRetry(app);
      }
      else if (r.name === "home") viewHome();
      else if (r.name === "collections") { viewHome(); requestAnimationFrame(function(){ var el = document.getElementById("collections"); if (el) el.scrollIntoView(); }); }
      else if (r.name === "shop") viewShop(r.params);
      else if (r.name === "product") viewProduct(r.id, r.params);
      else if (r.name === "search") viewSearch(r.params.q || "");
      else if (r.name === "wishlist") viewWishlist();
      else if (r.name === "account") viewAccount(r.tab, r.orderId);
      else if (r.name === "login") viewAuth("login");
      else if (r.name === "register") viewAuth("register");
      else if (r.name === "forgot") viewAuth("forgot");
      else if (r.name === "reset") viewAuth("reset", r.params);
      else if (r.name === "cart") viewCart();
      else if (r.name === "checkout") viewCheckout();
      else if (r.name === "about") viewAbout();
      else if (r.name === "contact") viewContact();
      else if (r.name === "page") viewPage(r.page);
      else if (r.name === "success") viewSuccess();
      else viewNotFound();
      syncMeta(r);
      if (r.name === "shop" && typeof plpRestoreScrollY !== "undefined" && plpRestoreScrollY) {
        var y = plpRestoreScrollY; plpRestoreScrollY = null;
        requestAnimationFrame(function(){ window.scrollTo({ top:y, behavior:"instant" }); });
      }
      else if (r.name !== "collections") window.scrollTo({ top:0, behavior:"instant" });
      app.focus({ preventScroll:true });
    }
    /* Bọc trong hàm vô danh: addEventListener truyền đối tượng sự kiện vào hàm nghe,
       nếu đưa render trực tiếp, sự kiện sẽ bị hiểu nhầm là routeOverride → rơi vào 404.
       handledHash khử trùng lặp: một lần Back/Forward có thể bắn cả popstate lẫn
       hashchange — chỉ render ở sự kiện đầu tiên; navigateTo (điều hướng chủ động)
       cũng ghi handledHash để sự kiện đến muộn không render lại lần hai. */
    var handledHash = location.hash;
    function onExternalNav(){
      var h = location.hash;
      if (h === handledHash) return;
      handledHash = h;
      render();
    }
    window.addEventListener("hashchange", onExternalNav);
    window.addEventListener("popstate", onExternalNav);
    /* ===== ĐIỀU HƯỚNG PDP TRỰC TIẾP — không phụ thuộc hashchange =====
       Bằng chứng thực tế: bấm thật vào nút XEM CHI TIẾT SẢN PHẨM trong Quick View không
       chuyển trang dù href đúng — điều hướng hash gốc của thẻ <a> bị môi trường nhúng
       nuốt mất. Mọi đường vào PDP nay đi qua goToProduct: đóng Quick View/scrim, bỏ khoá
       cuộn, render PDP đúng sản phẩm/màu/size trực tiếp vào DOM, cuộn lên đầu trang và
       cập nhật title/meta/recently viewed qua render(); URL chỉ được đồng bộ SAU bằng
       history.pushState/replaceState (không bắn hashchange, không render ngược). */
    function navError(msg){
      var old = document.getElementById("nav-error"); if (old) old.remove();
      var bar = document.createElement("div");
      bar.className = "nav-error"; bar.id = "nav-error"; bar.setAttribute("role", "alert");
      var span = document.createElement("span"); span.textContent = msg; bar.appendChild(span);
      var b = document.createElement("button"); b.type = "button"; b.textContent = "Đóng";
      b.addEventListener("click", function(){ bar.remove(); });
      bar.appendChild(b); document.body.appendChild(bar);
      setTimeout(function(){ if (bar.parentNode) bar.remove(); }, 7000);
    }
    function goToProduct(id, color, size){
      var p = byId(id);
      if (!p) { navError("Không mở được trang chi tiết: sản phẩm không còn tồn tại. Vui lòng chọn một sản phẩm khác."); return false; }
      var params = {};
      if (color && p.colors.some(function(c){ return c.name === color; })) params.color = color;
      if (size) params.size = size;
      var qs = [];
      if (params.color) qs.push("color=" + encodeURIComponent(params.color));
      if (params.size) qs.push("size=" + encodeURIComponent(params.size));
      var hash = "#/product/" + id + (qs.length ? "?" + qs.join("&") : "");
      try {
        closeLayers();
        document.body.style.overflow = "";
        render({ name:"product", id:id, params:params });
      } catch (err) {
        if (window.console && console.error) console.error(err);
        document.body.style.overflow = "";
        navError("Đã xảy ra lỗi khi mở trang chi tiết sản phẩm. Vui lòng bấm lại để thử mở sản phẩm.");
        return false;
      }
      try { history.pushState(null, "", hash); }
      catch (e1) { try { history.replaceState(null, "", hash); } catch (e2) { /* PDP đã hiển thị — giữ nguyên URL */ } }
      return true;
    }
    /* Mọi thẻ <a> trỏ tới PDP ở bất kỳ đâu (thẻ sản phẩm, giỏ hàng, yêu thích, gợi ý phối
       đồ trong PDP…) đều được điều hướng chủ động qua goToProduct thay vì chờ hashchange.
       Handler này chỉ xử lý đúng các link sản phẩm; không chặn control nào khác. */
    document.addEventListener("click", function(e){
      if (e.defaultPrevented) return;
      var t = e.target;
      var a = t && t.closest ? t.closest('a[href^="#/product/"]') : null;
      if (!a) return;
      var m = (a.getAttribute("href") || "").match(/^#\/product\/(\d+)(?:\?(.*))?$/);
      if (!m) return;
      var params = {};
      (m[2] || "").split("&").forEach(function(kv){
        if (!kv) return; var kvp = kv.split("=");
        try { params[decodeURIComponent(kvp[0])] = decodeURIComponent(kvp[1] || ""); } catch (err) {}
      });
      e.preventDefault();
      goToProduct(+m[1], params.color, params.size);
    });
    /* ===== ĐIỀU HƯỚNG TRANG DỊCH VỤ TRỰC TIẾP — không phụ thuộc hashchange =====
       Cùng lỗi gốc với PDP trước đây: 8 mục DỊCH VỤ KHÁCH HÀNG ở footer (7 trang
       #/page/... và mục Liên hệ #/contact) là thẻ <a> thuần chỉ chờ điều hướng hash
       gốc + hashchange, bị khung xem trước nuốt mất nên bấm không chuyển trang.
       Mọi đường vào trang dịch vụ nay đi qua goToServicePage — hàm duy nhất: đóng
       overlay/drawer, bỏ khoá cuộn, render ngay nội dung chi tiết của đúng dịch vụ,
       cuộn lên đầu, cập nhật title/meta qua render(); URL chỉ đồng bộ SAU bằng
       history.pushState/replaceState. Render lỗi thì hiện thông báo rõ thay vì đứng im. */
    function goToServicePage(key){
      var isContact = key === "contact";
      if (!isContact && !PAGES[key]) {
        navError("Không mở được trang dịch vụ này: nội dung không còn tồn tại. Vui lòng chọn một mục khác trong Dịch Vụ Khách Hàng.");
        return false;
      }
      try {
        closeLayers();
        document.body.style.overflow = "";
        render(isContact ? { name:"contact", params:{} } : { name:"page", page:key, params:{} });
      } catch (err) {
        if (window.console && console.error) console.error(err);
        document.body.style.overflow = "";
        navError("Đã xảy ra lỗi khi mở trang dịch vụ. Vui lòng bấm lại mục dịch vụ để thử lại.");
        return false;
      }
      var hash = isContact ? "#/contact" : "#/page/" + key;
      try { history.pushState(null, "", hash); }
      catch (e1) { try { history.replaceState(null, "", hash); } catch (e2) { /* Trang dịch vụ đã hiển thị — giữ nguyên URL */ } }
      return true;
    }
    /* Mọi thẻ <a> trỏ tới trang dịch vụ ở bất kỳ đâu — 8 mục footer, khối "Các Dịch Vụ
       Khác" trong từng trang dịch vụ, link trong nội dung bài viết và các nút CTA —
       đều được điều hướng chủ động qua goToServicePage thay vì chờ hashchange. */
    document.addEventListener("click", function(e){
      if (e.defaultPrevented) return;
      var t = e.target;
      var a = t && t.closest ? t.closest('a[href^="#/page/"], a[href="#/contact"]') : null;
      if (!a) return;
      var href = a.getAttribute("href") || "";
      var key = null;
      if (href === "#/contact") key = "contact";
      else { var m = href.match(/^#\/page\/([a-z0-9-]+)$/); if (m) key = m[1]; }
      if (!key) return;
      e.preventDefault();
      goToServicePage(key);
    });
    /* ===== ĐIỀU HƯỚNG NỘI BỘ CHỦ ĐỘNG TOÀN SITE — không phụ thuộc duy nhất hashchange =====
       Cùng lỗi gốc với PDP và trang dịch vụ: breadcrumb "Trang chủ" (#/), logo
       header/footer, menu chính, mega menu, menu mobile, CTA và mọi link #/...
       khác trước đây chỉ là thẻ <a> thuần chờ điều hướng hash gốc + hashchange,
       bị khung xem trước nuốt mất nên bấm không chuyển trang (điển hình: đang ở
       trang Câu hỏi thường gặp bấm "Trang chủ" không về được Homepage).
       navigateTo là hàm điều hướng duy nhất cho mọi route còn lại: đóng
       overlay/drawer/mega menu, bỏ khoá cuộn, đồng bộ URL bằng pushState TRƯỚC
       khi render (để code đọc location.hash như khôi phục PLP thấy đúng route
       đích; pushState không bắn hashchange nên không render ngược), rồi render
       trực tiếp trang đích — render() tự cuộn lên đầu (trừ route Bộ Sưu Tập vốn
       cuộn tới section #collections có chủ đích), cập nhật title/meta và hiện
       404 rõ ràng với route không tồn tại. Render lỗi thì báo rõ thay vì đứng im. */
    function navigateTo(hash){
      if (typeof hash !== "string" || hash.indexOf("#/") !== 0) return false;
      var route = parseRouteString(hash);
      try {
        closeLayers();
        document.querySelectorAll(".mega.open").forEach(function(mg){ mg.classList.remove("open"); mg.setAttribute("aria-hidden", "true"); });
        ["nav-clothing","nav-collections"].forEach(function(nid){ var nc = document.getElementById(nid); if (nc) nc.setAttribute("aria-expanded", "false"); });
        document.body.style.overflow = "";
        try {
          if (hash === location.hash) history.replaceState(null, "", hash);
          else history.pushState(null, "", hash);
        } catch (e1) {
          try { history.replaceState(null, "", hash); } catch (e2) { /* Trang đích vẫn hiển thị — giữ nguyên URL */ }
        }
        handledHash = location.hash;
        render(route);
      } catch (err) {
        if (window.console && console.error) console.error(err);
        document.body.style.overflow = "";
        navError("Đã xảy ra lỗi khi chuyển trang. Vui lòng bấm lại để thử lại.");
        return false;
      }
      return true;
    }
    /* Chặn bấm/chạm trên MỌI thẻ <a href="#/..."> còn lại của site — breadcrumb ở
       mọi trang, logo header/footer, menu, link danh mục/bộ sưu tập, giỏ hàng,
       thanh toán, yêu thích, about, 404… — và điều hướng chủ động qua navigateTo.
       Không chặn: link đã được handler chuyên biệt xử lý trước đó (sản phẩm qua
       goToProduct, trang dịch vụ qua goToServicePage, tài khoản/yêu thích trong
       menu mobile — các handler đó đều preventDefault nên e.defaultPrevented đã
       bật), mailto:/tel:/link ngoài (href không bắt đầu bằng "#/"), anchor trong
       trang dạng "#" hoặc "#section", và click mở tab mới (Ctrl/Cmd/Shift/Alt,
       nút chuột phụ, target khác _self). */
    document.addEventListener("click", function(e){
      if (e.defaultPrevented) return;
      if (e.button !== undefined && e.button !== 0) return;
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
      var t = e.target;
      var a = t && t.closest ? t.closest('a[href^="#/"]') : null;
      if (!a) return;
      if (a.target && a.target !== "_self") return;
      var href = a.getAttribute("href") || "";
      if (href.indexOf("#/") !== 0) return;
      e.preventDefault();
      navigateTo(href);
    });
    /* ===== BREADCRUMB "Dịch Vụ Khách Hàng" → CỘT DỊCH VỤ Ở FOOTER =====
       Trên 8 trang dịch vụ (7 trang #/page/... và Liên hệ), mục giữa của
       breadcrumb không phải một route: bấm vào sẽ ở nguyên trang hiện tại và
       cuộn xuống cột DỊCH VỤ KHÁCH HÀNG trong footer (cuộn mượt, hoặc cuộn
       ngay nếu người dùng bật prefers-reduced-motion), nhấn sáng nhẹ cột
       trong ~2 giây rồi trả lại, đồng thời chuyển focus tới cột để người
       dùng bàn phím/trình đọc màn hình tiếp tục từ đúng vị trí đó. Không
       đổi URL, không render lại trang, không đụng tới breadcrumb "Trang chủ". */
    function scrollToFooterServices(){
      var col = document.getElementById("footer-services");
      if (!col) return;
      var reduced = !!(window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches);
      try { col.scrollIntoView({ behavior: reduced ? "auto" : "smooth", block: "start" }); }
      catch (err) { col.scrollIntoView(); }
      window.clearTimeout(scrollToFooterServices._t);
      window.clearTimeout(scrollToFooterServices._f);
      scrollToFooterServices._t = window.setTimeout(function(){
        col.classList.add("svc-flash");
        try { col.focus({ preventScroll: true }); } catch (err2) { col.focus(); }
        scrollToFooterServices._f = window.setTimeout(function(){ col.classList.remove("svc-flash"); }, 2000);
      }, reduced ? 60 : 650);
    }
    document.addEventListener("click", function(e){
      var t = e.target;
      var b = t && t.closest ? t.closest("[data-svc-footer]") : null;
      if (!b) return;
      e.preventDefault();
      scrollToFooterServices();
    });
    /* ================= HOME ================= */
    function viewHome(){
      var fresh = PRODUCTS.filter(function(p){ return p.isNew; }).sort(function(x,y){ return (y.created||0)-(x.created||0); }).slice(0,4);
      var best = PRODUCTS.filter(function(p){ return p.badge === "best"; }).slice(0,4);
      var fcClass = ["fc-a","fc-b","fc-c","fc-d"];
      app.innerHTML =
      '<div class="homepage">' +
      '<section class="hero-ed velnora-hero">' +
        '<div class="hero-ed-text fade-in">' +
          '<p class="eyebrow hero-eyebrow velnora-hero-eyebrow">VELNORA DAILY · THỜI TRANG NỮ HẰNG NGÀY<i aria-hidden="true"></i></p>' +
          '<h1 class="velnora-hero-title"><span class="h-line">THANH LỊCH</span><span class="h-line">TRONG TỪNG</span><span class="h-line">KHOẢNH KHẮC.</span></h1>' +
          '<p class="hero-tagline velnora-hero-message">THANH LỊCH TỪ NHỮNG ĐIỀU GIẢN ĐƠN.</p>' +
          '<p class="hero-lead velnora-hero-desc">VELNORA DAILY mang đến những thiết kế tối giản, tinh tế và dễ ứng dụng, giúp bạn luôn cảm thấy tự tin, thoải mái và thanh lịch trong từng khoảnh khắc thường ngày.</p>' +
          '<div class="hero-cta velnora-hero-cta"><a class="btn" href="#/collections">KHÁM PHÁ BỘ SƯU TẬP</a><a class="link-u" href="#/about">CÂU CHUYỆN THƯƠNG HIỆU →</a></div>' +
          '<p class="hero-values velnora-hero-values"><span class="hv">TỐI GIẢN &amp; TINH TẾ</span> — <span class="hv">THANH LỊCH VƯỢT THỜI GIAN</span> — <span class="hv">DỄ ỨNG DỤNG MỖI NGÀY</span></p>' +
        '</div>' +
        '<div class="hero-ed-media">' +
          '<img src="assets/hero-main.jpg" alt="Người mẫu tóc nâu ngang vai mặc sơ mi và trench coat kem thắt eo dưới nắng nhẹ — thời trang nữ hằng ngày của VELNORA DAILY" fetchpriority="high" />' +
          '<span class="v-text velnora-hero-vtext" aria-hidden="true">VELNORA DAILY — THỜI TRANG HẰNG NGÀY</span>' +
        '</div>' +
      '</section>' +
      '<section class="home-sec hp-sec"><div class="wrap">' +
        '<div class="hp-head reveal"><div><p class="eyebrow">VELNORA DAILY</p><h2>New <em>Arrivals</em></h2></div>' +
        '<div class="hp-head-side"><p>Khám phá những thiết kế mới nhất từ VELNORA DAILY.</p><a class="link-u" href="#/shop?collection=new">Xem tất cả hàng mới</a></div></div>' +
         '<div class="hp-grid hp-stagger reveal">' + (fresh.length ? fresh.map(cardHTML).join("") : '<div class="empty"><h3>Chưa có sản phẩm mới</h3></div>') + '</div>' +
      '</div></section>' +
      '<section class="home-sec hp-sec hp-best"><div class="wrap">' +
        '<div class="hp-head reveal"><div><p class="eyebrow">Được Yêu Thích Nhất</p><h2>Best <em>Sellers</em></h2></div>' +
        '<div class="hp-head-side"><p>Những thiết kế được khách hàng của VELNORA DAILY yêu thích và quay lại nhiều nhất.</p><a class="link-u" href="#/shop?sort=best">Xem thêm sản phẩm bán chạy</a></div></div>' +
         '<div class="hp-grid edit-grid hp-rank reveal">' + (best.length ? best.map(cardHTML).join("") : '<div class="empty"><h3>Chưa có sản phẩm nổi bật</h3></div>') + '</div>' +
      '</div></section>' +
      '<section class="home-sec hp-sec band" id="collections"><div class="wrap">' +
        '<div class="hp-head reveal"><div><p class="eyebrow">Collections</p><h2>Bộ Sưu Tập <em>VELNORA DAILY</em></h2></div>' +
        '<div class="hp-head-side"><p>Từ những món thiết yếu mỗi ngày đến trang phục công sở tối giản và những biểu tượng vượt thời gian — mỗi bộ sưu tập là một cách mặc đẹp giản đơn.</p><a class="link-u" href="#/shop">Xem tất cả sản phẩm</a></div></div>' +
        '<div class="fc-grid">' + (COLLECTIONS.length ? COLLECTIONS.map(function(c, i){
          var cnt = c.count != null ? c.count : PRODUCTS.filter(function(p){ return p.collections.indexOf(c.key) >= 0; }).length;
          return '<a class="fc-card ' + fcClass[i % fcClass.length] + ' reveal" href="#/shop?collection=' + c.key + '" aria-label="Xem bộ sưu tập ' + esc(c.vi) + '">' +
            '<span class="fc-media" style="display:block"><img src="' + c.img + '" alt="Bộ sưu tập ' + esc(c.vi) + '" width="900" height="990" loading="lazy" decoding="async" /></span>' +
            '<span class="fc-cap" style="display:flex"><span class="fc-no">0' + (i + 1) + '</span><span><h3>' + esc(c.vi) + '</h3><p class="fc-vi">' + cnt + ' thiết kế</p><p>' + esc(c.desc) + '</p><span class="link-u">Khám phá</span></span></span></a>';
        }).join("") : '<div class="empty"><h3>Chưa có bộ sưu tập</h3><p>Các bộ sưu tập sẽ sớm được cập nhật.</p></div>') + '</div>' +
      '</div></section>' +
      '<section class="home-sec hp-sec"><div class="wrap"><div class="editorial hp-story reveal">' +
        '<div class="ed-media"><img src="assets/editorial.jpg" alt="Ảnh lifestyle — người mẫu trong áo trench beige cạnh bức tường sáng của VELNORA DAILY" loading="lazy" /><span class="v-text" aria-hidden="true">Brand Story</span></div>' +
        '<div class="ed-body"><p class="eyebrow">Brand Story</p><h2>The Beauty of <em>Simplicity</em></h2>' +
        '<p>VELNORA DAILY tin rằng vẻ đẹp không nằm ở sự cầu kỳ, mà đến từ những điều giản đơn.</p>' +
        '<p style="margin-top:16px">Chúng tôi lựa chọn những thiết kế thanh lịch, dễ ứng dụng và vượt thời gian, để mỗi người phụ nữ có thể tự tin thể hiện phong cách riêng trong cuộc sống thường ngày.</p>' +
        '<blockquote class="ed-quote">“Đẹp từ những điều giản đơn.”</blockquote>' +
        '<p class="ed-sign">VELNORA DAILY</p>' +
        '<a class="btn" href="#/about">Câu Chuyện Thương Hiệu</a></div></div></div></section>' +
      '</div>';
      bindCards(app);
      var revealEls = app.querySelectorAll(".reveal");
      if ("IntersectionObserver" in window && !window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
        var io = new IntersectionObserver(function(entries){
          entries.forEach(function(en){ if (en.isIntersecting) { en.target.classList.add("in"); io.unobserve(en.target); } });
        }, { threshold:.05, rootMargin:"0px 0px 12% 0px" });
        revealEls.forEach(function(el){ io.observe(el); });
        setTimeout(function(){ revealEls.forEach(function(el){ el.classList.add("in"); }); }, 900);
      } else {
        revealEls.forEach(function(el){ el.classList.add("in"); });
      }
    }


    /* ================= PLP ================= */
    var PAGE_SIZE = 8;
    var MATERIALS = []; /* nạp từ chất liệu sản phẩm API */
    function defaultFilters(){ return { cats:[], sizes:[], colors:[], prices:[], priceMin:null, priceMax:null, cols:[], mats:[], availOnly:false, newOnly:false, sort:"featured", shown:PAGE_SIZE, grid:3 }; }
    function cloneFilters(f){ var c = JSON.parse(JSON.stringify(f)); return c; }
    function filtersHTML(f){
      function cnt(fn){ return PRODUCTS.filter(fn).length; }
      var h = "";
      h += '<div class="fgroup"><h4>Danh mục</h4>' + CATEGORIES.map(function(c){
        return '<label class="fcheck"><input type="checkbox" data-f="cats" value="' + esc(c) + '"' + (f.cats.indexOf(c)>=0 ? " checked" : "") + ' />' + c + '<span class="n">' + cnt(function(p){ return p.category === c; }) + '</span></label>';
      }).join("") + '</div>';
      h += '<div class="fgroup"><h4>Kích thước</h4><div class="size-row">' + ALL_SIZES.map(function(s){
        return '<button type="button" class="size-chip' + (f.sizes.indexOf(s)>=0 ? " sel" : "") + '" data-fsize="' + s + '" aria-pressed="' + (f.sizes.indexOf(s)>=0) + '">' + s + '</button>';
      }).join("") + '</div></div>';
      h += '<div class="fgroup"><h4>Màu sắc</h4><div class="color-list">' + Object.keys(COLORS).filter(function(k){ return cnt(function(p){ return p.colors.some(function(c){ return c.name === COLORS[k].name; }); }) > 0; }).map(function(k){ var c = COLORS[k];
        return '<button type="button" class="sw' + (f.colors.indexOf(c.name)>=0 ? " sel" : "") + '" data-fcolor="' + esc(c.name) + '" aria-pressed="' + (f.colors.indexOf(c.name)>=0) + '" aria-label="Lọc màu ' + esc(c.name) + '"><i style="background:' + c.hex + '"></i><span class="sw-name">' + esc(c.name) + '</span></button>';
      }).join("") + '</div></div>';
      h += '<div class="fgroup"><h4>Chất liệu</h4>' + MATERIALS.filter(function(m){ return cnt(function(p){ return p.mat === m; }) > 0; }).map(function(m){
        return '<label class="fcheck"><input type="checkbox" data-f="mats" value="' + esc(m) + '"' + (f.mats.indexOf(m)>=0 ? " checked" : "") + ' />' + m + '<span class="n">' + cnt(function(p){ return p.mat === m; }) + '</span></label>';
      }).join("") + '</div>';
      h += '<div class="fgroup"><h4>Khoảng giá</h4>' + PRICE_RANGES.map(function(r){
        return '<label class="fcheck"><input type="checkbox" data-f="prices" value="' + r.key + '"' + (f.prices.indexOf(r.key)>=0 ? " checked" : "") + ' />' + r.label + '</label>';
      }).join("") +
      '<div class="price-inputs" style="margin-top:12px"><input type="number" min="0" step="50000" inputmode="numeric" placeholder="Từ ₫" aria-label="Giá thấp nhất" data-pmin value="' + (f.priceMin != null ? f.priceMin : "") + '" /><span>—</span><input type="number" min="0" step="50000" inputmode="numeric" placeholder="Đến ₫" aria-label="Giá cao nhất" data-pmax value="' + (f.priceMax != null ? f.priceMax : "") + '" /></div></div>';
      h += '<div class="fgroup"><h4>Bộ sưu tập</h4>' + COLLECTIONS.map(function(c){
        return '<label class="fcheck"><input type="checkbox" data-f="cols" value="' + c.key + '"' + (f.cols.indexOf(c.key)>=0 ? " checked" : "") + ' />' + esc(c.vi) + '</label>';
      }).join("") + '</div>';
      h += '<div class="fgroup"><h4>Tình trạng</h4><label class="fcheck"><input type="checkbox" data-f="avail" ' + (f.availOnly ? "checked" : "") + ' />Chỉ hiển thị còn hàng' + (f.sizes.length ? ' (theo size đã chọn)' : '') + '</label>' +
        '<label class="fcheck"><input type="checkbox" data-f="newonly" ' + (f.newOnly ? "checked" : "") + ' />Chỉ hàng mới (New)</label></div>';
      return h;
    }
    function applyFilters(list, f){
      return list.filter(function(p){
        if (f.newOnly && !p.isNew) return false;
        if (f.cats.length && f.cats.indexOf(p.category) < 0) return false;
        if (f.cols.length && !f.cols.some(function(c){ return p.collections.indexOf(c) >= 0; })) return false;
        if (f.colors.length && !p.colors.some(function(c){ return f.colors.indexOf(c.name) >= 0; })) return false;
        if (f.mats.length && f.mats.indexOf(p.mat) < 0) return false;
        if (f.sizes.length && !p.sizes.some(function(s){ return f.sizes.indexOf(s.label) >= 0 && s.stock > 0; })) return false;
        if (f.prices.length && !PRICE_RANGES.some(function(r){ return f.prices.indexOf(r.key) >= 0 && r.test(p.price); })) return false;
        if (f.priceMin != null && p.price < f.priceMin) return false;
        if (f.priceMax != null && p.price > f.priceMax) return false;
        /* Còn hàng: nếu đã chọn size, chỉ tính tồn của đúng các size đó; chưa chọn size thì tính mọi size */
        if (f.availOnly) {
          var pool = f.sizes.length ? p.sizes.filter(function(s){ return f.sizes.indexOf(s.label) >= 0; }) : p.sizes;
          if (!pool.some(function(s){ return s.stock > 0; })) return false;
        }
        return true;
      });
    }
    function sortProducts(list, sort){
      var a = list.slice();
      if (sort === "new") a.sort(function(x,y){ return y.created - x.created; });
      else if (sort === "price-asc") a.sort(function(x,y){ return x.price - y.price; });
      else if (sort === "price-desc") a.sort(function(x,y){ return y.price - x.price; });
      else if (sort === "best") a.sort(function(x,y){ return (y.isFeatured?1:0)-(x.isFeatured?1:0) || (y.ratingAvg||0)-(x.ratingAvg||0) || (y.reviewsCount||0)-(x.reviewsCount||0); }); /* API chưa có số đã bán: dùng nổi bật + đánh giá thật */
      else if (sort === "sale") a.sort(function(x,y){ return discountPct(y) - discountPct(x) || x.price - y.price; });
      else {
        /* "Nổi bật" — tiêu chí nội bộ minh bạch: Best Seller trước, rồi Hàng mới, rồi mới nhất */
        a.sort(function(x,y){
          var sx = (x.badge === "best" ? 2 : 0) + (x.isNew ? 1 : 0);
          var sy = (y.badge === "best" ? 2 : 0) + (y.isNew ? 1 : 0);
          return sy - sx || y.created - x.created;
        });
      }
      return a;
    }
    function activeFilterChips(f){
      var chips = [];
      f.cats.forEach(function(v){ chips.push({ label:v, clear:function(){ f.cats = f.cats.filter(function(x){ return x !== v; }); } }); });
      f.sizes.forEach(function(v){ chips.push({ label:"Size " + v, clear:function(){ f.sizes = f.sizes.filter(function(x){ return x !== v; }); } }); });
      f.colors.forEach(function(v){ chips.push({ label:"Màu " + v, clear:function(){ f.colors = f.colors.filter(function(x){ return x !== v; }); } }); });
      f.prices.forEach(function(v){ var r = PRICE_RANGES.filter(function(x){ return x.key === v; })[0]; if (r) chips.push({ label:r.label, clear:function(){ f.prices = f.prices.filter(function(x){ return x !== v; }); } }); });
      f.cols.forEach(function(v){ var c = COLLECTIONS.filter(function(x){ return x.key === v; })[0]; if (c) chips.push({ label:c.vi, clear:function(){ f.cols = f.cols.filter(function(x){ return x !== v; }); } }); });
      f.mats.forEach(function(v){ chips.push({ label:v, clear:function(){ f.mats = f.mats.filter(function(x){ return x !== v; }); } }); });
      if (f.priceMin != null || f.priceMax != null) chips.push({ label:"Giá " + (f.priceMin != null ? fmt(f.priceMin) : "0₫") + " – " + (f.priceMax != null ? fmt(f.priceMax) : "∞"), clear:function(){ f.priceMin = null; f.priceMax = null; } });
      if (f.availOnly) chips.push({ label:"Còn hàng", clear:function(){ f.availOnly = false; } });
      if (f.newOnly) chips.push({ label:"Hàng mới", clear:function(){ f.newOnly = false; } });
      return chips;
    }
    /* Khôi phục PLP khi quay lại từ PDP: giữ bộ lọc + số đã tải + vị trí cuộn theo đúng hash */
    var plpSaved = null; // {key, filters, scrollY}
    var plpRestoreScrollY = null;
    function viewShop(params){
      var routeKey = location.hash;
      var f = defaultFilters();
      if (params.cat) f.cats = [params.cat];
      if (params.collection === "new") f.newOnly = true;
      else if (params.collection) f.cols = [params.collection];
      if (params.sort) f.sort = params.sort;
      var restored = false;
      if (plpSaved && plpSaved.key === routeKey) { f = plpSaved.filters; restored = true; }
      state.filters = f;
      var colObj = params.collection ? COLLECTIONS.filter(function(c){ return c.key === params.collection; })[0] : null;
      var title = params.cat || (params.collection === "new" ? "Hàng Mới" : (colObj ? colObj.vi : "Tất Cả Sản Phẩm"));
      var sub = params.cat ? "Danh mục " + params.cat + " — những thiết kế tối giản, dễ phối cho mọi ngày."
        : params.collection === "new" ? "Khám phá những thiết kế mới nhất từ VELNORA DAILY."
        : colObj ? colObj.desc + " Tuyển chọn những thiết kế tiêu biểu của bộ sưu tập " + colObj.vi + "."
        : "Toàn bộ thiết kế của VELNORA DAILY — tối giản, thanh lịch và vượt thời gian.";
      var eyebrow = params.cat ? "VELNORA DAILY · Danh Mục"
        : params.collection === "new" ? "VELNORA DAILY · Hàng Mới"
        : colObj ? "VELNORA DAILY · Bộ Sưu Tập" : "VELNORA DAILY · Shop";
      /* Tab chuyển danh mục nhanh: chỉ gồm danh mục thật có sản phẩm trong dữ liệu hiện tại */
      var catsWithProducts = CATEGORIES.filter(function(c){ return PRODUCTS.some(function(p){ return p.category === c; }); });
      var tabs = [{ label:"Tất cả", href:"#/shop", on:!params.cat && !params.collection },
        { label:"Hàng mới", href:"#/shop?collection=new", on:params.collection === "new" }]
        .concat(catsWithProducts.map(function(c){ return { label:c, href:"#/shop?cat=" + encodeURIComponent(c), on:params.cat === c }; }));
      var tabsHTML = '<nav class="plp-tabs" aria-label="Chuyển danh mục nhanh">' + tabs.map(function(t){
        return '<a href="' + t.href + '"' + (t.on ? ' aria-current="page"' : "") + '>' + esc(t.label) + '</a>';
      }).join("") + '</nav>';
      app.innerHTML =
      '<div class="wrap"><div class="page-head fade-in">' +
        '<nav class="crumbs" aria-label="Breadcrumb"><a href="#/">Trang chủ</a><span class="sep">/</span><a href="#/shop">Sản phẩm</a><span class="sep">/</span><span aria-current="page">' + esc(title) + '</span></nav>' +
        '<p class="eyebrow plp-eyebrow">' + esc(eyebrow) + '</p>' +
        '<h1>' + esc(title) + '</h1><p>' + esc(sub) + '</p>' +
        '<p class="plp-count-line" id="head-count" role="status"></p>' + tabsHTML + '</div>' +
      '<div class="toolbar" role="region" aria-label="Thanh công cụ danh sách sản phẩm"><button type="button" class="filter-btn" id="open-filters" aria-haspopup="dialog"><svg viewBox="0 0 24 24"><path d="M4 7h16M7 12h10M10 17h4"/></svg>Bộ Lọc <span id="f-count"></span></button>' +
        '<span class="count" id="result-count" aria-live="polite"></span>' +
        '<div class="toolbar-right"><div class="grid-toggle" role="group" aria-label="Số cột lưới sản phẩm">' +
          [2,3,4].map(function(n){ return '<button type="button" data-grid="' + n + '" aria-pressed="' + (f.grid === n) + '" aria-label="Hiển thị ' + n + ' cột">' + n + '</button>'; }).join("") + '</div>' +
        '<label style="display:flex;align-items:center;gap:10px;font-size:13px;color:var(--muted)">Sắp xếp ' +
        '<select id="sort-sel" aria-label="Sắp xếp sản phẩm">' +
          '<option value="featured">Nổi bật</option><option value="new">Mới nhất</option>' +
          '<option value="price-asc">Giá: Thấp đến cao</option><option value="price-desc">Giá: Cao đến thấp</option>' +
          '<option value="sale">Giảm giá nhiều nhất</option>' +
          '<option value="best">Bán chạy nhất</option></select></label></div></div>' +
      '<div class="plp-layout"><aside class="filters" id="filters-side" aria-label="Bộ lọc sản phẩm">' + filtersHTML(f) +
        '<button type="button" class="link-u" id="clear-side" style="margin-top:20px">Xoá tất cả bộ lọc</button></aside>' +
      '<div><div class="active-filters" id="active-filters" aria-label="Bộ lọc đang áp dụng"></div><div id="plp-grid"></div><div class="loadmore" id="loadmore"></div></div>' +
      '</div></div>';
      document.getElementById("sort-sel").value = f.sort;
      var plpSeq = 0, plpList = null;
      function apiParamsFor(f){
        var q = { per_page:100 };
        q.sort = f.sort === "price-asc" ? "price_asc" : f.sort === "price-desc" ? "price_desc" : "newest";
        if (f.cats.length === 1) {
          var co = CATEGORY_OBJS.filter(function(c){ return c.name === f.cats[0]; })[0];
          if (co) q.category = co.slug;
        }
        if (f.cols.length === 1) q.collection = f.cols[0];
        else if (f.newOnly) q.sort = "newest"; /* hàng mới theo published_at, lọc isNew phía client */
        if (f.colors.length === 1) q.color = f.colors[0];
        if (f.sizes.length === 1) q.size = f.sizes[0];
        if (f.availOnly) q.in_stock = 1;
        if (f.priceMin != null) q.min_price = f.priceMin;
        if (f.priceMax != null) q.max_price = f.priceMax;
        if (f.prices.length === 1 && f.priceMin == null && f.priceMax == null) {
          var r = PRICE_RANGES.filter(function(x){ return x.key === f.prices[0]; })[0];
          if (r && r.min != null) q.min_price = r.min;
          if (r && r.max != null) q.max_price = r.max;
        }
        if (f.sort === "best") q.is_featured = 1;
        return q;
      }
      function paintList(list){
        var chips = activeFilterChips(f);
        document.getElementById("result-count").textContent = list.length + " sản phẩm";
        var hc = document.getElementById("head-count"); if (hc) hc.textContent = list.length + " thiết kế";
        document.getElementById("f-count").textContent = chips.length ? "(" + chips.length + ")" : "";
        var af = document.getElementById("active-filters");
        af.innerHTML = chips.map(function(c, i){ return '<span class="af-chip">' + esc(c.label) + '<button type="button" data-chip="' + i + '" aria-label="Bỏ lọc ' + esc(c.label) + '">×</button></span>'; }).join("") +
          (chips.length > 1 ? '<button type="button" class="af-chip clear-all-chip" id="af-clear-all" style="padding:6px 14px;cursor:pointer">Xoá tất cả</button>' : "");
        af.querySelectorAll("[data-chip]").forEach(function(b){ b.addEventListener("click", function(){
          chips[+b.getAttribute("data-chip")].clear(); f.shown = PAGE_SIZE; syncFilterUI(); paint(); savePlp();
        }); });
        var ca = document.getElementById("af-clear-all"); if (ca) ca.addEventListener("click", clearAll);
        var grid = document.getElementById("plp-grid");
        if (!list.length){
          grid.innerHTML = '<div class="empty"><p class="eyebrow">0 kết quả</p><h3 style="margin-top:10px">Không có sản phẩm phù hợp</h3>' +
            '<p>Không có thiết kế nào khớp với các điều kiện đang chọn' + (chips.length ? ' (' + chips.map(function(c){ return esc(c.label); }).join(", ") + ')' : "") + '. Hãy thử bỏ bớt một điều kiện — ví dụ nới khoảng giá hoặc bỏ một màu — để xem thêm sản phẩm.</p>' +
            '<p class="empty-suggest"><button type="button" class="btn" id="plp-clear">Xoá Bộ Lọc</button> <a class="btn ghost" href="#/shop">Xem Tất Cả Sản Phẩm</a></p></div>';
          document.getElementById("plp-clear").addEventListener("click", clearAll);
        } else {
          grid.innerHTML = '<div class="pgrid plp-pgrid" data-cols="' + f.grid + '" aria-label="Danh sách sản phẩm">' + list.slice(0, f.shown).map(cardHTML).join("") + '</div>';
          bindCards(grid);
        }
        var lm = document.getElementById("loadmore");
        if (list.length){
          var shownNow = Math.min(f.shown, list.length);
          var pct = Math.round(shownNow / list.length * 100);
          lm.innerHTML = '<div class="lm-progress"><p role="status">Đang hiển thị ' + shownNow + ' / ' + list.length + ' sản phẩm</p><div class="lm-bar"><i style="width:' + pct + '%"></i></div></div>' +
            (list.length > f.shown ? '<button type="button" class="btn ghost" id="lm-btn">Xem Thêm (' + (list.length - f.shown) + ' sản phẩm)</button>' : "");
          var lmb = document.getElementById("lm-btn");
          if (lmb) lmb.addEventListener("click", function(){ f.shown += PAGE_SIZE; if (plpList) paintList(plpList); savePlp(); var nb = document.getElementById("lm-btn"); if (nb) nb.focus(); });
        } else lm.innerHTML = "";
        savePlp();
      }
      /* Lọc/sắp xếp chính đi qua tham số Product API; đa chọn + chất liệu +
         giảm giá/bán chạy được tinh chỉnh trên kết quả API (API nhận 1 giá trị/lọc). */
      function paint(){
        var seq = ++plpSeq;
        var grid = document.getElementById("plp-grid");
        if (grid) grid.innerHTML = '<div class="empty" role="status" aria-live="polite"><h3>Đang tải sản phẩm…</h3><p>Vui lòng chờ trong giây lát.</p></div>';
        var lm0 = document.getElementById("loadmore"); if (lm0) lm0.innerHTML = "";
        CatalogService.fetchProducts(apiParamsFor(f)).then(function(r){
          if (seq !== plpSeq || !document.getElementById("plp-grid")) return;
          plpList = sortProducts(applyFilters(r.list, f), f.sort);
          paintList(plpList);
        }).catch(function(){
          if (seq !== plpSeq || !document.getElementById("plp-grid")) return;
          document.getElementById("result-count").textContent = "";
          grid.innerHTML = '<div class="empty" role="alert"><p class="eyebrow">Không tải được dữ liệu</p><h3 style="margin-top:10px">Chưa kết nối được tới hệ thống sản phẩm</h3><p>Danh sách sản phẩm thật chưa tải được. Vui lòng thử lại.</p><p class="empty-suggest"><button type="button" class="btn" id="plp-retry">Thử Lại</button></p></div>';
          document.getElementById("plp-retry").addEventListener("click", paint);
        });
      }
      function savePlp(){ plpSaved = { key: location.hash, filters: f, scrollY: plpSaved && plpSaved.key === location.hash ? plpSaved.scrollY : 0 }; }
      function syncFilterUI(){
        document.getElementById("filters-side").innerHTML = filtersHTML(f) + '<button type="button" class="link-u" id="clear-side" style="margin-top:20px">Xoá tất cả bộ lọc</button>';
        bindFilterControls(document.getElementById("filters-side"), f, onSidebarChange);
        var cs = document.getElementById("clear-side"); if (cs) cs.addEventListener("click", clearAll);
      }
      function onSidebarChange(){ f.shown = PAGE_SIZE; paint(); }
      /* Gắn điều khiển lọc cho một bề mặt (sidebar = áp dụng ngay; drawer = staged, chỉ cập nhật số dự kiến) */
      function bindFilterControls(scope, target, onChange){
        if (!scope) return;
        function refreshToggles(){
          scope.querySelectorAll("[data-fsize]").forEach(function(x){ var on = target.sizes.indexOf(x.getAttribute("data-fsize")) >= 0; x.classList.toggle("sel", on); x.setAttribute("aria-pressed", on); });
          scope.querySelectorAll("[data-fcolor]").forEach(function(x){ var on = target.colors.indexOf(x.getAttribute("data-fcolor")) >= 0; x.classList.toggle("sel", on); x.setAttribute("aria-pressed", on); });
        }
        scope.querySelectorAll("[data-f]").forEach(function(inp){
          inp.addEventListener("change", function(){
            var kind = inp.getAttribute("data-f");
            if (kind === "avail") target.availOnly = inp.checked;
            else if (kind === "newonly") target.newOnly = inp.checked;
            else {
              var arr = target[kind], v = inp.value;
              if (inp.checked) { if (arr.indexOf(v) < 0) arr.push(v); } else target[kind] = arr.filter(function(x){ return x !== v; });
            }
            onChange();
          });
        });
        scope.querySelectorAll("[data-fsize]").forEach(function(b){ b.addEventListener("click", function(){
          var v = b.getAttribute("data-fsize"), i = target.sizes.indexOf(v);
          if (i >= 0) target.sizes.splice(i,1); else target.sizes.push(v);
          refreshToggles(); onChange();
        }); });
        scope.querySelectorAll("[data-fcolor]").forEach(function(b){ b.addEventListener("click", function(){
          var v = b.getAttribute("data-fcolor"), i = target.colors.indexOf(v);
          if (i >= 0) target.colors.splice(i,1); else target.colors.push(v);
          refreshToggles(); onChange();
        }); });
        var pmin = scope.querySelector("[data-pmin]"), pmax = scope.querySelector("[data-pmax]");
        function onPrice(){
          var a = pmin && pmin.value !== "" ? Math.max(0, +pmin.value) : null;
          var b = pmax && pmax.value !== "" ? Math.max(0, +pmax.value) : null;
          if (a != null && b != null && a > b) { var t = a; a = b; b = t; if (pmin) pmin.value = a; if (pmax) pmax.value = b; }
          target.priceMin = a; target.priceMax = b; onChange();
        }
        if (pmin) pmin.addEventListener("change", onPrice);
        if (pmax) pmax.addEventListener("change", onPrice);
      }
      function clearAll(){
        var keep = { sort:f.sort, grid:f.grid };
        f = defaultFilters(); f.sort = keep.sort; f.grid = keep.grid; state.filters = f;
        document.getElementById("sort-sel").value = f.sort;
        syncFilterUI(); paint();
      }
      document.getElementById("sort-sel").addEventListener("change", function(e){ f.sort = e.target.value; paint(); });
      document.querySelectorAll("[data-grid]").forEach(function(b){ b.addEventListener("click", function(){
        f.grid = +b.getAttribute("data-grid");
        document.querySelectorAll("[data-grid]").forEach(function(x){ x.setAttribute("aria-pressed", x === b); });
        if (plpList) paintList(plpList); else paint();
      }); });
      /* Drawer lọc (mobile/tablet): chỉnh trên bản staged, chỉ áp dụng khi bấm Áp Dụng */
      var drawerF = null;
      function drawerPreview(){
        if (!drawerF) return;
        var n = applyFilters(PRODUCTS, drawerF).length;
        document.getElementById("filter-preview").innerHTML = "Có <b>" + n + " sản phẩm</b> khớp với lựa chọn này";
        document.getElementById("filter-apply").textContent = "Áp Dụng (" + n + ")";
      }
      function openFilterDrawer(){
        drawerF = cloneFilters(f);
        document.getElementById("filter-drawer-body").innerHTML = filtersHTML(drawerF);
        bindFilterControls(document.getElementById("filter-drawer-body"), drawerF, drawerPreview);
        drawerPreview();
        openLayer(document.getElementById("filter-drawer"));
      }
      document.getElementById("open-filters").addEventListener("click", function(){
        if (window.innerWidth >= 1024) { document.getElementById("filters-side").scrollIntoView({ behavior:"smooth", block:"start" }); }
        else openFilterDrawer();
      });
      document.getElementById("filter-clear").onclick = function(){
        if (!drawerF) return;
        var keep = { sort:drawerF.sort, grid:drawerF.grid };
        drawerF = defaultFilters(); drawerF.sort = keep.sort; drawerF.grid = keep.grid;
        document.getElementById("filter-drawer-body").innerHTML = filtersHTML(drawerF);
        bindFilterControls(document.getElementById("filter-drawer-body"), drawerF, drawerPreview);
        drawerPreview();
      };
      document.getElementById("filter-apply").onclick = function(){
        if (drawerF) {
          var shown = PAGE_SIZE;
          Object.keys(drawerF).forEach(function(k){ f[k] = drawerF[k]; });
          f.shown = shown; state.filters = f;
          document.getElementById("sort-sel").value = f.sort;
          syncFilterUI(); paint();
        }
        closeLayers();
      };
      bindFilterControls(document.getElementById("filters-side"), f, onSidebarChange);
      document.getElementById("clear-side").addEventListener("click", clearAll);
      paint();
      if (restored && plpSaved) plpRestoreScrollY = plpSaved.scrollY || 0;
    }
    /* ================= PDP =================
       Giai đoạn 3 — Product Detail Page (Quiet Luxury / Modern Editorial).
       Gallery: thumbnail dọc trên desktop, vuốt + chấm chỉ báo trên mobile, zoom hover,
       lightbox toàn màn hình. Ảnh hiện có là ảnh phom dáng chung cho mọi màu — khi đổi màu
       chỉ cập nhật nhãn/biến thể, KHÔNG giả lập ảnh riêng theo màu (ghi rõ ở caption gallery).
       SKU/giá/tồn hiển thị theo đúng biến thể màu+size từ Product API (chi tiết tải theo slug). */
    var lbState = { images:[], alts:[], caps:"", idx:0 };
    function lbPaint(){
      var img = document.getElementById("lb-img"); if (!img) return;
      img.src = lbState.images[lbState.idx];
      img.alt = lbState.alts[lbState.idx] || "";
      document.getElementById("lb-count").textContent = (lbState.idx + 1) + " / " + lbState.images.length;
      document.getElementById("lb-cap").textContent = lbState.caps;
      var prev = document.getElementById("lb-prev"), next = document.getElementById("lb-next");
      var multi = lbState.images.length > 1;
      if (prev) prev.style.display = multi ? "" : "none";
      if (next) next.style.display = multi ? "" : "none";
    }
    function lbStep(d){ if (lbState.images.length < 2) return; lbState.idx = (lbState.idx + d + lbState.images.length) % lbState.images.length; lbPaint(); }
    function bindLightboxOnce(){
      var lb = document.getElementById("lightbox");
      if (!lb || lb.getAttribute("data-bound")) return;
      lb.setAttribute("data-bound", "1");
      document.getElementById("lb-close").addEventListener("click", closeLayers);
      document.getElementById("lb-prev").addEventListener("click", function(){ lbStep(-1); });
      document.getElementById("lb-next").addEventListener("click", function(){ lbStep(1); });
      var tx = null;
      lb.addEventListener("touchstart", function(e){ tx = e.touches[0].clientX; }, { passive:true });
      lb.addEventListener("touchend", function(e){ if (tx === null) return; var dx = e.changedTouches[0].clientX - tx; if (Math.abs(dx) > 42) lbStep(dx < 0 ? 1 : -1); tx = null; }, { passive:true });
      document.addEventListener("keydown", function(e){
        if (!lb.classList.contains("open")) return;
        if (e.key === "ArrowRight") { e.preventDefault(); lbStep(1); }
        else if (e.key === "ArrowLeft") { e.preventDefault(); lbStep(-1); }
      });
    }
    /* Khối đánh giá PDP: danh sách/tổng hợp từ Review API (chỉ bản đã duyệt),
       form viết chỉ cho khách đã mua và đơn đã giao. */
    function bindPDPReviews(p){
      var box = document.getElementById("pd-reviews-body");
      if (!box) return;
      var stateRv = { page:1, rating:"", sort:"newest", helpful:{} };
      function alive(){ return document.getElementById("pd-reviews-body") === box; }

      function summaryHTML(sum){
        if (!sum || !sum.count) {
          return '<div class="pd-reviews-empty"><p class="serif">Chưa có đánh giá nào</p>' +
            '<p>Thiết kế này chưa có đánh giá đã duyệt từ khách hàng. Đánh giá sẽ xuất hiện tại đây khi có khách hàng thực tế mua và trải nghiệm sản phẩm tại VELNORA DAILY.</p></div>';
        }
        var rows = [5,4,3,2,1].map(function(star){
          var n = (sum.distribution && sum.distribution[String(star)]) || 0;
          var pct = sum.count ? Math.round(n / sum.count * 100) : 0;
          return '<button type="button" class="rv-dist-row' + (String(stateRv.rating) === String(star) ? " on" : "") + '" data-rv-filter="' + star + '" aria-pressed="' + (String(stateRv.rating) === String(star)) + '">' +
            '<span>' + star + ' ★</span><span class="bar"><i style="width:' + pct + '%"></i></span><span>' + n + '</span></button>';
        }).join("");
        return '<div class="pd-reviews-summary"><div><div class="pd-reviews-avg">' + (+sum.average).toFixed(1) + '</div>' +
          starRow(sum.average) + '<p style="color:var(--muted);font-size:13px;margin-top:6px">' + sum.count + ' đánh giá đã duyệt' +
          (sum.verified_count ? ' · ' + sum.verified_count + ' từ khách đã mua' : "") + '</p></div>' +
          '<div class="rv-dist">' + rows +
          (stateRv.rating ? '<button type="button" class="rv-dist-row" data-rv-filter="" style="text-decoration:underline">Xem tất cả số sao</button>' : "") +
          '</div></div>';
      }

      function reviewHTML(r){
        var imgs = (r.images && r.images.length)
          ? '<div class="rv-imgs">' + r.images.map(function(im){
              return '<img src="' + esc(im.url) + '" alt="Ảnh đánh giá của khách hàng" width="84" height="106" loading="lazy" decoding="async" />';
            }).join("") + '</div>' : "";
        var marked = !!stateRv.helpful[r.id];
        return '<article class="pd-review"><div class="rv-head"><b>' + esc((r.user && r.user.name) || "Khách hàng") + '</b>' +
          starRow(r.rating) +
          (r.is_verified_purchase ? '<span class="rv-verified">Đã mua hàng</span>' : "") +
          '<span class="rv-date">' + esc(fmtDate(r.created_at)) + '</span></div>' +
          (r.title ? '<p class="rv-title">' + esc(r.title) + '</p>' : "") +
          '<p class="rv-body">' + esc(r.content || "") + '</p>' + imgs +
          '<button type="button" class="rv-helpful' + (marked ? " on" : "") + '" data-rv-helpful="' + r.id + '" aria-pressed="' + marked + '">' +
          (marked ? "Đã đánh dấu hữu ích" : "Hữu ích") + ' (' + (r.helpful_count || 0) + ')</button></article>';
      }

      function load(){
        box.innerHTML = '<div class="empty" role="status"><h3>Đang tải đánh giá…</h3></div>';
        apiFetch(API_CONFIG.endpoints.products + "/" + encodeURIComponent(p.slug) + "/reviews",
          { page:stateRv.page, per_page:5, rating:stateRv.rating || null, sort:stateRv.sort })
        .then(function(body){
          if (!alive()) return;
          var d = body.data, meta = body.meta || {};
          var controls = d.summary && d.summary.count
            ? '<div class="rv-controls"><label for="rv-sort">Sắp xếp</label><select id="rv-sort">' +
              [["newest","Mới nhất"],["helpful","Hữu ích nhất"],["highest","Sao cao nhất"],["lowest","Sao thấp nhất"],["oldest","Cũ nhất"]]
                .map(function(o){ return '<option value="' + o[0] + '"' + (stateRv.sort === o[0] ? " selected" : "") + '>' + o[1] + '</option>'; }).join("") +
              '</select>' + (stateRv.rating ? '<span style="font-size:13px;color:var(--muted)">Đang lọc ' + esc(String(stateRv.rating)) + ' sao</span>' : "") + '</div>'
            : "";
          var list = d.reviews && d.reviews.length
            ? '<div class="pd-reviews-list">' + d.reviews.map(reviewHTML).join("") + '</div>'
            : (d.summary && d.summary.count ? '<p style="color:var(--muted)">Chưa có đánh giá nào ở mức sao này.</p>' : "");
          var pager = meta.last_page > 1
            ? '<div class="rv-pager"><button type="button" class="btn sm ghost" data-rv-page="prev"' + (meta.current_page <= 1 ? " disabled" : "") + '>Trang trước</button>' +
              '<span>Trang ' + meta.current_page + ' / ' + meta.last_page + '</span>' +
              '<button type="button" class="btn sm ghost" data-rv-page="next"' + (meta.current_page >= meta.last_page ? " disabled" : "") + '>Trang sau</button></div>'
            : "";
          box.innerHTML = summaryHTML(d.summary) + controls + list + pager + '<div id="pd-review-write"></div>';
          box.querySelectorAll("[data-rv-filter]").forEach(function(b){
            b.addEventListener("click", function(){
              var v = b.getAttribute("data-rv-filter");
              stateRv.rating = stateRv.rating === v ? "" : v;
              stateRv.page = 1; load();
            });
          });
          var sortSel = document.getElementById("rv-sort");
          if (sortSel) sortSel.addEventListener("change", function(){ stateRv.sort = sortSel.value; stateRv.page = 1; load(); });
          box.querySelectorAll("[data-rv-page]").forEach(function(b){
            b.addEventListener("click", function(){
              stateRv.page += b.getAttribute("data-rv-page") === "next" ? 1 : -1;
              if (stateRv.page < 1) stateRv.page = 1;
              load();
            });
          });
          box.querySelectorAll("[data-rv-helpful]").forEach(function(b){
            b.addEventListener("click", function(){
              if (!isAuthed()) { goToAuthPage("login", "#/product/" + p.id, "Đăng nhập để đánh dấu đánh giá hữu ích."); return; }
              var id = +b.getAttribute("data-rv-helpful"), marked = !!stateRv.helpful[id];
              b.disabled = true;
              apiFetch(API_CONFIG.endpoints.reviews + "/" + id + "/helpful", null,
                { method: marked ? "DELETE" : "POST", body:{} })
              .then(function(res){
                stateRv.helpful[id] = !marked;
                b.disabled = false;
                b.classList.toggle("on", !marked);
                b.setAttribute("aria-pressed", !marked);
                b.textContent = (!marked ? "Đã đánh dấu hữu ích" : "Hữu ích") + " (" + res.data.helpful_count + ")";
              }).catch(function(err){
                b.disabled = false;
                toast(err.message || "Chưa đánh dấu được, vui lòng thử lại.");
              });
            });
          });
          loadWriteArea();
        }).catch(function(err){
          if (!alive()) return;
          box.innerHTML = '<div class="empty" role="alert"><h3>Chưa tải được đánh giá</h3><p>' +
            esc(err.message || "Vui lòng kiểm tra kết nối rồi thử lại.") +
            '</p><p class="empty-suggest"><button type="button" class="btn" id="rv-retry">Thử Lại</button></p></div>';
          var rb = document.getElementById("rv-retry");
          if (rb) rb.addEventListener("click", load);
        });
      }

      function loadWriteArea(){
        var w = document.getElementById("pd-review-write");
        if (!w) return;
        if (!isAuthed()) {
          w.innerHTML = '<div class="rv-write"><h3>Chia sẻ trải nghiệm của bạn</h3>' +
            '<p>Chỉ khách hàng đã mua và nhận sản phẩm mới có thể viết đánh giá. Đăng nhập để kiểm tra sản phẩm bạn đã mua.</p>' +
            '<p style="margin-top:14px"><button type="button" class="btn" id="rv-login">Đăng Nhập Để Đánh Giá</button></p></div>';
          document.getElementById("rv-login").addEventListener("click", function(){
            goToAuthPage("login", "#/product/" + p.id, "Đăng nhập để viết đánh giá sản phẩm.");
          });
          return;
        }
        w.innerHTML = '<div class="rv-write"><p role="status">Đang kiểm tra điều kiện đánh giá…</p></div>';
        apiFetch(API_CONFIG.endpoints.customer + "/reviewable-items", { product_id:p.id }).then(function(body){
          if (!alive() || document.getElementById("pd-review-write") !== w) return;
          var d = body.data;
          var mine = (d.my_reviews || []).map(function(r){
            return '<div class="rv-write"><h3>Đánh giá của bạn</h3>' + starRow(r.rating) +
              ' <span class="status-pill">' + esc(reviewStatusLabel(r.status)) + '</span>' +
              (r.title ? '<p class="rv-title" style="font-weight:600;color:var(--text-strong);margin-top:8px">' + esc(r.title) + '</p>' : "") +
              '<p style="margin-top:6px;white-space:pre-line">' + esc(r.content || "") + '</p>' +
              (r.status === "pending" ? '<p style="margin-top:8px">Đánh giá đang chờ kiểm duyệt và chưa hiển thị công khai.</p>' : "") +
              (r.moderation_reason ? '<p style="margin-top:8px;color:var(--error)">Lý do kiểm duyệt: ' + esc(r.moderation_reason) + '</p>' : "") +
              '<p style="margin-top:12px"><a class="btn sm ghost" href="#/account/reviews">Quản Lý Đánh Giá</a></p></div>';
          }).join("");
          var forms = (d.items || []).map(function(item, i){
            return '<div class="rv-write"><h3>Viết đánh giá</h3>' +
              reviewFormHTML({ prefix:"pd-rv-" + i, item:item }) + '</div>';
          }).join("");
          var note = "";
          if (!forms && !mine) {
            note = '<div class="rv-write"><h3>Chia sẻ trải nghiệm của bạn</h3><p>' +
              (d.purchased_pending_delivery
                ? "Bạn đã mua sản phẩm này — đánh giá sẽ mở sau khi đơn hàng được giao thành công."
                : "Chỉ khách hàng đã mua và nhận sản phẩm tại VELNORA DAILY mới có thể viết đánh giá cho thiết kế này.") +
              '</p></div>';
          }
          w.innerHTML = mine + forms + note;
          (d.items || []).forEach(function(item, i){
            bindReviewForm({ prefix:"pd-rv-" + i, item:item }, function(){ load(); });
          });
        }).catch(function(err){
          if (!alive() || document.getElementById("pd-review-write") !== w) return;
          w.innerHTML = '<div class="rv-write"><p role="alert">' +
            esc(err.message || "Chưa kiểm tra được điều kiện đánh giá.") +
            '</p><p style="margin-top:12px"><button type="button" class="btn sm ghost" id="rv-write-retry">Thử Lại</button></p></div>';
          document.getElementById("rv-write-retry").addEventListener("click", loadWriteArea);
        });
      }

      load();
    }
    function viewProduct(id, params){
      var p = byId(id);
      if (!p) { app.innerHTML = '<div class="wrap"><div class="empty" style="margin:64px 0"><h3>Không tìm thấy sản phẩm</h3><p>Sản phẩm có thể đã ngừng kinh doanh.</p><a class="btn" href="#/shop">Xem Tất Cả Sản Phẩm</a></div></div>'; return; }
      /* Chi tiết thật theo slug (ảnh/biến thể/đánh giá/liên quan/meta) trước khi render PDP */
      if (!p.detailLoaded) {
        app.innerHTML = catalogLoadingHTML("Đang tải chi tiết sản phẩm…");
        CatalogService.fetchProductDetail(p.slug).then(function(){
          if (currentRoute.name === "product" && currentRoute.id === id) viewProduct(id, params);
        }).catch(function(){
          if (currentRoute.name !== "product" || currentRoute.id !== id) return;
          app.innerHTML = catalogErrorHTML(); bindCatalogRetry(app);
        });
        return;
      }
      /* Đã xem gần đây: đưa sản phẩm hiện tại lên đầu, tối đa 5 mục trong phiên */
      state.recent = [id].concat(state.recent.filter(function(x){ return x !== id; })).slice(0,5);
      var sel = { color:p.colors[0].name, size:null, qty:1, img:0 };
      if (params && params.color && p.colors.some(function(c){ return c.name === params.color; })) sel.color = params.color;
      /* Size mang sang từ Quick View / link biến thể: chỉ chọn sẵn khi size đó còn hàng */
      if (params && params.size && stockOf(p, params.size, sel.color) > 0) sel.size = params.size;
      function curVariant(){ return sel.size ? variantOf(p, sel.color, sel.size) : null; }
      function variantSKU(){ var v = curVariant(); return v ? v.sku : p.sku; }
      function curPrice(){ var v = curVariant(); return v ? v.price : p.price; }
      var colNames = p.collections.map(function(k){ var c = COLLECTIONS.filter(function(x){ return x.key === k; })[0]; return c ? { key:k, name:c.vi } : null; }).filter(Boolean);
      var totalStock = p.sizes.reduce(function(a, s){ return a + s.stock; }, 0);
      var inSizes = p.sizes.filter(function(s){ return stockOf(p, s.label, sel.color) > 0; }).map(function(s){ return s.label; });
      var outSizes = p.sizes.filter(function(s){ return stockOf(p, s.label, sel.color) <= 0; }).map(function(s){ return s.label; });
      /* Editorial phụ: "Phối cùng" = khác danh mục nhưng chung bộ sưu tập; "Liên quan" = cùng danh mục/BST còn lại */
      function sharesCol(x){ return x.collections.some(function(c){ return p.collections.indexOf(c) >= 0; }); }
      var others = PRODUCTS.filter(function(x){ return x.id !== id; });
      var pairWith = others.filter(function(x){ return x.category !== p.category && sharesCol(x); }).slice(0,4);
      var pairIds = pairWith.map(function(x){ return x.id; });
      var related = (p.relatedApi && p.relatedApi.length)
        ? p.relatedApi.map(function(r){ return byId(r.id); }).filter(function(x){ return x && pairIds.indexOf(x.id) < 0; }).slice(0,4)
        : others.filter(function(x){ return pairIds.indexOf(x.id) < 0 && (x.category === p.category || sharesCol(x)); }).slice(0,4);
      var relIds = pairIds.concat(related.map(function(x){ return x.id; }));
      var recent = state.recent.filter(function(x){ return x !== id && relIds.indexOf(x) < 0; }).map(byId).filter(Boolean).slice(0,4);
      function accItem(idx, title, body, open){
        return '<div class="acc-item' + (open ? " open" : "") + '"><h3 style="margin:0"><button type="button" class="acc-btn" id="accb-' + idx + '" aria-expanded="' + open + '" aria-controls="accp-' + idx + '">' + title + '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></button></h3><div class="acc-panel" id="accp-' + idx + '" role="region" aria-labelledby="accb-' + idx + '"><div class="acc-panel-in">' + body + '</div></div></div>';
      }
      var sizeTable = '<table><tr><th>Size</th><th>Ngực</th><th>Eo</th><th>Mông</th></tr>' +
        [["S","82–86","64–68","88–92"],["M","86–90","68–72","92–96"],["L","90–95","72–77","96–101"]].map(function(r){ return "<tr>" + r.map(function(c){ return "<td>" + c + "</td>"; }).join("") + "</tr>"; }).join("") + '</table>' +
        '<p style="margin-top:12px">Cách đo: dùng thước dây đo vòng ngực ở điểm đầy nhất, vòng eo ở điểm nhỏ nhất và vòng mông ở điểm nở nhất, giữ thước song song mặt đất. Nếu số đo nằm giữa hai size, hãy chọn size lớn hơn.</p>';
      /* Khối nội dung sâu dưới Main Product Section (Câu chuyện / Phom dáng / Gợi ý phối / Thông số /
         Accordion / Đánh giá). Mọi nội dung lấy từ trường dữ liệu sẵn có của chính sản phẩm đó;
         trường chưa có dữ liệu (xuất xứ, tỷ lệ thành phần chi tiết) được ghi chú thay vì suy đoán. */
      var shipPolicy = "Giao hàng toàn quốc dự kiến trong 2–4 ngày làm việc (nội thành Hà Nội & TP.HCM: 1–2 ngày) khi cửa hàng chính thức mở bán. Phí ship 35.000₫, miễn phí cho đơn từ 1.500.000₫. Dự kiến đổi size/màu miễn phí trong 14 ngày; sản phẩm lỗi do nhà sản xuất được hỗ trợ hoàn tiền theo chính sách công bố khi mở bán.";
      var specRows = [
        ["Tên sản phẩm", "<b>" + esc(p.name) + "</b>"],
        ["SKU", esc(p.sku) + (p.brand ? " · Thương hiệu: " + esc(p.brand) : "")],
        ["Danh mục", esc(p.category)],
        ["Chất liệu", esc(p.mat)],
        ["Phom dáng", esc(p.fit.split(".")[0]) + "."],
        ["Màu sắc", p.colors.map(function(c){ return esc(c.name); }).join(", ") + ' · Đang chọn: <b id="pd-spec-color">' + esc(sel.color) + "</b>"],
        ["Kích thước", p.sizes.map(function(s){ return s.label; }).join(" · ") + (inSizes.length ? " · Còn hàng: " + inSizes.join(", ") : " · Đang hết hàng ở mọi size")]
      ];
      if (colNames.length) specRows.splice(3, 0, ["Bộ sưu tập", colNames.map(function(c){ return esc(c.name); }).join(", ")]);
      var detailsHTML =
      '<div class="pd-details">' +
        '<div class="pd-details-head"><p class="eyebrow">Chi Tiết Sản Phẩm</p><h2>Thiết Kế &amp; Chi Tiết</h2></div>' +
        '<div class="pd-details-grid">' +
          '<div class="pd-story">' +
            '<h3>Câu Chuyện Thiết Kế</h3><p>' + esc(p.desc) + '</p>' +
            '<h3>Phom Dáng</h3><p>' + esc(p.fit) + '</p>' +
            (pairWith.length ? '<h3>Gợi Ý Phối Đồ</h3><p>Thiết kế này phối hài hoà cùng ' + pairWith.map(function(x){ return '<a href="#/product/' + x.id + '">' + esc(x.name) + '</a>'; }).join(", ") + ' — xem thêm mục Phối Cùng Thiết Kế Này bên dưới để hoàn thiện bộ trang phục.</p>' : "") +
          '</div>' +
          '<div class="pd-specs"><h3>Thông Số Sản Phẩm</h3><table class="spec-table"><tbody>' +
            specRows.map(function(r){ return '<tr><th scope="row">' + r[0] + '</th><td>' + r[1] + '</td></tr>'; }).join("") +
          '</tbody></table>' +
          '<p class="pd-spec-note">Xuất xứ và tỷ lệ thành phần vải chi tiết chưa hiển thị vì dữ liệu sản phẩm chưa xác nhận các thông tin này.</p></div>' +
        '</div>' +
        '<div class="acc">' +
          accItem(0, "Chất liệu & Bảo quản", esc(p.material), true) +
          accItem(1, "Size & Fit", esc(p.fit) + sizeTable + '<p style="margin-top:12px">Bảng số đo là số đo tham khảo — sẽ được xác nhận chính thức trước khi mở bán.</p>', false) +
          accItem(2, "Giao hàng & Đổi trả", shipPolicy, false) +
        '</div>' +
      '</div>';
      /* Đánh giá từ Review API: tổng hợp/phân bố/danh sách/phân trang + form viết
         cho khách đủ điều kiện — bindPDPReviews() nạp sau khi render. */
      var reviewsHTML = '<section class="pd-reviews" id="pd-reviews" style="padding-top:0"><div class="wrap">' +
        '<div class="sec-head"><p class="eyebrow">Customer Reviews</p><h2>Đánh Giá Khách Hàng</h2></div>' +
        '<div id="pd-reviews-body"><div class="empty" role="status"><h3>Đang tải đánh giá…</h3></div></div>' +
        '</div></section>';
      function pdSwatches(){
        return p.colors.map(function(c){
          var on = sel.color === c.name;
          return '<button type="button" role="radio" aria-checked="' + on + '" class="sw' + (on ? " sel" : "") + '" data-color="' + esc(c.name) + '" aria-label="Màu ' + esc(c.name) + '" title="' + esc(c.name) + '"><i style="background:' + c.hex + '"></i></button>';
        }).join("");
      }
      function pdSizeChips(){
        return p.sizes.map(function(s){
          var st = stockOf(p, s.label, sel.color);
          var out = st <= 0, low = !out && st <= 3, on = sel.size === s.label;
          var sub = out ? "Hết hàng" : (low ? "Còn " + st : "");
          return '<button type="button" role="radio" aria-checked="' + on + '" class="size-chip pd-chip' + (on ? " sel" : "") + '" data-size="' + s.label + '"' + (out ? ' disabled aria-label="Size ' + s.label + ' — hết hàng"' : ' aria-label="Size ' + s.label + (low ? " — chỉ còn " + s.stock + " sản phẩm" : "") + '"') + '><span>' + s.label + '</span>' + (sub ? '<small>' + sub + '</small>' : "") + '</button>';
        }).join("");
      }
      function imgAlt(i){ return p.name + " — ảnh " + (i + 1) + "/" + p.images.length + ", màu " + sel.color + ", " + p.category; }
      app.innerHTML =
      '<div class="pdp-page"><div class="wrap"><nav class="crumbs" style="padding-top:24px" aria-label="Breadcrumb"><a href="#/">Trang chủ</a><span class="sep">/</span><a href="#/shop">Sản phẩm</a><span class="sep">/</span><a href="#/shop?cat=' + encodeURIComponent(p.category) + '">' + esc(p.category) + '</a><span class="sep">/</span><span aria-current="page">' + esc(p.name) + '</span></nav>' +
      '<div class="pdp"><div class="gallery-col">' +
        '<div class="gallery-wrap">' +
        (p.images.length > 1 ? '<div class="thumbs" role="group" aria-label="Ảnh sản phẩm">' + p.images.map(function(im, i){ return '<button type="button" data-thumb="' + i + '"' + (i === 0 ? ' class="sel"' : "") + ' aria-label="Xem ảnh ' + (i + 1) + '" aria-current="' + (i === 0) + '"><img src="' + im + '" alt="" width="84" height="106" loading="lazy" decoding="async" /></button>'; }).join("") + '</div>' : "") +
        '<div class="gallery-main" id="g-main" tabindex="0" role="button" aria-label="Phóng to ảnh sản phẩm ' + esc(p.name) + '">' + badgeHTML(p) +
          '<img id="g-img" src="' + p.images[0] + '" alt="' + esc(imgAlt(0)) + '" fetchpriority="high" />' +
          '<button type="button" class="g-zoom" id="g-zoom" aria-label="Mở xem ảnh toàn màn hình"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.8-3.8M11 8v6M8 11h6"/></svg></button>' +
          (p.images.length > 1 ? '<button type="button" class="g-arrow g-prev" id="g-prev" aria-label="Ảnh trước"><svg viewBox="0 0 24 24"><path d="m14 6-6 6 6 6"/></svg></button><button type="button" class="g-arrow g-next" id="g-next" aria-label="Ảnh tiếp"><svg viewBox="0 0 24 24"><path d="m10 6 6 6-6 6"/></svg></button><span class="g-count" id="g-count">1 / ' + p.images.length + '</span>' +
          '<span class="g-dots" role="group" aria-label="Chuyển ảnh">' + p.images.map(function(im, i){ return '<button type="button" data-dotimg="' + i + '" class="' + (i === 0 ? "sel" : "") + '" aria-label="Ảnh ' + (i + 1) + '"><i></i></button>'; }).join("") + '</span>' : "") +
        '</div></div>' +
        '<p class="gallery-cap" id="g-cap" role="status"></p>' +
      '</div>' +
      '<div class="pdp-info">' + badgeHTML(p, true) +
        '<p class="pd-catline"><a href="#/shop?cat=' + encodeURIComponent(p.category) + '">' + esc(p.category) + '</a>' +
          (colNames.length ? ' <span aria-hidden="true">·</span> ' + colNames.map(function(c){ return '<a href="#/shop?collection=' + c.key + '">' + esc(c.name) + '</a>'; }).join(' <span aria-hidden="true">·</span> ') : "") + '</p>' +
        '<h1>' + esc(p.name) + '</h1>' +
        '<p class="pd-sku">SKU: <span id="pd-sku">' + esc(variantSKU()) + '</span><span id="pd-sku-note"></span></p>' +
        '<div class="pdp-price" id="pd-price">' + "<span>" + fmt(curPrice()) + "</span>" + (p.compareAt ? "<s>" + fmt(p.compareAt) + "</s>" : "") + (p.compareAt ? '<span class="off">Tiết kiệm ' + discountPct(p) + "%</span>" : "") + '</div>' +
        '<p class="pd-avail" style="color:' + (totalStock > 0 ? "var(--success)" : "var(--error)") + '">' + (totalStock > 0 ? "Còn hàng" + (inSizes.length ? " — còn ở size: " + inSizes.join(", ") : "") + (outSizes.length ? " · Hết hàng ở size: " + outSizes.join(", ") : "") : "Hết hàng — sản phẩm tạm thời hết hàng ở mọi size") + '</p>' +
        '<p class="pdp-desc">' + esc(p.desc) + '</p>' +
        '<ul class="pd-highlights">' +
          '<li><b>Chất liệu</b><span>' + esc(p.material.split(".")[0]) + '.</span></li>' +
          '<li><b>Phom dáng</b><span>' + esc(p.fit.split(".")[0]) + '.</span></li>' +
        '</ul>' +
        '<div class="opt-label" id="pd-color-label">Màu sắc <span class="val" id="pd-color">' + esc(sel.color) + '</span></div>' +
        '<div class="sw-row" id="pd-colors" role="radiogroup" aria-labelledby="pd-color-label">' + pdSwatches() + '</div>' +
        '<div class="opt-label" id="pd-size-label">Kích thước <button type="button" id="pd-guide">Hướng dẫn chọn size</button></div>' +
        '<div class="size-row" id="pd-sizes" role="radiogroup" aria-labelledby="pd-size-label" tabindex="-1">' + pdSizeChips() + '</div>' +
        '<p id="pd-stock" class="pd-stock" role="status">Chọn size để xem tình trạng còn hàng của từng size.</p>' +
        '<p class="field-err" id="pd-err" role="alert">Vui lòng chọn kích thước trước khi thêm vào giỏ hàng.</p>' +
        '<div class="opt-label">Số lượng</div>' +
        '<div class="pd-qtyrow"><div class="qty"><button type="button" id="q-dec" aria-label="Giảm số lượng">−</button><span id="q-val" aria-live="polite">1</span><button type="button" id="q-inc" aria-label="Tăng số lượng">+</button></div>' +
        '<p class="pd-total">Tạm tính: <b id="pd-total">' + fmt(p.price) + '</b></p></div>' +
        '<div class="buy-row"><button type="button" class="btn" id="pd-add">Thêm Vào Giỏ</button>' +
        '<button type="button" class="btn ghost" id="pd-buy">Mua Ngay</button>' +
        '<button type="button" class="icon-btn pd-side-btn" id="pd-wish" aria-label="Yêu thích ' + esc(p.name) + '" aria-pressed="' + inWishlist(id) + '">' + heartSVG().replace("<svg", '<svg style="width:21px;height:21px;stroke:currentColor;fill:' + (inWishlist(id) ? "currentColor" : "none") + ';stroke-width:1.4"') + '</button></div>' +
        '<p class="expect-note" style="text-align:left">Đặt hàng & thanh toán trực tuyến sẽ mở khi hệ thống chính thức hoạt động — giỏ hàng của bạn luôn được lưu trên thiết bị này.</p>' +
        '<ul class="ship-notes">' +
          '<li><svg viewBox="0 0 24 24"><path d="M3 8h11v9H3zM14 11h4l3 3v3h-7z"/><circle cx="7" cy="19" r="1.6"/><circle cx="17" cy="19" r="1.6"/></svg><span>Miễn phí vận chuyển cho đơn từ 1.500.000₫ · Giao dự kiến 2–4 ngày làm việc toàn quốc khi cửa hàng mở bán</span></li>' +
          '<li><svg viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7M3 4v5h5"/></svg><span>Đổi size miễn phí trong 14 ngày theo chính sách dự kiến, giữ nguyên tag và hoá đơn</span></li>' +
          '<li><svg viewBox="0 0 24 24"><path d="M12 3l7 3v5c0 5-3.2 8.4-7 10-3.8-1.6-7-5-7-10V6z"/></svg><span>Thanh toán COD khi nhận hàng hoặc chuyển khoản VietQR VPBank</span></li>' +
          '<li><svg viewBox="0 0 24 24"><path d="M21 12a8 8 0 0 1-8 8H4l2.3-2.9A8 8 0 1 1 21 12Z"/></svg><span>Hỗ trợ khách hàng qua email velnoradaily.fashion@gmail.com hoặc mạng xã hội — tư vấn chọn size, đơn hàng và đổi trả</span></li>' +
        '</ul>' +
      '</div></div>' +
      detailsHTML +
      '</div>' +
      reviewsHTML +
      (pairWith.length ? '<section style="padding-top:0"><div class="wrap"><div class="sec-head"><p class="eyebrow">Complete The Look</p><h2>Phối Cùng Thiết Kế Này</h2></div><div class="pgrid cols4">' + pairWith.map(cardHTML).join("") + '</div></div></section>' : "") +
      (related.length ? '<section style="padding-top:0"><div class="wrap"><div class="sec-head"><p class="eyebrow">You May Also Like</p><h2>Sản Phẩm Liên Quan</h2></div><div class="pgrid cols4">' + related.map(cardHTML).join("") + '</div></div></section>' : "") +
      (recent.length ? '<section style="padding-top:0"><div class="wrap"><div class="sec-head"><p class="eyebrow">Recently Viewed</p><h2>Vừa Xem Gần Đây</h2></div><div class="pgrid cols4">' + recent.map(cardHTML).join("") + '</div></div></section>' : "") +
      '<div class="pd-sticky" id="pd-sticky"><img src="' + p.images[0] + '" alt="" width="44" height="56" loading="lazy" /><div class="ps-info"><span class="ps-name">' + esc(p.name) + '</span><div class="ps-price">' + fmt(p.price) + '<small id="ps-variant">Chọn size để mua</small></div></div><button type="button" class="btn" id="ps-add" tabindex="-1">Thêm Vào Giỏ</button></div></div>';
      bindPDPReviews(p);
      /* ---------- gallery ---------- */
      var reduced = window.matchMedia && window.matchMedia("(prefers-reduced-motion: reduce)").matches;
      var canZoom = window.matchMedia && window.matchMedia("(hover:hover) and (pointer:fine)").matches && !reduced;
      function galleryCap(){
        var cap = document.getElementById("g-cap"); if (!cap) return;
        cap.textContent = p.colors.length > 1
          ? "Ảnh thể hiện phom dáng sản phẩm — hiện chưa có ảnh riêng cho từng màu. Màu đang chọn: " + sel.color + "."
          : "Màu đang chọn: " + sel.color + ".";
      }
      function setImg(i){
        sel.img = (i + p.images.length) % p.images.length;
        var g = document.getElementById("g-img");
        g.src = p.images[sel.img]; g.alt = imgAlt(sel.img);
        var c = document.getElementById("g-count"); if (c) c.textContent = (sel.img + 1) + " / " + p.images.length;
        app.querySelectorAll("[data-thumb]").forEach(function(b){ var on = +b.getAttribute("data-thumb") === sel.img; b.classList.toggle("sel", on); b.setAttribute("aria-current", on); });
        app.querySelectorAll("[data-dotimg]").forEach(function(b){ b.classList.toggle("sel", +b.getAttribute("data-dotimg") === sel.img); });
      }
      var prev = document.getElementById("g-prev"), next = document.getElementById("g-next");
      if (prev) prev.addEventListener("click", function(e){ e.stopPropagation(); setImg(sel.img - 1); });
      if (next) next.addEventListener("click", function(e){ e.stopPropagation(); setImg(sel.img + 1); });
      app.querySelectorAll("[data-thumb]").forEach(function(b){ b.addEventListener("click", function(){ setImg(+b.getAttribute("data-thumb")); }); });
      app.querySelectorAll("[data-dotimg]").forEach(function(b){ b.addEventListener("click", function(e){ e.stopPropagation(); setImg(+b.getAttribute("data-dotimg")); }); });
      var gMain = document.getElementById("g-main"), gImg = document.getElementById("g-img");
      function openLightbox(){
        bindLightboxOnce();
        lbState = { images:p.images.slice(), alts:p.images.map(function(_, i){ return imgAlt(i); }), caps:(p.colors.length > 1 ? "Ảnh phom dáng chung — màu đang chọn: " + sel.color : "Màu: " + sel.color), idx:sel.img };
        lbPaint();
        openLayer(document.getElementById("lightbox"));
      }
      gMain.addEventListener("click", function(){ openLightbox(); });
      gMain.addEventListener("keydown", function(e){ if (e.key === "Enter" || e.key === " ") { e.preventDefault(); openLightbox(); } });
      var zoomBtn = document.getElementById("g-zoom");
      if (zoomBtn) zoomBtn.addEventListener("click", function(e){ e.stopPropagation(); openLightbox(); });
      if (canZoom) {
        gMain.classList.add("can-zoom");
        gMain.addEventListener("mousemove", function(e){
          var r = gMain.getBoundingClientRect();
          gImg.style.transformOrigin = ((e.clientX - r.left) / r.width * 100) + "% " + ((e.clientY - r.top) / r.height * 100) + "%";
        });
        gMain.addEventListener("mouseenter", function(){ gMain.classList.add("zooming"); });
        gMain.addEventListener("mouseleave", function(){ gMain.classList.remove("zooming"); });
      }
      var touchX = null;
      gMain.addEventListener("touchstart", function(e){ touchX = e.touches[0].clientX; }, { passive:true });
      gMain.addEventListener("touchend", function(e){ if (touchX === null) return; var dx = e.changedTouches[0].clientX - touchX; if (Math.abs(dx) > 42) setImg(sel.img + (dx < 0 ? 1 : -1)); touchX = null; }, { passive:true });
      galleryCap();
      /* ---------- lựa chọn biến thể ---------- */
      function syncSKU(){
        document.getElementById("pd-sku").textContent = variantSKU();
        var specColor = document.getElementById("pd-spec-color"); if (specColor) specColor.textContent = sel.color;
        document.getElementById("pd-sku-note").textContent = sel.size ? " · Màu " + sel.color + " · Size " + sel.size : " · Chọn màu và size để xem SKU biến thể";
        var v = curVariant(), pr = document.getElementById("pd-price");
        if (pr) pr.innerHTML = "<span>" + fmt(curPrice()) + "</span>" + ((v && v.compareAt) || p.compareAt ? "<s>" + fmt((v && v.compareAt) || p.compareAt) + "</s>" : "");
      }
      function syncSticky(){
        var v = document.getElementById("ps-variant"); if (!v) return;
        v.textContent = sel.size ? sel.color + " · Size " + sel.size : "Chọn size để mua";
      }
      function syncTotal(){ document.getElementById("pd-total").textContent = fmt(curPrice() * sel.qty); }
      app.querySelectorAll("#pd-colors .sw").forEach(function(b){ b.addEventListener("click", function(){
        sel.color = b.getAttribute("data-color");
        app.querySelectorAll("#pd-colors .sw").forEach(function(x){ var on = x === b; x.classList.toggle("sel", on); x.setAttribute("aria-checked", on); });
        document.getElementById("pd-color").textContent = sel.color;
        if (sel.size && stockOf(p, sel.size, sel.color) <= 0) sel.size = null;
        document.getElementById("pd-sizes").innerHTML = pdSizeChips();
        bindPdSizes();
        gImg.alt = imgAlt(sel.img);
        galleryCap(); syncSKU(); syncSticky(); syncTotal();
        if (sel.size) applySizeSelection();
      }); });
      function applySizeSelection(){
        if (!sel.size) return;
        var st = stockOf(p, sel.size, sel.color), note = document.getElementById("pd-stock");
        if (st <= 3) { note.textContent = "Chỉ còn " + st + " sản phẩm ở size " + sel.size + " — hãy cân nhắc đặt sớm."; note.className = "pd-stock low"; }
        else { note.textContent = "Còn hàng — size " + sel.size + " còn " + st + " sản phẩm."; note.className = "pd-stock ok"; }
        if (sel.qty > st && st > 0) { sel.qty = st; document.getElementById("q-val").textContent = sel.qty; syncTotal(); }
        syncSKU(); syncSticky();
      }
      function bindPdSizes(){
        app.querySelectorAll("#pd-sizes .size-chip").forEach(function(b){ b.addEventListener("click", function(){
          sel.size = b.getAttribute("data-size");
          app.querySelectorAll("#pd-sizes .size-chip").forEach(function(x){ var on = x === b; x.classList.toggle("sel", on); x.setAttribute("aria-checked", on); });
          document.getElementById("pd-err").classList.remove("show");
          document.getElementById("pd-sizes").classList.remove("err-ring");
          applySizeSelection();
        }); });
      }
      bindPdSizes();
      /* Size được mang sang sẵn (từ Quick View): đồng bộ ngay ghi chú tồn, SKU và sticky bar */
      if (sel.size) applySizeSelection();
      document.getElementById("pd-guide").addEventListener("click", function(){ openLayer(document.getElementById("size-modal")); });
      document.getElementById("q-inc").addEventListener("click", function(){
        if (!sel.size) { toast("Vui lòng chọn size trước khi tăng số lượng"); return; }
        var max = stockOf(p, sel.size, sel.color);
        if (sel.qty >= max) { toast("Size " + sel.size + " chỉ còn " + max + " sản phẩm"); return; }
        sel.qty++; document.getElementById("q-val").textContent = sel.qty; syncTotal();
      });
      document.getElementById("q-dec").addEventListener("click", function(){ sel.qty = Math.max(1, sel.qty - 1); document.getElementById("q-val").textContent = sel.qty; syncTotal(); });
      function requireSize(){
        if (sel.size) return true;
        var row = document.getElementById("pd-sizes");
        document.getElementById("pd-err").classList.add("show");
        row.classList.add("err-ring");
        row.scrollIntoView({ behavior: reduced ? "auto" : "smooth", block:"center" });
        setTimeout(function(){ row.focus({ preventScroll:true }); }, reduced ? 0 : 350);
        setTimeout(function(){ row.classList.remove("err-ring"); }, 2400);
        return false;
      }
      function doAdd(openCart){
        if (!requireSize()) return Promise.resolve(false);
        return addToCart(id, sel.color, sel.size, sel.qty).then(function(ok){
          if (!ok) return false;
          if (openCart) { renderCartDrawer(); openLayer(document.getElementById("cart-drawer")); }
          toast("Đã thêm vào giỏ hàng");
          return true;
        });
      }
      document.getElementById("pd-add").addEventListener("click", function(){ doAdd(true); });
      document.getElementById("ps-add").addEventListener("click", function(){ doAdd(true); });
      document.getElementById("pd-buy").addEventListener("click", function(){ doAdd(false).then(function(ok){ if (ok) navigateTo("#/checkout"); }); });
      document.getElementById("pd-wish").addEventListener("click", function(){
        toggleWishlist(id);
        var on = inWishlist(id), btn = document.getElementById("pd-wish");
        btn.setAttribute("aria-pressed", on);
        var svg = btn.querySelector("svg"); if (svg) svg.style.fill = on ? "currentColor" : "none";
      });
      /* ---------- accordion (aria-expanded, đóng các mục khác) ---------- */
      app.querySelectorAll(".acc-item").forEach(function(item){
        var btn = item.querySelector(".acc-btn"), panel = item.querySelector(".acc-panel");
        if (item.classList.contains("open")) panel.style.maxHeight = panel.scrollHeight + "px";
        btn.addEventListener("click", function(){
          var isOpen = item.classList.contains("open");
          app.querySelectorAll(".acc-item").forEach(function(x){
            x.classList.remove("open"); x.querySelector(".acc-panel").style.maxHeight = "0px";
            x.querySelector(".acc-btn").setAttribute("aria-expanded", "false");
          });
          if (!isOpen) { item.classList.add("open"); panel.style.maxHeight = panel.scrollHeight + "px"; btn.setAttribute("aria-expanded", "true"); }
        });
      });
      /* ---------- sticky buy bar mobile: chỉ hiện sau khi cuộn qua CTA chính, ẩn khi footer xuất hiện ---------- */
      var bar = document.getElementById("pd-sticky");
      if (bar) {
        var barBtn = document.getElementById("ps-add");
        var buyRowEl = app.querySelector(".buy-row");
        var footEl2 = document.querySelector("footer.site");
        var barTicking = false;
        function updBar(){
          barTicking = false;
          if (!document.body.contains(bar)) return;
          var pastBuy = false, footVisible = false;
          if (buyRowEl) { var br = buyRowEl.getBoundingClientRect(); pastBuy = br.bottom < 0; }
          if (footEl2) { var fr = footEl2.getBoundingClientRect(); footVisible = fr.top < window.innerHeight && fr.bottom > 0; }
          var on = pastBuy && !footVisible;
          bar.classList.toggle("on", on);
          bar.setAttribute("aria-hidden", String(!on));
          if (barBtn) barBtn.tabIndex = on ? 0 : -1;
        }
        function onBarScroll(){ if (!barTicking) { barTicking = true; requestAnimationFrame(updBar); } }
        window.addEventListener("scroll", onBarScroll, { passive:true });
        window.addEventListener("resize", onBarScroll);
        updBar();
        setTimeout(updBar, 400);
      }
      bindCards(app);
      syncMeta({ name:"product", id:id, params:params || {} });
    }

    /* ================= SEARCH PAGE / WISHLIST ================= */
    function viewSearch(q){
      var sug = PRODUCTS.filter(function(p){ return p.badge === "best" || p.isNew; }).slice(0,4);
      function shell(countText, body){
        app.innerHTML = '<div class="wrap"><div class="page-head fade-in"><nav class="crumbs"><a href="#/">Trang chủ</a><span class="sep">/</span><span>Tìm kiếm</span></nav>' +
          '<h1>Kết Quả Tìm Kiếm</h1><p>' + countText + '</p></div>' +
          '<div style="padding-bottom:96px">' + body + '</div></div>';
        bindCards(app);
      }
      if (!q) {
        shell("Nhập từ khoá ở biểu tượng kính lúp phía trên để tìm sản phẩm.",
          '<div class="empty"><h3>Bạn đang tìm gì?</h3><p>Thử từ khoá không dấu như “vay lua”, “ao len” — hệ thống hiểu cả tiếng Việt có dấu và không dấu.</p><a class="btn" href="#/shop">Xem Tất Cả Sản Phẩm</a></div>' +
          (sug.length ? '<div class="sec-head" style="margin-top:64px"><p class="eyebrow">Gợi ý</p><h2>Có thể bạn sẽ thích</h2></div><div class="pgrid cols4">' + sug.map(cardHTML).join("") + '</div>' : ""));
        return;
      }
      shell('Đang tìm “' + esc(q) + '”…', '<div class="empty" role="status"><h3>Đang tải kết quả…</h3></div>');
      CatalogService.fetchProducts({ keyword:q, per_page:48, sort:"newest" }).then(function(r){
        if (currentRoute.name !== "search") return;
        var total = r.meta.total != null ? r.meta.total : r.list.length;
        if (r.list.length) {
          shell(total + ' sản phẩm khớp với “' + esc(q) + '”', '<div class="pgrid cols4">' + r.list.map(cardHTML).join("") + '</div>');
        } else {
          shell('0 sản phẩm khớp với “' + esc(q) + '”',
            '<div class="empty"><h3>Không tìm thấy sản phẩm</h3><p>Thử từ khoá không dấu như “vay lua”, “ao len” hoặc “trench” — hệ thống tìm kiếm hiểu cả tiếng Việt có dấu và không dấu.</p><a class="btn" href="#/shop">Xem Tất Cả Sản Phẩm</a></div>' +
            (sug.length ? '<div class="sec-head" style="margin-top:64px"><p class="eyebrow">Gợi ý</p><h2>Có thể bạn sẽ thích</h2></div><div class="pgrid cols4">' + sug.map(cardHTML).join("") + '</div>' : ""));
        }
      }).catch(function(){
        if (currentRoute.name !== "search") return;
        shell('Chưa tải được kết quả cho “' + esc(q) + '”',
          '<div class="empty" role="alert"><h3>Chưa kết nối được tới hệ thống sản phẩm</h3><p>Vui lòng thử lại sau ít phút.</p><p class="empty-suggest"><button type="button" class="btn" data-catalog-retry>Thử Lại</button></p></div>');
        bindCatalogRetry(app);
      });
    }
    function viewWishlist(){
      if (state.wishlistStatus !== "ready"){
        app.innerHTML = '<div class="wrap"><div class="page-head fade-in"><nav class="crumbs"><a href="#/">Trang chủ</a><span class="sep">/</span><span>Yêu thích</span></nav>' +
          '<h1>Danh Sách Yêu Thích</h1></div><div style="padding-bottom:96px">' +
          (state.wishlistStatus === "error"
            ? '<div class="empty" role="alert"><h3>Chưa tải được danh sách yêu thích</h3><p>Vui lòng kiểm tra kết nối rồi thử lại.</p><p class="empty-suggest"><button type="button" class="btn" data-wish-retry>Thử Lại</button></p></div>'
            : '<div class="empty" role="status"><h3>Đang tải danh sách yêu thích…</h3></div>') +
          '</div></div>';
        var rb = app.querySelector("[data-wish-retry]");
        if (rb) rb.addEventListener("click", function(){
          state.wishlistStatus = "loading"; render();
          WishlistService.load().then(function(){ refreshWishUI(); })
            .catch(function(){ state.wishlistStatus = "error"; render(); });
        });
        return;
      }
      var items = state.wishlist.map(byId).filter(Boolean);
      app.innerHTML = '<div class="wrap"><div class="page-head fade-in"><nav class="crumbs"><a href="#/">Trang chủ</a><span class="sep">/</span><span>Yêu thích</span></nav>' +
        '<h1>Danh Sách Yêu Thích</h1><p>' + (items.length ? items.length + " sản phẩm bạn đã lưu lại để cân nhắc." : "Lưu lại những thiết kế bạn yêu thích để xem lại sau.") + '</p></div>' +
        '<div style="padding-bottom:96px">' + (items.length ? '<div class="pgrid cols4">' + items.map(function(p){
            return '<div class="wl-item">' + cardHTML(p) + '<button type="button" class="btn ghost wl-add" data-wladd="' + p.id + '">Chọn Size & Thêm Vào Giỏ</button></div>';
          }).join("") + '</div>'
          : '<div class="empty"><h3>Chưa có sản phẩm yêu thích</h3><p>Nhấn vào biểu tượng trái tim trên sản phẩm để lưu vào danh sách này.</p><a class="btn" href="#/shop">Khám Phá Sản Phẩm</a></div>') + '</div></div>';
      bindCards(app);
      app.querySelectorAll("[data-wladd]").forEach(function(b){ b.addEventListener("click", function(){ openQuickView(+b.getAttribute("data-wladd")); }); });
    }
    /* ================= CART PAGE ================= */
    /* Phương thức giao/thanh toán thật từ Checkout API (phí dự kiến, server
       tính lại khi đặt đơn). checkoutMethods nạp ở trang checkout. */
    var checkoutMethods = null, lastOrder = null;
    function shipMethodOf(code){
      if (!checkoutMethods) return null;
      return (checkoutMethods.shipping_methods || []).filter(function(m){ return m.code === code; })[0] || null;
    }
    function totals(shipKey){
      var st = state.cartTotals;
      var sub = st ? moneyNum(st.subtotal) : cartSubtotal();
      var disc = st ? moneyNum(st.discount_total) : 0;
      var ship;
      var method = shipMethodOf(shipKey || "standard");
      if (!state.cart.length) ship = 0;
      else if (method) {
        var net = sub - disc;
        ship = (method.free_shipping_threshold && net >= moneyNum(method.free_shipping_threshold)) ? 0 : moneyNum(method.base_fee);
        if (state.promo && state.promo.valid && state.promo.discountType === "free_shipping") ship = 0;
      }
      else if (shipKey && shipKey !== "standard") ship = null;
      else ship = st ? moneyNum(st.shipping_fee) : (sub - disc >= FREE_SHIP ? 0 : SHIP_FEE);
      return { sub:sub, disc:disc, ship:ship, total:sub - disc + (ship || 0), shipKey:shipKey || "standard" };
    }
    function summaryHTML(showPromo, shipKey){
      var t = totals(shipKey);
      var promoHTML = "";
      if (showPromo){
        if (state.promo) {
          promoHTML = '<div class="promo-row"><input id="promo-in" value="' + esc(state.promo.code) + '" readonly aria-label="Mã giảm giá đang áp dụng" /><button type="button" class="btn sm ghost" id="promo-remove" aria-label="Gỡ mã giảm giá ' + esc(state.promo.code) + '">Gỡ</button></div>';
        } else {
          promoHTML = '<div class="promo-row"><input id="promo-in" placeholder="Nhập mã giảm giá" aria-label="Nhập mã giảm giá" autocomplete="off" autocapitalize="characters" /><button type="button" class="btn sm ghost" id="promo-btn">Áp Dụng</button></div>';
        }
      }
      var shipMethod = shipMethodOf(t.shipKey);
      var shipLabel = "Phí vận chuyển" + (shipMethod ? " — " + shipMethod.name : (t.shipKey === "express" ? " — giao nhanh" : " — giao tiêu chuẩn")) + " (dự kiến)";
      var shipVal = t.ship === null ? "Đang tải phương thức giao…" : (state.cart.length && t.ship === 0 ? "Miễn phí" : fmt(t.ship));
      var progress = "";
      if (state.cart.length){
        var threshold = shipMethod && shipMethod.free_shipping_threshold ? moneyNum(shipMethod.free_shipping_threshold) : FREE_SHIP;
        if (t.ship === null) progress = '<p style="font-size:13px;color:var(--muted);margin-top:6px">Đang tải phí giao dự kiến từ hệ thống…</p>';
        else if (t.ship > 0 && threshold > (t.sub - t.disc)) progress = '<div class="ship-progress"><p>Mua thêm <b>' + fmt(threshold - (t.sub - t.disc)) + '</b> nữa để được miễn phí vận chuyển.</p><div class="ship-bar"><i style="width:' + Math.min(100, (t.sub - t.disc) / threshold * 100) + '%"></i></div></div>';
        else if (t.ship === 0) progress = '<p style="font-size:13px;color:var(--success);margin-top:6px;font-weight:600">Đơn của bạn được miễn phí vận chuyển.</p>';
      }
      return '<h3>Tóm Tắt Đơn Hàng</h3>' + promoHTML +
        '<div class="sum-row"><span>Tạm tính (' + cartCount() + ' sản phẩm)</span><span>' + fmt(t.sub) + '</span></div>' +
        (t.disc ? '<div class="sum-row"><span>Giảm giá (' + esc(state.promo.code) + ')</span><span>−' + fmt(t.disc) + '</span></div>' : "") +
        '<div class="sum-row"><span>' + shipLabel + '</span><span>' + shipVal + '</span></div>' +
        progress +
        '<div class="sum-row total"><span>Tổng cộng</span><span>' + fmt(t.total) + '</span></div>' +
        '<p style="font-size:12px;color:var(--muted);margin-top:8px">Phí giao là mức dự kiến theo phương thức đã chọn, sẽ được xác nhận chính thức khi cửa hàng xác nhận đơn hàng.</p>';
    }
    /* onDone: callback vẽ lại cục bộ (checkout) thay cho render() toàn trang */
    function bindPromo(onDone){
      function done(){ if (typeof onDone === "function") onDone(); else render(); }
      var rm = document.getElementById("promo-remove");
      if (rm) rm.addEventListener("click", function(){
        CartService.removeCoupon().then(function(){ toast("Đã gỡ mã giảm giá"); syncBadges(); done(); })
          .catch(function(err){ toast(err.message || "Chưa gỡ được mã giảm giá"); });
      });
      var btn = document.getElementById("promo-btn"); if (!btn) return;
      var input = document.getElementById("promo-in");
      function applyPromo(){
        btn.disabled = true;
        attemptApplyPromo(input).then(function(ok){ btn.disabled = false; if (ok) { syncBadges(); done(); } });
      }
      btn.addEventListener("click", applyPromo);
      input.addEventListener("keydown", function(e){ if (e.key === "Enter"){ e.preventDefault(); applyPromo(); } });
      input.addEventListener("input", function(){ input.classList.remove("invalid"); input.removeAttribute("aria-invalid"); });
    }
    function viewCart(){
      if (!state.cart.length){
        var sug = PRODUCTS.filter(function(p){ return p.badge === "best"; }).concat(PRODUCTS.filter(function(p){ return p.isNew && p.badge !== "best"; })).slice(0,4);
        app.innerHTML = '<div class="wrap"><div class="page-head fade-in"><nav class="crumbs" aria-label="Breadcrumb"><a href="#/">Trang chủ</a><span class="sep">/</span><span aria-current="page">Giỏ hàng</span></nav><h1>Giỏ Hàng</h1></div>' +
        '<div class="empty"><h3>Giỏ hàng của bạn đang trống</h3><p>Hãy khám phá bộ sưu tập mới và tìm món đồ dành cho bạn.</p><a class="btn" href="#/shop">Tiếp Tục Mua Sắm</a></div>' +
        (sug.length ? '<div class="sec-head" style="margin-top:64px"><p class="eyebrow">Gợi Ý Cho Bạn</p><h2>Thiết Kế Được Yêu Thích</h2></div><div class="pgrid cols4" style="padding-bottom:96px">' + sug.map(cardHTML).join("") + '</div>' : '<div style="padding-bottom:96px"></div>') + '</div>';
        bindCards(app);
        return;
      }
      var issues = cartIssues(), t = totals("standard");
      app.innerHTML = '<div class="wrap"><div class="page-head fade-in"><nav class="crumbs" aria-label="Breadcrumb"><a href="#/">Trang chủ</a><span class="sep">/</span><span aria-current="page">Giỏ hàng</span></nav><h1>Giỏ Hàng</h1><p>' + cartCount() + ' sản phẩm · ' + state.cart.length + ' dòng sản phẩm trong giỏ của bạn.</p></div>' +
      (issues.length ? '<div class="cart-alert" role="alert"><b>Cần kiểm tra lại trước khi thanh toán:</b><br/>' + issues.map(function(x){ return "• " + esc(x.name) + " — " + esc(x.msg) + "."; }).join("<br/>") + '<br/>Hãy đổi sang size còn hàng, giảm số lượng hoặc xoá dòng sản phẩm đó.</div>' : "") +
      '<div class="cart-layout has-bar"><div id="cart-list">' + state.cart.map(function(i, idx){ return cartItemHTML(i, idx); }).join("") +
        '<a class="link-u" href="#/shop" style="margin-top:24px">← Tiếp tục mua sắm</a></div>' +
      '<div class="summary-box">' + summaryHTML(true, "standard") + '<button type="button" class="btn block" id="co-notice-btn" style="margin-top:18px"' + (issues.length ? " disabled" : "") + '>Tiến Hành Thanh Toán</button>' +
        (issues.length ? '<p class="expect-note" style="color:var(--error)">Hãy xử lý các dòng sản phẩm được cảnh báo ở trên để tiếp tục.</p>' : "") +
        '<p class="expect-note">Bạn sẽ điền thông tin giao hàng ở bước tiếp theo. Đơn hàng chỉ được tạo khi bạn bấm Đặt Hàng ở trang thanh toán và hệ thống xác nhận kèm mã đơn.</p>' +
        '<ul class="ship-notes" style="margin-top:16px">' +
          '<li><svg viewBox="0 0 24 24"><path d="M3 8h11v9H3zM14 11h4l3 3v3h-7z"/><circle cx="7" cy="19" r="1.6"/><circle cx="17" cy="19" r="1.6"/></svg><span>Giao tiêu chuẩn dự kiến 2–4 ngày làm việc · Phí dự kiến 35.000₫, miễn phí từ 1.500.000₫</span></li>' +
          '<li><svg viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7M3 4v5h5"/></svg><span>Dự kiến đổi size miễn phí trong 14 ngày theo chính sách công bố khi mở bán</span></li>' +
          '<li><svg viewBox="0 0 24 24"><path d="M21 12a8 8 0 0 1-8 8H4l2.3-2.9A8 8 0 1 1 21 12Z"/></svg><span>Cần hỗ trợ? Liên hệ qua email velnoradaily.fashion@gmail.com hoặc mạng xã hội</span></li>' +
        '</ul></div></div>' +
      '<div class="sticky-bar" aria-label="Tóm tắt giỏ hàng"><div class="sb-info"><span>Tổng cộng · ' + cartCount() + ' sản phẩm</span><b>' + fmt(t.total) + '</b></div><button type="button" class="btn" id="cart-sticky-co"' + (issues.length ? " disabled" : "") + '>Thanh Toán</button></div></div>';
      bindCartItems(document.getElementById("cart-list"));
      bindPromo();
      if (!issues.length){
        document.getElementById("co-notice-btn").addEventListener("click", function(){ navigateTo("#/checkout"); });
        document.getElementById("cart-sticky-co").addEventListener("click", function(){ navigateTo("#/checkout"); });
      }
    }
    /* ================= CHECKOUT — đặt hàng thật qua Checkout API =================
       Form + validate + nháp localStorage; phương thức giao/thanh toán từ API,
       Đặt Hàng tạo đơn thật (COD/chuyển khoản chờ xác nhận, không QR giả),
       chống bấm đúp bằng khóa nút + Idempotency-Key. */
    var CO_KEY = STORAGE_KEYS.checkoutDraft; /* key nháp checkout — nay thuộc STORAGE_KEYS, chuỗi key giữ nguyên */
    function loadDraft(){ var d = StorageService.getJSON(CO_KEY, {}); return d && typeof d === "object" ? d : {}; }
    function saveDraft(d){ StorageService.setJSON(CO_KEY, d); }
    function viewCheckout(){
      if (!state.cart.length){
        var sugE = PRODUCTS.filter(function(p){ return p.badge === "best"; }).slice(0,4);
        app.innerHTML = '<div class="wrap"><div class="page-head fade-in"><nav class="crumbs" aria-label="Breadcrumb"><a href="#/">Trang chủ</a><span class="sep">/</span><a href="#/cart">Giỏ hàng</a><span class="sep">/</span><span aria-current="page">Thanh toán</span></nav><h1>Thanh Toán</h1></div>' +
        '<div class="empty"><h3>Giỏ hàng của bạn đang trống</h3><p>Thêm sản phẩm vào giỏ trước khi tiến hành thanh toán — bạn không cần tài khoản để mua hàng.</p><a class="btn" href="#/shop">Tiếp Tục Mua Sắm</a></div>' +
        (sugE.length ? '<div class="sec-head" style="margin-top:64px"><p class="eyebrow">Gợi Ý Cho Bạn</p><h2>Thiết Kế Được Yêu Thích</h2></div><div class="pgrid cols4" style="padding-bottom:96px">' + sugE.map(cardHTML).join("") + '</div>' : '<div style="padding-bottom:96px"></div>') + '</div>';
        bindCards(app);
        return;
      }
      var d = loadDraft();
      function val(k){ return esc(d[k] || ""); }
      var shipKey = d.ship || "standard";
      var payKey = (d.pay === "bank" || d.pay === "bank_transfer") ? "bank_transfer" : "cod";
      var issues0 = cartIssues();
      app.innerHTML = '<div class="wrap"><div class="page-head fade-in" style="padding-bottom:0"><nav class="crumbs" aria-label="Breadcrumb"><a href="#/">Trang chủ</a><span class="sep">/</span><a href="#/cart">Giỏ hàng</a><span class="sep">/</span><span aria-current="page">Thanh toán</span></nav><h1>Thanh Toán</h1><p>Hoàn tất thông tin bên dưới để kiểm tra lại đơn hàng. Thông tin bạn điền được lưu nháp trên thiết bị này để bạn quay lại hoàn tất sau.</p>' +
      (isAuthed()
        ? '<p class="co-acct">Bạn đang đăng nhập với tài khoản <b>' + esc(AUTH.user.name || AUTH.user.email || "") + '</b>. Thông tin liên hệ và địa chỉ mặc định (nếu có) được điền sẵn vào các trường còn trống bên dưới — bạn vẫn có thể chỉnh sửa.</p></div>'
        : '<p class="co-acct">Bạn đang mua hàng với tư cách khách — không cần tài khoản. Đã có tài khoản? <button type="button" id="co-login">Đăng nhập</button> để điền sẵn thông tin và theo dõi đơn hàng (không bắt buộc, không chặn bước này).</p></div>') +
      '<ol class="co-steps" aria-label="Các bước thanh toán"><li aria-current="step"><span>1</span>Thông tin giao hàng</li><li><span>2</span>Vận chuyển &amp; thanh toán</li><li><span>3</span>Kiểm tra lại</li></ol>' +
      (issues0.length ? '<div class="cart-alert" role="alert"><b>Giỏ hàng có sản phẩm cần kiểm tra lại tồn kho:</b><br/>' + issues0.map(function(x){ return "• " + esc(x.name) + " — " + esc(x.msg) + "."; }).join("<br/>") + '<br/><a href="#/cart" style="text-decoration:underline;text-underline-offset:3px;color:inherit">Quay lại giỏ hàng để sửa</a> trước khi hoàn tất.</div>' : "") +
      '<div class="cart-layout has-bar" style="padding-top:0"><div><form id="co-form" novalidate>' +
        '<div class="err-summary" id="co-err-summary" role="alert" tabindex="-1"></div>' +
        '<h2 class="co-sec" id="co-sec-info" style="margin-top:0">1 · Thông Tin Giao Hàng</h2>' +
        '<div class="grid2">' +
          '<div class="field"><label for="co-name">Họ và tên người nhận *</label><input id="co-name" data-draft="name" value="' + val("name") + '" placeholder="Ví dụ: Nguyễn Thanh Hà" autocomplete="name" autocapitalize="words" aria-describedby="co-name-err" /><span class="err" id="co-name-err" role="alert">Vui lòng nhập họ tên người nhận (ít nhất 2 ký tự).</span></div>' +
          '<div class="field"><label for="co-phone">Số điện thoại *</label><input id="co-phone" data-draft="phone" type="tel" value="' + val("phone") + '" placeholder="Ví dụ: 0901 234 567" inputmode="tel" autocomplete="tel" aria-describedby="co-phone-err" /><span class="err" id="co-phone-err" role="alert">Số điện thoại Việt Nam cần bắt đầu bằng 0 (hoặc +84) và gồm 10 chữ số, đầu số 03/05/07/08/09.</span></div>' +
        '</div>' +
        '<div class="field"><label for="co-email">Email nhận xác nhận đơn *</label><input id="co-email" type="email" data-draft="email" value="' + val("email") + '" placeholder="ban@example.com" inputmode="email" autocomplete="email" autocapitalize="none" aria-describedby="co-email-err" /><span class="err" id="co-email-err" role="alert">Email chưa đúng định dạng (ví dụ: ban@example.com).</span></div>' +
        '<div class="grid2">' +
          '<div class="field"><label for="co-city">Tỉnh / Thành phố *</label><input id="co-city" data-draft="city" value="' + val("city") + '" placeholder="Ví dụ: Hà Nội" autocomplete="address-level1" autocapitalize="words" aria-describedby="co-city-err" /><span class="err" id="co-city-err" role="alert">Vui lòng nhập tỉnh/thành phố.</span></div>' +
          '<div class="field"><label for="co-district">Quận / Huyện *</label><input id="co-district" data-draft="district" value="' + val("district") + '" placeholder="Ví dụ: Hoàn Kiếm" autocomplete="address-level2" autocapitalize="words" aria-describedby="co-district-err" /><span class="err" id="co-district-err" role="alert">Vui lòng nhập quận/huyện.</span></div>' +
        '</div>' +
        '<div class="grid2">' +
          '<div class="field"><label for="co-ward">Phường / Xã *</label><input id="co-ward" data-draft="ward" value="' + val("ward") + '" placeholder="Ví dụ: Hàng Trống" autocomplete="address-level3" autocapitalize="words" aria-describedby="co-ward-err" /><span class="err" id="co-ward-err" role="alert">Vui lòng nhập phường/xã.</span></div>' +
          '<div class="field"><label for="co-address">Số nhà, tên đường *</label><input id="co-address" data-draft="address" value="' + val("address") + '" placeholder="Ví dụ: 123 Nguyễn Văn A" autocomplete="street-address" aria-describedby="co-address-err" /><span class="err" id="co-address-err" role="alert">Vui lòng nhập số nhà và tên đường (ít nhất 6 ký tự).</span></div>' +
        '</div>' +
        '<div class="field"><label for="co-note">Ghi chú đơn hàng (không bắt buộc)</label><textarea id="co-note" data-draft="note" placeholder="Ví dụ: giao giờ hành chính, gọi trước khi giao…" style="min-height:72px">' + val("note") + '</textarea></div>' +
        '<div class="draft-row"><p>Nháp được tự lưu trên thiết bị này mỗi khi bạn nhập — không gửi đi đâu.</p><button type="button" id="co-clear-draft">Xoá nháp đã lưu</button></div>' +
        '<fieldset class="co-fieldset"><legend id="co-sec-ship">2 · Phương Thức Giao Hàng <span style="font-family:var(--font-sans);font-size:12px;letter-spacing:.08em;color:var(--muted)">(PHÍ DỰ KIẾN)</span></legend>' +
        '<div role="radiogroup" aria-labelledby="co-sec-ship" id="co-ship-options"><p style="font-size:14px;color:var(--muted)">Đang tải phương thức giao hàng…</p></div></fieldset>' +
        '<fieldset class="co-fieldset"><legend>Phương Thức Thanh Toán</legend>' +
        '<div role="radiogroup" aria-label="Phương thức thanh toán" id="co-pay-options"><p style="font-size:14px;color:var(--muted)">Đang tải phương thức thanh toán…</p></div><div id="co-bank-info"></div></fieldset>' +
        '<p class="co-note">Bấm <b>Đặt Hàng</b> sẽ tạo đơn hàng thật trên hệ thống VELNORA DAILY và giữ chỗ tồn kho cho đơn của bạn. Thanh toán COD khi nhận hàng, hoặc chuyển khoản VietQR tới tài khoản VPBank của shop theo mã QR hiển thị sau khi đặt hàng; website chưa kết nối cổng thanh toán thẻ. Phí giao là mức dự kiến, xác nhận chính thức khi cửa hàng xác nhận đơn.</p>' +
      '</form>' +
      '<div class="review-box" id="co-sec-review"><h2 class="co-sec">3 · Kiểm Tra Lại Đơn Hàng</h2><div id="co-review"></div></div>' +
      '</div>' +
      '<div class="summary-box"><div id="co-sum-inner"></div>' +
        '<label class="terms-row" for="co-terms"><input type="checkbox" id="co-terms" aria-describedby="co-terms-err" /><span>Tôi đã kiểm tra lại thông tin và đồng ý với <a href="#/page/terms">Điều khoản sử dụng</a> cùng <a href="#/page/privacy">Chính sách bảo mật</a> của VELNORA DAILY.</span></label>' +
        '<p class="form-err" id="co-terms-err" role="alert" style="display:none;min-height:0">Vui lòng đồng ý với điều khoản và chính sách trước khi hoàn tất.</p>' +
        '<button type="button" class="btn block" id="co-submit" style="margin-top:16px">Đặt Hàng</button>' +
        '<p id="co-result" role="alert" style="display:none;font-size:14px;margin-top:12px;text-align:center;line-height:1.6"></p>' +
        '<p style="font-size:12px;color:var(--muted);margin-top:12px;text-align:center">Đơn hàng chỉ được tạo khi bạn bấm Đặt Hàng và hệ thống xác nhận thành công kèm mã đơn.</p>' +
      '</div></div>' +
      '<div class="sticky-bar" aria-label="Tóm tắt thanh toán"><div class="sb-info"><span>Tổng cộng · ' + cartCount() + ' sản phẩm</span><b id="co-sticky-total"></b></div><button type="button" class="btn" id="co-submit-m">Đặt Hàng</button></div></div>';
      var form = document.getElementById("co-form");
      function curShip(){ var r = form.querySelector('input[name="co-ship"]:checked'); return r ? r.value : shipKey; }
      function curPay(){ var r = form.querySelector('input[name="co-pay"]:checked'); return r ? r.value : payKey; }
      function fv(id){ var el = document.getElementById(id); return el ? el.value.trim() : ""; }
      function paintSummary(){
        var sk = curShip(), t = totals(sk);
        document.getElementById("co-sum-inner").innerHTML = summaryHTML(true, sk) +
          '<div class="co-items">' + state.cart.map(function(i){ var p = byId(i.productId); if (!p) return ""; return '<div class="ci-row"><img src="' + p.images[0] + '" alt="" width="46" height="58" loading="lazy" decoding="async" /><div><div class="ci-name">' + esc(p.name) + '</div><div class="ci-meta">' + esc(i.color) + ' · Size ' + esc(i.size) + ' · SKU ' + esc(refCode(p, i)) + ' · SL ' + i.qty + '</div></div><span class="ci-price">' + fmt(cartLinePrice(i) * i.qty) + '</span></div>'; }).join("") + '</div>' +
          '<p style="font-size:12px;color:var(--muted);margin-top:10px">Cần sửa số lượng hoặc biến thể? <a href="#/cart" style="text-decoration:underline;text-underline-offset:3px">Quay lại giỏ hàng</a>.</p>';
        bindPromo(paintAll);
        var st = document.getElementById("co-sticky-total"); if (st) st.textContent = fmt(t.total);
      }
      function paintReview(){
        var box = document.getElementById("co-review"); if (!box) return;
        var sk = curShip(), pk = curPay(), t = totals(sk), iss = cartIssues();
        var addrParts = [fv("co-address"), fv("co-ward"), fv("co-district"), fv("co-city")].filter(Boolean);
        var shipM = shipMethodOf(sk);
        var shipName = (shipM ? shipM.name : sk) + " (" + (t.ship === null ? "đang tải phí dự kiến" : (t.ship === 0 ? "miễn phí" : fmt(t.ship))) + ", phí dự kiến)";
        var payM = checkoutMethods ? (checkoutMethods.payment_methods || []).filter(function(m){ return m.code === pk; })[0] : null;
        var payName = payM ? payM.name : (pk === "bank_transfer" ? "Chuyển khoản ngân hàng VietQR" : "Thanh toán khi nhận hàng (COD)");
        box.innerHTML =
          '<div class="review-sec"><div class="review-sec-head"><h3>Sản phẩm</h3><a href="#/cart" class="review-edit">Sửa ở giỏ hàng</a></div>' +
            (iss.length ? '<p class="stock-warn" role="alert">' + iss.map(function(x){ return esc(x.name) + " — " + esc(x.msg) + "."; }).join("<br/>") + '</p>' : "") +
            '<ul class="review-items">' + state.cart.map(function(i){ var p = byId(i.productId); if (!p) return ""; var st2 = stockOf(p, i.size, i.color); return '<li><span><b>' + esc(p.name) + '</b> · ' + esc(i.color) + ' · Size ' + esc(i.size) + ' · SL ' + i.qty + (st2 <= 0 ? ' · <span style="color:var(--error);font-weight:600">Hết hàng</span>' : (i.qty > st2 ? ' · <span style="color:var(--error);font-weight:600">Vượt tồn kho (' + st2 + ')</span>' : "")) + '</span><span>' + fmt(cartLinePrice(i) * i.qty) + '</span></li>'; }).join("") + '</ul></div>' +
          '<div class="review-sec"><div class="review-sec-head"><h3>Thông tin giao hàng</h3><button type="button" class="review-edit" data-goto="co-name">Sửa thông tin</button></div>' +
            (fv("co-name") || fv("co-phone") || addrParts.length
              ? '<p><b>' + esc(fv("co-name") || "Chưa nhập họ tên") + '</b>' + (fv("co-phone") ? " · " + esc(fv("co-phone")) : "") + (fv("co-email") ? "<br/>" + esc(fv("co-email")) : "") + (addrParts.length ? "<br/>" + esc(addrParts.join(", ")) : "<br/>Chưa nhập địa chỉ giao hàng") + (fv("co-note") ? "<br/>Ghi chú: " + esc(fv("co-note")) : "") + '</p>'
              : '<p>Chưa nhập thông tin giao hàng — điền ở Bước 1 phía trên.</p>') + '</div>' +
          '<div class="review-sec"><div class="review-sec-head"><h3>Giao hàng &amp; thanh toán</h3><button type="button" class="review-edit" data-goto-sec="co-sec-ship">Sửa lựa chọn</button></div>' +
            '<p>Giao hàng: <b>' + shipName + '</b><br/>Thanh toán: <b>' + payName + '</b></p></div>' +
          '<div class="review-sec"><div class="review-sec-head"><h3>Tổng tiền</h3></div>' +
            '<p>Tạm tính: <b>' + fmt(t.sub) + '</b>' + (t.disc ? " · Giảm giá (" + esc(state.promo.code) + "): <b>−" + fmt(t.disc) + "</b>" : " · Chưa áp dụng mã giảm giá") + " · Phí vận chuyển: <b>" + (t.ship === null ? "Đang tải phí dự kiến" : (t.ship === 0 ? "Miễn phí" : fmt(t.ship))) + "</b><br/>Tổng cộng: <b>" + fmt(t.total) + "</b></p></div>";
        box.querySelectorAll("[data-goto]").forEach(function(b){ b.addEventListener("click", function(){
          var el = document.getElementById(b.getAttribute("data-goto")); if (!el) return;
          el.scrollIntoView({ behavior:"smooth", block:"center" }); setTimeout(function(){ el.focus({ preventScroll:true }); }, 350);
        }); });
        box.querySelectorAll("[data-goto-sec]").forEach(function(b){ b.addEventListener("click", function(){
          var el = document.getElementById(b.getAttribute("data-goto-sec")); if (!el) return;
          el.scrollIntoView({ behavior:"smooth", block:"center" });
        }); });
      }
      function paintBankInfo(){
        var box = document.getElementById("co-bank-info"); if (!box) return;
        var bt = checkoutMethods ? checkoutMethods.bank_transfer : null;
        if (curPay() !== "bank_transfer" || !bt) { box.innerHTML = ""; return; }
        box.innerHTML = '<div class="bank-qr">' +
          '<img class="bank-qr-img" src="' + esc(bt.qr_image_url || "") + '" alt="Mã VietQR chuyển khoản ' + esc(bt.bank_name || "") + '" loading="lazy" />' +
          '<div class="bank-qr-info"><b>Chuyển khoản VietQR — ' + esc(bt.bank_name || "") + '</b>' +
          '<div>Chủ tài khoản: <b>' + esc(bt.account_holder || "") + '</b></div>' +
          '<div>Số tài khoản: <b>' + esc(bt.account_number || "") + '</b>' +
          '<button type="button" class="copy-btn" data-copy="' + esc(bt.account_number || "") + '" data-copy-label="số tài khoản">Sao chép</button></div>' +
          '<p style="color:var(--muted);margin-top:8px">Sau khi bấm Đặt Hàng, trang xác nhận sẽ hiển thị mã VietQR đúng tổng tiền của đơn và nội dung chuyển khoản theo định dạng <b>' + esc(bt.content_format || "VELNORA {mã đơn hàng}") + '</b>. Vui lòng chuyển khoản theo mã QR đó để cửa hàng đối soát nhanh; đơn được xác nhận sau khi tiền vào tài khoản.</p>' +
          '</div></div>';
        bindCopyButtons(box);
      }
      function paintAll(){ paintSummary(); paintReview(); paintBankInfo(); }
      paintAll();
      var coLoginBtn = document.getElementById("co-login");
      if (coLoginBtn) coLoginBtn.addEventListener("click", function(){ goToAuthPage("login", "#/checkout"); });
      /* Đã đăng nhập: điền sẵn tên/email/phone + địa chỉ mặc định vào các
         trường còn trống (không ghi đè nháp/người dùng đã nhập). */
      if (isAuthed()) {
        var fillIfEmpty = function(id, value){
          var el = document.getElementById(id);
          if (el && value && !el.value.trim()) { el.value = value; return true; }
          return false;
        };
        var persistFilled = function(){
          var nd = loadDraft();
          form.querySelectorAll("[data-draft]").forEach(function(inp){
            if (inp.value.trim()) nd[inp.getAttribute("data-draft")] = inp.value;
          });
          saveDraft(nd); paintReview();
        };
        var u = AUTH.user || {};
        var filled = fillIfEmpty("co-name", u.name) | fillIfEmpty("co-email", u.email) | fillIfEmpty("co-phone", u.phone);
        if (filled) persistFilled();
        var applyDefaultAddress = function(a){
          if (!a || currentRoute.name !== "checkout") return;
          var changed = fillIfEmpty("co-name", a.recipient_name) | fillIfEmpty("co-phone", a.phone) |
            fillIfEmpty("co-city", a.province) | fillIfEmpty("co-district", a.district) |
            fillIfEmpty("co-ward", a.ward) | fillIfEmpty("co-address", a.address_line);
          if (changed) persistFilled();
        };
        if (accountCache.defaultAddress) applyDefaultAddress(accountCache.defaultAddress);
        else apiFetch(API_CONFIG.endpoints.customer + "/addresses").then(function(body){
          accountCache.addresses = body.data || [];
          accountCache.defaultAddress = accountCache.addresses.filter(function(a){ return a.is_default; })[0] || null;
          applyDefaultAddress(accountCache.defaultAddress);
        }).catch(function(){ /* checkout vẫn dùng được khi API địa chỉ lỗi */ });
      }
      document.getElementById("co-clear-draft").addEventListener("click", function(){
        StorageService.remove(CO_KEY);
        toast("Đã xoá nháp thông tin giao hàng");
        render();
      });
      form.addEventListener("input", function(){
        var nd = loadDraft();
        form.querySelectorAll("[data-draft]").forEach(function(inp){ nd[inp.getAttribute("data-draft")] = inp.value; });
        nd.ship = curShip(); nd.pay = curPay();
        saveDraft(nd);
        paintReview();
      });
      function bindRadioCards(){
        form.querySelectorAll(".radio-card input").forEach(function(r){ r.addEventListener("change", function(){
          form.querySelectorAll(".radio-card").forEach(function(c){ c.classList.toggle("sel", !!c.querySelector("input:checked")); });
          var nd = loadDraft(); nd.ship = curShip(); nd.pay = curPay(); saveDraft(nd);
          paintAll();
        }); });
        form.querySelectorAll(".radio-card").forEach(function(c){ c.classList.toggle("sel", !!c.querySelector("input:checked")); });
      }
      /* Phương thức giao/thanh toán thật từ Checkout API (phí dự kiến). */
      function renderCheckoutMethods(){
        var shipBox = document.getElementById("co-ship-options"), payBox = document.getElementById("co-pay-options");
        if (!shipBox || !payBox || !checkoutMethods) return;
        var ships = checkoutMethods.shipping_methods || [], pays = checkoutMethods.payment_methods || [];
        if (!ships.filter(function(m){ return m.code === shipKey; }).length && ships.length) shipKey = ships[0].code;
        if (!pays.filter(function(m){ return m.code === payKey; }).length && pays.length) payKey = pays[0].code;
        shipBox.innerHTML = ships.map(function(m){
          var days = (m.estimated_days_min && m.estimated_days_max) ? "Dự kiến " + m.estimated_days_min + "–" + m.estimated_days_max + " ngày làm việc · " : "";
          var free = m.free_shipping_threshold ? "Miễn phí cho đơn từ " + fmt(moneyNum(m.free_shipping_threshold)) + " (sau giảm giá) · " : "";
          return '<label class="radio-card"><input type="radio" name="co-ship" value="' + esc(m.code) + '" ' + (shipKey === m.code ? "checked" : "") + ' /><span><b>' + esc(m.name) + " — " + fmt(moneyNum(m.base_fee)) + '</b><small>' + days + free + 'Phí dự kiến, xác nhận chính thức khi cửa hàng xác nhận đơn</small></span></label>';
        }).join("") || '<p style="font-size:14px;color:var(--error)">Chưa có phương thức giao hàng khả dụng.</p>';
        payBox.innerHTML = pays.map(function(m){
          return '<label class="radio-card"><input type="radio" name="co-pay" value="' + esc(m.code) + '" ' + (payKey === m.code ? "checked" : "") + ' /><span><b>' + esc(m.name) + '</b><small>' + esc(m.instruction || m.description || "") + '</small></span></label>';
        }).join("") || '<p style="font-size:14px;color:var(--error)">Chưa có phương thức thanh toán khả dụng.</p>';
        bindRadioCards();
        paintAll();
      }
      if (checkoutMethods) renderCheckoutMethods();
      else apiFetch(API_CONFIG.endpoints.checkout + "/methods").then(function(body){
        checkoutMethods = body.data;
        if (currentRoute.name === "checkout") renderCheckoutMethods();
      }).catch(function(){
        var shipBox = document.getElementById("co-ship-options"), payBox = document.getElementById("co-pay-options");
        var msg = '<p style="font-size:14px;color:var(--error)" role="alert">Chưa tải được phương thức giao hàng/thanh toán. <button type="button" class="link-u" id="co-methods-retry">Thử lại</button></p>';
        if (shipBox) shipBox.innerHTML = msg;
        if (payBox) payBox.innerHTML = "";
        var rb = document.getElementById("co-methods-retry");
        if (rb) rb.addEventListener("click", function(){ render(); });
      });
      /* Gõ lại vào trường đang lỗi: bỏ trạng thái invalid ngay khi nội dung đã hợp lệ */
      var validators = {
        "co-name": function(v){ return v.trim().length >= 2; },
        "co-phone": function(v){ return /^(\+84|0)(3|5|7|8|9)\d{8}$/.test(v.replace(/[\s.]/g, "")); },
        "co-email": function(v){ return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim()); },
        "co-city": function(v){ return v.trim().length >= 2; },
        "co-district": function(v){ return v.trim().length >= 2; },
        "co-ward": function(v){ return v.trim().length >= 2; },
        "co-address": function(v){ return v.trim().length >= 6; }
      };
      Object.keys(validators).forEach(function(id){
        var inp = document.getElementById(id); if (!inp) return;
        inp.addEventListener("blur", function(){
          if (inp.closest(".field").classList.contains("invalid") && validators[id](inp.value)) { inp.closest(".field").classList.remove("invalid"); inp.setAttribute("aria-invalid", "false"); }
        });
      });
      document.getElementById("co-terms").addEventListener("change", function(){
        var err = document.getElementById("co-terms-err");
        err.style.display = this.checked ? "none" : "";
        this.setAttribute("aria-invalid", this.checked ? "false" : "true");
      });
      function submitCheckout(){
        var labels = { "co-name":"Họ tên người nhận", "co-phone":"Số điện thoại", "co-email":"Email", "co-city":"Tỉnh / Thành phố", "co-district":"Quận / Huyện", "co-ward":"Phường / Xã", "co-address":"Số nhà, tên đường" };
        var bad = [];
        Object.keys(validators).forEach(function(id){
          var inp = document.getElementById(id), ok = validators[id](inp.value);
          inp.closest(".field").classList.toggle("invalid", !ok);
          inp.setAttribute("aria-invalid", String(!ok));
          if (!ok) bad.push({ id:id, label:labels[id] });
        });
        var terms = document.getElementById("co-terms"), termsOk = terms.checked;
        document.getElementById("co-terms-err").style.display = termsOk ? "none" : "block";
        terms.setAttribute("aria-invalid", String(!termsOk));
        var iss = cartIssues();
        var res = document.getElementById("co-result"), sum = document.getElementById("co-err-summary");
        if (bad.length || !termsOk || iss.length){
          var items = bad.map(function(b){ return '<li><button type="button" data-errgoto="' + b.id + '">' + b.label + '</button> chưa hợp lệ — bấm để tới trường này.</li>'; }).join("");
          if (!termsOk) items += '<li>Vui lòng tick ô đồng ý với Điều khoản sử dụng và Chính sách bảo mật ở cột tóm tắt.</li>';
          if (iss.length) items += '<li>Giỏ hàng còn ' + iss.length + ' dòng không đủ tồn kho — <a href="#/cart" style="color:var(--error);text-decoration:underline;text-underline-offset:3px">quay lại giỏ hàng để sửa</a>.</li>';
          sum.innerHTML = "<b>Chưa thể hoàn tất — vui lòng kiểm tra lại:</b><ul>" + items + "</ul>";
          sum.classList.add("show");
          sum.querySelectorAll("[data-errgoto]").forEach(function(b){ b.addEventListener("click", function(){
            var el = document.getElementById(b.getAttribute("data-errgoto")); if (!el) return;
            el.scrollIntoView({ behavior:"smooth", block:"center" }); setTimeout(function(){ el.focus({ preventScroll:true }); }, 350);
          }); });
          res.style.display = "block"; res.style.color = "var(--error)";
          res.textContent = "Thông tin chưa đầy đủ hoặc chưa hợp lệ — xem danh sách lỗi ở đầu biểu mẫu.";
          var focusTarget = bad.length ? document.getElementById(bad[0].id) : (!termsOk ? terms : null);
          if (focusTarget) { focusTarget.scrollIntoView({ behavior:"smooth", block:"center" }); var ft = focusTarget; setTimeout(function(){ ft.focus({ preventScroll:true }); }, 350); }
          else sum.focus();
          return;
        }
        if (!checkoutMethods) {
          res.style.display = "block"; res.style.color = "var(--error)";
          res.textContent = "Phương thức giao hàng/thanh toán chưa tải xong. Vui lòng chờ trong giây lát rồi thử lại.";
          return;
        }
        sum.classList.remove("show"); sum.innerHTML = "";
        /* Chống bấm đúp: khóa nút + một Idempotency-Key cho lần đặt này
           (gửi lại cùng key không tạo trùng đơn ở server). */
        if (submitCheckout.busy) return;
        submitCheckout.busy = true;
        if (!submitCheckout.key) {
          submitCheckout.key = (window.crypto && crypto.randomUUID) ? crypto.randomUUID()
            : "co-" + Date.now() + "-" + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2);
        }
        var submitBtns = [document.getElementById("co-submit"), document.getElementById("co-submit-m")];
        submitBtns.forEach(function(b){ if (b) { b.disabled = true; b.textContent = "Đang Đặt Hàng…"; } });
        res.style.display = "block"; res.style.color = "var(--text-strong)";
        res.textContent = "Đang gửi đơn hàng tới hệ thống VELNORA DAILY…";
        var t = totals(curShip());
        var payload = {
          customer_name: fv("co-name"), customer_phone: fv("co-phone"), customer_email: fv("co-email") || null,
          payment_method_code: curPay(), shipping_method_code: curShip(),
          customer_note: fv("co-note") || null, terms_accepted: true,
          expected_grand_total: t.total,
          shipping_address: {
            recipient_name: fv("co-name"), phone: fv("co-phone"), email: fv("co-email") || null,
            province: fv("co-city"), district: fv("co-district") || null, ward: fv("co-ward") || null,
            address_line: fv("co-address"), country_code: "VN"
          }
        };
        apiFetch(API_CONFIG.endpoints.checkout, null,
          { method:"POST", body:payload, headers:{ "Idempotency-Key": submitCheckout.key } }
        ).then(function(body){
          lastOrder = body.data;
          submitCheckout.key = null;
          StorageService.remove(CO_KEY);
          return CartService.load().catch(function(){}).then(function(){
            syncBadges(); renderCartDrawer();
            toast("Đặt hàng thành công — mã đơn " + lastOrder.order_number);
            navigateTo("#/order-success");
          });
        }).catch(function(err){
          submitCheckout.busy = false;
          submitBtns.forEach(function(b){ if (b) { b.disabled = false; b.textContent = "Đặt Hàng"; } });
          res.style.display = "block"; res.style.color = "var(--error)";
          res.textContent = err.message || "Chưa đặt được hàng. Vui lòng kiểm tra lại rồi thử lại.";
          res.scrollIntoView({ behavior:"smooth", block:"center" });
          /* Lỗi tồn/giá/mã giảm: tải lại giỏ thật rồi vẽ lại checkout (nháp giữ nguyên). */
          CartService.load().then(function(){ syncBadges(); if (currentRoute.name === "checkout") render(); }).catch(function(){});
        });
      }
      document.getElementById("co-submit").addEventListener("click", submitCheckout);
      document.getElementById("co-submit-m").addEventListener("click", submitCheckout);
    }
    /* Trang xác nhận đặt hàng + tra cứu đơn guest (mã đơn + phone/email). */

    function copyText(text, label){
      function done(){ toast("Đã sao chép " + label); }
      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(done).catch(function(){ fallbackCopy(text); done(); });
      } else { fallbackCopy(text); done(); }
    }
    function fallbackCopy(text){
      var ta = document.createElement("textarea");
      ta.value = text; ta.style.position = "fixed"; ta.style.opacity = "0";
      document.body.appendChild(ta); ta.select();
      try { document.execCommand("copy"); } catch (e) {}
      document.body.removeChild(ta);
    }
    function bindCopyButtons(root){
      (root || document).querySelectorAll("[data-copy]").forEach(function(b){
        if (b.__copyBound) return; b.__copyBound = true;
        b.addEventListener("click", function(){ copyText(b.getAttribute("data-copy"), b.getAttribute("data-copy-label") || "thông tin"); });
      });
    }
    /* Khối VietQR của một đơn bank_transfer chưa thanh toán (QR động đúng
       số tiền + nội dung chứa mã đơn, do API tạo). */
    function bankTransferHTML(bt){
      if (!bt) return "";
      function row(label, value, copyValue, copyLabel){
        return '<div>' + label + ': <b>' + esc(value) + '</b>' +
          (copyValue ? '<button type="button" class="copy-btn" data-copy="' + esc(copyValue) + '" data-copy-label="' + esc(copyLabel) + '">Sao chép</button>' : "") + '</div>';
      }
      return '<div class="bank-qr">' +
        (bt.qr_svg ? '<div class="bank-qr-svg" role="img" aria-label="Mã VietQR chuyển khoản cho đơn hàng">' + bt.qr_svg + '</div>'
                   : '<img class="bank-qr-img" src="' + esc(bt.qr_image_url || "") + '" alt="Mã VietQR chuyển khoản ' + esc(bt.bank_name || "") + '" loading="lazy" />') +
        '<div class="bank-qr-info"><b>Chuyển khoản VietQR</b>' +
        row("Ngân hàng", bt.bank_name || "") +
        row("Chủ tài khoản", bt.account_holder || "") +
        row("Số tài khoản", bt.account_number || "", bt.account_number || "", "số tài khoản") +
        (bt.amount ? row("Số tiền", fmt(moneyNum(bt.amount)), String(moneyNum(bt.amount)), "số tiền") : "") +
        (bt.transfer_content ? row("Nội dung chuyển khoản", bt.transfer_content, bt.transfer_content, "nội dung chuyển khoản") : "") +
        '<p style="color:var(--muted);margin-top:8px">Quét mã QR bằng ứng dụng ngân hàng, kiểm tra đúng số tiền và nội dung chứa mã đơn trước khi xác nhận chuyển. Đơn hàng sẽ được xác nhận sau khi cửa hàng đối soát tiền vào.</p>' +
        '</div></div>';
    }
    function orderSummaryHTML(o){
      var items = (o.items || []).map(function(it){
        return '<li><span><b>' + esc(it.product_name || "Sản phẩm") + '</b>' +
          (it.color_name ? " · " + esc(it.color_name) : "") + (it.size_name ? " · Size " + esc(it.size_name) : "") +
          (it.sku ? " · SKU " + esc(it.sku) : "") + " · SL " + it.quantity + '</span><span>' + fmt(moneyNum(it.line_total)) + '</span></li>';
      }).join("");
      var addr = o.shipping_address;
      var addrText = addr ? [addr.address_line, addr.ward, addr.district, addr.province].filter(Boolean).join(", ") : "";
      return '<div class="review-box" style="margin-top:var(--s5)">' +
        '<div class="review-sec"><div class="review-sec-head"><h3>Mã đơn hàng</h3><span class="status-pill">' +
          esc(statusLabel(ORDER_STATUS_LABELS, o.order_status)) + '</span></div>' +
          '<p style="font-size:20px"><b>' + esc(o.order_number) + '</b></p>' +
          '<p>Đặt ngày ' + fmtDateTime(o.placed_at || o.created_at) + ' · Thanh toán: <b>' +
          esc(statusLabel(PAYMENT_STATUS_LABELS, o.payment_status)) + '</b>' +
          (o.payment_method ? " · " + esc(o.payment_method.name) : "") +
          (o.shipping_method ? "<br/>Giao hàng: <b>" + esc(o.shipping_method.name) + '</b> (phí dự kiến)' : "") + '</p>' +
          (o.payment_instruction ? '<p class="co-note">' + esc(o.payment_instruction) + '</p>' : "") +
          bankTransferHTML(o.bank_transfer) + '</div>' +
        '<div class="review-sec"><div class="review-sec-head"><h3>Sản phẩm</h3></div><ul class="review-items">' + items + '</ul></div>' +
        (addr ? '<div class="review-sec"><div class="review-sec-head"><h3>Giao tới</h3></div><p><b>' +
          esc(addr.recipient_name || "") + '</b> · ' + esc(addr.phone || "") +
          (addrText ? "<br/>" + esc(addrText) : "") + '</p></div>' : "") +
        '<div class="review-sec"><div class="review-sec-head"><h3>Tổng tiền</h3></div><p>' +
          'Tạm tính: <b>' + fmt(moneyNum(o.subtotal)) + '</b>' +
          (moneyNum(o.discount_total) ? " · Giảm giá" + (o.coupon_code ? " (" + esc(o.coupon_code) + ")" : "") + ": <b>−" + fmt(moneyNum(o.discount_total)) + "</b>" : "") +
          ' · Phí giao dự kiến: <b>' + (moneyNum(o.shipping_fee) ? fmt(moneyNum(o.shipping_fee)) : "Miễn phí") + '</b>' +
          '<br/>Tổng cộng: <b>' + fmt(moneyNum(o.grand_total)) + '</b></p></div></div>';
    }
    function viewSuccess(){
      var o = lastOrder;
      app.innerHTML = '<div class="wrap"><div class="page-head fade-in" style="padding-bottom:0">' +
        '<nav class="crumbs" aria-label="Breadcrumb"><a href="#/">Trang chủ</a><span class="sep">/</span><span aria-current="page">Đơn hàng</span></nav>' +
        '<h1>' + (o ? "Đặt Hàng Thành Công" : "Tra Cứu Đơn Hàng") + '</h1>' +
        '<p>' + (o
          ? "Cảm ơn bạn đã đặt hàng tại VELNORA DAILY. Vui lòng lưu lại mã đơn hàng bên dưới để tra cứu trạng thái. Cửa hàng sẽ liên hệ xác nhận đơn trước khi giao; email xác nhận tự động chưa được gửi ở giai đoạn này."
          : "Nhập mã đơn hàng cùng số điện thoại hoặc email đã dùng khi đặt hàng để xem trạng thái đơn.") + '</p></div>' +
        '<div style="max-width:760px;margin:0 auto;padding-bottom:96px">' +
        (o ? orderSummaryHTML(o) +
          '<div class="acct-form-actions" style="margin-top:var(--s5)">' +
          (isAuthed() ? '<a class="btn" href="#/account/orders/' + o.id + '">Xem Đơn Trong Tài Khoản</a>' : "") +
          '<a class="btn ghost" href="#/shop">Tiếp Tục Mua Sắm</a></div>'
          : "") +
        '<form id="lookup-form" novalidate style="margin-top:var(--s6)">' +
          '<h2 class="co-sec">' + (o ? "Tra cứu đơn hàng khác" : "Thông tin tra cứu") + '</h2>' +
          '<div class="grid2">' +
          '<div class="field"><label for="lk-number">Mã đơn hàng *</label><input id="lk-number" placeholder="Ví dụ: VDN-20261214-ABC123" autocomplete="off" autocapitalize="characters" /></div>' +
          '<div class="field"><label for="lk-contact">Số điện thoại hoặc email *</label><input id="lk-contact" placeholder="Số điện thoại / email khi đặt hàng" autocomplete="email" /></div>' +
          '</div>' +
          '<button type="submit" class="btn" id="lk-submit">Tra Cứu Đơn Hàng</button>' +
          '<p id="lk-status" role="alert" style="display:none;font-size:14px;margin-top:12px;line-height:1.6"></p>' +
          '<div id="lk-result"></div>' +
        '</form></div></div>';
      bindCopyButtons(app);
      var form = document.getElementById("lookup-form");
      form.addEventListener("submit", function(e){
        e.preventDefault();
        var number = document.getElementById("lk-number").value.trim();
        var contact = document.getElementById("lk-contact").value.trim();
        var status = document.getElementById("lk-status"), result = document.getElementById("lk-result");
        var btn = document.getElementById("lk-submit");
        if (!number || !contact) {
          status.style.display = "block"; status.style.color = "var(--error)";
          status.textContent = "Vui lòng nhập mã đơn hàng và số điện thoại hoặc email đã dùng khi đặt hàng.";
          return;
        }
        btn.disabled = true;
        status.style.display = "block"; status.style.color = "var(--text-strong)";
        status.textContent = "Đang tra cứu đơn hàng…";
        apiFetch(API_CONFIG.endpoints.orderLookup, null,
          { method:"POST", body:{ order_number:number, contact:contact }, noAuth:true }
        ).then(function(body){
          btn.disabled = false;
          status.style.display = "none";
          var found = body.data;
          result.innerHTML = orderSummaryHTML(found) +
            (found.can_cancel
              ? '<div class="acct-form-actions" style="margin-top:var(--s4)"><button type="button" class="btn ghost" id="lk-cancel">Hủy Đơn Hàng Này</button></div>' +
                '<p id="lk-cancel-status" role="alert" style="font-size:14px;margin-top:12px"></p>'
              : "");
          bindCopyButtons(result);
          var cancelBtn = document.getElementById("lk-cancel");
          if (cancelBtn) cancelBtn.addEventListener("click", function(){
            if (!window.confirm("Bạn chắc chắn muốn hủy đơn hàng này? Tồn kho giữ chỗ sẽ được giải phóng.")) return;
            cancelBtn.disabled = true;
            apiFetch(API_CONFIG.endpoints.orders + "/" + encodeURIComponent(found.order_number) + "/cancel", null,
              { method:"POST", body:{ contact:contact, reason:"Khách hàng hủy đơn" }, noAuth:true }
            ).then(function(){
              toast("Đã hủy đơn hàng " + found.order_number);
              form.dispatchEvent(new Event("submit", { cancelable:true }));
            }).catch(function(err){
              cancelBtn.disabled = false;
              var cs = document.getElementById("lk-cancel-status");
              if (cs) { cs.style.color = "var(--error)"; cs.textContent = err.message || "Chưa hủy được đơn hàng. Vui lòng thử lại."; }
            });
          });
        }).catch(function(err){
          btn.disabled = false;
          result.innerHTML = "";
          status.style.display = "block"; status.style.color = "var(--error)";
          status.textContent = err.status === 404
            ? "Không tìm thấy đơn hàng khớp với thông tin đã nhập. Vui lòng kiểm tra lại mã đơn và số điện thoại/email."
            : (err.message || "Chưa tra cứu được đơn hàng. Vui lòng thử lại.");
        });
      });
    }

    /* ================= ABOUT / CONTACT / INFO ================= */
    function viewAbout(){
      app.innerHTML =
      '<section style="padding-bottom:0"><div class="wrap"><div class="page-head fade-in" style="padding-top:0"><img class="about-logo" src="assets/logo-full.png" alt="Logo VELNORA DAILY" width="1000" height="574" loading="lazy" /><p class="eyebrow">About VELNORA DAILY</p><h1>Ít Hơn, Nhưng Tốt Hơn</h1><p>VELNORA DAILY ra đời tại Hà Nội với một niềm tin đơn giản: một tủ đồ tốt không cần nhiều — chỉ cần đúng.</p></div>' +
      '<div class="editorial about-story"><div class="about-story-media"><img src="assets/hero.jpg" alt="Người mẫu VELNORA DAILY trong trench coat beige" loading="lazy" /></div><div class="ed-body"><p class="eyebrow">Câu chuyện</p><h2>Bắt Đầu Từ Những Điều Giản Đơn</h2><p>Chúng tôi tin rằng vẻ đẹp đích thực không nằm ở sự cầu kỳ, mà đến từ những điều vừa vặn và tinh tế. VELNORA DAILY ra đời với mong muốn mang đến một cách tiếp cận thời trang nhẹ nhàng hơn – nơi mỗi thiết kế đều có thể trở thành một phần tự nhiên trong cuộc sống của bạn.</p><p>Từ phom dáng thanh lịch, gam màu hài hòa đến những chi tiết được chăm chút, chúng tôi hướng đến những món đồ dễ mặc, dễ phối và không bị giới hạn bởi những xu hướng nhất thời.</p><p>Bởi chúng tôi tin rằng, mặc đẹp không cần phải phức tạp. Chỉ cần lựa chọn đúng, bạn có thể tự tin thể hiện phong cách riêng trong mọi khoảnh khắc thường ngày.</p><p class="about-story-sign">VELNORA DAILY – Đẹp theo cách giản đơn, thanh lịch theo cách riêng.</p><a class="btn" href="#/shop">Khám Phá Sản Phẩm</a></div></div></div></section>' +
      '<section><div class="wrap"><div class="philosophy">' +
        '<div><div class="num">— 01</div><h3>Thiết Kế Tại Hà Nội</h3><p>Đội ngũ thiết kế và xưởng may đối tác tại Việt Nam, kiểm soát chất lượng từng đường kim.</p></div>' +
        '<div><div class="num">— 02</div><h3>Chất Liệu Có Trách Nhiệm</h3><p>Ưu tiên sợi tự nhiên và tái chế: lụa tơ tằm, len merino, linen châu Âu, cotton hữu cơ.</p></div>' +
        '<div><div class="num">— 03</div><h3>Mặc Lâu, Phối Nhiều</h3><p>Mỗi sản phẩm được kiểm tra khả năng phối với ít nhất năm món đồ khác trong cùng bộ sưu tập.</p></div>' +
      '</div></div></section>' +
      '<section style="padding-top:0"><div class="wrap"><div class="sec-head"><p class="eyebrow">Timeless</p><h2>Biểu Tượng Của VELNORA DAILY</h2></div><div class="pgrid cols4">' + PRODUCTS.filter(function(p){ return p.collections.indexOf("timeless-collection") >= 0; }).slice(0,4).map(cardHTML).join("") + '</div></div></section>';
      bindCards(app);
    }
    /* ================= CUSTOMER SERVICE CENTER — 8 trang riêng biệt =================
       Redesign scoped: mỗi dịch vụ là một route riêng (#/page/<key> và #/contact),
       dùng chung một layout (hero + breadcrumb + nội dung) dựng bởi csShell().
       Nội dung chính sách giữ nguyên dữ kiện hiện có của prototype:
       phí giao dự kiến 35.000₫, miễn phí từ 1.500.000₫, mã giảm từ hệ thống, COD + chuyển
       khoản/QR dự kiến, bảng size S/M/L hiện tại; các điểm chưa được thương hiệu
       xác nhận (thời hạn đổi trả, thời gian xử lý…) được ghi rõ "chờ xác nhận",
       không tự tạo chính sách mới. Header/Footer/routing chung không thay đổi. */
    var CS_ICONS = {
      search:'<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.8-3.8"/></svg>',
      bag:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 8h14l-1.2 12.2a1.5 1.5 0 0 1-1.5 1.3H7.7a1.5 1.5 0 0 1-1.5-1.3L5 8Z"/><path d="M8.5 10V6.5a3.5 3.5 0 0 1 7 0V10"/></svg>',
      clipboard:'<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="8" y="2" width="8" height="4" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M9 12h6M9 16h4"/></svg>',
      card:'<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>',
      package:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 8v8a2 2 0 0 1-1 1.73l-7 4a2 2 0 0 1-2 0l-7-4A2 2 0 0 1 3 16V8a2 2 0 0 1 1-1.73l7-4a2 2 0 0 1 2 0l7 4A2 2 0 0 1 21 8Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>',
      check:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>',
      rotate:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/></svg>',
      truck:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M14 17V5a1 1 0 0 0-1-1H3a1 1 0 0 0-1 1v12a1 1 0 0 0 1 1h2"/><path d="M14 9h4l3.2 4.2a1 1 0 0 1 .3.7V17a1 1 0 0 1-1 1h-1.5"/><path d="M9 18h5"/><circle cx="7" cy="18" r="2"/><circle cx="17" cy="18" r="2"/></svg>',
      pin:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>',
      clock:'<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></svg>',
      ruler:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21.3 8.7 15.3 2.7a1 1 0 0 0-1.4 0L2.7 13.9a1 1 0 0 0 0 1.4l6 6a1 1 0 0 0 1.4 0L21.3 10.1a1 1 0 0 0 0-1.4Z"/><path d="m7.5 10.5 2 2M10.5 7.5l2 2M13.5 4.5l2 2"/></svg>',
      shield:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 22s8-3.6 8-10V5l-8-3-8 3v7c0 6.4 8 10 8 10Z"/><path d="m9 11.5 2 2 4-4"/></svg>',
      phone:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.13.96.36 1.9.7 2.8a2 2 0 0 1-.45 2.1L8.1 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.45c.9.34 1.84.57 2.8.7A2 2 0 0 1 22 16.9Z"/></svg>',
      mail:'<svg viewBox="0 0 24 24" aria-hidden="true"><rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/></svg>',
      message:'<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/></svg>',
      help:'<svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3"/><path d="M12 17h.01"/></svg>'
    };
    function csIcon(name){ return '<span class="cs-ic" aria-hidden="true">' + (CS_ICONS[name] || "") + '</span>'; }
    /* Thông tin hỗ trợ dùng chung — đúng dữ liệu liên hệ hiện có trên website (footer / trang Liên hệ) */
    var CS_CONTACT = { email:"velnoradaily.fashion@gmail.com", hours:"9:00 – 21:30 hằng ngày", address:"xã Đức Trọng, tỉnh Lâm Đồng" };
    /* Layout dùng chung cho cả 8 trang: hero + breadcrumb + nội dung.
       (Banner "Cần hỗ trợ thêm?" và mục "Dịch vụ liên quan" đã gỡ khỏi cả 8 trang theo
       yêu cầu người dùng — generator csSupportHTML/csRelatedHTML và CSS .cs-support/
       .cs-related tương ứng đã được dọn khỏi codebase ở đợt refactor này.) */
    function csShell(o){
      return '<div class="cs-page"><div class="cs-hero"><div class="cs-wrap">' +
        '<nav class="crumbs" aria-label="Breadcrumb"><a href="#/">Trang chủ</a><span class="sep">/</span>' +
        '<button type="button" class="crumb-svc" data-svc-footer aria-label="Đi tới mục Dịch Vụ Khách Hàng ở chân trang">Dịch Vụ Khách Hàng</button><span class="sep">/</span>' +
        '<span aria-current="page">' + esc(o.crumb) + '</span></nav>' +
        '<div class="cs-hero-in fade-in"><div><p class="cs-eyebrow">Dịch Vụ Khách Hàng</p><h1>' + esc(o.title) + '</h1>' +
        '<p class="cs-lead">' + esc(o.lead) + '</p></div>' +
        '<div class="cs-hero-media"><img src="' + o.img + '" alt="' + esc(o.imgAlt) + '" loading="lazy" /></div></div>' +
        '</div></div>' +
        '<div class="cs-wrap"><div class="cs-main">' + o.main + '</div></div></div>';
    }
    function csSec(kicker, title, inner){
      return '<section class="cs-sec"><div class="cs-sec-head">' + (kicker ? '<span class="cs-kicker">' + esc(kicker) + '</span>' : '') + '<h2>' + esc(title) + '</h2></div>' + inner + '</section>';
    }
    function csStepsHTML(steps, cols3){
      return '<div class="cs-steps' + (cols3 ? ' cols3' : '') + '">' + steps.map(function(s, i){
        var body = s.items ? '<ul>' + s.items.map(function(t){ return '<li>' + t + '</li>'; }).join("") + '</ul>' : '<p>' + s.text + '</p>';
        return '<article class="cs-step">' + csIcon(s.icon) + '<span class="cs-step-no">Bước ' + (i + 1) + '</span><h3>' + esc(s.title) + '</h3>' + body + '</article>';
      }).join("") + '</div>';
    }
    function csChecklist(items, no){
      return '<ul class="cs-checklist">' + items.map(function(t){
        return '<li><span class="cs-li-ic' + (no ? ' no' : '') + '">' + (no ? '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>' : '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg>') + '</span><span>' + t + '</span></li>';
      }).join("") + '</ul>';
    }
    /* ===== FAQ dùng chung: dữ liệu hiện có, gắn thêm chủ đề để lọc/tìm kiếm ===== */
    var CS_FAQ_CATS = [["dat-hang","Đặt hàng"],["thanh-toan","Thanh toán"],["giao-hang","Giao hàng"],["doi-tra","Đổi trả"],["san-pham-size","Sản phẩm & size"],["tai-khoan","Tài khoản"]];
    var CS_FAQ = [
      { cat:"tai-khoan", q:"Tôi có cần tài khoản để mua hàng không?", a:"<p>Không. Bạn có thể mua sắm với tư cách khách từ đầu đến cuối. Nếu muốn theo dõi đơn hàng và lưu địa chỉ giao hàng, bạn có thể <a href=\"#/register\">đăng ký tài khoản</a> hoặc <a href=\"#/login\">đăng nhập</a> bằng email/số điện thoại.</p>" },
      { cat:"san-pham-size", q:"Làm sao để chọn đúng size?", a:"<p>VELNORA DAILY có ba size S, M và L. Hãy đo vòng ngực, eo, hông rồi đối chiếu với <a href=\"#/page/size-guide\">bảng hướng dẫn chọn size</a>; nếu số đo nằm giữa hai size, nên chọn size lớn hơn để mặc thoải mái.</p>" },
      { cat:"dat-hang", q:"Giỏ hàng của tôi được lưu ở đâu?", a:"<p>Giỏ hàng được lưu trên hệ thống VELNORA DAILY và gắn với trình duyệt bạn đang dùng (khi chưa đăng nhập), nên bạn có thể đóng trang và quay lại sau trên cùng thiết bị. Danh sách yêu thích cũng lưu trên hệ thống theo cùng cách, và tự gộp vào tài khoản khi bạn đăng nhập.</p>" },
      { cat:"dat-hang", q:"Mã giảm giá dùng như thế nào?", a:"<p>Nhập mã vào ô NHẬP MÃ GIẢM GIÁ trong giỏ hàng hoặc trang thanh toán rồi nhấn ÁP DỤNG. Hệ thống kiểm tra hạn dùng, điều kiện đơn tối thiểu và mức giảm tối đa của từng mã trước khi áp dụng.</p>" },
      { cat:"giao-hang", q:"Phí giao hàng là bao nhiêu, bao lâu thì nhận hàng?", a:"<p>Phí giao hàng tiêu chuẩn đang áp dụng là 35.000₫, miễn phí cho đơn từ 1.500.000₫. Thời gian giao dự kiến khi mở bán: 1–2 ngày làm việc tại Hà Nội &amp; TP.HCM, 2–4 ngày tại các tỉnh khác. Xem chi tiết tại <a href=\"#/page/shipping\">chính sách giao hàng</a>.</p>" },
      { cat:"thanh-toan", q:"Tôi có thể thanh toán bằng cách nào?", a:"<p>Bạn có thể thanh toán COD khi nhận hàng, hoặc chuyển khoản VietQR tới tài khoản VPBank của shop. Sau khi đặt hàng, trang xác nhận hiển thị mã QR đúng số tiền và nội dung chuyển khoản chứa mã đơn; đơn được xác nhận sau khi cửa hàng đối soát tiền vào. Website chưa kết nối cổng thanh toán thẻ.</p>" },
      { cat:"doi-tra", q:"Sản phẩm không vừa thì có đổi được không?", a:"<p>VELNORA DAILY đang hoàn thiện chính sách đổi trả dự kiến — gồm đổi size/màu và xử lý sản phẩm lỗi — trước khi mở bán chính thức. Thời hạn và chi phí cụ thể sẽ được công bố trong <a href=\"#/page/returns\">chính sách đổi trả</a> chính thức.</p>" },
      { cat:"dat-hang", q:"Vì sao tôi chưa nhận được email xác nhận đơn hàng?", a:"<p>Email xác nhận tự động chưa được gửi ở giai đoạn này. Sau khi đặt hàng, vui lòng lưu lại mã đơn hiển thị trên trang xác nhận để tra cứu tại mục Tra cứu đơn hàng; cửa hàng sẽ liên hệ xác nhận đơn qua số điện thoại bạn đã cung cấp.</p>" }
    ];
    function csFaqListHTML(items, prefix){
      return '<div class="faq-list cs-faq">' + items.map(function(it, i){
        return '<div class="acc-item">' +
          '<h3 style="margin:0"><button type="button" class="acc-btn" id="' + prefix + '-b' + i + '" aria-expanded="false" aria-controls="' + prefix + '-p' + i + '"><span>' + esc(it.q) + '</span><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg></button></h3>' +
          '<div class="acc-panel" id="' + prefix + '-p' + i + '" role="region" aria-labelledby="' + prefix + '-b' + i + '"><div class="acc-panel-in">' + it.a + '</div></div></div>';
      }).join("") + '</div>';
    }
    function csMiniFaq(title, cats){
      var items = CS_FAQ.filter(function(it){ return cats.indexOf(it.cat) >= 0; });
      if (!items.length) return "";
      return csSec("", title, csFaqListHTML(items, "mini-" + cats.join("-")));
    }
    /* Accordion: mở một mục tại một thời điểm trong cùng danh sách, aria-expanded đồng bộ, thao tác bằng nút nên hỗ trợ bàn phím */
    function bindCsFaq(scope){
      scope.querySelectorAll(".faq-list").forEach(function(list){
        list.querySelectorAll(".acc-item").forEach(function(item){
          var btn = item.querySelector(".acc-btn"), panel = item.querySelector(".acc-panel");
          if (!btn || !panel) return;
          btn.addEventListener("click", function(){
            var isOpen = item.classList.contains("open");
            list.querySelectorAll(".acc-item").forEach(function(x){
              x.classList.remove("open"); x.querySelector(".acc-panel").style.maxHeight = "0px";
              x.querySelector(".acc-btn").setAttribute("aria-expanded", "false");
            });
            if (!isOpen) { item.classList.add("open"); panel.style.maxHeight = panel.scrollHeight + "px"; btn.setAttribute("aria-expanded", "true"); }
          });
        });
      });
    }
    function csNorm(s){
      return String(s || "").toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "").replace(/đ/g, "d").replace(/Đ/g, "D");
    }
    /* ================= TRANG LIÊN HỆ ================= */
    function viewContact(){
      var info = [
        ["mail","Email","<a href=\"mailto:" + CS_CONTACT.email + "\">" + CS_CONTACT.email + "</a>","Gửi email bất cứ lúc nào — VELNORA DAILY phản hồi trong giờ hỗ trợ."],
        ["pin","Địa chỉ",CS_CONTACT.address,"Ghé thăm và thử sản phẩm trực tiếp tại cửa hàng."],
        ["clock","Thời gian hỗ trợ",CS_CONTACT.hours,"Hỗ trợ qua email và mạng xã hội."],
        ["message","Mạng xã hội",'<a href="https://www.facebook.com/velnoradaily.fashion" target="_blank" rel="noopener noreferrer">Facebook</a> · <a href="https://www.instagram.com/velnoradaily.fashion" target="_blank" rel="noopener noreferrer">Instagram</a> · <a href="https://www.threads.com/@velnoradaily.fashion" target="_blank" rel="noopener noreferrer">Threads</a> · <a href="https://www.tiktok.com/@velnoradaily.fashion" target="_blank" rel="noopener noreferrer">TikTok</a>',"Theo dõi VELNORA DAILY trên Facebook, Instagram, Threads và TikTok."]
      ].map(function(it){
        return '<div class="cs-info-item">' + csIcon(it[0]) + '<div><p class="cs-info-label">' + it[1] + '</p><p class="cs-info-value">' + it[2] + '</p><p class="cs-info-sub">' + it[3] + '</p></div></div>';
      }).join("");
      var main =
      '<div class="cs-contact-grid"><div>' + info + '</div>' +
      '<div class="cs-form-card"><h2>Gửi yêu cầu hỗ trợ</h2><p class="cs-form-sub">Điền biểu mẫu bên dưới và VELNORA DAILY sẽ liên hệ lại với bạn.</p>' +
      '<form id="ct-form" novalidate>' +
        '<div class="grid2"><div class="field"><label for="ct-name">Họ và tên *</label><input id="ct-name" placeholder="Họ tên của bạn" autocomplete="name" aria-describedby="ct-name-err" /><span class="err" id="ct-name-err" role="alert">Vui lòng nhập họ tên.</span></div>' +
        '<div class="field"><label for="ct-email">Email *</label><input id="ct-email" type="email" placeholder="ban@example.com" autocomplete="email" aria-describedby="ct-email-err" /><span class="err" id="ct-email-err" role="alert">Email chưa đúng định dạng.</span></div></div>' +
        '<div class="grid2"><div class="field"><label for="ct-phone">Số điện thoại *</label><input id="ct-phone" type="tel" placeholder="Số điện thoại của bạn" autocomplete="tel" aria-describedby="ct-phone-err" /><span class="err" id="ct-phone-err" role="alert">Số điện thoại chưa đúng định dạng.</span></div>' +
        '<div class="field"><label for="ct-topic">Chủ đề</label><select id="ct-topic"><option>Tư vấn chọn size</option><option>Đơn hàng & vận chuyển</option><option>Đổi trả sản phẩm</option><option>Hợp tác & báo chí</option><option>Khác</option></select></div></div>' +
        '<div class="field"><label for="ct-msg">Nội dung cần hỗ trợ *</label><textarea id="ct-msg" placeholder="Bạn cần VELNORA DAILY hỗ trợ điều gì?" aria-describedby="ct-msg-err"></textarea><span class="err" id="ct-msg-err" role="alert">Vui lòng nhập nội dung ít nhất 10 ký tự.</span></div>' +
        '<button type="submit" class="cs-btn block">Gửi Yêu Cầu</button><p class="form-ok" id="ct-ok" role="status"></p>' +
        '<p class="cs-form-note">Biểu mẫu hiện chưa kết nối hệ thống gửi thư của VELNORA DAILY: yêu cầu của bạn được lưu trên thiết bị này và chưa được gửi tới thương hiệu. Cần hỗ trợ ngay, vui lòng gửi email trực tiếp hoặc nhắn qua mạng xã hội.</p></form></div></div>';
      app.innerHTML = csShell({ key:"contact", crumb:"Liên hệ", title:"Liên hệ với chúng tôi", lead:"VELNORA DAILY luôn sẵn sàng lắng nghe và hỗ trợ bạn.", img:"assets/hero.jpg", imgAlt:"Không gian thời trang tối giản của VELNORA DAILY", main:main });
      document.getElementById("ct-form").addEventListener("submit", function(e){
        e.preventDefault();
        function check(id, ok){ var inp = document.getElementById(id); var f = inp.closest(".field"); f.classList.toggle("invalid", !ok); inp.setAttribute("aria-invalid", String(!ok)); return ok; }
        var phone = document.getElementById("ct-phone").value.trim();
        var ok = true;
        ok = check("ct-name", document.getElementById("ct-name").value.trim().length >= 2) && ok;
        ok = check("ct-email", /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(document.getElementById("ct-email").value.trim())) && ok;
        ok = check("ct-phone", /^[0-9+().\s-]{9,16}$/.test(phone) && phone.replace(/\D/g, "").length >= 9) && ok;
        ok = check("ct-msg", document.getElementById("ct-msg").value.trim().length >= 10) && ok;
        var okEl = document.getElementById("ct-ok");
        if (!ok) { okEl.style.color = "var(--error)"; okEl.textContent = "Một số thông tin chưa hợp lệ — vui lòng kiểm tra các trường được đánh dấu."; return; }
        var msgs = StorageService.getJSON(STORAGE_KEYS.contact, []);
        if (!Array.isArray(msgs)) msgs = [];
        msgs.push({ name:document.getElementById("ct-name").value.trim(), email:document.getElementById("ct-email").value.trim(), phone:phone, topic:document.getElementById("ct-topic").value, msg:document.getElementById("ct-msg").value.trim(), at:new Date().toISOString() });
        var saved = StorageService.setJSON(STORAGE_KEYS.contact, msgs);
        if (!saved) { okEl.style.color = "var(--error)"; okEl.textContent = "Chưa thể lưu yêu cầu trên trình duyệt này. Vui lòng liên hệ qua email hoặc mạng xã hội."; return; }
        okEl.style.color = ""; okEl.textContent = "Đã lưu yêu cầu trên thiết bị của bạn. Lưu ý: yêu cầu chưa được gửi tới VELNORA DAILY vì hệ thống liên hệ chưa kết nối — để được hỗ trợ ngay, hãy email velnoradaily.fashion@gmail.com hoặc nhắn qua mạng xã hội.";
        e.target.reset(); toast("Đã lưu yêu cầu liên hệ trên thiết bị này");
      });
    }
    /* ================= DỮ LIỆU 7 TRANG THÔNG TIN (title/desc cho meta + nội dung pháp lý giữ nguyên) ================= */
    var PAGES = {
      "buying-guide": {
        title:"Hướng dẫn mua hàng",
        desc:"Hướng dẫn mua hàng tại VELNORA DAILY: chọn sản phẩm, màu, size S/M/L và số lượng, thêm vào giỏ hoặc mua ngay, áp mã giảm giá, điền thông tin giao hàng — không cần tài khoản.",
        lead:"Mua sắm tại VELNORA DAILY thật dễ dàng và an tâm."
      },
      "returns": {
        title:"Chính sách đổi trả",
        desc:"Quy trình đổi trả dự kiến của VELNORA DAILY: trường hợp được hỗ trợ, điều kiện sản phẩm và các bước thực hiện — chính sách chính thức sẽ được thương hiệu xác nhận trước khi mở bán.",
        lead:"VELNORA DAILY luôn mong muốn mang đến trải nghiệm mua sắm hài lòng nhất."
      },
      "shipping": {
        title:"Chính sách giao hàng",
        desc:"Chính sách giao hàng của VELNORA DAILY: phí vận chuyển mẫu 35.000₫, miễn phí cho đơn từ 1.500.000₫, thời gian giao dự kiến và thanh toán COD hoặc chuyển khoản/QR.",
        lead:"Thông tin giao nhận đơn hàng tại VELNORA DAILY."
      },
      "size-guide": {
        title:"Hướng dẫn chọn size",
        desc:"Bảng size S, M, L của VELNORA DAILY kèm cách đo vòng ngực, vòng eo và vòng hông để chọn đúng size trước khi đặt hàng.",
        lead:"Tìm kích thước phù hợp để bạn luôn tự tin và thoải mái."
      },
      "privacy": {
        title:"Chính sách bảo mật",
        desc:"Cách VELNORA DAILY xử lý dữ liệu: tài khoản, giỏ hàng và sổ địa chỉ lưu trên hệ thống; danh sách yêu thích lưu trên hệ thống (theo trình duyệt khi chưa đăng nhập, theo tài khoản khi đã đăng nhập); nháp thanh toán, đăng ký nhận tin và tin nhắn liên hệ lưu trên trình duyệt của bạn.",
        lead:"Cam kết bảo vệ quyền riêng tư và thông tin khách hàng.",
        body:
          '<h2>Dữ liệu tài khoản trên hệ thống</h2><p>Khi bạn đăng ký tài khoản, họ tên, email, số điện thoại, hồ sơ và sổ địa chỉ được lưu trên hệ thống VELNORA DAILY để bạn đăng nhập, theo dõi đơn hàng và điền sẵn thông tin giao hàng. Mật khẩu chỉ lưu dạng băm (hash), không lưu văn bản thuần. Giỏ hàng của khách và của tài khoản cũng lưu trên hệ thống.</p>' +
          '<h2>Dữ liệu lưu trên trình duyệt của bạn</h2><p>Các dữ liệu dưới đây được lưu bằng localStorage ngay trên trình duyệt và thiết bị bạn đang dùng:</p><ul>' +
          '<li><strong>Danh sách yêu thích:</strong> sản phẩm bạn đã lưu, đồng bộ với tài khoản khi đăng nhập. Mã phiên đăng nhập và mã giỏ khách cũng lưu trên trình duyệt để duy trì phiên/giỏ của bạn.</li>' +
          '<li><strong>Nháp thanh toán:</strong> thông tin giao hàng bạn đã điền, được lưu lại để bạn quay lại hoàn tất sau.</li>' +
          '<li><strong>Đăng ký nhận tin:</strong> địa chỉ email bạn nhập vào form nhận tin.</li>' +
          '<li><strong>Tin nhắn liên hệ:</strong> nội dung bạn gửi qua form Liên hệ được lưu trên thiết bị này, chưa gửi tới VELNORA DAILY.</li></ul>' +
          '<h2>Những gì chúng tôi không lưu</h2><ul>' +
          '<li>Không lưu mật khẩu trên trình duyệt: mật khẩu chỉ gửi tới hệ thống khi đăng nhập/đăng ký/đổi mật khẩu và được lưu dạng băm.</li>' +
          '<li>Không thu thập hay lưu thông tin thẻ; chuyển khoản thực hiện qua mã VietQR hiển thị sau khi đặt hàng, ghi nội dung chứa mã đơn.</li>' +
          '<li>Không bán hoặc chia sẻ dữ liệu cá nhân cho bên thứ ba.</li></ul>' +
          '<h2>Cách xoá dữ liệu của bạn</h2><p>Vì dữ liệu chỉ nằm trên trình duyệt, bạn có thể xoá toàn bộ bất cứ lúc nào: mở cài đặt của trình duyệt, vào mục quyền riêng tư và chọn xoá dữ liệu trang web (cookies và dữ liệu trang) đối với website này. Sau khi xoá, giỏ hàng, danh sách yêu thích, nháp thanh toán và đăng ký nhận tin đã lưu trên thiết bị sẽ bị mất.</p>' +
          '<h2>Khi cửa hàng chính thức hoạt động</h2><p>Khi hệ thống đặt hàng chính thức được kết nối, thông tin giao hàng sẽ được xử lý trên hệ thống của VELNORA DAILY để phục vụ việc giao hàng và chăm sóc đơn hàng; chính sách bảo mật sẽ được cập nhật và công bố đầy đủ tại thời điểm đó.</p>' +
          '<h2>Liên hệ về dữ liệu cá nhân</h2><p>Mọi thắc mắc về dữ liệu, vui lòng liên hệ email velnoradaily.fashion@gmail.com.</p>'
      },
      "faq": {
        title:"Câu hỏi thường gặp",
        desc:"Giải đáp các câu hỏi thường gặp tại VELNORA DAILY: chọn size, giỏ hàng, mã giảm giá, giao hàng, thanh toán, tài khoản và đổi trả.",
        lead:"Giải đáp những thắc mắc phổ biến khi mua sắm tại VELNORA DAILY."
      },
      "terms": {
        title:"Điều khoản sử dụng",
        desc:"Điều khoản sử dụng website VELNORA DAILY: phạm vi bản prototype, thông tin sản phẩm và giá có thể thay đổi trước khi mở bán chính thức, sở hữu trí tuệ.",
        lead:"Các điều khoản khi sử dụng website VELNORA DAILY.",
        body:
          '<h2>Phạm vi sử dụng</h2><p>Website cho phép đặt hàng thật: đơn hàng được tạo trên hệ thống kèm mã đơn và giữ chỗ tồn kho. Thanh toán bằng COD khi nhận hàng hoặc chuyển khoản VietQR tới tài khoản VPBank của shop theo mã QR hiển thị sau khi đặt hàng; website chưa kết nối cổng thanh toán thẻ. Phí giao hiển thị là mức dự kiến, xác nhận chính thức khi cửa hàng xác nhận đơn.</p>' +
          '<h2>Thông tin sản phẩm &amp; giá</h2><p>Tên sản phẩm, hình ảnh, giá bán và các chính sách hiển thị trên website là thông tin của bản prototype và có thể được điều chỉnh trước khi cửa hàng chính thức mở bán. Khi mở bán, giá và tình trạng còn hàng áp dụng là thông tin hiển thị tại thời điểm đơn hàng được xác nhận.</p>' +
          '<h2>Tài khoản</h2><p>Bạn có thể đăng ký tài khoản bằng họ tên, email và số điện thoại, đăng nhập bằng email hoặc số điện thoại, và quản lý hồ sơ, sổ địa chỉ, lịch sử đơn hàng trong trang tài khoản. Bạn chịu trách nhiệm bảo mật mật khẩu và phiên đăng nhập trên thiết bị của mình. Mua hàng không bắt buộc có tài khoản.</p>' +
          '<h2>Sở hữu trí tuệ</h2><p>Toàn bộ hình ảnh, thiết kế và nội dung trên website thuộc quyền sở hữu của VELNORA DAILY; vui lòng không sao chép hay sử dụng lại khi chưa được đồng ý bằng văn bản.</p>' +
          '<h2>Điều khoản liên quan</h2><p>Xem thêm <a href="#/page/privacy">Chính sách bảo mật</a> để biết cách dữ liệu của bạn được lưu trên trình duyệt trong giai đoạn prototype.</p>'
      }
    };
    /* ================= NỘI DUNG TỪNG TRANG ================= */
    function csBuyingGuideMain(){
      var steps = [
        { icon:"search", title:"Chọn sản phẩm", items:["Tìm kiếm sản phẩm yêu thích.","Xem hình ảnh, mô tả và chất liệu.","Chọn màu sắc và kích thước."] },
        { icon:"bag", title:"Đặt hàng", items:["Thêm sản phẩm vào giỏ hàng.","Kiểm tra thông tin đơn hàng.","Điền thông tin nhận hàng."] },
        { icon:"card", title:"Thanh toán", items:["Chọn phương thức thanh toán được website hỗ trợ.","Xác nhận đơn hàng."] },
        { icon:"package", title:"Hoàn tất", items:["Nhận xác nhận đặt hàng.","Theo dõi trạng thái đơn hàng.","Nhận sản phẩm."] }
      ];
      return '<section class="cs-sec"><p class="cs-intro">Mua sắm tại VELNORA DAILY chỉ gồm vài bước đơn giản, và bạn không cần tài khoản để bắt đầu. Dưới đây là toàn bộ quy trình, từ lúc chọn thiết kế yêu thích đến khi đơn hàng được xác nhận.</p></section>' +
      csSec("Quy trình", "Bốn bước mua hàng", csStepsHTML(steps)) +
      csSec("Lưu ý", "Một số lưu ý khi mua hàng",
        '<ul class="cs-bullets">' +
        '<li><strong>Chọn size là bắt buộc</strong> trước khi Thêm vào giỏ hàng hoặc Mua ngay — hãy tham khảo <a href="#/page/size-guide">hướng dẫn chọn size</a> nếu bạn phân vân giữa hai size.</li>' +
        '<li>Số lượng đặt theo <strong>số lượng còn hàng</strong> hiển thị trên trang sản phẩm; trong giỏ hàng, bạn có thể đổi màu/size, thay đổi số lượng hoặc xoá sản phẩm bất cứ lúc nào.</li>' +
        '<li>Phí vận chuyển tiêu chuẩn là <strong>35.000₫</strong>; đơn hàng từ <strong>1.500.000₫</strong> được miễn phí vận chuyển.</li>' +
        '<li>Mã giảm giá được nhập vào ô <strong>NHẬP MÃ GIẢM GIÁ</strong> trong giỏ hàng hoặc trang thanh toán; hệ thống kiểm tra hạn dùng và điều kiện áp dụng của mã trước khi trừ vào tổng tiền.</li>' +
        '<li>Nhấn <strong>Mua ngay</strong> nếu muốn chuyển thẳng tới bước thanh toán với sản phẩm vừa chọn, hoặc <strong>Thêm vào giỏ hàng</strong> để tiếp tục mua sắm.</li></ul>' +
        '<div class="cs-note" style="margin-top:20px"><p><strong>Lưu ý:</strong> Bấm Đặt Hàng ở trang thanh toán sẽ tạo đơn hàng thật kèm mã đơn. Thanh toán COD khi nhận hàng hoặc chuyển khoản VietQR theo mã QR sau khi đặt hàng; phí giao là mức dự kiến.</p></div>') +
      csMiniFaq("Câu hỏi về đặt hàng", ["dat-hang"]) +
      '<div class="cs-cta-row"><a class="cs-btn" href="#/shop">Khám Phá Sản Phẩm</a><a class="cs-btn ghost" href="#/cart">Xem Giỏ Hàng</a></div>';
    }
    function csReturnsMain(){
      var steps = [
        { icon:"message", title:"Liên hệ đăng ký", text:"Liên hệ VELNORA DAILY qua email velnoradaily.fashion@gmail.com hoặc mạng xã hội để đăng ký đổi trả." },
        { icon:"package", title:"Đóng gói & gửi lại", text:"Nhận hướng dẫn đóng gói và gửi sản phẩm về cho VELNORA DAILY." },
        { icon:"clipboard", title:"Kiểm tra sản phẩm", text:"VELNORA DAILY kiểm tra tình trạng sản phẩm khi nhận lại hàng." },
        { icon:"rotate", title:"Hoàn tất", text:"Gửi sản phẩm thay thế, hoặc hoàn tiền qua phương thức bạn đã thanh toán nếu sản phẩm thuộc trường hợp được hoàn tiền." }
      ];
      return '<section class="cs-sec"><p class="cs-intro">VELNORA DAILY đang hoàn thiện chính sách đổi trả trước ngày mở bán chính thức. Nội dung dưới đây là quy trình <strong>dự kiến</strong> để bạn tham khảo — các điểm chưa được thương hiệu xác nhận được ghi rõ ở cuối trang.</p></section>' +
      '<section class="cs-sec"><div class="cs-cards">' +
        '<article class="cs-card">' + csIcon("rotate") + '<h3>Trường hợp được hỗ trợ</h3>' + csChecklist(["Đổi size hoặc màu khi sản phẩm chưa vừa ý.","Đổi hoặc hoàn tiền đối với sản phẩm có lỗi từ nhà sản xuất.","Giao nhầm sản phẩm, nhầm size hoặc nhầm màu so với đơn hàng."]) + '</article>' +
        '<article class="cs-card">' + csIcon("shield") + '<h3>Trường hợp không được hỗ trợ</h3>' + csChecklist(["Sản phẩm đã qua sử dụng hoặc đã giặt ủi.","Sản phẩm không còn nguyên tag.","Sản phẩm thuộc nhóm không áp dụng đổi trả — danh mục cụ thể sẽ được công bố trong chính sách chính thức."], true) + '</article>' +
      '</div></section>' +
      csSec("Điều kiện", "Điều kiện đổi trả dự kiến",
        '<ul class="cs-bullets">' +
        '<li>Sản phẩm còn nguyên tag, chưa qua sử dụng và chưa giặt ủi.</li>' +
        '<li>Có thông tin đơn hàng hoặc thông tin liên hệ đã dùng khi đặt hàng để đối chiếu.</li>' +
        '<li>Sản phẩm không thuộc nhóm không áp dụng đổi trả (nếu có) — danh mục này sẽ được công bố trong chính sách chính thức.</li></ul>') +
      csSec("Quy trình", "Quy trình yêu cầu đổi trả", csStepsHTML(steps)) +
      csSec("Thời gian xử lý", "Thời gian xử lý & chính sách chính thức",
        '<div class="cs-note"><p><strong>Chính sách đang chờ xác nhận:</strong> Thời hạn đổi trả, thời gian xử lý và chi phí vận chuyển đổi trả sẽ do VELNORA DAILY xác nhận và công bố chính thức trước khi cửa hàng mở bán. Hiện website là bản prototype và chưa phát sinh giao dịch, nên chưa có yêu cầu đổi trả nào được tiếp nhận hay xử lý qua website.</p></div>' +
        '<p style="margin-top:18px">Chọn đúng size ngay từ đầu giúp bạn tiết kiệm thời gian đổi trả — xem <a href="#/page/size-guide">hướng dẫn chọn size</a> kèm bảng số đo S, M, L trước khi đặt hàng.</p>') +
      csMiniFaq("Câu hỏi về đổi trả", ["doi-tra"]);
    }
    function csShippingMain(){
      var cards = [
        { icon:"pin", title:"Phạm vi giao hàng", text:"Khi cửa hàng chính thức mở bán, VELNORA DAILY dự kiến <strong>giao hàng toàn quốc</strong> tới địa chỉ bạn cung cấp khi đặt hàng." },
        { icon:"clock", title:"Thời gian giao hàng dự kiến", text:"Nội thành Hà Nội và TP.HCM: <strong>1–2 ngày làm việc</strong>. Các tỉnh, thành khác: <strong>2–4 ngày làm việc</strong>. Thời gian này sẽ được xác nhận cùng đơn vị vận chuyển chính thức trước ngày mở bán." },
        { icon:"truck", title:"Phí giao hàng", text:"Giao hàng tiêu chuẩn: <strong>35.000₫</strong> mỗi đơn — mức phí đang áp dụng trong giỏ hàng và trang thanh toán. Đơn từ <strong>1.500.000₫</strong> được miễn phí. Giao hàng nhanh là phương án dự kiến bổ sung, hiện chưa có mức phí chính thức." },
        { icon:"package", title:"Theo dõi đơn hàng", text:"Tra cứu trạng thái đơn bằng mã đơn cùng số điện thoại hoặc email đã dùng khi đặt hàng tại mục Tra cứu đơn hàng. Mã vận đơn sẽ hiển thị khi đơn được bàn giao cho đơn vị vận chuyển." }
      ];
      var steps = [
        { icon:"clipboard", title:"Xác nhận đơn hàng", text:"VELNORA DAILY tiếp nhận và kiểm tra thông tin đơn hàng, địa chỉ và số điện thoại nhận hàng." },
        { icon:"package", title:"Chuẩn bị hàng", text:"Sản phẩm được kiểm tra, đóng gói cẩn thận theo đúng màu và size bạn đã chọn." },
        { icon:"truck", title:"Bàn giao vận chuyển", text:"Đơn hàng được bàn giao cho đơn vị vận chuyển cùng mã vận đơn để bạn theo dõi." },
        { icon:"check", title:"Giao tới tay bạn", text:"Đơn vị vận chuyển giao hàng tới địa chỉ nhận; bạn kiểm tra kiện hàng khi nhận." }
      ];
      return '<section class="cs-sec"><p class="cs-intro">Thông tin về phạm vi, thời gian, phí giao hàng và cách đơn hàng của bạn được xử lý tại VELNORA DAILY.</p></section>' +
      '<section class="cs-sec"><div class="cs-cards">' + cards.map(function(c){
        return '<article class="cs-card">' + csIcon(c.icon) + '<h3>' + esc(c.title) + '</h3><p>' + c.text + '</p></article>';
      }).join("") + '</div></section>' +
      csSec("Quy trình", "Quy trình xử lý đơn hàng dự kiến", csStepsHTML(steps)) +
      csSec("Thanh toán", "Thanh toán khi nhận hàng",
        '<p>Hai phương thức thanh toán gồm <strong>COD</strong> (thanh toán khi nhận hàng) và <strong>chuyển khoản VietQR</strong> tới tài khoản VPBank của shop. Sau khi đặt hàng, trang xác nhận hiển thị mã QR đúng số tiền và nội dung chuyển khoản chứa mã đơn.</p>') +
      csSec("Lưu ý", "Các lưu ý khi nhận hàng",
        '<ul class="cs-bullets">' +
        '<li>Kiểm tra tình trạng kiện hàng ngay khi nhận; nếu kiện hàng có dấu hiệu móp, mở hoặc giao nhầm sản phẩm, hãy liên hệ VELNORA DAILY sớm nhất qua email hoặc mạng xã hội.</li>' +
        '<li>Giữ lại thông tin đơn hàng và số điện thoại đã dùng khi đặt hàng để việc đối chiếu, hỗ trợ diễn ra nhanh chóng.</li>' +
        '<li>Đảm bảo số điện thoại nhận hàng luôn liên lạc được trong thời gian giao hàng dự kiến.</li></ul>' +
        '<div class="cs-note" style="margin-top:20px"><p><strong>Lưu ý:</strong> Bạn có thể tra cứu đơn hàng bằng mã đơn và số điện thoại/email tại mục Tra cứu đơn hàng ở chân trang. Thời gian giao hàng hiển thị là dự kiến.</p></div>') +
      csMiniFaq("Câu hỏi về giao hàng", ["giao-hang"]);
    }
    function csSizeGuideMain(){
      var measures = [
        { icon:"ruler", title:"Vòng ngực", text:"Đặt thước dây quanh điểm đầy nhất của ngực, giữ thước nằm ngang và không siết chặt." },
        { icon:"ruler", title:"Vòng eo", text:"Đo quanh điểm nhỏ nhất của eo tự nhiên, thường ở trên rốn một chút." },
        { icon:"ruler", title:"Vòng hông", text:"Đo quanh điểm đầy nhất của hông, hai chân khép tự nhiên." }
      ];
      return '<section class="cs-sec"><p class="cs-intro">Bảng số đo tham khảo cho size S, M và L. Hãy đo theo hướng dẫn bên dưới rồi đối chiếu với bảng để chọn size phù hợp nhất với bạn. Nên đo sát cơ thể khi đang mặc một lớp áo mỏng, và nhờ người khác hỗ trợ để số đo chính xác hơn.</p></section>' +
      csSec("Hướng dẫn đo", "Cách đo cơ thể", '<div class="cs-steps cols3">' + measures.map(function(m){
        return '<article class="cs-step">' + csIcon(m.icon) + '<h3>' + esc(m.title) + '</h3><p>' + m.text + '</p></article>';
      }).join("") + '</div>') +
      csSec("Bảng size", "Bảng size sản phẩm (cm)",
        '<div class="cs-table-wrap"><table class="cs-table"><thead><tr><th>Size</th><th>Ngực</th><th>Eo</th><th>Mông</th><th>Chiều cao gợi ý</th></tr></thead><tbody>' +
        '<tr><td>S</td><td>82–86</td><td>64–68</td><td>88–92</td><td>155–162</td></tr>' +
        '<tr><td>M</td><td>86–90</td><td>68–72</td><td>92–96</td><td>160–167</td></tr>' +
        '<tr><td>L</td><td>90–95</td><td>72–77</td><td>96–101</td><td>165–172</td></tr>' +
        '</tbody></table></div><p class="cs-table-cap">Đơn vị: cm. Chiều cao chỉ là yếu tố tham khảo phụ; vòng ngực, eo và hông mới là căn cứ chính.</p>') +
      csSec("Cách chọn size", "Hướng dẫn chọn size phù hợp",
        '<ul class="cs-bullets">' +
        '<li>Nếu số đo của bạn nằm giữa hai size, hãy chọn size lớn hơn để có phom dáng thoải mái đúng tinh thần VELNORA DAILY.</li>' +
        '<li>Mỗi thiết kế có phom dáng riêng (ôm, suông hoặc relaxed) — phần mô tả trên trang sản phẩm sẽ ghi chú thêm nếu phom có điểm đặc biệt.</li>' +
        '<li>Khi phân vân, hãy đối chiếu cả ba vòng đo thay vì chỉ dựa vào cân nặng hoặc chiều cao.</li></ul>' +
        '<div class="cs-note" style="margin-top:20px"><p><strong>Lưu ý:</strong> Bảng số đo trên là số đo tham khảo của bản prototype và sẽ được VELNORA DAILY xác nhận lại trước khi mở bán chính thức. Nếu vẫn phân vân, hãy <a href="#/contact">liên hệ</a> để được tư vấn theo từng thiết kế.</p></div>') +
      csMiniFaq("Câu hỏi về size", ["san-pham-size"]) +
      '<div class="cs-cta-row"><a class="cs-btn" href="#/shop">Khám Phá Sản Phẩm</a><a class="cs-btn ghost" href="#/contact">Liên Hệ Tư Vấn Size</a></div>';
    }
    function csFaqMain(){
      var chips = '<button type="button" class="cs-chip" data-faq-cat="all" aria-pressed="true">Tất cả</button>' + CS_FAQ_CATS.map(function(c){
        return '<button type="button" class="cs-chip" data-faq-cat="' + c[0] + '" aria-pressed="false">' + esc(c[1]) + '</button>';
      }).join("");
      var groups = CS_FAQ_CATS.map(function(c){
        var items = CS_FAQ.filter(function(it){ return it.cat === c[0]; });
        if (!items.length) return "";
        return '<section class="cs-faq-group" data-faq-group="' + c[0] + '"><h2>' + esc(c[1]) + '</h2>' + csFaqListHTML(items, "faq-" + c[0]) + '</section>';
      }).join("");
      return '<section class="cs-sec" style="margin-bottom:0"><div class="cs-search"><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.8-3.8"/></svg>' +
        '<input type="search" id="faq-search" placeholder="Tìm kiếm câu hỏi…" aria-label="Tìm kiếm câu hỏi thường gặp" /></div>' +
        '<div class="cs-chips" role="group" aria-label="Lọc câu hỏi theo chủ đề">' + chips + '</div></section>' +
        groups +
        '<div class="cs-faq-empty" id="faq-empty" hidden><h3>Không tìm thấy câu trả lời phù hợp</h3><p>Thử từ khoá khác, hoặc liên hệ trực tiếp để được đội ngũ VELNORA DAILY hỗ trợ.</p><a class="cs-btn" href="#/contact">Liên Hệ Hỗ Trợ</a></div>' +
        '<section class="cs-sec" style="margin-top:48px"><div class="cs-sec-head"><h2>Chưa tìm thấy câu trả lời?</h2></div><p>Đội ngũ VELNORA DAILY sẵn sàng hỗ trợ qua trang <a href="#/contact">Liên hệ</a>, email velnoradaily.fashion@gmail.com hoặc mạng xã hội.</p></section>';
    }
    function bindFaqPage(){
      var input = document.getElementById("faq-search");
      var chips = Array.prototype.slice.call(app.querySelectorAll("[data-faq-cat]"));
      var activeCat = "all";
      function applyFilter(){
        var q = csNorm(input ? input.value : "");
        var anyVisible = false;
        app.querySelectorAll("[data-faq-group]").forEach(function(group){
          var groupVisible = false;
          group.querySelectorAll(".acc-item").forEach(function(item){
            var btn = item.querySelector(".acc-btn");
            var panel = item.querySelector(".acc-panel-in");
            var hay = csNorm((btn ? btn.textContent : "") + " " + (panel ? panel.textContent : ""));
            var show = (activeCat === "all" || group.getAttribute("data-faq-group") === activeCat) && (!q || hay.indexOf(q) >= 0);
            item.style.display = show ? "" : "none";
            if (show) { groupVisible = true; anyVisible = true; }
            else if (item.classList.contains("open")) {
              item.classList.remove("open");
              item.querySelector(".acc-panel").style.maxHeight = "0px";
              btn.setAttribute("aria-expanded", "false");
            }
          });
          group.style.display = groupVisible ? "" : "none";
        });
        var empty = document.getElementById("faq-empty");
        if (empty) empty.hidden = anyVisible;
      }
      if (input) input.addEventListener("input", applyFilter);
      chips.forEach(function(chip){
        chip.addEventListener("click", function(){
          activeCat = chip.getAttribute("data-faq-cat");
          chips.forEach(function(c){ c.setAttribute("aria-pressed", String(c === chip)); });
          applyFilter();
        });
      });
    }
    var CS_HERO_IMG = {
      "buying-guide":["assets/editorial.jpg","Người mẫu VELNORA DAILY trong trench coat beige"],
      "returns":["assets/p-silk2.jpg","Váy lụa VELNORA DAILY tông ivory"],
      "shipping":["assets/p-linen.jpg","Set linen beige của VELNORA DAILY"],
      "size-guide":["assets/p-trousers.jpg","Quần ống rộng linen VELNORA DAILY"],
      "privacy":["assets/p-black2.jpg","Váy đen tối giản VELNORA DAILY"],
      "faq":["assets/knit-alt.jpg","Áo len dệt kim kem VELNORA DAILY"],
      "terms":["assets/p-blazer.jpg","Blazer beige phom suông VELNORA DAILY"]
    };
    function viewPage(key){
      var pg = PAGES[key];
      if (!pg) { viewNotFound(); return; }
      var main;
      if (key === "buying-guide") main = csBuyingGuideMain();
      else if (key === "returns") main = csReturnsMain();
      else if (key === "shipping") main = csShippingMain();
      else if (key === "size-guide") main = csSizeGuideMain();
      else if (key === "faq") main = csFaqMain();
      else main = '<div class="cs-prose">' + (pg.body || "") + '</div>';
      var img = CS_HERO_IMG[key] || ["assets/editorial.jpg","Thời trang VELNORA DAILY"];
      app.innerHTML = csShell({ key:key, crumb:pg.title, title:pg.title, lead:pg.lead || pg.desc || "", img:img[0], imgAlt:img[1], main:main });
      bindCsFaq(app);
      if (key === "faq") bindFaqPage();
    }

    /* Footer newsletter — validate email; chi bao thanh cong khi email da thuc su luu vao localStorage (co che luu tru hien co cua site) */
    var footNlForm = document.getElementById("foot-nl-form");
    if (footNlForm) footNlForm.addEventListener("submit", function(e){
      e.preventDefault();
      var input = document.getElementById("foot-nl-email");
      var v = input.value.trim();
      var err = document.getElementById("foot-nl-err"), ok = document.getElementById("foot-nl-ok");
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) { err.textContent = "Vui lòng nhập địa chỉ email hợp lệ."; ok.textContent = ""; input.focus(); return; }
      var saved = false, existed = false;
      var list = StorageService.getJSON(STORAGE_KEYS.newsletter, []);
      if (!Array.isArray(list)) list = [];
      if (list.indexOf(v) >= 0) { existed = true; saved = true; }
      else {
        list.push(v);
        /* Chỉ báo thành công khi đọc lại thấy email đã thực sự nằm trong dữ liệu đã lưu */
        saved = StorageService.setJSON(STORAGE_KEYS.newsletter, list) && (StorageService.get(STORAGE_KEYS.newsletter, "") || "").indexOf(v) >= 0;
      }
      if (!saved) { err.textContent = "Chưa thể lưu đăng ký trên trình duyệt này. Vui lòng thử lại sau."; ok.textContent = ""; return; }
      err.textContent = "";
      ok.textContent = existed ? "Email này đã đăng ký nhận tin từ VELNORA DAILY." : "Cảm ơn bạn đã đăng ký. Thông tin bộ sưu tập mới và ưu đãi sẽ được gửi tới " + v + ".";
      input.value = ""; toast(existed ? "Email đã có trong danh sách nhận tin" : "Đăng ký nhận tin thành công");
    });
    /* ================= INIT =================
       Boot bất đồng bộ: nạp catalog thật từ Product API trước, rồi mới khôi phục
       giỏ/wishlist (đối chiếu biến thể thật), dựng menu và render route hiện tại.
       API lỗi -> error state + nút thử lại, không dùng mock thay thế. */
    function bootCatalog(isRetry){
      app.innerHTML = catalogLoadingHTML(isRetry ? "Đang thử kết nối lại…" : "Đang tải sản phẩm…");
      /* Khôi phục phiên đăng nhập song song catalog; giỏ tải sau để đúng
         giỏ tài khoản (đã đăng nhập) hoặc giỏ guest (chưa/ token hết hạn). */
      Promise.all([CatalogService.loadCatalog(), AuthService.restore()]).then(function(){
        renderCatalogMenus();
        var legacy = restorePersisted();
        return CartService.load().then(function(){
          return migrateLegacyCart(legacy);
        }).catch(function(err){
          state.cartStatus = "error";
          toast("Chưa tải được giỏ hàng từ hệ thống — vui lòng thử lại sau");
        }).then(function(){
          return WishlistService.load().then(function(){
            return migrateLegacyWishlist(legacy.legacyWishlist);
          }).catch(function(){
            state.wishlistStatus = "error";
            toast("Chưa tải được danh sách yêu thích từ hệ thống — vui lòng thử lại sau");
          });
        });
      }).then(function(){
        syncBadges();
        renderCartDrawer();
        renderWishDrawer();
        render();
      }).catch(function(){
        app.innerHTML = catalogErrorHTML();
        bindCatalogRetry(app);
      });
    }
    bootCatalog(false);
    </script>
  </body>
</html>
