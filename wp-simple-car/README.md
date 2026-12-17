# BYD VIG Đà Lạt — WordPress

Website BYD VIG Đà Lạt chạy bằng WordPress trong Docker, theme `byd-vig-dalat`.

## Chạy

```bash
cd wp-simple-car
docker compose up -d
```

Lần đầu, container `wpcli` tự cài WordPress và bật theme. Xem quá trình: `docker compose logs -f wpcli`.

- Trang chủ: http://localhost:8080
- Quản trị: http://localhost:8080/wp-admin
- Tài khoản khởi tạo nằm trong `setup.sh`. Đổi mật khẩu trước khi đưa trang ra ngoài.

```bash
docker compose down      # dừng, giữ dữ liệu
docker compose down -v   # dừng và xóa sạch CSDL + WordPress
```

## Cấu trúc theme

```
wp-content/themes/byd-vig-dalat/
├── config.php       # giá trị ban đầu của hotline, địa chỉ, email, mạng xã hội
├── pages/           # nội dung từng trang (HTML), tên tệp là đường dẫn của trang
├── data/            # chuyển hướng 301 và danh sách trường của form
├── inc/render.php   # định tuyến, thay thẻ {{...}} trong pages/
├── inc/settings.php # trang wp-admin > Cài đặt BYD (liên hệ, giá xe)
├── inc/prices.php   # giá gốc từng xe, công thức lăn bánh và trả góp
├── inc/forms.php    # nhận form, lưu vào wp-admin > Khách gửi form
└── assets/          # CSS, JS, font, ảnh, video
```

Theme được mount vào container nên sửa tệp xong chỉ cần tải lại trang.
