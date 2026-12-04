#!/usr/bin/env bash
# Deploy / update GTT QR Table di cPanel (hosting bersama).
#   Pertama kali : bash deploy/cpanel/deploy.sh
#   Update       : bash deploy/cpanel/deploy.sh --pull
# Aman dijalankan berulang. .env yang sudah ada tidak ditimpa.
set -euo pipefail
cd "$(dirname "$0")/../.."

say() { printf '\n== %s\n' "$*"; }
die() { printf '\nGAGAL: %s\n' "$*" >&2; exit 1; }

# 1. PHP CLI (cPanel menyimpan banyak versi; `php` bawaan sering lebih lama)
PHP_BIN="${PHP_BIN:-}"
if [ -z "$PHP_BIN" ]; then
  for v in 85 84 83; do
    [ -x "/opt/cpanel/ea-php$v/root/usr/bin/php" ] && PHP_BIN="/opt/cpanel/ea-php$v/root/usr/bin/php" && break
  done
fi
[ -n "$PHP_BIN" ] || PHP_BIN="$(command -v php || true)"
[ -n "$PHP_BIN" ] || die "PHP tidak ditemukan. Jalankan dengan: PHP_BIN=/path/ke/php bash deploy/cpanel/deploy.sh"
"$PHP_BIN" -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);' || die "PHP $("$PHP_BIN" -r 'echo PHP_VERSION;') terlalu lama. Butuh 8.3 ke atas."
say "PHP: $("$PHP_BIN" -r 'echo PHP_VERSION;') ($PHP_BIN)"

missing=""
for ext in pdo_mysql mbstring openssl tokenizer xml ctype json bcmath fileinfo gd zip intl curl; do
  "$PHP_BIN" -m | grep -qix "$ext" || missing="$missing $ext"
done
[ -z "$missing" ] || echo "PERINGATAN: ekstensi PHP belum aktif:$missing (aktifkan di cPanel > Select PHP Version > Extensions)"

[ "${1:-}" = "--pull" ] && { say "git pull"; git pull --ff-only; }

# 2. Composer
if command -v composer >/dev/null 2>&1; then
  COMPOSER=("$PHP_BIN" "$(command -v composer)")
else
  say "Mengunduh Composer"
  "$PHP_BIN" -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"
  "$PHP_BIN" composer-setup.php --quiet && rm -f composer-setup.php
  COMPOSER=("$PHP_BIN" composer.phar)
fi
say "Install dependensi"
COMPOSER_ALLOW_SUPERUSER=1 "${COMPOSER[@]}" install --no-dev --optimize-autoloader --no-interaction ${COMPOSER_FLAGS:-}

# 3. .env
set_env() { # set_env KEY VALUE  (aman untuk karakter khusus)
  KEY="$1" VAL="$2" "$PHP_BIN" -r '
    $f = ".env"; $k = getenv("KEY"); $v = addcslashes(getenv("VAL"), "\"\\$");
    $s = file_get_contents($f); $line = $k . "=\"" . $v . "\"";
    $s = preg_match("/^" . preg_quote($k, "/") . "=.*$/m", $s) ? preg_replace("/^" . preg_quote($k, "/") . "=.*$/m", str_replace(["\\", "$"], ["\\\\", "\\$"], $line), $s) : $s . "\n" . $line . "\n";
    file_put_contents($f, $s);'
}
if [ ! -f .env ]; then
  say "Membuat .env"
  cp deploy/cpanel/env.production.example .env
  read -rp "URL situs [https://gttcafe.my.id]: " url; set_env APP_URL "${url:-https://gttcafe.my.id}"
  read -rp "Nama database (contoh cpuser_gtt): " db;  set_env DB_DATABASE "$db"
  read -rp "User database: " dbu;                      set_env DB_USERNAME "$dbu"
  read -rsp "Password database: " dbp; echo;           set_env DB_PASSWORD "$dbp"
  read -rp "Midtrans server key (kosongkan jika belum): " mk; [ -z "$mk" ] || set_env MIDTRANS_SERVER_KEY "$mk"
  read -rp "Midtrans client key (kosongkan jika belum): " mc; [ -z "$mc" ] || set_env MIDTRANS_CLIENT_KEY "$mc"
  read -rp "Midtrans produksi? [y/N]: " mp; [ "${mp:-n}" = "y" ] && set_env MIDTRANS_IS_PRODUCTION true || true
  chmod 600 .env
fi
grep -q '^APP_KEY=.\+' .env || { say "Membuat APP_KEY"; "$PHP_BIN" artisan key:generate --force; }

# 4. Folder tulis, migrasi, tautan storage
say "Izin folder"
mkdir -p storage/framework/{cache,sessions,views} storage/logs storage/app/public bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

say "Migrasi database"
"$PHP_BIN" artisan migrate --force

say "Akun Admin pertama"
"$PHP_BIN" artisan admin:create --if-none

say "Tautan storage"
[ -d public/storage ] && [ ! -L public/storage ] && rm -rf public/storage
"$PHP_BIN" artisan storage:link --force || true

# 5. Cache (route:cache sengaja tidak dipakai: ada rute berbentuk closure)
say "Cache konfigurasi dan tampilan"
"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan view:cache

say "Selesai"
echo "Pastikan di cPanel: domain mengarah ke folder 'public' dan PHP domain = 8.3+ (lihat docs/DEPLOY_CPANEL.md)."
echo "Cek: buka $(grep '^APP_URL=' .env | cut -d= -f2- | tr -d '"')/up"
