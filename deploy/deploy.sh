#!/usr/bin/env bash
# Deploy Satu Data Sulteng ke server lewat SSH, tanpa kontainer.
# Dijalankan dari laptop (Linux, macOS, WSL, atau Git Bash di Windows).
#
#   ./deploy/deploy.sh               deploy penuh
#   ./deploy/deploy.sh --dry-run     hanya tampilkan berkas yang akan berubah, tanpa mengubah server
#   ./deploy/deploy.sh --skip-build  lewati "npm run build" (pakai public/build yang sudah ada)
#   ./deploy/deploy.sh --no-dw       lewati "php artisan dw:load" di akhir
#   ./deploy/deploy.sh --skip-blockchain  lewati npm ci dan restart layanan blockchain
#
# Pengaturan ada di deploy/deploy.env (salin dari deploy/deploy.env.example).
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
CONFIG="${DEPLOY_ENV:-$ROOT/deploy/deploy.env}"
DRY_RUN=no
SKIP_BUILD=no
RUN_DW=yes
SKIP_BLOCKCHAIN=no

die() { printf 'GAGAL: %s\n' "$*" >&2; exit 1; }
warn() { printf 'PERINGATAN: %s\n' "$*" >&2; }

for arg in "$@"; do
  case "$arg" in
    --dry-run) DRY_RUN=yes ;;
    --skip-build) SKIP_BUILD=yes ;;
    --no-dw) RUN_DW=no ;;
    --skip-blockchain) SKIP_BLOCKCHAIN=yes ;;
    -h|--help) sed -n '2,12p' "${BASH_SOURCE[0]}"; exit 0 ;;
    *) die "Opsi tidak dikenal: $arg (lihat --help)" ;;
  esac
done

[ -f "$CONFIG" ] || die "Berkas $CONFIG tidak ada. Salin dari deploy/deploy.env.example lalu isi."
set -a
# shellcheck disable=SC1090
. "$CONFIG"
set +a

SSH_USER="${SSH_USER:-deploy}"
SSH_PORT="${SSH_PORT:-22}"
APP_DIR="${APP_DIR:-/var/www/satudata}"
PHP_BIN="${PHP_BIN:-php8.4}"
[ -n "${SSH_HOST:-}" ] || die "SSH_HOST belum diisi di $CONFIG."
[[ "$APP_DIR" =~ ^/[A-Za-z0-9._/-]+$ ]] || die "APP_DIR tidak valid."
[[ "$PHP_BIN" =~ ^php[0-9.]*$ ]] || die "PHP_BIN tidak valid (contoh: php8.4)."
command -v ssh >/dev/null 2>&1 || die "Perintah ssh tidak ditemukan."

SSH_ARGS=(-p "$SSH_PORT")
[ -n "${SSH_KEY:-}" ] && SSH_ARGS+=(-i "$SSH_KEY")
TARGET="$SSH_USER@$SSH_HOST"

printf '==> Memeriksa koneksi SSH ke %s\n' "$TARGET"
ssh "${SSH_ARGS[@]}" -o ConnectTimeout=10 "$TARGET" true \
  || die "Tidak bisa masuk lewat SSH ke $TARGET. Periksa SSH_HOST, SSH_USER, SSH_PORT, dan kunci Anda."

# Front-end dibangun di laptop agar server tidak perlu Node untuk Vite.
if [ "$SKIP_BUILD" != yes ] && [ -f "$ROOT/package.json" ]; then
  if command -v npm >/dev/null 2>&1; then
    printf '==> Membangun aset front-end (npm ci && npm run build)\n'
    (cd "$ROOT" && npm ci --no-audit --no-fund && npm run build)
  else
    warn "npm tidak ditemukan; memakai public/build yang sudah ada."
  fi
fi
[ -f "$ROOT/public/build/manifest.json" ] || warn "public/build/manifest.json tidak ada; halaman bisa tampil tanpa gaya."

RSYNC_EXCLUDES=(
  /.git/ /.github/ /.idea/ /.vscode/ node_modules/ /vendor/
  /.env '/.env.*' /storage/ /bootstrap/cache/ /tests/
  /public/hot /public/storage /deploy/deploy.env
  /blockchain/.env '/blockchain/.env.*' /besu/nodes/ /besu/network/
  '*.log' '*.zip' .DS_Store
)
TAR_EXCLUDES=(
  ./.git ./.github ./.idea ./.vscode ./node_modules ./vendor
  ./.env './.env.*' ./storage ./bootstrap/cache ./tests
  ./public/hot ./public/storage ./deploy/deploy.env
  ./blockchain/node_modules ./blockchain/.env './blockchain/.env.*' ./besu/nodes ./besu/network
)

upload() {
  printf '==> Mengunggah kode ke %s:%s\n' "$TARGET" "$APP_DIR"
  if command -v rsync >/dev/null 2>&1 && ssh "${SSH_ARGS[@]}" "$TARGET" 'command -v rsync >/dev/null 2>&1'; then
    local args=(-az --delete --human-readable --stats)
    [ "$DRY_RUN" = yes ] && args+=(-n -v)
    local pattern
    for pattern in "${RSYNC_EXCLUDES[@]}"; do args+=(--exclude "$pattern"); done
    rsync "${args[@]}" -e "ssh ${SSH_ARGS[*]}" "$ROOT/" "$TARGET:$APP_DIR/"
  else
    warn "rsync tidak tersedia di laptop atau server; memakai tar. Berkas yang sudah dihapus dari proyek tidak ikut terhapus di server."
    if [ "$DRY_RUN" = yes ]; then
      echo "(dry-run) unggahan tar dilewati"
      return 0
    fi
    local args=(--anchored) pattern
    for pattern in "${TAR_EXCLUDES[@]}"; do args+=(--exclude="$pattern"); done
    tar -C "$ROOT" "${args[@]}" -czf - . | ssh "${SSH_ARGS[@]}" "$TARGET" "tar -xzf - -C $(printf '%q' "$APP_DIR")"
  fi
}

remote_steps() {
  ssh "${SSH_ARGS[@]}" "$TARGET" \
    "APP_DIR=$(printf '%q' "$APP_DIR") PHP_BIN=$(printf '%q' "$PHP_BIN") RUN_DW=$RUN_DW SKIP_BLOCKCHAIN=$SKIP_BLOCKCHAIN bash -s" <<'REMOTE'
set -euo pipefail
umask 022
cd "$APP_DIR"
PHP="$(command -v "$PHP_BIN")" || { echo "GAGAL: $PHP_BIN tidak ada di server. Jalankan server-setup.sh dulu."; exit 1; }
COMPOSER="$(command -v composer)" || { echo "GAGAL: composer tidak ada di server."; exit 1; }

mkdir -p storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

echo "==> composer install"
"$PHP" "$COMPOSER" install --no-dev --optimize-autoloader --no-interaction --prefer-dist

if [ ! -f .env ]; then
  cp deploy/.env.production.example .env
  chmod 600 .env
  "$PHP" artisan key:generate --force
  cat <<MSG

============================================================
File .env baru dibuat di server. Isi dulu nilai bertanda GANTI:
  ssh <user>@<server> 'nano $APP_DIR/.env'
(kata sandi database: sudo cat /root/satudata-credentials.txt)
Setelah itu jalankan ./deploy/deploy.sh sekali lagi.
============================================================
MSG
  exit 3
fi
chmod 600 .env

# Pastikan APP_KEY ada (misalnya bila pembuatan .env sebelumnya terhenti di tengah jalan).
grep -qE '^APP_KEY=.+' .env || "$PHP" artisan key:generate --force

if grep -qE '^(APP_URL=.*GANTI|DB_PASSWORD=GANTI)' .env; then
  echo "GAGAL: .env masih berisi nilai GANTI (APP_URL atau DB_PASSWORD). Isi dulu: nano $APP_DIR/.env"
  exit 4
fi

"$PHP" artisan down --retry=60 --refresh=15 >/dev/null 2>&1 || true
trap '"$PHP" artisan up >/dev/null 2>&1 || true' EXIT

echo "==> migrasi database"
"$PHP" artisan migrate --force
[ -L public/storage ] || "$PHP" artisan storage:link
"$PHP" artisan config:cache
"$PHP" artisan route:cache
"$PHP" artisan view:cache

if [ "$SKIP_BLOCKCHAIN" != yes ] && [ -f blockchain/package.json ]; then
  echo "==> layanan blockchain"
  (cd blockchain && npm ci --omit=dev --no-audit --no-fund)
  if [ -f blockchain/.env ]; then
    chmod 600 blockchain/.env
    sudo -n /usr/bin/systemctl restart satudata-blockchain || echo "PERINGATAN: layanan blockchain gagal di-restart (cek: sudo systemctl status satudata-blockchain)."
  else
    echo "CATATAN: blockchain/.env belum ada, layanan blockchain belum dijalankan (lihat docs/deployment.md bagian blockchain)."
  fi
fi

echo "==> memulai ulang worker dan PHP-FPM"
"$PHP" artisan queue:restart
sudo -n /usr/bin/supervisorctl restart satudata-worker >/dev/null 2>&1 || echo "PERINGATAN: worker belum bisa di-restart lewat supervisor."
sudo -n /usr/bin/systemctl reload "${PHP_BIN}-fpm" || echo "PERINGATAN: PHP-FPM belum bisa di-reload."

if [ "$RUN_DW" = yes ]; then
  echo "==> memuat data warehouse"
  "$PHP" artisan dw:load --trigger=deploy
fi

echo "==> selesai"
REMOTE
}

upload

if [ "$DRY_RUN" = yes ]; then
  echo "(dry-run) langkah di server dilewati. Tidak ada yang berubah di server."
  exit 0
fi

set +e
remote_steps
code=$?
set -e

case "$code" in
  0) printf '\nDeploy selesai. Buka https://%s\n' "$SSH_HOST" ;;
  3) printf '\nBerhenti sementara: isi .env di server, lalu jalankan deploy lagi.\n' ;;
  4) die "Isi nilai GANTI di .env server, lalu jalankan deploy lagi." ;;
  *) die "Langkah di server gagal (kode $code). Periksa pesan di atas." ;;
esac
