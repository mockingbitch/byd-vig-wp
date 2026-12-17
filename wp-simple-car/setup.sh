#!/bin/sh
# Auto-install WordPress and activate the BYD VIG Đà Lạt theme.
# Runs inside the wordpress:cli container (user www-data / 33).
set -e

SITE_URL="http://localhost:8080"

echo "⏳ Chờ WordPress core files (wp-config.php) sẵn sàng..."
i=0
until wp core is-installed > /dev/null 2>&1 || [ -f /var/www/html/wp-config.php ]; do
  i=$((i + 1))
  if [ "$i" -gt 60 ]; then
    echo "❌ Hết thời gian chờ wp-config.php."
    exit 1
  fi
  sleep 2
done

if wp core is-installed > /dev/null 2>&1; then
  echo "✅ WordPress đã được cài trước đó."
else
  echo "🚀 Cài đặt WordPress..."
  wp core install \
    --url="$SITE_URL" \
    --title="Showroom Simple Car" \
    --admin_user="admin" \
    --admin_password="admin123" \
    --admin_email="admin@example.com" \
    --skip-email
fi

echo "🎨 Kích hoạt theme byd-vig-dalat..."
wp theme activate byd-vig-dalat

echo "🔗 Thiết lập permalink..."
wp rewrite structure '/%postname%/' --hard || true

echo ""
echo "============================================================"
echo "✅ HOÀN TẤT!"
echo "   Trang chủ:   $SITE_URL"
echo "   Quản trị:    $SITE_URL/wp-admin  (admin / admin123)"
echo "============================================================"
