#!/usr/bin/env bash
# Tải 4 ảnh Đà Lạt (Unsplash License – dùng thương mại miễn phí) vào theme.
# Chạy tại thư mục gốc theme: wp-content/themes/simple-car
#   bash download-dalat-images.sh
set -euo pipefail

DIR="assets/images/dalat"
mkdir -p "$DIR"

dl() { # $1 = tên file, $2 = photo id
  curl -fsSL "https://images.unsplash.com/photo-$2?w=2000&q=78&fm=jpg&fit=max" -o "$DIR/$1"
  echo "✓ $DIR/$1"
}

# Hero — biển mây bình minh, Pete Walls      https://unsplash.com/photos/RTSpODtSxTw
dl hero-bien-may.jpg       1699425413886-a6490b7bd009
# Vì sao chọn — Langbiang trong sương, Mạnh Ngô https://unsplash.com/photos/egdrGoF8r0I
dl features-langbiang.jpg  1770181280811-f76c9cb5a1c9
# Lái thử — đường đèo rừng thông, Abdelrahman Ismail https://unsplash.com/photos/AcwEe67yEUY
dl laithu-duong-deo.jpg    1654087975515-3e65bd7d3de0
# Footer — Ga Đà Lạt, Polina Rytova           https://unsplash.com/photos/eZbxM176E2c
dl footer-ga-dalat.jpg     1586595276832-b6840c79bdfc

# Tuỳ chọn: tạo bản WebP nếu có cwebp
if command -v cwebp >/dev/null; then
  for f in "$DIR"/*.jpg; do cwebp -quiet -q 78 "$f" -o "${f%.jpg}.webp" && echo "✓ ${f%.jpg}.webp"; done
fi
