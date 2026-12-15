# Bundle theme `simple-car` — BYD VIG Đà Lạt (bản native, đã đồng bộ)

Bundle này là **bản sao đầy đủ** của theme `simple-car` đang chạy (không còn là lớp
"overlay" dán lên theme gốc nữa). Cài = copy cả thư mục vào `wp-content/themes/simple-car`.

> Kiến trúc đã đổi so với bản cũ: trước đây nội dung BYD do `byd-sync.js` render phía
> client (overlay). Nay **render thẳng ở PHP** (native), token-driven CSS, font tự host,
> ảnh WebP. Các file overlay cũ vẫn còn trên đĩa nhưng **không nạp ở trang chủ** (xem mục
> "File cũ còn giữ").

---

## Cài đặt
1. Copy toàn bộ thư mục này thành `wp-content/themes/simple-car/`.
2. Kích hoạt theme "Simple Car" trong WP Admin. Xong — không cần plugin, không Elementor.
3. Nội dung xe/giá/ưu đãi/tư vấn/bản đồ đọc từ **`data/byd-sync.json`** (một nguồn sự thật).
   Sửa giá, thêm xe, đổi ưu đãi… chỉ cần sửa file JSON này.

Yêu cầu: WordPress ≥ 5.4 (test trên 6.7), PHP 7.4+.

---

## Kiến trúc (bản native)

**Trang chủ chỉ nạp 4 tài nguyên front-end:** `tokens.css` → `fonts-local.css` →
`byd-app.css` → `byd-app.js`. Mọi thứ cũ (byd-sync, theme-switch, ui-polish, FontAwesome…)
đã bị gỡ enqueue ở trang chủ.

### PHP (`inc/`, nối qua `functions.php`)
- **`inc/byd-app.php`** — "nhạc trưởng": enqueue tokens + fonts-local + byd-app (css/js),
  in `window.BYD_APP` (cars/loan/consultant/imgBase), đặt `lang="vi"`, và **gỡ** các
  enqueue cũ ở trang chủ (`simple-car-style`, `simple-car-main`, byd-sync, theme-switch,
  ui-polish, byd-extra css/js, FontAwesome). KHÔNG sửa `byd-sync.js` — chỉ dequeue.
- **`inc/byd-data.php`** — chuẩn hoá dữ liệu từ JSON (`simple_car_cars()`, phân khúc, giá,
  trả trước; không bịa số → thiếu thì để trống) + **`sc_icon()`** (bộ icon Lucide inline SVG,
  thay FontAwesome).
- **`inc/byd-extra.php`** — SEO/Open Graph/Twitter card/JSON-LD (`AutoDealer` + Offer từng xe),
  **OG động** theo `?xe=` / `?so-sanh=` (ảnh + tiêu đề riêng), `simple_car_byd_data()`,
  geo. (CSS/JS của nó đã bị dequeue; chỉ còn phần meta ở `<head>`.)
- **`inc/dalat.php`** — skin + preload. Mặc định skin "Đà Lạt" in thẳng vào `body_class`.
  **Nút đổi giao diện TẮT mặc định** cho khách — bật lại bằng
  `define( 'SIMPLE_CAR_SKIN_SWITCH', true );` trong `wp-config.php`. Đổi skin mặc định:
  `SIMPLE_CAR_DEFAULT_SKIN` = `'dalat'` | `'classic'`. Preload woff2 (H1 + body) + ảnh hero WebP.
- **`inc/byd-sync.php`** — **cũ**, vẫn được `functions.php` require (đăng ký handle để
  byd-app.php dequeue). Không render gì ở trang chủ.

### Template
- **`front-page.php`** — render native toàn trang: hero, trust-strip, bảng giá (lặp
  `partials/car-card.php`), ưu đãi, lái thử (tự ẩn khi qua ngày sự kiện), trả góp, bản đồ.
- **`partials/car-card.php`** — 1 schema thẻ xe cho cả 7 xe (ảnh `<picture>` WebP+srcset,
  2 nút + checkbox So sánh).
- **`header.php` / `footer.php`** — nav cố định + logo VIG (`<picture>` WebP), form đăng ký
  có label/validate a11y.

### CSS (token-driven, ≤7 cỡ chữ · 3 bo góc · 1 bộ icon)
- **`assets/css/tokens.css`** — biến thiết kế (màu, cỡ chữ, bo góc, khoảng cách, bóng).
- **`assets/css/byd-app.css`** — toàn bộ component. **2 giao diện = đổi GIÁ TRỊ token**
  (không nhân đôi CSS): `body.theme-dalat` = Đà Lạt (kem/xanh thông), `body:not(.theme-dalat)`
  = Cổ điển (đêm/đỏ). Nền hero dùng `image-set()` (WebP + fallback JPG).
- **`assets/css/fonts-local.css`** — `@font-face` font tự host (xem mục Font).

### JS
- **`assets/js/byd-app.js`** — tương tác native: lọc theo phân khúc, tính trả góp (annuity),
  modal Chi tiết + So sánh (focus-trap, Esc), deep-link `#`/`?`, prefill form, nav mobile,
  bản đồ fallback, thanh Gọi/Zalo. Ảnh trong JS tự đổi `.png`→`.webp`.

---

## Font (tự host, không gọi Google)
- **Be Vietnam Pro** (400/500/600/700/800) + **Playfair Display** (H1/H2, file variable 600–800).
- Mỗi weight đã **gộp subset latin + latin-ext + vietnamese thành 1 file woff2**
  (`assets/fonts/bvp-*.woff2`, `playfair.woff2`) → mỗi weight 1 request.
- `fonts-local.css` khai báo `@font-face` (display swap); `inc/dalat.php` preload
  `playfair.woff2` + `bvp-400.woff2` (as=font, crossorigin).
- Giấy phép: **SIL Open Font License 1.1** (xem `IMAGE-CREDITS.md`).

## Ảnh
- Xe/logo/tư vấn viên: **WebP + fallback PNG/JPG** qua `<picture>`; thẻ xe có `srcset`
  (bản `-400.webp` cho mobile). Nền hero: WebP qua `image-set()`.
- **OG động**: `assets/images/og/og-xe-<id>.jpg` (7 ảnh 1200×630) — server chọn theo `?xe=`;
  thiếu thì lùi về `og-byd.jpg`.
- Nguồn/giấy phép ảnh: `IMAGE-CREDITS.md`.

---

## File cũ còn giữ (KHÔNG nạp ở trang chủ)
Giữ để `functions.php`/trang trong không lỗi, nhưng trang chủ đã dequeue hết:
`assets/css/{byd-sync,byd-extra,dalat,theme-switch,ui-polish}.css`,
`assets/js/{byd-sync,byd-extra,theme-switch}.js`, `assets/css/font-awesome.css` +
`assets/fonts/fontawesome-webfont.*`. Có thể xoá nếu chắc chắn không dùng trang con nào.

## Công thức trả góp (giữ nguyên — annuity)
`down = price*downPct/100; loan = price-down; r = rate/100/12; n = term*12;`
`m = r ? loan*r/(1-(1+r)^-n) : loan/n`. Ví dụ 527 triệu / 84 tháng / 8,5%/năm → ≈ **8,35 triệu/tháng**.

## Nguyên tắc
Không bịa số — ô thiếu dữ liệu để trống ("—"). `lang="vi"`. axe-core = 0 lỗi.
Dữ liệu (giá, geo, tư vấn viên, sự kiện) đọc từ `data/byd-sync.json`.
