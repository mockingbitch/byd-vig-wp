> ⚠️ **TÀI LIỆU LỊCH SỬ — đã lỗi thời.** Đây là prompt gốc của bản thiết kế overlay đầu tiên
> (byd-sync render client, font Dancing Script, kiến trúc cũ). Bản đang chạy đã được viết lại
> native, bỏ font viết tay, tự host font, ảnh WebP. Xem **`DEPLOY-NOTE.md`** để biết kiến trúc
> hiện tại. Giữ file này chỉ để tham khảo bối cảnh ban đầu.

---

# Prompt: Áp skin "Đà Lạt" cho theme WordPress `simple-car` (BYD VIG Đà Lạt)

> Dán toàn bộ nội dung dưới đây vào Claude Code (hoặc giao cho dev), chạy tại thư mục gốc
> theme `wp-content/themes/simple-car`. Gói kèm theo prompt này có sẵn các file:
> `assets/css/dalat.css`, `functions-dalat.php`, `hero-markup-snippet.php`, `download-dalat-images.sh`.

---

## Bối cảnh
Landing page WordPress 6.7 của showroom **BYD VIG Đà Lạt**, theme tự viết `simple-car`
(CSS gốc: `style.css` dùng biến `:root` `--brand --ink --muted --soft --radius --shadow --sans`;
CSS phụ: `assets/css/byd-sync.css`; JS: `assets/js/main.js`, `assets/js/byd-sync.js`).
Khách yêu cầu giao diện **mang đậm phong cách Đà Lạt**, nhìn vào là nhận ra ngay, dùng
**ảnh Đà Lạt thật**, KHÔNG dùng SVG/hoạ tiết vẽ (đồi thông SVG, hoa rơi, sương giả…).

Các section trên trang (theo thứ tự):
`header.site-nav` → `section.hero#gioi-thieu` → `section.section` (Chọn dòng xe, `.brand-card`)
→ `section.section--soft#gia-ban` (Bảng giá, `article.car-card`) → `section.features` (Vì sao chọn)
→ `section#bao-hanh` (Sự kiện lái thử) → `section.section--soft#uu-dai` (`.price-card.bs-deal`)
→ `section.bs-loan-sec#bs-loan` (Trả góp) → `section` (Kết nối) → `footer.site-footer#lien-he`, nút nổi `a.bs-fab`.

## Mục tiêu thiết kế
- **Màu:** xanh lá thông `#2F4A3A` / `#1E3127` (nav, chữ, section tối), nền sương `#EEF1EC`,
  kem biệt thự `#F5EFE3`, giấy `#FFFBF3`, nhấn vàng dã quỳ `#E8A93B`,
  CTA đỏ ngói `#B5462F` (gần đỏ BYD, hover `#8E3422`).
- **Font:** tiêu đề *Playfair Display* (có chân, chất biệt thự Pháp), nội dung *Be Vietnam Pro*,
  dòng chữ viết tay *Dancing Script*. Cả 3 đều cần subset `vietnamese`.
- **Ảnh thật theo từng section** (Unsplash License, dùng thương mại miễn phí):

| Section | File | Ảnh |
|---|---|---|
| Hero | `assets/images/dalat/hero-bien-may.jpg` | Biển mây bình minh Đà Lạt, Pete Walls (unsplash.com/photos/RTSpODtSxTw) |
| Vì sao chọn | `assets/images/dalat/features-langbiang.jpg` | Núi Langbiang trong sương, Mạnh Ngô (unsplash.com/photos/egdrGoF8r0I) |
| Sự kiện lái thử | `assets/images/dalat/laithu-duong-deo.jpg` | Đường đèo xuyên rừng thông, Abdelrahman Ismail (unsplash.com/photos/AcwEe67yEUY) |
| Footer | `assets/images/dalat/footer-ga-dalat.jpg` | Ga Đà Lạt, Polina Rytova (unsplash.com/photos/eZbxM176E2c) |

- **Hero:** ảnh biển mây làm nền, gradient kem từ trên xuống (để chữ đọc được) và mờ dần về
  `#EEF1EC` ở đáy (thay cho `.shape-bottom` hình chéo – ẩn đi). Thêm dòng
  `Mùa dã quỳ · Phố núi Đà Lạt` (font script, màu đỏ ngói) trên `.hero-sub-1`.
  **Thay ảnh `hero-cars-2.png` (đang là xe Mỹ Ram/Jeep/Dodge/Chrysler — SAI hãng)** bằng dàn 4 xe BYD
  xếp so le từ PNG nền trong suốt có sẵn trong `assets/images/byd/`: M9, Seal 5, Dolphin, Sealion 6.
- **Thẻ xe & thẻ ưu đãi:** kiểu bưu thiếp retro (nền giấy, viền kép), tên xe font serif,
  thẻ ưu đãi có con dấu tròn "ĐÀ LẠT 12·2026" ở góc dưới phải.
- **Vì sao chọn:** ảnh Langbiang + overlay xanh thông 62–82%, chữ kem. Ẩn `.shape-bottom`.
- **Lái thử:** ảnh đường đèo bên phải, gradient sương từ trái sang để đọc chữ; xe Sealion 6 nằm trên con đường.
- **Footer:** ảnh Ga Đà Lạt + overlay xanh thông 72–90%; link và icon màu dã quỳ.
- Ẩn icon `fa-star` trong `.divider-star`, gạch ngang đổi màu dã quỳ.

## Việc cần làm
1. **Ảnh:** chạy `bash download-dalat-images.sh` (tải 4 ảnh vào `assets/images/dalat/`).
   Kiểm tra mỗi file < 400KB; nếu lớn hơn thì nén lại (ưu tiên WebP, giữ `.jpg` làm fallback
   hoặc đổi đường dẫn trong CSS sang `.webp`). Mở 4 link Unsplash ở bảng trên để xác nhận ảnh vẫn
   "Free to use under the Unsplash License" (không phải Unsplash+).
2. **CSS:** copy `assets/css/dalat.css` vào theme. Toàn bộ rule đã scope dưới `body.theme-dalat`.
3. **Enqueue:** dán nội dung `functions-dalat.php` vào cuối `functions.php`.
   Kiểm tra handle thật của style gốc (`grep -n "wp_enqueue_style" functions.php`) và sửa mảng
   dependency `array('simple-car-style','byd-sync',...)` cho khớp — `dalat.css` PHẢI nạp sau `byd-sync.css`.
4. **Markup hero:** tìm template in hero (`grep -rn "hero-cars" --include=*.php .`).
   Theo `hero-markup-snippet.php`: chèn `<div class="dl-eyebrow">` trước `p.hero-sub-1` và thay
   `<img class="hero-cars">` bằng khối `<div class="dl-cars">` 4 ảnh BYD. Giữ nguyên mọi class/JS hook
   khác (`bs-word`, `bs-chips`, `bs-hero-cta`, `bs-hero-ready`…) vì `main.js`/`byd-sync.js` dùng chúng.
5. **Xung đột specificity:** mở `byd-sync.css` và `style.css`, tìm các màu hard-code
   `#E52D27`, `#D11616`, `#111`, `#1c1c1c`, nền đen hero (`radial-gradient(... #3a3a3a, #111 ...)`),
   nền `rgba(12,12,14,.72)` của `.site-nav.bs-scrolled`. Nếu rule gốc có `!important` hoặc
   specificity cao hơn khiến skin không ăn, tăng specificity trong `dalat.css`
   (vd. `body.theme-dalat .hero`) — KHÔNG sửa trực tiếp file gốc và hạn chế dùng `!important`.
6. **Không thêm** bất kỳ SVG trang trí, animation hoa rơi, lớp sương giả nào.

## Kiểm tra trước khi xong
- Desktop 1440px và mobile 390px (DevTools): hero hiển thị đủ dòng chữ, 4 xe (mobile ẩn M9 còn 3 xe),
  không xe nào che chữ/nút; thẻ ưu đãi: nhãn "Hot" không đè chữ "DOLPHIN · 120 NGÀY THẦN TỐC";
  con dấu không đè nút.
- Menu khi cuộn (`.bs-scrolled`) vẫn xanh thông, không chuyển xám đen.
- Nút "0792 947 621" (ghost) ở hero đọc được trên nền sáng.
- Tương phản chữ ≥ WCAG AA trên nền ảnh (features, footer, lái thử).
- Lighthouse: ảnh hero được preload, LCP < 2.5s trên 4G; tổng 4 ảnh < 1.5MB.
- Bỏ class `theme-dalat` (comment filter `body_class`) → trang trở về giao diện cũ, không vỡ.
- Không còn request tới `images.unsplash.com` (ảnh phải tự host).

## Tuỳ chọn (hỏi khách)
- Bỏ con dấu bưu điện: xoá khối `.price-card::after` trong `dalat.css`.
- Bỏ dòng chữ viết tay: xoá `<div class="dl-eyebrow">`.
- Giữ đỏ BYD gốc cho CTA: đổi `--brand` về `#E52D27`, `--brand-dark` về `#D11616`.
- Ảnh dự phòng cho hero (đã duyệt, cùng giấy phép): đồi thông Pete Walls
  (unsplash.com/photos/Fl3bY0hWXv4), Nhà thờ Con Gà Nguyen Khiem (unsplash.com/photos/j9Tt40nDd38).
