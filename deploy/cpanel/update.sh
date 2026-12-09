#!/usr/bin/env bash
# Update ringan setelah kode baru masuk (git pull / Update from Remote di cPanel).
# Tanpa ini aplikasi 500: tabel baru belum dimigrasi, cache config/view lama, vendor kurang.
# Dipanggil otomatis oleh .cpanel.yml (tombol "Deploy HEAD Commit"), atau manual: bash deploy/cpanel/update.sh
set -uo pipefail
cd "$(dirname "$0")/../.."
LOG="${HOME:-/tmp}/gtt_update.log"
exec >>"$LOG" 2>&1
echo; echo "== update $(date '+%F %T') $(git rev-parse --short HEAD 2>/dev/null)"

PHP_BIN="${PHP_BIN:-}"
if [ -z "$PHP_BIN" ]; then
  for v in 85 84 83; do [ -x "/opt/cpanel/ea-php$v/root/usr/bin/php" ] && PHP_BIN="/opt/cpanel/ea-php$v/root/usr/bin/php" && break; done
fi
[ -n "$PHP_BIN" ] || PHP_BIN="$(command -v php)"

mkdir -p storage/framework/{cache,sessions,views} storage/logs storage/app/public bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

# vendor hanya dipasang ulang bila composer.lock berubah
SUM="$(md5sum composer.lock | cut -d' ' -f1)"
if [ ! -f vendor/autoload.php ] || [ "$SUM" != "$(cat vendor/.lock.md5 2>/dev/null)" ]; then
  C="$(command -v composer || true)"; [ -z "$C" ] && [ -f composer.phar ] && C="composer.phar"
  if [ -n "$C" ]; then
    COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_MEMORY_LIMIT=-1 "$PHP_BIN" -d allow_url_fopen=On -d memory_limit=-1 "$C" install --no-dev --optimize-autoloader --no-interaction && echo "$SUM" > vendor/.lock.md5
  else
    echo "PERINGATAN: composer tidak ada; jalankan deploy.sh sekali"
  fi
fi

"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan migrate --force
"$PHP_BIN" artisan storage:link --force >/dev/null 2>&1 || true
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan view:cache

# public_html berupa folder salinan (bukan tautan): salin ulang public/
PH="${HOME:-/root}/public_html"
if [ ! -L "$PH" ] && [ -f "$PH/index.php" ] && grep -qF "$PWD/vendor/autoload.php" "$PH/index.php"; then
  cp -a public/. "$PH"/
  sed -i "s#__DIR__\.'/\.\./#'$PWD/#g" "$PH/index.php"
fi
echo "== selesai"
