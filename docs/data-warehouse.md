# Data Warehouse Satu Data Sulawesi Tengah

Lapisan analitik di atas database operasional portal. Database operasional tetap dipakai untuk input, review,
dan publikasi; warehouse (tabel berawalan `dw_`) dipakai untuk laporan dan analisis lintas wilayah, OPD, dan tahun.

## 1. Sumber data

| Tabel operasional | Dipakai untuk |
|---|---|
| `statistical_submissions` (`table_data` JSON, `metadata`) | Nilai indikator per wilayah dan periode |
| `collection_tasks`, `collection_periods` | Pengumpulan data: batas waktu, status, keterlambatan |
| `data_masters`, `categories`, `organizations` | Dimensi indikator, kategori, OPD |
| `blockchain_anchors` | Bukti integritas (hash data, hash transaksi, nomor blok) |
| `App\Support\SultengRegions` | Dimensi wilayah (provinsi + 13 kabupaten/kota, kode Kemendagri) |

## 2. Skema (star schema)

```mermaid
erDiagram
    dw_dim_wilayah ||--o{ dw_fact_nilai_indikator : wilayah_key
    dw_dim_indikator ||--o{ dw_fact_nilai_indikator : indikator_key
    dw_dim_opd ||--o{ dw_fact_nilai_indikator : opd_key
    dw_dim_kategori ||--o{ dw_fact_nilai_indikator : kategori_key
    dw_dim_waktu ||--o{ dw_fact_nilai_indikator : waktu_key
    dw_dim_opd ||--o{ dw_fact_pengumpulan : opd_key
    dw_dim_indikator ||--o{ dw_fact_pengumpulan : indikator_key
    dw_dim_kategori ||--o{ dw_fact_pengumpulan : kategori_key
    dw_dim_waktu ||--o{ dw_fact_pengumpulan : waktu_key
    dw_etl_runs ||--o{ dw_rejected_rows : etl_run_id
```

**Tabel fakta**

- `dw_fact_nilai_indikator`: satu baris per *submission x wilayah x periode*. Ukuran: `nilai`. Atribut tambahan
  `akses` (public/shared/excluded; dimensi degenerate) serta `data_hash`, `tx_hash`, `block_number` untuk rekonsiliasi blockchain.
- `dw_fact_pengumpulan`: satu baris per tugas pengumpulan. Ukuran: `diserahkan`, `tepat_waktu`, `terlambat`,
  `jumlah_revisi`, `lama_review_hari`, `dipublikasikan`, `tercatat_blockchain`. Tahun = tahun batas waktu periode (`ends_on`).

**Dimensi:** `dw_dim_wilayah`, `dw_dim_opd`, `dw_dim_kategori`, `dw_dim_indikator`, `dw_dim_waktu`.
**Kendali kualitas:** `dw_etl_runs` (riwayat proses) dan `dw_rejected_rows` (baris ditolak beserta alasan).

## 3. ETL (`php artisan dw:load`)

1. **Extract**: tugas pengumpulan, submission berstatus *disetujui* pada data induk bertipe `indicator_table`.
2. **Transform** (`IndicatorTableFlattener`): `table_data` JSON diratakan menjadi baris (wilayah, periode, tahun, nilai).
   - Format dikenali: grid (`columns` + `rows`, kolom Wilayah/Daerah atau `region_mapping`) dan `values` (satu nilai per wilayah).
   - Nama wilayah dinormalkan lewat `SultengRegions::canonicalize` (mis. "Kab. Poso" menjadi "Kabupaten Poso").
   - Angka dibaca dalam format Indonesia (`1.234,5`) maupun Inggris (`1,234.5`). Catatan: `1.234` dibaca sebagai 1234.
3. **Load**: dimensi di-upsert, fakta pengumpulan di-upsert per `task_id`, fakta nilai diganti per submission dalam satu
   transaksi. Proses aman dijalankan berulang (idempotent). Fakta milik submission yang tidak lagi disetujui ikut dibuang.

Aturan penolakan (masuk `dw_rejected_rows`): wilayah kosong atau tidak dikenal, nilai bukan angka, duplikat wilayah/periode,
format `table_data` tidak dikenali.

**Kapan ETL berjalan**

- Terjadwal: setiap hari pukul 01:30 (`routes/console.php`, butuh `php artisan schedule:run` di cron).
- Setelah admin menyetujui, meminta revisi, atau mengubah publikasi data (job `LoadWarehouse` di antrean; butuh queue worker).
  Kegagalan ETL tidak menggagalkan alur review.
- Manual: `php artisan dw:load` (opsi `--fresh` untuk mengosongkan fakta lebih dulu).

## 4. Laporan di Pusat Laporan yang bersumber dari warehouse

Menu **Laporan > Cetak Laporan**. Tiga dari empat kartu membaca warehouse (bukan tabel operasional), semuanya dengan
pilihan tahun serta ekspor PDF/CSV. Laporan Pengguna tetap membaca tabel operasional. Daftar permohonan rekomendasi
tetap tersedia di menu Rekomendasi.

### 4a. Laporan Kinerja OPD
Per OPD untuk satu tahun (tahun batas waktu pengumpulan), peringkat, dan baris roll-up provinsi.

```
Kelengkapan (%)     = diserahkan / total tugas x 100
Ketepatan Waktu (%) = tepat waktu / total tugas x 100
Skor revisi         = max(0, 100 - rata-rata revisi x 25)
Skor Kinerja        = 0,5 x ketepatan + 0,3 x kelengkapan + 0,2 x skor revisi
```

Tugas yang belum dikirim dan sudah lewat batas waktu dihitung *terlambat*. Bobot dan penalti ada sebagai konstanta di
`App\Services\Warehouse\OpdPerformanceReport`.

### 4b. Laporan Sumber Data (kelengkapan per wilayah)
Per indikator untuk satu tahun data (`App\Services\Warehouse\RegionCompletenessReport`): berapa dari 13 kabupaten/kota
yang punya nilai, persentase kelengkapan, dan daftar wilayah yang belum terisi. Baris tingkat provinsi tidak dihitung
sebagai wilayah terisi. Indikator yang pernah punya data ditampilkan; bila pada tahun terpilih belum ada wilayah terisi,
barisnya muncul dengan 0 wilayah agar celah datanya terlihat. Baris terakhir memuat rata-rata kelengkapan seluruh data.

### 4c. Laporan Tren Indikator
Per indikator dan kabupaten/kota untuk satu tahun data (`App\Services\Warehouse\IndicatorTrendReport`): nilai tahun
itu dibandingkan dengan tahun terdekat sebelumnya yang punya data (selisih, perubahan %, arah Naik/Turun/Tetap), serta
peringkat antarwilayah dengan penanda Tertinggi dan Terendah. Tabel yang berisi beberapa kolom ukuran per tahun
(mis. Laki-laki dan Perempuan) dipisah menjadi deret sendiri lewat kolom "Ukuran". Baris provinsi tidak diikutkan dalam
peringkat. Nilai tanpa pembanding tampil dengan tanda "-".

## 5. Contoh query OLAP

```sql
-- Roll-up: total per provinsi per tahun (hanya untuk indikator yang bersifat jumlah, bukan persentase/rasio)
SELECT t.tahun, i.nama AS indikator, SUM(f.nilai) AS total_provinsi
FROM dw_fact_nilai_indikator f
JOIN dw_dim_waktu t ON t.id = f.waktu_key
JOIN dw_dim_indikator i ON i.id = f.indikator_key
JOIN dw_dim_wilayah w ON w.id = f.wilayah_key
WHERE w.tingkat <> 'provinsi'
GROUP BY t.tahun, i.nama
ORDER BY t.tahun, i.nama;
```

```sql
-- Drill-down: nilai per kabupaten/kota untuk satu indikator dan tahun
SELECT w.nama AS wilayah, f.periode, f.nilai
FROM dw_fact_nilai_indikator f
JOIN dw_dim_waktu t ON t.id = f.waktu_key
JOIN dw_dim_indikator i ON i.id = f.indikator_key
JOIN dw_dim_wilayah w ON w.id = f.wilayah_key
WHERE i.nama = 'Jumlah Penduduk' AND t.tahun = 2023 AND w.tingkat <> 'provinsi'
ORDER BY f.nilai DESC;
```

```sql
-- Peringkat OPD berdasarkan ketepatan waktu per tahun
SELECT t.tahun, o.nama AS opd, COUNT(*) AS total_tugas, SUM(p.tepat_waktu) AS tepat_waktu,
       ROUND(100.0 * SUM(p.tepat_waktu) / COUNT(*), 1) AS ketepatan_persen
FROM dw_fact_pengumpulan p
JOIN dw_dim_opd o ON o.id = p.opd_key
JOIN dw_dim_waktu t ON t.id = p.waktu_key
GROUP BY t.tahun, o.nama
ORDER BY t.tahun, ketepatan_persen DESC;
```

## 6. Kualitas dan integritas data

```sql
-- Alasan penolakan terbanyak
SELECT r.alasan, COUNT(*) AS jumlah
FROM dw_rejected_rows r
GROUP BY r.alasan
ORDER BY jumlah DESC;
```

```sql
-- Rekonsiliasi blockchain: data publik di warehouse yang belum punya bukti transaksi
SELECT i.nama AS indikator, COUNT(DISTINCT f.submission_id) AS submission_tanpa_bukti
FROM dw_fact_nilai_indikator f
JOIN dw_dim_indikator i ON i.id = f.indikator_key
WHERE f.akses = 'public' AND f.tx_hash IS NULL
GROUP BY i.nama;
```

- Riwayat setiap proses: tabel `dw_etl_runs` (pemicu, status, jumlah diekstrak/dimuat/ditolak, pesan error).
- Hash data, hash transaksi, dan nomor blok disalin ke fakta, sehingga nilai di warehouse bisa dicocokkan dengan
  catatan di blockchain (halaman verifikasi keaslian dataset) dan explorer.

## 7. Menjalankan

```bash
php artisan migrate
php artisan dw:load
php artisan test --filter=WarehouseTest
```
