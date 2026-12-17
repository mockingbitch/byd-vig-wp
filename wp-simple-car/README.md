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

## Quản trị nội dung

| Menu trong wp-admin | Việc làm được | Quyền tối thiểu |
| --- | --- | --- |
| Sản phẩm | Sửa giá, tên, slogan, ảnh, thông số, nội dung trang, catalogue, tiêu đề Google; ẩn xe khỏi menu | Editor |
| Posts (Bài viết) | Thêm, sửa, xóa bài tin tức | Author (chỉ bài của mình), Editor |
| Yêu cầu khách | Xem đăng ký lái thử, hồ sơ ứng tuyển, liên hệ, trả góp; đổi tình trạng, ghi chú, tải CV, xuất CSV | Editor |
| Cài đặt BYD | Hotline, địa chỉ, email, mạng xã hội, email nhận thông báo | Administrator |

- Lần đầu mở trang, theme tự nhập 81 bài tin cũ từ `data/bai-viet.json`. Ảnh đại diện được chép vào Thư viện khi mở wp-admin. Việc này chỉ chạy một lần.
- Bài mới hiện ở Tin tức và trang chủ khi thuộc chuyên mục Tin tức (mặc định).
- Nội dung xe đã sửa nằm trong CSDL, không ghi vào `pages/`. Chọn "Trả về nội dung gốc" để lấy lại bản trong tệp.
- Email thông báo chỉ gửi khi đã điền địa chỉ nhận ở Cài đặt BYD và máy chủ gửi được thư.
- Bài viết, ảnh tải lên, nội dung xe đã sửa và yêu cầu khách chỉ có trong CSDL và thư mục uploads, không có trong git. Cần sao lưu riêng.

## Cấu trúc theme

```
wp-content/themes/byd-vig-dalat/
├── config.php          # giá trị ban đầu của hotline, địa chỉ, email, mạng xã hội
├── pages/              # nội dung từng trang (HTML), tên tệp là đường dẫn của trang
├── parts/bai-viet.html # khung trang bài viết
├── data/               # chuyển hướng 301, danh sách trường của form, bài viết để nhập lần đầu
├── inc/render.php      # định tuyến, thay thẻ {{...}} trong pages/
├── inc/settings.php    # wp-admin > Cài đặt BYD
├── inc/prices.php      # giá gốc từng xe, công thức lăn bánh và trả góp
├── inc/cars.php        # ghép nội dung xe đã sửa vào trang; cars-admin.php là màn hình Sản phẩm
├── inc/news.php        # trang bài viết, danh sách tin, mục lục; news-admin.php là màn hình soạn bài
├── inc/import.php      # nhập bài viết cũ vào CSDL, chạy một lần
├── inc/forms.php       # nhận form, lưu yêu cầu, gửi email
├── inc/leads.php       # wp-admin > Yêu cầu khách
└── assets/             # CSS, JS, font, ảnh, video
```

Trong trang xe, mỗi vùng sửa được nằm giữa `<!--f:mã|kiểu|nhóm|nhãn-->` và `<!--/f-->`. Không đổi mã đã dùng, vì nội dung khách sửa lưu theo mã đó.

Theme được mount vào container nên sửa tệp xong chỉ cần tải lại trang.
