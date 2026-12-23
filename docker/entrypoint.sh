#!/bin/sh
set -e

# ค่าว่างใน .env ให้ถือว่าไม่ได้ตั้ง เพื่อไม่ให้ setup.php ปฏิเสธ
[ -n "$RESTAURANT_ADMIN_EMAIL" ] || unset RESTAURANT_ADMIN_EMAIL
[ -n "$RESTAURANT_ADMIN_PASSWORD" ] || unset RESTAURANT_ADMIN_PASSWORD

if [ "$RESTAURANT_DEMO" = "1" ]; then
    php tools/setup.php --demo
else
    php tools/setup.php
fi

unset RESTAURANT_ADMIN_EMAIL RESTAURANT_ADMIN_PASSWORD
exec docker-php-entrypoint "$@"
