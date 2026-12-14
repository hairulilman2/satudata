#!/usr/bin/env bash
# Menyiapkan server Ubuntu 22.04/24.04 untuk Satu Data Sulteng TANPA kontainer (tanpa Docker/Podman).
# Dijalankan SEKALI di server, sebagai root atau lewat sudo. Aman dijalankan ulang.
#
# Contoh:
#   scp deploy/server-setup.sh admin@IP-SERVER:~
#   ssh -t admin@IP-SERVER 'sudo DOMAIN=satudata.contoh.go.id HTTPS_EMAIL=anda@contoh.go.id bash server-setup.sh'
#
# Variabel (semua opsional kecuali DOMAIN):
#   DOMAIN         nama domain situs; pakai "_" jika belum punya domain (tanpa HTTPS otomatis)
#   HTTPS_EMAIL    bila diisi (dan DNS domain sudah mengarah ke server), sertifikat Let's Encrypt dipasang otomatis
#   APP_DIR        folder aplikasi                (default /var/www/satudata)
#   APP_USER       user Linux pemilik aplikasi    (default deploy)
#   PHP_VERSION    versi PHP                      (default 8.4, wajib 8.4 untuk proyek ini)
#   NODE_MAJOR     versi Node.js dari NodeSource  (default 22)
#   DB_NAME, DB_USER  nama database dan user MySQL (default satudata)
#   SSH_PORT       port SSH, dipakai untuk aturan firewall (default 22)
#   ENABLE_UFW     "yes" untuk mengaktifkan firewall (default no, agar tidak terkunci)
#   COPY_SSH_KEYS  "yes" menyalin kunci SSH Anda ke user aplikasi (default yes)
#   RENDER_ONLY    folder: hanya menulis berkas konfigurasi ke sana lalu berhenti (untuk pengujian)
set -euo pipefail

DOMAIN="${DOMAIN:-}"
HTTPS_EMAIL="${HTTPS_EMAIL:-}"
APP_DIR="${APP_DIR:-/var/www/satudata}"
APP_USER="${APP_USER:-deploy}"
PHP_VERSION="${PHP_VERSION:-8.4}"
NODE_MAJOR="${NODE_MAJOR:-22}"
DB_NAME="${DB_NAME:-satudata}"
DB_USER="${DB_USER:-satudata}"
SSH_PORT="${SSH_PORT:-22}"
ENABLE_UFW="${ENABLE_UFW:-no}"
COPY_SSH_KEYS="${COPY_SSH_KEYS:-yes}"
RENDER_ONLY="${RENDER_ONLY:-}"
CRED_FILE="/root/satudata-credentials.txt"

log() { printf '\n==> %s\n' "$*"; }
warn() { printf 'PERINGATAN: %s\n' "$*" >&2; }
die() { printf 'GAGAL: %s\n' "$*" >&2; exit 1; }

validate() {
  [ -n "$DOMAIN" ] || die "Isi DOMAIN, mis. DOMAIN=satudata.contoh.go.id (atau DOMAIN=_ bila belum punya domain)."
  [[ "$DOMAIN" =~ ^([A-Za-z0-9._-]+|_)$ ]] || die "DOMAIN tidak valid."
  [[ "$APP_DIR" =~ ^/[A-Za-z0-9._/-]+$ ]] || die "APP_DIR tidak valid."
  [[ "$APP_USER" =~ ^[a-z_][a-z0-9_-]*$ ]] || die "APP_USER tidak valid."
  [[ "$PHP_VERSION" =~ ^[0-9]+\.[0-9]+$ ]] || die "PHP_VERSION tidak valid."
  [[ "$DB_NAME" =~ ^[A-Za-z0-9_]+$ ]] || die "DB_NAME tidak valid."
  [[ "$DB_USER" =~ ^[A-Za-z0-9_]+$ ]] || die "DB_USER tidak valid."
  [[ "$SSH_PORT" =~ ^[0-9]+$ ]] || die "SSH_PORT tidak valid."
}

# Baris listen IPv6 hanya dipasang bila server mendukung IPv6 (jika tidak, Nginx gagal start).
if [ -e /proc/net/if_inet6 ]; then LISTEN6='listen [::]:80;'; else LISTEN6=''; fi

sub() {
  sed -e "s|@LISTEN6@|$LISTEN6|g" -e "s|@DOMAIN@|$DOMAIN|g" -e "s|@APP_DIR@|$APP_DIR|g" -e "s|@APP_USER@|$APP_USER|g" \
      -e "s|@PHP@|$PHP_VERSION|g" -e "s|@DB_NAME@|$DB_NAME|g"
}

# Menulis semua berkas konfigurasi ke folder $1, lalu dipasang ke /etc oleh install_configs.
render_configs() {
  local out="$1"
  mkdir -p "$out"

  # Header keamanan (CSP, Permissions-Policy, X-Frame-Options, dst.) sengaja TIDAK dipasang di sini:
  # aplikasi sudah mengaturnya lewat middleware SecurityHeaders, dan header ganda dari Nginx bisa bertabrakan
  # (mis. kamera halaman /ar terblokir atau X-Frame-Options tidak valid).
  sub > "$out/nginx-satudata.conf" <<'CONF_NGINX'
server {
    listen 80;
    @LISTEN6@
    server_name @DOMAIN@;

    root @APP_DIR@/public;
    index index.php;
    charset utf-8;
    client_max_body_size 12M;

    gzip on;
    gzip_types text/css application/javascript application/json image/svg+xml;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    # Jangan pernah sajikan berkas tersembunyi (.env, .git, dst.), kecuali .well-known untuk sertifikat.
    location ~ /\.(?!well-known) {
        deny all;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php@PHP@-fpm-satudata.sock;
    }

    location ~* \.(?:css|js|png|jpe?g|gif|svg|ico|woff2?|geojson|mind)$ {
        expires 1d;
        access_log off;
    }
}
CONF_NGINX

  sub > "$out/php-fpm-satudata.conf" <<'CONF_FPM'
[satudata]
user = @APP_USER@
group = @APP_USER@
listen = /run/php/php@PHP@-fpm-satudata.sock
listen.owner = www-data
listen.group = www-data
listen.mode = 0660

pm = dynamic
pm.max_children = 12
pm.start_servers = 3
pm.min_spare_servers = 2
pm.max_spare_servers = 5
pm.max_requests = 500

php_admin_value[error_log] = /var/log/php@PHP@-fpm-satudata.log
php_admin_flag[log_errors] = on
php_admin_flag[display_errors] = off
php_admin_value[upload_max_filesize] = 10M
php_admin_value[post_max_size] = 12M
php_admin_value[memory_limit] = 256M
CONF_FPM

  sub > "$out/supervisor-satudata-worker.conf" <<'CONF_SUP'
[program:satudata-worker]
command=/usr/bin/php@PHP@ artisan queue:work --sleep=3 --tries=3 --max-time=3600 --timeout=300
directory=@APP_DIR@
user=@APP_USER@
autostart=true
autorestart=true
startsecs=5
stopwaitsecs=360
stopasgroup=true
killasgroup=true
redirect_stderr=true
stdout_logfile=/var/log/satudata-worker.log
stdout_logfile_maxbytes=10MB
stdout_logfile_backups=5
CONF_SUP

  sub > "$out/satudata-blockchain.service" <<'CONF_SYSTEMD'
[Unit]
Description=Layanan blockchain Satu Data Sulteng (hanya 127.0.0.1)
After=network-online.target
Wants=network-online.target
ConditionPathExists=@APP_DIR@/blockchain/.env

[Service]
Type=simple
User=@APP_USER@
WorkingDirectory=@APP_DIR@/blockchain
ExecStart=/usr/bin/node server.js
Restart=on-failure
RestartSec=5
NoNewPrivileges=true
PrivateTmp=true
ProtectSystem=full
ProtectHome=true

[Install]
WantedBy=multi-user.target
CONF_SYSTEMD

  sub > "$out/cron-satudata" <<'CONF_CRON'
# Scheduler Laravel (memuat warehouse tiap malam, dst.) dan cadangan database harian.
* * * * * @APP_USER@ cd @APP_DIR@ && /usr/bin/php@PHP@ artisan schedule:run >> /dev/null 2>&1
10 2 * * * root /usr/local/bin/satudata-backup
CONF_CRON

  sub > "$out/sudoers-satudata" <<'CONF_SUDO'
# Izin terbatas untuk skrip deploy (tanpa kata sandi), hanya perintah ini.
@APP_USER@ ALL=(root) NOPASSWD: /usr/bin/supervisorctl restart satudata-worker, /usr/bin/supervisorctl status, /usr/bin/systemctl restart satudata-blockchain, /usr/bin/systemctl status satudata-blockchain, /usr/bin/systemctl reload php@PHP@-fpm
CONF_SUDO

  sub > "$out/satudata-backup" <<'CONF_BACKUP'
#!/usr/bin/env bash
# Cadangan database harian, disimpan 14 hari di /var/backups/satudata.
set -euo pipefail
# shellcheck disable=SC1091
. /root/satudata-credentials.txt
dir=/var/backups/satudata
mkdir -p "$dir"; chmod 700 "$dir"
file="$dir/@DB_NAME@-$(date +%Y%m%d-%H%M%S).sql.gz"
MYSQL_PWD="$DB_PASSWORD" mysqldump --single-transaction --no-tablespaces -u "$DB_USER" "$DB_NAME" | gzip > "$file"
find "$dir" -name '@DB_NAME@-*.sql.gz' -mtime +14 -delete
CONF_BACKUP
}

install_packages() {
  log "Memasang paket dasar"
  export DEBIAN_FRONTEND=noninteractive
  apt-get update -y
  apt-get install -y nginx mysql-server supervisor git unzip curl ca-certificates rsync \
    software-properties-common openssl cron ufw certbot python3-certbot-nginx

  log "Memasang PHP ${PHP_VERSION} (PPA ondrej/php) berdampingan dengan versi lain"
  add-apt-repository -y ppa:ondrej/php
  apt-get update -y
  apt-get install -y "php${PHP_VERSION}-fpm" "php${PHP_VERSION}-cli" "php${PHP_VERSION}-mysql" \
    "php${PHP_VERSION}-mbstring" "php${PHP_VERSION}-xml" "php${PHP_VERSION}-curl" "php${PHP_VERSION}-zip" \
    "php${PHP_VERSION}-bcmath" "php${PHP_VERSION}-intl" "php${PHP_VERSION}-gd"

  if ! command -v composer >/dev/null 2>&1; then
    log "Memasang Composer (dengan verifikasi tanda tangan)"
    local expected actual
    expected="$(curl -fsSL https://composer.github.io/installer.sig)"
    curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
    actual="$(php -r "echo hash_file('sha384', '/tmp/composer-setup.php');")"
    [ "$expected" = "$actual" ] || die "Tanda tangan installer Composer tidak cocok."
    php /tmp/composer-setup.php --quiet --install-dir=/usr/local/bin --filename=composer
    rm -f /tmp/composer-setup.php
  fi

  if ! command -v node >/dev/null 2>&1; then
    log "Memasang Node.js ${NODE_MAJOR} (untuk layanan blockchain)"
    curl -fsSL "https://deb.nodesource.com/setup_${NODE_MAJOR}.x" -o /tmp/nodesource-setup.sh
    bash /tmp/nodesource-setup.sh
    apt-get install -y nodejs
    rm -f /tmp/nodesource-setup.sh
  fi
}

create_user_and_dirs() {
  log "Menyiapkan user ${APP_USER} dan folder ${APP_DIR}"
  id -u "$APP_USER" >/dev/null 2>&1 || adduser --disabled-password --gecos "" "$APP_USER"
  mkdir -p "$APP_DIR"
  chown "$APP_USER:$APP_USER" "$APP_DIR"
  chmod 755 "$APP_DIR"

  if [ "$COPY_SSH_KEYS" = "yes" ]; then
    local src_home dst_home
    if [ -n "${SUDO_USER:-}" ] && [ "$SUDO_USER" != "root" ]; then
      src_home="$(getent passwd "$SUDO_USER" | cut -d: -f6)"
    else
      src_home="/root"
    fi
    dst_home="$(getent passwd "$APP_USER" | cut -d: -f6)"
    if [ -s "$src_home/.ssh/authorized_keys" ]; then
      install -d -m 700 -o "$APP_USER" -g "$APP_USER" "$dst_home/.ssh"
      cat "$src_home/.ssh/authorized_keys" "$dst_home/.ssh/authorized_keys" 2>/dev/null | sort -u > /tmp/satudata-keys
      install -m 600 -o "$APP_USER" -g "$APP_USER" /tmp/satudata-keys "$dst_home/.ssh/authorized_keys"
      rm -f /tmp/satudata-keys
    else
      warn "Tidak ada authorized_keys di $src_home/.ssh. Tambahkan kunci publik Anda ke $dst_home/.ssh/authorized_keys secara manual."
    fi
  fi
}

create_database() {
  log "Menyiapkan database MySQL ${DB_NAME}"
  systemctl enable --now mysql
  local password=""
  if [ -f "$CRED_FILE" ]; then
    # shellcheck disable=SC1090
    password="$(. "$CRED_FILE"; printf '%s' "${DB_PASSWORD:-}")"
  fi
  if [ -z "$password" ]; then
    password="$(openssl rand -base64 36 | tr -dc 'A-Za-z0-9' | head -c 28)"
    umask 077
    printf 'DB_NAME=%s\nDB_USER=%s\nDB_PASSWORD=%s\n' "$DB_NAME" "$DB_USER" "$password" > "$CRED_FILE"
    chmod 600 "$CRED_FILE"
  fi
  mysql <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${password}';
GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';
FLUSH PRIVILEGES;
SQL
}

install_configs() {
  log "Memasang konfigurasi PHP-FPM, Nginx, Supervisor, systemd, cron, dan sudoers"
  local tmp
  tmp="$(mktemp -d)"
  render_configs "$tmp"

  install -m 644 "$tmp/php-fpm-satudata.conf" "/etc/php/${PHP_VERSION}/fpm/pool.d/satudata.conf"
  "php-fpm${PHP_VERSION}" -t
  systemctl reload "php${PHP_VERSION}-fpm" || systemctl restart "php${PHP_VERSION}-fpm"

  install -m 644 "$tmp/nginx-satudata.conf" /etc/nginx/sites-available/satudata
  ln -sf /etc/nginx/sites-available/satudata /etc/nginx/sites-enabled/satudata
  rm -f /etc/nginx/sites-enabled/default
  nginx -t
  systemctl reload nginx

  install -m 644 "$tmp/supervisor-satudata-worker.conf" /etc/supervisor/conf.d/satudata-worker.conf
  systemctl enable --now supervisor
  supervisorctl reread >/dev/null
  supervisorctl update >/dev/null

  install -m 644 "$tmp/satudata-blockchain.service" /etc/systemd/system/satudata-blockchain.service
  systemctl daemon-reload
  # Aktif saat boot; baru benar-benar jalan setelah blockchain/.env ada (ConditionPathExists).
  systemctl enable satudata-blockchain >/dev/null 2>&1 || true

  install -m 755 "$tmp/satudata-backup" /usr/local/bin/satudata-backup
  install -m 644 "$tmp/cron-satudata" /etc/cron.d/satudata

  visudo -cf "$tmp/sudoers-satudata" >/dev/null || die "Berkas sudoers tidak valid."
  install -m 440 "$tmp/sudoers-satudata" /etc/sudoers.d/satudata-deploy
  rm -rf "$tmp"
}

setup_firewall() {
  if [ "$ENABLE_UFW" = "yes" ]; then
    log "Mengaktifkan firewall (SSH ${SSH_PORT}, 80, 443)"
    ufw allow "${SSH_PORT}/tcp"
    ufw allow 80/tcp
    ufw allow 443/tcp
    ufw --force enable
  else
    warn "Firewall belum diaktifkan. Setelah memastikan SSH aman: ENABLE_UFW=yes SSH_PORT=${SSH_PORT} bash server-setup.sh"
  fi
}

setup_https() {
  if [ -n "$HTTPS_EMAIL" ] && [ "$DOMAIN" != "_" ]; then
    log "Meminta sertifikat HTTPS Let's Encrypt untuk ${DOMAIN}"
    certbot --nginx -d "$DOMAIN" --non-interactive --agree-tos -m "$HTTPS_EMAIL" --redirect \
      || warn "Sertifikat gagal. Pastikan DNS ${DOMAIN} mengarah ke server ini dan port 80 terbuka, lalu jalankan: certbot --nginx -d ${DOMAIN}"
  else
    warn "HTTPS belum dipasang. Kamera halaman /ar membutuhkan HTTPS: sudo certbot --nginx -d ${DOMAIN}"
  fi
}

main() {
  validate
  if [ -n "$RENDER_ONLY" ]; then
    render_configs "$RENDER_ONLY"
    echo "Konfigurasi ditulis ke $RENDER_ONLY"
    exit 0
  fi

  [ "$(id -u)" -eq 0 ] || die "Jalankan sebagai root atau dengan sudo."
  # shellcheck disable=SC1091
  . /etc/os-release
  [ "${ID:-}" = "ubuntu" ] || die "Skrip ini untuk Ubuntu (terdeteksi: ${ID:-tidak diketahui}). Lihat docs/deployment.md untuk padanan di distro lain."

  install_packages
  create_user_and_dirs
  create_database
  install_configs
  setup_firewall
  setup_https

  cat <<DONE

Selesai. Langkah berikutnya (dari laptop Anda):
  1. Salin deploy/deploy.env.example menjadi deploy/deploy.env, isi SSH_HOST dan SSH_USER=${APP_USER}.
  2. Jalankan: ./deploy/deploy.sh   (deploy pertama akan membuat .env di server lalu berhenti)
  3. Isi .env di server:  ssh ${APP_USER}@SERVER 'nano ${APP_DIR}/.env'
     Kata sandi database ada di ${CRED_FILE} (hanya bisa dibaca root): sudo cat ${CRED_FILE}
  4. Jalankan ./deploy/deploy.sh lagi.
DONE
}

main "$@"
