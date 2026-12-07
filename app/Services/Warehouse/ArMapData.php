<?php

namespace App\Services\Warehouse;

use App\Support\SultengRegions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Data untuk prototipe AR peta 3D Sulawesi Tengah. Seluruhnya dibaca dari warehouse dan HANYA memuat data
 * berakses publik, karena halaman AR terbuka untuk siapa saja yang memindai penandanya.
 */
class ArMapData
{
    /** Kunci pencocokan nama wilayah antara GeoJSON dan warehouse ("Kabupaten Tolitoli" dan "Toli-Toli" sama-sama "tolitoli"). */
    public static function key(string $name): string
    {
        $withoutPrefix = preg_replace('/^(kabupaten|kab\.?|kota)\s*/iu', '', trim($name)) ?? $name;

        return preg_replace('/[^a-z]/', '', mb_strtolower($withoutPrefix)) ?? '';
    }

    /**
     * Nilai satu indikator pada satu tahun untuk 13 kabupaten/kota (tinggi tiang dan warna peta 3D).
     *
     * @return array<string, mixed>
     */
    public function map(?int $indicatorId, ?int $year): array
    {
        $regions = $this->regions();
        $base = ['indikator' => null, 'ukuran' => null, 'ukuran_list' => [], 'tahun' => $year, 'indikator_list' => [], 'tahun_list' => [], 'diperbarui' => $this->lastLoaded()];

        if (! $this->ready()) {
            return $base + ['wilayah' => array_map(fn (array $region): array => $this->emptyRegion($region), $regions)];
        }

        $indicators = DB::table('dw_dim_indikator as i')
            ->whereIn('i.id', fn ($query) => $query->select('indikator_key')->from('dw_fact_nilai_indikator')->where('akses', 'public'))
            ->orderBy('i.nama')
            ->get(['i.id', 'i.data_master_id', 'i.nama']);

        $base['indikator_list'] = $indicators->map(fn (object $row): array => ['id' => (int) $row->data_master_id, 'nama' => (string) $row->nama])->all();
        $selected = $indicators->firstWhere('data_master_id', $indicatorId) ?? $indicators->first();

        if ($selected === null) {
            return $base + ['wilayah' => array_map(fn (array $region): array => $this->emptyRegion($region), $regions)];
        }

        $facts = DB::table('dw_fact_nilai_indikator as f')
            ->join('dw_dim_waktu as w', 'w.id', '=', 'f.waktu_key')
            ->join('dw_dim_wilayah as wl', 'wl.id', '=', 'f.wilayah_key')
            ->where('f.indikator_key', $selected->id)
            ->where('f.akses', 'public')
            ->where('wl.tingkat', '<>', 'provinsi')
            ->orderBy('f.id')
            ->get(['w.tahun', 'wl.nama as wilayah', 'f.periode', 'f.nilai']);

        $years = $facts->pluck('tahun')->map(fn (mixed $value): int => (int) $value)->unique()->sortDesc()->values()->all();
        $year = $year !== null && in_array($year, $years, true) ? $year : ($years[0] ?? null);

        $atYear = $facts->filter(fn (object $fact): bool => (int) $fact->tahun === $year);
        $measures = $atYear->map(fn (object $fact): string => IndicatorTrendReport::measureOf((string) $fact->periode))->unique()->sort()->values()->all();
        $measure = in_array('Nilai', $measures, true) ? 'Nilai' : ($measures[0] ?? null);

        $values = [];
        foreach ($atYear as $fact) {
            if (IndicatorTrendReport::measureOf((string) $fact->periode) === $measure) {
                $values[(string) $fact->wilayah] = (float) $fact->nilai;
            }
        }

        arsort($values);
        $max = $values === [] ? 0.0 : max($values);
        $count = count($values);
        $rank = 0;
        $ranks = [];
        foreach ($values as $name => $value) {
            $rank++;
            $ranks[$name] = ['rank' => $rank, 'level' => $rank <= ceil($count / 3) ? 'tinggi' : ($rank > $count - floor($count / 3) ? 'rendah' : 'sedang')];
        }

        $result = [];
        foreach ($regions as $region) {
            $value = $values[$region['nama']] ?? null;
            $result[] = $value === null ? $this->emptyRegion($region) : $region + [
                'nilai' => $value,
                'nilai_teks' => self::format($value),
                'rank' => $ranks[$region['nama']]['rank'],
                'level' => $ranks[$region['nama']]['level'],
                'tinggi' => $max > 0 ? round(max(0.0, $value) / $max, 4) : 0.0,
            ];
        }

        return array_merge($base, [
            'indikator' => ['id' => (int) $selected->data_master_id, 'nama' => (string) $selected->nama],
            'ukuran' => $measure,
            'ukuran_list' => $measures,
            'tahun' => $year,
            'tahun_list' => $years,
            'wilayah' => $result,
        ]);
    }

    /**
     * Dataset publik satu kabupaten/kota pada satu tahun, dengan perubahan dari tahun sebelumnya dan bukti blockchain.
     *
     * @return array<string, mixed>|null null bila kode wilayah tidak dikenal
     */
    public function region(string $code, ?int $year): ?array
    {
        $name = array_search($code, SultengRegions::KEMENDAGRI_CODES, true);

        if ($name === false) {
            return null;
        }

        $result = ['wilayah' => ['kode' => $code, 'nama' => $name], 'tahun' => $year, 'dataset' => []];

        if (! $this->ready()) {
            return $result;
        }

        $facts = DB::table('dw_fact_nilai_indikator as f')
            ->join('dw_dim_waktu as w', 'w.id', '=', 'f.waktu_key')
            ->join('dw_dim_wilayah as wl', 'wl.id', '=', 'f.wilayah_key')
            ->join('dw_dim_indikator as i', 'i.id', '=', 'f.indikator_key')
            ->leftJoin('dw_dim_kategori as k', 'k.id', '=', 'i.kategori_key')
            ->leftJoin('dw_dim_opd as o', 'o.id', '=', 'i.opd_key')
            ->where('wl.nama', $name)
            ->where('f.akses', 'public')
            ->orderBy('f.id')
            ->get(['f.indikator_key', 'i.data_master_id', 'i.nama as dataset', 'k.nama as kategori', 'o.nama as opd',
                'w.tahun', 'f.periode', 'f.nilai', 'f.tx_hash', 'f.block_number']);

        $years = $facts->pluck('tahun')->map(fn (mixed $value): int => (int) $value)->unique()->sortDesc()->values()->all();
        $year = $year !== null && in_array($year, $years, true) ? $year : ($years[0] ?? null);
        $result['tahun'] = $year;
        $result['tahun_list'] = $years;

        $series = [];
        foreach ($facts as $fact) {
            $key = $fact->indikator_key.'|'.IndicatorTrendReport::measureOf((string) $fact->periode);
            $series[$key]['info'] = $fact;
            $series[$key]['ukuran'] = IndicatorTrendReport::measureOf((string) $fact->periode);
            $series[$key]['tahun'][(int) $fact->tahun] = $fact;
        }

        $explorer = config('blockchain.explorer_tx_url');
        $datasets = [];
        foreach ($series as $item) {
            $current = $item['tahun'][$year] ?? null;

            if ($current === null) {
                continue;
            }

            $earlier = array_filter($item['tahun'], fn (int $tahun): bool => $tahun < $year, ARRAY_FILTER_USE_KEY);
            $compareYear = $earlier === [] ? null : max(array_keys($earlier));
            $previous = $compareYear === null ? null : (float) $earlier[$compareYear]->nilai;
            $value = (float) $current->nilai;
            $difference = $previous === null ? null : $value - $previous;
            $info = $item['info'];

            $datasets[] = [
                'id' => (int) $info->data_master_id,
                'nama' => (string) $info->dataset,
                'ukuran' => $item['ukuran'] === 'Nilai' ? null : $item['ukuran'],
                'kategori' => $info->kategori,
                'opd' => $info->opd,
                'nilai' => $value,
                'nilai_teks' => self::format($value),
                'tahun_pembanding' => $compareYear,
                'perubahan_persen' => $previous === null || $previous == 0.0 ? null : round($difference / abs($previous) * 100, 1),
                'tren' => $difference === null ? null : ($difference > 0 ? 'naik' : ($difference < 0 ? 'turun' : 'tetap')),
                'terverifikasi' => $current->tx_hash !== null,
                'tx_hash' => $current->tx_hash,
                'blok' => $current->block_number === null ? null : (int) $current->block_number,
                'url_transaksi' => $current->tx_hash !== null && is_string($explorer) && $explorer !== ''
                    ? str_replace('{hash}', $current->tx_hash, $explorer)
                    : null,
                'url' => route('dataset.show', $info->data_master_id),
            ];
        }

        usort($datasets, fn (array $a, array $b): int => [$a['nama'], $a['ukuran'] ?? ''] <=> [$b['nama'], $b['ukuran'] ?? '']);
        $result['dataset'] = $datasets;

        return $result;
    }

    /** @return list<array{kode: string, nama: string, kunci: string}> */
    private function regions(): array
    {
        $regions = [];
        foreach (SultengRegions::KEMENDAGRI_CODES as $name => $code) {
            $regions[] = ['kode' => $code, 'nama' => $name, 'kunci' => self::key($name)];
        }

        return $regions;
    }

    /**
     * @param  array{kode: string, nama: string, kunci: string}  $region
     * @return array<string, mixed>
     */
    private function emptyRegion(array $region): array
    {
        return $region + ['nilai' => null, 'nilai_teks' => null, 'rank' => null, 'level' => 'kosong', 'tinggi' => 0.0];
    }

    private function ready(): bool
    {
        return Schema::hasTable('dw_fact_nilai_indikator') && Schema::hasTable('dw_dim_indikator') && Schema::hasTable('dw_dim_wilayah');
    }

    private function lastLoaded(): ?string
    {
        if (! Schema::hasTable('dw_etl_runs')) {
            return null;
        }

        $finishedAt = DB::table('dw_etl_runs')->where('status', 'success')->max('finished_at');

        return $finishedAt === null ? null : \Carbon\CarbonImmutable::parse($finishedAt)->toIso8601String();
    }

    private static function format(float $value): string
    {
        return number_format($value, floor($value) === $value ? 0 : 2, ',', '.');
    }
}
