@echo off
rem Menjalankan server Laravel dan Cloudflare Tunnel sekaligus untuk menguji halaman /ar di HP.
rem Alamat https://....trycloudflare.com muncul di jendela "Tunnel"; buka alamat itu + /ar di HP.
cd /d "%~dp0\.."
start "Laravel" cmd /k php artisan serve --port=8000
start "Tunnel" cmd /k cloudflared tunnel --protocol http2 --edge-ip-version 4 --url http://localhost:8000
echo.
echo Dua jendela baru terbuka: "Laravel" dan "Tunnel".
echo Salin alamat https://....trycloudflare.com dari jendela "Tunnel", lalu buka alamat itu + /ar di HP.
echo Tutup kedua jendela itu setelah selesai menguji.
pause
