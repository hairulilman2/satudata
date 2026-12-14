# Peta AR Satu Data Sulawesi Tengah (prototipe)

Pindai gambar penanda satu kali untuk menampilkan peta 3D Sulawesi Tengah sebagai overlay kamera. Setelah dikenali,
peta tetap tampil tanpa perlu memindai ulang. Setiap kabupaten/kota memiliki warna dan label sendiri; sentuh wilayah
untuk melihat kartu dataset terbit di sisi peta. Ketebalan wilayah mengikuti nilai indikator warehouse.

## Cara mencoba

1. Jalankan `php artisan migrate`. Untuk menampilkan tinggi wilayah berdasarkan nilai indikator, muat data warehouse dengan `php artisan dw:load`.
2. Buka `/ar` di HP. **Kamera hanya jalan lewat HTTPS** (atau `localhost`). Untuk uji lokal dari HP, pakai tunnel HTTPS
   (mis. Cloudflare Tunnel atau ngrok) atau deploy ke server ber-HTTPS.
3. Izinkan akses kamera saat diminta. Arahkan kamera ke [gambar penanda](../public/ar-assets/peta-target.png), misalnya gambar yang dibuka pada perangkat lain atau hasil cetak.
4. Setelah penanda dikenali, peta tetap tampil meskipun gambar penanda tidak lagi terlihat. Sentuh kabupaten/kota untuk membuka kartu dataset di samping peta.
5. Tekan **Tampilkan grafik** untuk mengganti peta dengan objek grafik 3D AR. Pilih **Batang 3D** atau **Donat 3D**; grafik dirender di dalam adegan kamera, bukan sebagai grafik 2D halaman. Tekan **Kembali ke peta** untuk kembali ke peta dan kartu wilayah.
6. Cubit dua jari untuk zoom, geser satu jari untuk memutar, atau gunakan tombol kontrol di sisi kanan. Di desktop, seret peta untuk memutar dan gunakan roda tetikus untuk zoom.

Peta tampil sebagai overlay di kamera, bukan ditempel ke permukaan dunia nyata. Pemindaian gambar hanya menjadi pemicu
awal untuk menampilkan peta; peta tidak dikunci pada posisi benda nyata dan tidak membutuhkan deteksi permukaan WebXR.

## Menguji tanpa deploy (lewat port)

Kamera hanya boleh dipakai di alamat yang dianggap aman oleh browser: HTTPS atau `localhost`. Jalankan dulu
`php artisan serve --host=0.0.0.0 --port=8000`, lalu pilih salah satu:

| Cara | Alamat yang dibuka | Catatan |
|---|---|---|
| Webcam laptop | `http://localhost:8000/ar` di laptop | Izinkan kamera dan arahkan ke gambar penanda di layar lain |
| HP Android lewat kabel USB | `http://localhost:8000/ar` di Chrome HP | Aktifkan USB debugging, buka `chrome://inspect/#devices` di Chrome laptop, centang Enable port forwarding, tambah aturan `8000` ke `localhost:8000` |
| HP lewat Wi-Fi | `http://IP-LAPTOP:8000/ar` | Kamera diblokir karena bukan alamat aman. Hanya Android Chrome: tambahkan alamat itu di `chrome://flags/#unsafely-treat-insecure-origin-as-secure`, aktifkan, lalu mulai ulang Chrome. Tidak bisa di iPhone |
| HP mana pun lewat tunnel HTTPS | `https://xxxx.trycloudflare.com/ar` | `cloudflared tunnel --url http://localhost:8000`. Buka gambar penanda di layar lain atau cetak untuk dipindai |

Dengan Cloudflare Tunnel, `APP_URL` tidak perlu diubah: aplikasi mengenali permintaan HTTPS dari header `X-Forwarded-Proto`.
Biarkan `APP_URL=http://localhost:8000` (atau nilai biasa). Jalankan `deploy/ar-test.bat` (Windows) untuk membuka server
dan tunnel sekaligus; alamat `https://....trycloudflare.com` berganti setiap tunnel dimulai, cukup salin ke HP dan tambahkan `/ar`.

Firewall laptop harus mengizinkan port 8000 untuk cara Wi-Fi, dan HP serta laptop harus satu jaringan. Halaman memuat A-Frame
dari jsDelivr, jadi perangkat yang membuka halaman butuh internet.

Jika halaman terbuka tetapi kamera atau peta tidak muncul, buka konsol browser (Chrome: `chrome://inspect` atau menu
Developer Tools) dan cari pesan "Refused to ...". Header halaman `/ar` diatur di `app/Http/Middleware/SecurityHeaders.php`.

## Alur (untuk storyboard)

| Bingkai | Layar | Aksi pengguna |
|---|---|---|
| 1 | Kamera aktif dan meminta penanda dipindai | Mengizinkan kamera |
| 2 | Penanda dikenali; peta 3D tetap tampil | Memindai gambar satu kali |
| 3 | Kartu dataset muncul di sisi peta | Menyentuh kabupaten/kota |
| 4 | Peta diganti dengan grafik batang atau donat 3D AR | Menekan "Tampilkan grafik" dan memilih jenis grafik |
| 5 | Peta dan kartu wilayah tampil kembali | Menekan "Kembali ke peta" |

## Komponen

| Bagian | File |
|---|---|
| Halaman AR | `resources/views/ar/index.blade.php`, `public/ar-assets/ar.js` |
| Geometri dan posisi peta | `public/ar-assets/peta-geo.js`, `public/ar-assets/peta-layout.json` |
| Data (JSON) | `GET /ar/peta?indikator=&tahun=`, `GET /ar/wilayah/{kode}?tahun=`, dan `GET /ar/dataset/{id}`; endpoint dataset mengirim titik grafik dari katalog dataset terbit |
| Pustaka | A-Frame 1.5.0, dimuat dari jsDelivr dengan versi dipatok |

Warna membedakan tiap kabupaten/kota; ketebalan peta mengikuti nilai indikator. Jika warehouse belum berisi data,
wilayah tetap tampil berwarna dengan ketebalan dasar.
Endpoint dibatasi 60 permintaan per menit per alamat IP.

## Mode kamera

MindAR mengenali `public/ar-assets/peta-target.png` melalui `public/ar-assets/peta-target.mind`. Setelah dikenali,
entitas peta dipindahkan dari target ke kamera dan komponen target dilepas, sehingga peta tetap terlihat walau penanda
keluar dari kamera. Kamera tetap aktif. Jika ingin menempelkan peta pada lantai atau meja, fitur tersebut memerlukan
WebXR hit-test serta perangkat dan browser yang mendukungnya.

## Rencana uji kegunaan

Peserta 5-8 orang (operator OPD atau mahasiswa), satu HP per orang, tanpa penjelasan sebelumnya.

| Tugas | Ukuran keberhasilan |
|---|---|
| T1. Pindai penanda sekali dan buka peta 3D | Berhasil tanpa bantuan, waktu (detik) |
| T2. Temukan kabupaten dengan nilai tertinggi untuk indikator yang tampil | Benar atau salah |
| T3. Buka kartu dataset wilayah dan ikuti tautannya | Berhasil atau tidak |

Setelah tugas, isi kuesioner SUS (10 pernyataan, skala 1-5). Catat juga kendala kamera, keterbacaan label, dan sentuhan.

## Batasan prototipe

- Pelacakan gambar untuk pemicu awal bergantung pada cahaya dan kualitas cetak; uji di HP penguji sebelum demo.
- Kartu menampilkan dataset terbit yang dipetakan ke wilayah. Nilai untuk tinggi peta bergantung pada data yang sudah dimuat ke warehouse.
- Peta memakai indikator default dari warehouse; API tetap menerima parameter indikator dan tahun.
