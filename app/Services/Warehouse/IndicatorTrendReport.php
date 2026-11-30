<?php

namespace App\Services\Warehouse;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Query OLAP atas warehouse: tren nilai indikator tiap kabupaten/kota dari tahun ke tahun.
 *
 * Untuk tahun terpilih, setiap deret (indikator x ukuran x wilayah) dibandingkan dengan tahun terdekat
 * sebelumnya yang punya nilai, lalu diberi peringkat antarwilayah. "Ukuran" adalah label periode tanpa
 * tahun (mis. "Laki-laki" dari "2022 - Laki-laki"); bila kosong dipakai "Nilai".
 * Baris tingkat provinsi tidak diikutkan agar peringkat hanya membandingkan kabupaten/kota.
 */
class IndicatorTrendReport
{
    public const HEADERS = [
        'Tahun', 'Nama Data', 'Ukuran', 'Wilayah', 'Nilai', 'Tahun Pembanding', 'Nilai Pembanding',
        'Selisih', 'Perubahan (%)', 'Tren', 'Peringkat', 'Keterangan',
    ];

    public function __construct(private readonly RegionCompletenessReport $completeness) {}

    /** @return list<int> */
    public function years(): array
    {
        return $this->completeness->years();
    }

    /**
     * @return array{rows: list<array<string, mixed>>, csv_rows: list<list<string>>}
     */
    public function forYear(int $year): array
    {
        if (! Schema::hasTable('dw_fact_nilai_indikator') || ! Schema::hasTable('dw_dim_waktu')) {
            return ['rows' => [], 'csv_rows' => []];
        }

        $facts = DB::table('dw_fact_nilai_indikator as f')
            ->join('dw_dim_waktu as w', 'w.id', '=', 'f.waktu_key')
            ->join('dw_dim_wilayah as wl', 'wl.id', '=', 'f.wilayah_key')
            ->join('dw_dim_indikator as i', 'i.id', '=', 'f.indikator_key')
            ->where('w.tahun', '<=', $year)
            ->where('wl.tingkat', '<>', 'provinsi')
            ->orderBy('f.id')
            ->get(['f.indikator_key', 'i.nama as indikator', 'f.periode', 'wl.nama as wilayah', 'w.tahun', 'f.nilai']);

        // Kelompokkan: indikator x ukuran -> wilayah -> tahun -> nilai (baris terakhir menang bila ganda).
        $groups = [];
        foreach ($facts as $fact) {
            $measure = self::measureOf((string) $fact->periode);
            $key = $fact->indikator_key.'|'.$measure;
            $groups[$key]['indikator'] = (string) $fact->indikator;
            $groups[$key]['ukuran'] = $measure;
            $groups[$key]['wilayah'][(string) $fact->wilayah][(int) $fact->tahun] = (float) $fact->nilai;
        }

        $rows = [];
        foreach ($groups as $group) {
            $current = [];
            foreach ($group['wilayah'] as $region => $values) {
                if (isset($values[$year])) {
                    $current[$region] = $values[$year];
                }
            }

            if ($current === []) {
                continue;
            }

            uksort($current, fn (string $a, string $b): int => [-$current[$a], $a] <=> [-$current[$b], $b]);

            $count = count($current);
            $rank = 0;
            foreach ($current as $region => $value) {
                $rank++;
                $earlier = array_filter(
                    $group['wilayah'][$region],
                    fn (int $tahun): bool => $tahun < $year,
                    ARRAY_FILTER_USE_KEY,
                );
                $compareYear = $earlier === [] ? null : max(array_keys($earlier));
                $compareValue = $compareYear === null ? null : $earlier[$compareYear];
                $difference = $compareValue === null ? null : $value - $compareValue;

                $rows[] = [
                    'indikator' => $group['indikator'],
                    'ukuran' => $group['ukuran'],
                    'wilayah' => $region,
                    'nilai' => $value,
                    'tahun_pembanding' => $compareYear,
                    'nilai_pembanding' => $compareValue,
                    'selisih' => $difference,
                    'persen' => $compareValue === null || $compareValue == 0.0 ? null : round($difference / abs($compareValue) * 100, 1),
                    'tren' => $difference === null ? '-' : ($difference > 0 ? 'Naik' : ($difference < 0 ? 'Turun' : 'Tetap')),
                    'peringkat' => $rank,
                    'keterangan' => $count < 2 ? '-' : ($rank === 1 ? 'Tertinggi' : ($rank === $count ? 'Terendah' : '-')),
                ];
            }
        }

        usort($rows, fn (array $a, array $b): int => [$a['indikator'], $a['ukuran'], $a['peringkat']] <=> [$b['indikator'], $b['ukuran'], $b['peringkat']]);

        return [
            'rows' => $rows,
            'csv_rows' => array_map(fn (array $row): array => [
                (string) $year,
                $row['indikator'],
                $row['ukuran'],
                $row['wilayah'],
                self::format($row['nilai']),
                $row['tahun_pembanding'] === null ? '-' : (string) $row['tahun_pembanding'],
                self::format($row['nilai_pembanding']),
                self::format($row['selisih']),
                $row['persen'] === null ? '-' : number_format($row['persen'], 1, ',', '.'),
                $row['tren'],
                (string) $row['peringkat'],
                $row['keterangan'],
            ], $rows),
        ];
    }

    /** Label periode tanpa tahun: "2022 - Laki-laki" menjadi "Laki-laki"; "2023" menjadi "Nilai". */
    public static function measureOf(string $periode): string
    {
        $withoutYear = preg_replace('/(?<!\d)(?:19|20)\d{2}(?!\d)/', '', $periode) ?? $periode;
        $measure = trim($withoutYear, " \t\n\r\0\x0B-–—·:/");

        return $measure === '' ? 'Nilai' : $measure;
    }

    private static function format(?float $value): string
    {
        if ($value === null) {
            return '-';
        }

        return number_format($value, floor($value) === $value ? 0 : 2, ',', '.');
    }
}
