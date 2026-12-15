# Báo cáo Giai đoạn 8 – UI/UX & Responsive Testing

Môi trường: DB test `fashion_store_test`, server local, audit tĩnh Blade/CSS + HTTP probe. **Không sửa source/schema/cấu hình/thiết kế, không cài package/trình duyệt, không email/giao dịch thật, không chạm DB dev.** Chỉ GET, không ghi dữ liệu nên DB test giữ nguyên seed gốc; server đã dừng.

**Giới hạn công cụ:** môi trường không có Chromium/Chrome/Firefox/Playwright/jsdom (đã kiểm tra PATH + node_modules). Không đo được layout thật (scrollWidth−clientWidth, chồng lấn, console, bấm thử) — các case tương ứng ghi BLOCKED, không ghi PASS quá mức. Không có ảnh chụp bằng chứng vì không có trình duyệt.

## Kết quả tổng hợp

| Chỉ số | Kết quả |
|---|---|
| Test cases Giai đoạn 8 | 7 (TC-RESP-001..007, bổ sung 004–007; tổng danh sách 94) |
| PASS | 3 |
| FAIL | 2 (TC-RESP-003, TC-RESP-006) |
| BLOCKED | 2 (TC-RESP-001, TC-RESP-002) |
| Pass Rate PASS/(PASS+FAIL) | 60% |
| Bug mới | 2 P3 (P0/P1/P2: 0) |

Case BLOCKED cũ (TC-HOME-002/003, TC-ADMIN-009, TC-SEC-002) vẫn BLOCKED vì vẫn thiếu trình duyệt thật.

## Bằng chứng

- **Responsive tĩnh:** storefront breakpoints max-width 399/479/560/639/767/1023 + min-width 640–1280; Admin 768/1024 (sidebar thu gọn/drawer theo CSS). Không width cố định >360px, không `100vw`, không `overflow-x:hidden` toàn trang che lỗi. HTTP `/` 200 (519.269B), `/admin` + `/admin/login` 200 (361.100B).
- **Thương hiệu/typography:** chỉ nạp Be Vietnam Pro 400–700 + Playfair Display 400–600 italic; tokens đúng palette đã chốt (ivory #FAF8F4, cream #F1EAE0, beige #D8C7B4, champagne #A58B72/#E8D5B5, dark brown #44372D, footer taupe #726558), Admin palette riêng; `--space-1:4px`, container 1200px.
- **Accessibility tĩnh:** alt 24/24 img storefront, 28/28 Admin; aria-label 112/79; role 108/12; `:focus-visible` storefront + Admin; focus trap Tab + Escape storefront (Admin có Escape, chưa thấy Tab trap tĩnh); label 46/48 input storefront, 115/124 Admin (một phần input trong template JS có aria-label). Touch target: nhiều min-height 44/48px, còn một số 36/40px (chưa đo thật).
- **Tương phản tính theo WCAG:** chữ chính 10,82:1; phụ 5,27:1 (trên cream 4,68:1); header ivory 9,73:1, champagne gold 7,99:1; footer ivory 4,79:1; Admin charcoal 10,97:1. Hai điểm dưới 4,5:1 xem BUG-QA8-001.
- **SEO/semantic:** title/meta description/OG (5)/viewport/lang=vi; JSON-LD PDP từ API thật; chưa canonical (chưa chốt domain, hash routing — giới hạn đã biết).
- **Trạng thái:** "Đang tải" 22, "Thử Lại" 10, empty state nhiều nơi; nội dung "dự kiến" 41 chỗ. Một vị trí thiếu ghi dự kiến: BUG-QA8-002.
- **Asset:** 16 asset refs storefront + 3 Admin, 0 thiếu file; hero/logo HTTP 200; lazy loading 19/24 img storefront (Admin 0 lazy — ảnh nhỏ trong bảng, ghi nhận quan sát).

## Bug Reports

### BUG-QA8-001 (P3 Low) — Tương phản chữ dưới 4,5:1 ở hover nút và heading footer
- Module: UI/UX Accessibility. Môi trường: audit tĩnh + tính WCAG.
- Steps: tính ratio `.btn:hover` ivory #FAF8F4 trên champagne #A58B72; heading/slogan champagne gold #E8D5B5 trên footer taupe #726558.
- Expected: ≥4,5:1 chữ thường (≥3:1 chữ lớn). Actual: 3,03:1 và 3,93:1.
- Root cause: champagne dùng làm nền hover với chữ sáng; gold trên taupe sáng hơn dự tính. Ảnh hưởng thấp (hover tạm thời; footer heading phần lớn chữ lớn/đậm).
- Proposed fix: hover dùng champagne đậm hơn hoặc chữ nâu; footer heading tăng sáng/đậm — cần thương hiệu duyệt vì chạm palette đã chốt. Regression: TC-RESP-003.

### BUG-QA8-002 (P3 Low) — Menu mobile trình bày phí/chính sách dự kiến như chính thức
- Module: UI/UX Content. Môi trường: audit tĩnh `velnora.blade.php` khối menu mobile.
- Steps: mở menu mobile, đọc dòng cuối: "Miễn phí vận chuyển cho đơn hàng từ 1.500.000₫. Đổi size miễn phí trong 14 ngày."
- Expected: ghi "dự kiến" như các vị trí khác (PDP/chính sách đều ghi dự kiến). Actual: thiếu "dự kiến", dễ hiểu nhầm chính sách đã chốt.
- Proposed fix: thêm "dự kiến" đồng nhất. Regression: TC-RESP-006.

## Đề xuất
Phê duyệt Giai đoạn 9 – Performance Testing. Cần bổ sung Chromium để gỡ 6 case BLOCKED trình duyệt thật (RESP-001/002, HOME-002/003, ADMIN-009, SEC-002). Hai bug P3 chỉ sửa ở Giai đoạn 11 sau phê duyệt. Dừng chờ phê duyệt.
