# Prompt đồng bộ dữ liệu BYD → Showroom Simple Car

Dán nguyên khối dưới đây cho Claude (tốt nhất là Claude in Chrome, đang mở trang nguồn) mỗi khi trang BYD đổi giá / ưu đãi.
Kèm theo file `data/byd-sync.json` hiện tại.

---

```text
Vai trò: Bạn là trợ lý đồng bộ dữ liệu cho website showroom "Simple Car" (WordPress, theme simple-car).

NGUỒN: https://byd-xe.pages.dev/nhung/
  - Đọc các trang: #price (bảng giá), #deal (ưu đãi), #loan (trả góp), #test (lái thử), footer (địa chỉ, hotline, mạng xã hội).
  - Ưu tiên đọc dữ liệu gốc trong script của trang bằng JavaScript thay vì đọc chữ hiển thị:
      JSON.stringify(CARS)    // danh sách xe
      JSON.stringify(SL)      // tư vấn viên đang hiển thị
      JSON.stringify(SOCIAL)  // mạng xã hội
      JSON.stringify(PLACES)  // địa chỉ showroom
    Ưu đãi, sự kiện lái thử và tham số trả góp thì đọc từ chữ hiển thị ở #deal, #test, #loan.

ĐÍCH: file data/byd-sync.json (tôi gửi kèm bản hiện tại). Giữ NGUYÊN cấu trúc và tên khoá.

QUY TẮC ÁNH XẠ CARS → cars[]:
  id→id | n→name | t→type (viết hoa chữ đầu, vd "Super Hybrid · SUV") | g→group (ev/hy/mpv)
  img→img (thêm đuôi ".png") | p→price_min (triệu) | old→old_label | rg→range
  dp→down_payment (triệu, = 15% giá) | badge→badge (không có thì "") | ex→extras | ver→versions
  price_max: lấy số lớn nhất trong old/ver (vd Sealion 6 "839 – 936" → 936; M9 "2,388 tỷ" → 2388); nếu không có thì = price_min
  price_label: copy đúng chuỗi giá hiển thị ở #price (vd "839–936 tr", "1,999–2,388 tỷ")
  price_prefix: "từ" nếu trang ghi "từ" trước giá, ngược lại ""
  highlight: dòng chữ nhỏ cạnh tên xe ở #price (vd "Grab 499 triệu", "7 chỗ"), không có thì ""
  test_drive: true nếu xe nằm trong danh sách "XE LÁI THỬ" ở #test

QUY TẮC KHÁC:
  - deals[]: mỗi thẻ ở #deal → {car, title, text, value, unit, featured}. Đặt featured=true cho đúng 1 thẻ nổi bật nhất.
  - test_drive.event: ngày (YYYY-MM-DD), giờ bắt đầu/kết thúc (HH:MM), địa điểm, địa chỉ. Nếu trang không còn sự kiện thì giữ nguyên và báo cho tôi.
  - loan: cập nhật rate_pct_year, terms_years, down_pct mặc định nếu trang đổi.
  - meta.synced_at = ngày hôm nay; meta.price_month = tháng của bảng giá.
  - Không tự bịa số. Thiếu dữ liệu thì giữ giá trị cũ và ghi vào mục "Cần kiểm tra".
  - Số tiền ưu đãi phải ghi chú "cần showroom xác nhận" giống trang nguồn — không bỏ ghi chú meta.deal_note.

ĐẦU RA (theo đúng thứ tự):
  1. Bảng thay đổi: | Trường | Giá trị cũ | Giá trị mới |  (chỉ liệt kê dòng thay đổi; xe mới/xe bị bỏ ghi rõ)
  2. Mục "Cần kiểm tra" (nếu có).
  3. Toàn bộ file data/byd-sync.json mới, JSON hợp lệ, thụt lề 2 dấu cách, trong 1 khối ```json.
  4. Nếu có xe mới: liệt kê URL ảnh https://byd-xe.pages.dev/img/<img> để tôi tải về assets/images/byd/.

KHÔNG sửa byd-sync.js / byd-sync.css trừ khi tôi yêu cầu. Giao diện tự cập nhật theo JSON.
```

---

## Sau khi nhận JSON mới

1. Ghi đè `wp-content/themes/simple-car/data/byd-sync.json`.
2. Nếu có xe mới → tải ảnh vào `assets/images/byd/` (khi đã dùng ảnh nội bộ).
3. Tải lại trang chủ – không cần xoá cache, vì `functions.php` gắn `?v=<thời điểm sửa file>`.

## Kiểm tra nhanh JSON trước khi up (tuỳ chọn)

```bash
php -r 'json_decode(file_get_contents("data/byd-sync.json")); echo json_last_error_msg(), PHP_EOL;'
# → "No error" là được
```
