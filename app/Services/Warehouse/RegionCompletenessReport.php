<?php

namespace App\Services\Warehouse;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Query OLAP atas warehouse: kelengkapan data tiap indikator per kabupaten/kota pada satu tahun data
 * (fakta nilai indikator x dimensi wilayah x indikator x waktu).
 *
 * Yang dihitung hanya kabupaten/kota; baris tingkat provinsi tidak dianggap sebagai wilayah terisi.
 * Indikator yang pernah punya data (tahun mana pun) ditampilkan; bila pada tahun terpilih belum ada
 * satu pun wilayah terisi, barisnya muncul dengan 0 wilayah sehingga celah datanya terlihat.
 */
class RegionCompletenessReport
{
    public const HEADERS = [
        'Tahun', 'Nama Data', 'Kategori', 'OPD Penanggung Jawab', 'Tingkat Akses',
        'Wilayah Terisi', 'Kelengkapan (%)', 'Wilayah Belum Terisi',
    ];

    private const ACCESS_LABELS = [
        'public' => 'Publik',
        'shared' => 'Dibagikan',
        'excluded' => 'Dikecualikan',
    ];

    /** @return list<int> tahun data yang punya nilai, terbaru lebih dulu */
    public function years(): array
    {
        if (! $this->warehouseExists()) {
            return [(int) now()->format('Y')];
        }

        $years = DB::table('dw_fact_nilai_indikator as f')
            ->join('dw_dim_waktu as w', 'w.id', '=', 'f.waktu_key')
            ->distinct()
            ->orderByDesc('w.tahun')
            ->pluck('w.tahun')
            ->map(fn (mixed $year): int => (int) $year)
            ->all();

        return $years === [] ? [(int) now()->format('Y')] : $years;
    }

    /**
     * @return array{rows: list<array<string, mixed>>, average: float|null, csv_rows: list<list<string>>}
     */
    public function forYear(int $year): array
    {
        if (! $this->warehouseExists()) {
            return ['rows' => [], 'average' => null, 'csv_rows' => []];
        }

        $regions = DB::table('dw_dim_wilayah')->where('tingkat', '<>', 'provinsi')->orderBy('nama')->pluck('nama')->all();

        if ($regions === []) {
            return ['rows' => [], 'average' => null, 'csv_rows' => []];
        }

        $filled = DB::table('dw_fact_nilai_indikator as f')
            ->join('dw_dim_waktu as w', 'w.id', '=', 'f.waktu_key')
            ->join('dw_dim_wilayah as wl', 'wl.id', '=', 'f.wilayah_key')
            ->where('w.tahun', $year)
            ->where('wl.tingkat', '<>', 'provinsi')
            ->select('f.indikator_key', 'wl.nama')
            ->distinct()
            ->get()
            ->groupBy('indikator_key')
            ->map(fn ($items): array => $items->pluck('nama')->all());

        $indicators = DB::table('dw_dim_indikator as i')
            ->leftJoin('dw_dim_kategori as k', 'k.id', '=', 'i.kategori_key')
            ->leftJoin('dw_dim_opd as o', 'o.id', '=', 'i.opd_key')
            ->whereIn('i.id', fn ($query) => $query->select('indikator_key')->from('dw_fact_nilai_indikator'))
            ->orderBy('i.nama')
            ->get(['i.id', 'i.nama', 'i.akses', 'k.nama as kategori', 'o.nama as opd']);

        $rows = [];
        foreach ($indicators as $indicator) {
            $present = $filled->get($indicator->id, []);
            $missing = array_values(array_diff($regions, $present));

            $rows[] = [
                'indikator' => (string) $indicator->nama,
                'kategori' => $indicator->kategori,
                'opd' => $indicator->opd,
                'akses' => (string) $indicator->akses,
                'terisi' => count($regions) - count($missing),
                'total' => count($regions),
                'kelengkapan' => round((count($regions) - count($missing)) / count($regions) * 100, 1),
                'belum_terisi' => $missing,
            ];
        }

        $average = $rows === [] ? null : round(array_sum(array_column($rows, 'kelengkapan')) / count($rows), 1);

        $csvRows = array_map(fn (array $row): array => [
            (string) $year,
            $row['indikator'],
            $row['kategori'] ?? '-',
            $row['opd'] ?? '-',
            self::ACCESS_LABELS[$row['akses']] ?? $row['akses'],
            "{$row['terisi']} dari {$row['total']}",
            number_format($row['kelengkapan'], 1, ',', '.'),
            $row['belum_terisi'] === [] ? '-' : implode('; ', $row['belum_terisi']),
        ], $rows);

        if ($average !== null) {
            $csvRows[] = [(string) $year, 'Rata-rata semua data', '-', '-', '-', '-', number_format($average, 1, ',', '.'), '-'];
        }

        return ['rows' => $rows, 'average' => $average, 'csv_rows' => $csvRows];
    }

    private function warehouseExists(): bool
    {
        return Schema::hasTable('dw_fact_nilai_indikator') && Schema::hasTable('dw_dim_wilayah') && Schema::hasTable('dw_dim_waktu');
    }
}
