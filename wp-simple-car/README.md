# Simple Car — WordPress local

Nguồn WordPress chạy local (Docker) tái hiện giao diện mẫu **`mau-lp-xe-o-to-001`**
(landing page showroom ô tô) bằng một **theme WordPress thuần** tên `simple-car` —
không phụ thuộc Elementor hay plugin trả phí.

## Yêu cầu
- Docker + Docker Compose (đã kiểm tra: Docker 29.x, Compose v5.x)

## Chạy

```bash
cd wp-simple-car
docker compose up -d
```

Lần đầu Docker sẽ tải image (~vài phút). Container `wpcli` sẽ **tự động**:
cài WordPress, kích hoạt theme `simple-car`, tạo menu và thiết lập permalink.

Xem log quá trình cài đặt:

```bash
docker compose logs -f wpcli
```

Khi thấy dòng `✅ HOÀN TẤT!` là xong.

## Truy cập
| | |
|---|---|
| Trang chủ | http://localhost:8080 |
| Quản trị  | http://localhost:8080/wp-admin |
| Tài khoản | `admin` / `admin123` |

> Nếu mở trang chủ mà chưa thấy giao diện, chờ `wpcli` chạy xong rồi tải lại,
> hoặc chạy lại bước cài đặt: `docker compose run --rm wpcli`.

## Dừng / xoá

```bash
docker compose down          # dừng, giữ dữ liệu
docker compose down -v       # dừng và xoá sạch DB + WordPress (cài lại từ đầu)
```

## Cấu trúc

```
wp-simple-car/
├── docker-compose.yml          # WordPress + MySQL + wp-cli (tự cài)
├── setup.sh                    # script tự cài đặt & kích hoạt theme
└── wp-content/themes/simple-car/
    ├── style.css               # header theme + toàn bộ CSS giao diện
    ├── functions.php           # enqueue, menu, xử lý form liên hệ
    ├── header.php / footer.php
    ├── front-page.php          # landing page (hero, hãng xe, dòng xe, giá, ...)
    ├── index.php               # fallback
    └── assets/                 # images, fonts, css (Font Awesome), js
```

## Ghi chú
- Theme nằm ở host (`wp-content/themes/simple-car`) và được **mount** vào container,
  nên sửa code thấy ngay khi tải lại trang.
- Các khối **hero / ưu điểm / footer** trong bản gốc dùng ảnh nền (`care.jpg`,
  `care-1.jpg`, `care-2.jpg`) **không có** trong assets đã tải về, nên được thay
  bằng **nền tối gradient** giữ đúng cảm giác (chữ trắng, shape divider tam giác).
  Muốn dùng ảnh nền thật: bỏ ảnh vào `assets/images/` và chỉnh `background` trong
  `.hero`, `.features`, `.site-footer` (file `style.css`).
- Form **"Đăng ký chạy thử"** hoạt động thật: lưu lead vào option `simple_car_leads`.
  Xem nhanh dữ liệu đã nhận:
  ```bash
  docker compose run --rm --entrypoint wp wpcli option get simple_car_leads --format=json
  ```
