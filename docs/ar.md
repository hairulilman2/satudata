# Peta AR Satu Data Sulawesi Tengah (prototipe)

Arahkan kamera HP ke gambar peta Sulawesi Tengah. Peta 3D muncul di atas gambar, tinggi tiap kabupaten/kota mengikuti
nilai indikator. Sentuh satu wilayah untuk melihat dataset publiknya (nilai, perubahan dari tahun sebelumnya, status
blockchain, dan tautan ke halaman dataset).

## Cara mencoba

1. `php artisan migrate && php artisan dw:load` (data diambil dari warehouse).
2. Buka `/ar` di HP. **Kamera hanya jalan lewat HTTPS** (atau `localhost`). Untuk uji lokal dari HP, pakai tunnel HTTPS
   (mis. Cloudflare Tunnel atau ngrok) atau deploy ke server ber-HTTPS.
3. Izinkan akses kamera, lalu arahkan ke gambar `public/ar-assets/penanda-sulteng.png`, baik dicetak maupun ditampilkan di layar
   laptop. Cetak minimal seukuran A5 dan hindari pantulan cahaya.
4. Pilih indikator dan tahun di bagian atas, lalu sentuh kabupaten/kota.

## Alur (untuk storyboard)

| Bingkai | Layar | Aksi pengguna |
|---|---|---|
| 1 | Halaman `/ar` memuat kamera | Mengizinkan kamera |
| 2 | "Arahkan kamera ke gambar peta" | Mengarahkan HP ke penanda |
| 3 | Peta 3D berdiri di atas gambar, tiang berwarna menurut peringkat | Mengganti indikator atau tahun |
| 4 | Satu wilayah menyala, panel dataset muncul dari bawah | Menyentuh kabupaten/kota |
| 5 | Kartu dataset: nilai, tren, bukti blockchain | Menyentuh "Buka dataset" atau "Tutup" |

## Komponen

| Bagian | File |
|---|---|
| Halaman AR | `resources/views/ar/index.blade.php`, `public/ar-assets/ar.js` |
| Geometri peta 3D | `public/ar-assets/peta-geo.js` (GeoJSON `public/data/sulawesi-tengah-adm2.geojson` diproyeksikan ke koordinat penanda) |
| Penanda | `public/ar-assets/penanda-sulteng.png`, `public/ar-assets/targets.mind` (hasil kompilasi), `public/ar-assets/penanda.json` (letak peta pada gambar) |
| Data (JSON, hanya berakses publik) | `GET /ar/peta?indikator=&tahun=` dan `GET /ar/wilayah/{kode}?tahun=` (`App\Services\Warehouse\ArMapData`) |
| Pustaka | A-Frame 1.5.0 dan MindAR 1.2.5, dimuat dari jsDelivr dengan versi dipatok |

Warna: kuning = sepertiga teratas, hijau = sepertiga tengah, abu-abu = sepertiga terbawah, abu muda = tidak ada data.
Endpoint dibatasi 60 permintaan per menit per alamat IP.

## Mengganti gambar penanda

1. Ubah atau ganti `public/ar-assets/penanda-sulteng.png`. Skrip `python3 scripts/ar/buat-penanda.py` membuat ulang gambar
   dan `penanda.json`. Jika memakai gambar sendiri, `penanda.json` harus diubah agar sesuai letak peta pada gambar itu.
2. Kompilasi ulang `targets.mind`: buka `/ar-assets/kompilasi.html`, pilih gambar, lalu unduh `targets.mind` ke `public/ar-assets/`.
3. Gambar penanda yang baik: banyak detail dan tekstur, kontras tinggi, tanpa area polos yang luas. Siluet peta polos
   mudah "lepas" saat dilacak, sehingga gambar bawaan diberi bingkai dan motif.

## Rencana uji kegunaan

Peserta 5-8 orang (operator OPD atau mahasiswa), satu HP per orang, tanpa penjelasan sebelumnya.

| Tugas | Ukuran keberhasilan |
|---|---|
| T1. Munculkan peta 3D dari gambar penanda | Berhasil tanpa bantuan, waktu (detik) |
| T2. Temukan kabupaten dengan nilai tertinggi untuk "Jumlah Penduduk" | Benar atau salah |
| T3. Buka dataset publik Kabupaten Poso dan sebutkan perubahannya dari tahun sebelumnya | Benar atau salah |
| T4. Cari tahu apakah data tersebut terverifikasi blockchain | Benar atau salah |

Setelah tugas, isi kuesioner SUS (10 pernyataan, skala 1-5). Catat juga kendala pelacakan (cahaya, jarak, goyangan).

## Batasan prototipe

- Pelacakan gambar bergantung pada cahaya dan kualitas cetak; uji di HP penguji sebelum demo.
- Hanya dataset berakses publik yang tampil, dan hanya yang sudah dimuat ke warehouse.
- Satu indikator per tampilan; indikator yang punya beberapa ukuran memakai ukuran "Nilai" atau yang pertama menurut abjad.
