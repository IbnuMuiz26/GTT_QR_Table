#!/usr/bin/env bash
# Deploy / update GTT QR Table di cPanel (hosting bersama).
#   Pertama kali : bash deploy/cpanel/deploy.sh
#   Update       : bash deploy/cpanel/deploy.sh --pull
#   Tanpa Terminal (lewat Cron Jobs): bash deploy/cpanel/deploy.sh --noninteractive
#       Membaca isian dari ~/gtt_deploy.env (lihat deploy/cpanel/gtt_deploy.env.example), lalu menghapus berkas itu
#       setelah sukses karena berisi password. Tulis log dengan: ... >> ~/gtt_deploy.log 2>&1
# Aman dijalankan berulang. .env yang sudah ada tidak ditimpa.
set -euo pipefail
cd "$(dirname "$0")/../.."

NONINTERACTIVE=0; PULL=0
for a in "$@"; do case "$a" in --noninteractive) NONINTERACTIVE=1;; --pull) PULL=1;; esac; done
DEPLOY_ENV="${DEPLOY_ENV:-${HOME:-/home}/gtt_deploy.env}"
export COMPOSER_MEMORY_LIMIT="${COMPOSER_MEMORY_LIMIT:--1}"

# Satu proses deploy saja pada satu waktu (cron tiap menit bisa tumpang tindih)
exec 9>"${HOME:-/tmp}/.gtt_deploy.lock"
if command -v flock >/dev/null 2>&1; then flock -n 9 || { echo "Deploy sebelumnya masih berjalan, dilewati."; exit 0; }; fi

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
for ext in mbstring openssl tokenizer xml ctype json bcmath fileinfo gd zip intl curl; do
  "$PHP_BIN" -m | grep -qix "$ext" || missing="$missing $ext"
done
[ -z "$missing" ] || echo "PERINGATAN: ekstensi PHP belum aktif:$missing (aktifkan di cPanel > Select PHP Version > Extensions)"
for must in openssl mbstring; do
  "$PHP_BIN" -m | grep -qix "$must" || die "Ekstensi PHP wajib '$must' belum aktif untuk $PHP_BIN. Aktifkan di cPanel > Select PHP Version (pilih PHP 8.5) > Extensions, simpan, lalu jalankan ulang."
done
# Pengaturan PHP CLI untuk Composer: unduhan butuh allow_url_fopen, dan memori tidak dibatasi
PHPX=("$PHP_BIN" -d allow_url_fopen=On -d memory_limit=-1)

if [ "$NONINTERACTIVE" = 1 ]; then
  [ -f "$DEPLOY_ENV" ] || { echo "Tidak ada $DEPLOY_ENV dan mode tanpa Terminal aktif: tidak ada yang dikerjakan."; exit 0; }
  say "Membaca $DEPLOY_ENV"
  set -a; . "$DEPLOY_ENV"; set +a
fi
# Jenis database: pgsql (default) atau mysql. Bisa diatur lewat DB_CONNECTION di gtt_deploy.env
DB_CONN="${DB_CONNECTION:-$( [ -f .env ] && grep -m1 '^DB_CONNECTION=' .env | cut -d= -f2- | tr -d '"' )}"
DB_CONN="${DB_CONN:-pgsql}"
case "$DB_CONN" in pgsql) DB_EXT=pdo_pgsql; DB_DEFPORT=5432;; mysql) DB_EXT=pdo_mysql; DB_DEFPORT=3306;; *) die "DB_CONNECTION harus pgsql atau mysql (sekarang: $DB_CONN)";; esac
"$PHP_BIN" -m | grep -qix "$DB_EXT" || die "Ekstensi PHP wajib '$DB_EXT' belum aktif untuk $PHP_BIN. Aktifkan di cPanel > Select PHP Version (pilih PHP 8.5) > Extensions, simpan, lalu jalankan ulang."
[ "$PULL" = 1 ] && { say "git pull"; git pull --ff-only; }

# 2. Composer
if command -v composer >/dev/null 2>&1; then
  COMPOSER=("${PHPX[@]}" "$(command -v composer)")
else
  say "Mengunduh Composer"
  if command -v curl >/dev/null 2>&1; then curl -fsSL https://getcomposer.org/installer -o composer-setup.php
  else "${PHPX[@]}" -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"; fi
  "${PHPX[@]}" composer-setup.php --quiet || die "Composer gagal diunduh/dipasang (lihat pesan di atas)."
  rm -f composer-setup.php
  [ -f composer.phar ] || die "composer.phar tidak terbentuk."
  COMPOSER=("${PHPX[@]}" composer.phar)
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
  if [ "$NONINTERACTIVE" = 1 ]; then
    [ -n "${DB_DATABASE:-}" ] && [ -n "${DB_USERNAME:-}" ] && [ -n "${DB_PASSWORD:-}" ] || die "DB_DATABASE, DB_USERNAME, DB_PASSWORD wajib diisi di $DEPLOY_ENV"
    set_env APP_URL "${APP_URL:-https://gttcafe.my.id}"
    set_env DB_DATABASE "$DB_DATABASE"; set_env DB_USERNAME "$DB_USERNAME"; set_env DB_PASSWORD "$DB_PASSWORD"
    [ -z "${MIDTRANS_SERVER_KEY:-}" ] || set_env MIDTRANS_SERVER_KEY "$MIDTRANS_SERVER_KEY"
    [ -z "${MIDTRANS_CLIENT_KEY:-}" ] || set_env MIDTRANS_CLIENT_KEY "$MIDTRANS_CLIENT_KEY"
    [ "${MIDTRANS_IS_PRODUCTION:-false}" != "true" ] || set_env MIDTRANS_IS_PRODUCTION true
  else
    read -rp "URL situs [https://gttcafe.my.id]: " url; set_env APP_URL "${url:-https://gttcafe.my.id}"
    read -rp "Nama database (contoh cpuser_gtt): " db;  set_env DB_DATABASE "$db"
    read -rp "User database: " dbu;                      set_env DB_USERNAME "$dbu"
    read -rsp "Password database: " dbp; echo;           set_env DB_PASSWORD "$dbp"
    read -rp "Midtrans server key (kosongkan jika belum): " mk; [ -z "$mk" ] || set_env MIDTRANS_SERVER_KEY "$mk"
    read -rp "Midtrans client key (kosongkan jika belum): " mc; [ -z "$mc" ] || set_env MIDTRANS_CLIENT_KEY "$mc"
    read -rp "Midtrans produksi? [y/N]: " mp; [ "${mp:-n}" = "y" ] && set_env MIDTRANS_IS_PRODUCTION true || true
  fi
  chmod 600 .env
fi
if [ "$NONINTERACTIVE" = 1 ] && [ -n "${DB_DATABASE:-}" ]; then # selalu terapkan pengaturan DB dari gtt_deploy.env (ganti password cukup edit berkas itu)
  set_env DB_CONNECTION "$DB_CONN"; set_env DB_HOST "${DB_HOST:-localhost}"; set_env DB_PORT "${DB_PORT:-$DB_DEFPORT}"
  set_env DB_DATABASE "$DB_DATABASE"; [ -z "${DB_USERNAME:-}" ] || set_env DB_USERNAME "$DB_USERNAME"; [ -z "${DB_PASSWORD:-}" ] || set_env DB_PASSWORD "$DB_PASSWORD"
fi
grep -q '^APP_KEY=.\+' .env || { say "Membuat APP_KEY"; "$PHP_BIN" artisan key:generate --force; }

# 4. Folder tulis, migrasi, tautan storage
say "Izin folder"
mkdir -p storage/framework/{cache,sessions,views} storage/logs storage/app/public bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

say "Migrasi database"
"$PHP_BIN" artisan migrate --force

# Opsi: salin data dari database lama (mis. Neon) sekali jalan. Isi SOURCE_DB_URL di gtt_deploy.env; berkas itu dihapus setelah sukses.
if [ -n "${SOURCE_DB_URL:-}" ]; then
  say "Impor data dari database sumber"
  SOURCE_DB_URL="$SOURCE_DB_URL" "$PHP_BIN" artisan data:import --force
fi

say "Akun Admin pertama"
if [ "$NONINTERACTIVE" = 1 ] && [ -n "${ADMIN_NIK:-}" ]; then
  "$PHP_BIN" artisan admin:create --if-none --nik="$ADMIN_NIK" --name="${ADMIN_NAME:-Admin}"
else
  "$PHP_BIN" artisan admin:create --if-none
fi

say "Tautan storage"
[ -d public/storage ] && [ ! -L public/storage ] && rm -rf public/storage
"$PHP_BIN" artisan storage:link --force || true

# 5. Cache (route:cache sengaja tidak dipakai: ada rute berbentuk closure)
say "Cache konfigurasi dan tampilan"
"$PHP_BIN" artisan optimize:clear
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan view:cache

# Opsi: arahkan public_html ke folder public aplikasi (bila Document Root tidak bisa diubah di cPanel)
if [ "${LINK_PUBLIC:-0}" = "1" ]; then
  HOME_DIR="${HOME:-$(cd ~ && pwd)}"
  if [ -L "$HOME_DIR/public_html" ]; then
    say "public_html sudah berupa tautan, dilewati"
  else
    say "Mengarahkan public_html ke $PWD/public"
    mv "$HOME_DIR/public_html" "$HOME_DIR/public_html.bak.$(date +%Y%m%d%H%M%S)"
    ln -s "$PWD/public" "$HOME_DIR/public_html"
  fi
fi

# public_html berupa folder asli (bukan tautan) yang index.php-nya sudah mengarah ke app ini:
# salin ulang isi public/ tiap deploy, lalu perbaiki path index.php dan tautan storage.
PH="${HOME:-$(cd ~ && pwd)}/public_html"
if [ ! -L "$PH" ] && [ -f "$PH/index.php" ] && grep -qF "$PWD/vendor/autoload.php" "$PH/index.php"; then
  say "Menyalin public/ ke $PH"
  cp -a public/. "$PH"/
  sed -i "s#__DIR__\.'/\.\./#'$PWD/#g" "$PH/index.php"
  mkdir -p storage/app/public
  if [ -L "$PH/storage" ] || [ ! -e "$PH/storage" ]; then ln -sfn "$PWD/storage/app/public" "$PH/storage"; fi
fi

if [ "$NONINTERACTIVE" = 1 ] && [ -f "$DEPLOY_ENV" ]; then rm -f "$DEPLOY_ENV"; echo "($DEPLOY_ENV dihapus karena berisi password)"; fi

say "Selesai"
echo "Pastikan di cPanel: domain mengarah ke folder 'public' dan PHP domain = 8.3+ (lihat docs/DEPLOY_CPANEL.md)."
echo "Cek: buka $(grep '^APP_URL=' .env | cut -d= -f2- | tr -d '"')/up"
