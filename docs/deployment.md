# Deploy Satu Data Sulteng lewat SSH (tanpa kontainer)

Semua bagian dipasang langsung di server (native): Nginx, PHP-FPM 8.4, MySQL, Supervisor, dan Node.js untuk layanan
blockchain. Tidak butuh Docker atau Podman.

## Prasyarat

- Server **Ubuntu 22.04 atau 24.04** dengan akses `sudo` (atau root) lewat SSH. Distro lain: ikuti `deploy/server-setup.sh`
  sebagai daftar langkah dan sesuaikan nama paketnya.
- Untuk HTTPS dari Let's Encrypt: nama domain yang sudah diarahkan ke IP server, dan port 80/443 terbuka dari internet.
  Tanpa domain, pakai Cloudflare Tunnel (lihat `docs/ar.md`).
- Di laptop: `ssh`, `bash`, dan sebaiknya `rsync` (Linux, macOS, WSL, atau Git Bash di Windows; tanpa rsync, skrip memakai `tar`).

## 1. Kunci SSH

```bash
ssh-keygen -t ed25519 -C "satudata-deploy"        # tekan Enter; beri frasa sandi bila perlu
ssh-copy-id -i ~/.ssh/id_ed25519.pub admin@IP-SERVER   # admin = user sudo yang sudah ada di server
ssh admin@IP-SERVER                                # pastikan masuk tanpa kata sandi akun
```

Opsional, agar cukup mengetik `ssh satudata`: tambahkan di `~/.ssh/config`

```
Host satudata
    HostName IP-SERVER
    User deploy
    IdentityFile ~/.ssh/id_ed25519
```

Di Windows PowerShell, `ssh-keygen` dan `ssh` sudah bawaan; `ssh-copy-id` tidak ada, salin isi `id_ed25519.pub` ke
`~/.ssh/authorized_keys` di server.

## 2. Menyiapkan server (sekali saja)

```bash
scp deploy/server-setup.sh admin@IP-SERVER:~
ssh -t admin@IP-SERVER 'sudo DOMAIN=satudata.contoh.go.id HTTPS_EMAIL=anda@contoh.go.id bash server-setup.sh'
```

Skrip ini memasang paket, membuat user `deploy`, folder `/var/www/satudata`, database MySQL (kata sandi acak di
`/root/satudata-credentials.txt`), pool PHP-FPM terpisah, situs Nginx, worker antrean (Supervisor), unit systemd untuk
layanan blockchain, cron scheduler dan cadangan database harian (14 hari di `/var/backups/satudata`), serta izin `sudo`
terbatas untuk deploy. Kunci SSH Anda disalin ke user `deploy`. Aman dijalankan ulang.

Opsi (variabel): `APP_DIR`, `APP_USER`, `PHP_VERSION`, `DB_NAME`, `DB_USER`, `SSH_PORT`, `ENABLE_UFW=yes` (firewall),
`COPY_SSH_KEYS=no`. Daftar lengkap ada di komentar awal skrip. Tanpa domain, pakai `DOMAIN=_`.

## 3. Deploy pertama

```bash
cp deploy/deploy.env.example deploy/deploy.env     # isi SSH_HOST dan SSH_USER=deploy
./deploy/deploy.sh --dry-run --skip-build          # lihat dulu apa yang akan diunggah
./deploy/deploy.sh                                 # deploy pertama: membuat .env di server lalu berhenti
ssh deploy@IP-SERVER 'nano /var/www/satudata/.env' # ganti semua nilai GANTI (kata sandi DB: sudo cat /root/satudata-credentials.txt)
./deploy/deploy.sh                                 # deploy lagi: migrasi, cache, worker, dw:load
```

Setiap deploy: membangun aset front-end di laptop, mengunggah kode (tanpa `.env`, `storage/`, `vendor/`, `tests/`),
`composer install --no-dev`, mode maintenance, `migrate --force`, cache config/route/view, restart worker dan PHP-FPM,
lalu `php artisan dw:load`. Opsi: `--skip-build`, `--no-dw`, `--skip-blockchain`.

`APP_URL` di `.env` server **harus berawalan `https://`**. Aplikasi memaksa skema https dari nilai itu, sehingga alamat aset
dan data halaman AR tidak diblokir sebagai mixed content.

## 4. Layanan blockchain

`blockchain/.env` sengaja tidak ikut terunggah (berisi `PRIVATE_KEY`). Buat langsung di server:

```bash
ssh deploy@IP-SERVER
cd /var/www/satudata/blockchain && npm ci --omit=dev
# isi .env mengikuti blockchain/.env.sepolia.example (RPC_URL, PRIVATE_KEY, SERVICE_TOKEN, CONTRACT_ADDRESS), lalu:
chmod 600 .env
sudo systemctl restart satudata-blockchain && sudo systemctl status satudata-blockchain
```

Lalu di `/var/www/satudata/.env` set `BLOCKCHAIN_ENABLED=true`, `BLOCKCHAIN_SERVICE_TOKEN` (sama dengan `SERVICE_TOKEN`),
dan `BLOCKCHAIN_EXPLORER_TX_URL`; jalankan `./deploy/deploy.sh` lagi. Layanan hanya mendengarkan `127.0.0.1`, jangan buka
portnya di firewall. Kontrak di Sepolia dibuat dengan `npm run deploy:sepolia` (dari laptop atau server).

## 5. HTTPS

Dengan `HTTPS_EMAIL` pada langkah 2, sertifikat dipasang otomatis. Jika DNS belum siap: `sudo certbot --nginx -d DOMAIN`.
Perpanjangan berjalan otomatis. Halaman `/ar` butuh HTTPS karena kamera.

## 6. Sehari-hari

| Keperluan | Perintah |
|---|---|
| Rilis kode baru | `./deploy/deploy.sh` |
| Log aplikasi | `ssh deploy@SERVER 'tail -f /var/www/satudata/storage/logs/laravel-*.log'` |
| Log worker | `sudo tail -f /var/log/satudata-worker.log` |
| Status worker / blockchain | `sudo supervisorctl status` / `sudo systemctl status satudata-blockchain` |
| Muat ulang warehouse manual | `ssh deploy@SERVER 'cd /var/www/satudata && php8.4 artisan dw:load'` |
| Kembali ke versi lama | checkout versi lama di laptop, lalu `./deploy/deploy.sh` (migrasi tidak otomatis mundur; pulihkan database dari cadangan bila perlu) |
| Pulihkan database | `gunzip -c /var/backups/satudata/satudata-TANGGAL.sql.gz \| mysql satudata` |

## 7. Mengamankan SSH

Lakukan setelah login dengan kunci terbukti berhasil, dan **jangan menutup sesi lama sebelum mencoba sesi baru**.

```bash
sudo nano /etc/ssh/sshd_config.d/99-hardening.conf
#   PasswordAuthentication no
#   PermitRootLogin no
sudo sshd -t && sudo systemctl reload ssh
# di terminal lain, uji: ssh deploy@IP-SERVER
sudo apt install -y fail2ban          # opsional: blokir percobaan masuk berulang
ENABLE_UFW=yes bash server-setup.sh   # firewall: hanya SSH, 80, 443
```

## 8. Catatan keamanan aplikasi (selesaikan sebelum dibuka untuk umum)

1. **Kolom `users.password_visible`** menyimpan kata sandi pengguna dalam bentuk yang bisa dibalik dan menampilkannya di
   halaman admin pengguna. Hentikan penyimpanannya dan hapus kolomnya.
2. **Seeder** `DatabaseSeeder` membuat akun dengan kata sandi bawaan. Jangan menjalankannya di produksi, atau ganti kata sandinya.
3. **Login** belum dibatasi percobaannya; tambahkan `throttle` pada rute login.
4. `PRIVATE_KEY` di `blockchain/.env`: ganti bila berkas zip proyek pernah dibagikan.

## 9. Masalah umum

| Gejala | Penyebab dan solusi |
|---|---|
| `Tidak bisa masuk lewat SSH` | Periksa `SSH_HOST`, `SSH_USER`, `SSH_PORT`, dan kunci; coba `ssh -v` |
| `php8.4 tidak ada di server` | `server-setup.sh` belum dijalankan atau gagal di langkah PPA |
| 502 Bad Gateway | Soket PHP-FPM tidak ada: `sudo systemctl status php8.4-fpm` dan `sudo php-fpm8.4 -t` |
| Halaman tanpa gaya | `public/build` belum ada: jalankan deploy tanpa `--skip-build` |
| 500 setelah deploy | Lihat `storage/logs`; pastikan `.env` lengkap dan `php artisan migrate:status` normal |
| Peta AR atau skrip tidak termuat lewat HTTPS | `APP_URL` bukan https, atau CSP memblokir; periksa konsol browser |
| Pencatatan blockchain tidak jalan | Worker mati (`supervisorctl status`) atau layanan blockchain belum aktif |

## 10. Status pengujian

Diuji: `deploy.sh` end-to-end lewat SSH ke server lokal (unggah dengan rsync dan jalur cadangan `tar`, `.env` tidak
tertimpa, migrasi, `dw:load`, mode maintenance, pengecualian berkas), konfigurasi Nginx (`nginx -t`), PHP-FPM, Supervisor,
sudoers, dan `shellcheck` untuk kedua skrip.

Belum diuji pada server nyata: `server-setup.sh` (apt, PPA, certbot, MySQL, systemd), `composer install` sungguhan, dan
layanan blockchain di bawah systemd. Jalankan pertama kali di server percobaan sebelum dipakai di produksi.
