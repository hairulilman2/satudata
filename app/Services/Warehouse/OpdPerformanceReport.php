<?php

namespace App\Services\Warehouse;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Query OLAP atas warehouse: kinerja pengumpulan data per OPD untuk satu tahun
 * (agregasi fakta pengumpulan x dimensi OPD x waktu) beserta roll-up tingkat provinsi.
 *
 * Skor kinerja (0-100) = 50% ketepatan waktu + 30% kelengkapan + 20% skor revisi,
 * dengan skor revisi = 100 - (rata-rata revisi x 25), minimum 0.
 */
class OpdPerformanceReport
{
    public const WEIGHT_ON_TIME = 0.5;

    public const WEIGHT_COMPLETENESS = 0.3;

    public const WEIGHT_REVISION = 0.2;

    public const REVISION_PENALTY = 25;

    public const HEADERS = [
        'Tahun', 'Peringkat', 'Perangkat Daerah', 'Total Tugas', 'Diserahkan', 'Tepat Waktu', 'Terlambat',
        'Rata-rata Revisi', 'Rata-rata Review (hari)', 'Dipublikasikan', 'Tercatat Blockchain',
        'Kelengkapan (%)', 'Ketepatan Waktu (%)', 'Skor Kinerja',
    ];

    /** @return list<int> tahun yang punya data, terbaru lebih dulu */
    public function years(): array
    {
        if (! $this->warehouseExists()) {
            return [(int) now()->format('Y')];
        }

        $years = DB::table('dw_fact_pengumpulan as f')
            ->join('dw_dim_waktu as w', 'w.id', '=', 'f.waktu_key')
            ->distinct()
            ->orderByDesc('w.tahun')
            ->pluck('w.tahun')
            ->map(fn (mixed $year): int => (int) $year)
            ->all();

        return $years === [] ? [(int) now()->format('Y')] : $years;
    }

    public function lastLoadedAt(): ?CarbonImmutable
    {
        if (! $this->warehouseExists()) {
            return null;
        }

        $finishedAt = DB::table('dw_etl_runs')->where('status', 'success')->max('finished_at');

        return $finishedAt === null ? null : CarbonImmutable::parse($finishedAt);
    }

    /**
     * @return array{
     *   rows: list<array<string, mixed>>,
     *   summary: array<string, mixed>|null,
     *   csv_rows: list<list<string>>,
     * }
     */
    public function forYear(int $year): array
    {
        if (! $this->warehouseExists()) {
            return ['rows' => [], 'summary' => null, 'csv_rows' => []];
        }

        $aggregates = DB::table('dw_fact_pengumpulan as f')
            ->join('dw_dim_opd as o', 'o.id', '=', 'f.opd_key')
            ->join('dw_dim_waktu as w', 'w.id', '=', 'f.waktu_key')
            ->where('w.tahun', $year)
            ->groupBy('o.id', 'o.nama')
            ->selectRaw($this->selects('o.nama as opd'))
            ->get();

        $rows = $aggregates
            ->map(fn (object $aggregate): array => $this->metrics((string) $aggregate->opd, $aggregate))
            ->sortBy([['skor', 'desc'], ['opd', 'asc']])
            ->values()
            ->map(fn (array $row, int $index): array => ['peringkat' => $index + 1] + $row)
            ->all();

        $total = DB::table('dw_fact_pengumpulan as f')
            ->join('dw_dim_waktu as w', 'w.id', '=', 'f.waktu_key')
            ->where('w.tahun', $year)
            ->selectRaw($this->selects("'Provinsi Sulawesi Tengah (Total)' as opd"))
            ->first();

        $summary = $total !== null && (int) $total->total > 0 ? ['peringkat' => null] + $this->metrics('Provinsi Sulawesi Tengah (Total)', $total) : null;

        $csvRows = array_map(fn (array $row): array => $this->csvRow($year, $row), $rows);
        if ($summary !== null) {
            $csvRows[] = $this->csvRow($year, $summary);
        }

        return ['rows' => $rows, 'summary' => $summary, 'csv_rows' => $csvRows];
    }

    /** Tabel dw_* baru ada setelah `php artisan migrate`; sebelum itu laporan tampil kosong, bukan error. */
    private function warehouseExists(): bool
    {
        return Schema::hasTable('dw_fact_pengumpulan') && Schema::hasTable('dw_dim_waktu') && Schema::hasTable('dw_etl_runs');
    }

    private function selects(string $label): string
    {
        return $label.', COUNT(*) as total, SUM(f.diserahkan) as diserahkan, SUM(f.tepat_waktu) as tepat_waktu,'
            .' SUM(f.terlambat) as terlambat, AVG(CASE WHEN f.diserahkan = 1 THEN f.jumlah_revisi END) as avg_revisi,'
            .' AVG(f.lama_review_hari) as avg_review, SUM(f.dipublikasikan) as dipublikasikan,'
            .' SUM(f.tercatat_blockchain) as blockchain';
    }

    /** @return array<string, mixed> */
    private function metrics(string $name, object $aggregate): array
    {
        $total = max(1, (int) $aggregate->total);
        $submitted = (int) $aggregate->diserahkan;
        $onTime = (int) $aggregate->tepat_waktu;
        $avgRevision = $aggregate->avg_revisi === null ? null : (float) $aggregate->avg_revisi;

        $completeness = $submitted / $total * 100;
        $punctuality = $onTime / $total * 100;
        $revisionScore = $avgRevision === null ? 0.0 : max(0.0, 100 - $avgRevision * self::REVISION_PENALTY);
        $score = self::WEIGHT_ON_TIME * $punctuality
            + self::WEIGHT_COMPLETENESS * $completeness
            + self::WEIGHT_REVISION * $revisionScore;

        return [
            'opd' => $name,
            'total' => (int) $aggregate->total,
            'diserahkan' => $submitted,
            'tepat_waktu' => $onTime,
            'terlambat' => (int) $aggregate->terlambat,
            'avg_revisi' => $avgRevision,
            'avg_review' => $aggregate->avg_review === null ? null : (float) $aggregate->avg_review,
            'dipublikasikan' => (int) $aggregate->dipublikasikan,
            'blockchain' => (int) $aggregate->blockchain,
            'kelengkapan' => round($completeness, 1),
            'ketepatan' => round($punctuality, 1),
            'skor' => round($score, 1),
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     * @return list<string>
     */
    private function csvRow(int $year, array $row): array
    {
        $decimal = fn (?float $value, int $digits = 1): string => $value === null ? '-' : number_format($value, $digits, ',', '.');

        return [
            (string) $year,
            $row['peringkat'] === null ? '-' : (string) $row['peringkat'],
            $row['opd'],
            (string) $row['total'],
            (string) $row['diserahkan'],
            (string) $row['tepat_waktu'],
            (string) $row['terlambat'],
            $decimal($row['avg_revisi'], 2),
            $decimal($row['avg_review'], 2),
            (string) $row['dipublikasikan'],
            (string) $row['blockchain'],
            $decimal($row['kelengkapan']),
            $decimal($row['ketepatan']),
            $decimal($row['skor']),
        ];
    }
}
