<?php

namespace App\Services\Warehouse;

use App\Models\Category;
use App\Models\CollectionTask;
use App\Models\DataMaster;
use App\Models\Organization;
use App\Models\StatisticalSubmission;
use App\Support\SultengRegions;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * ETL data warehouse Satu Data Sulteng: database operasional -> tabel dw_*.
 *
 *  Extract   : tugas pengumpulan, submission yang disetujui, data induk, OPD, kategori.
 *  Transform : meratakan table_data JSON (IndicatorTableFlattener), validasi wilayah & angka.
 *  Load      : upsert dimensi, ganti baris fakta per submission (idempotent), catat log ETL.
 */
class WarehouseLoader
{
    /** @var array<string, int> */
    private array $wilayahKeys = [];

    /** @var array<int, int> */
    private array $opdKeys = [];

    /** @var array<int, int> */
    private array $kategoriKeys = [];

    /** @var array<int, int> */
    private array $indikatorKeys = [];

    /** @var array<int, int> */
    private array $waktuKeys = [];

    public function __construct(private readonly IndicatorTableFlattener $flattener) {}

    /**
     * @return array{run_id: int, extracted: int, loaded: int, rejected: int}
     */
    public function run(string $trigger = 'manual', bool $fresh = false): array
    {
        $runId = DB::table('dw_etl_runs')->insertGetId([
            'pemicu' => $trigger,
            'status' => 'running',
            'started_at' => now(),
        ]);

        $counts = ['extracted' => 0, 'loaded' => 0, 'rejected' => 0];

        try {
            if ($fresh) {
                DB::table('dw_rejected_rows')->delete();
                DB::table('dw_fact_nilai_indikator')->delete();
                DB::table('dw_fact_pengumpulan')->delete();
            }

            $this->loadDimensions();
            $this->loadPengumpulan($counts);
            $this->loadNilaiIndikator($runId, $counts);
            $this->pruneOrphans();

            DB::table('dw_etl_runs')->where('id', $runId)->update([
                'status' => 'success',
                'finished_at' => now(),
                'diekstrak' => $counts['extracted'],
                'dimuat' => $counts['loaded'],
                'ditolak' => $counts['rejected'],
            ]);
        } catch (Throwable $exception) {
            DB::table('dw_etl_runs')->where('id', $runId)->update([
                'status' => 'failed',
                'finished_at' => now(),
                'diekstrak' => $counts['extracted'],
                'dimuat' => $counts['loaded'],
                'ditolak' => $counts['rejected'],
                'pesan_error' => mb_substr($exception->getMessage(), 0, 1000),
            ]);

            throw $exception;
        }

        return ['run_id' => $runId] + $counts;
    }

    private function loadDimensions(): void
    {
        $this->waktuKeys = [];

        // Wilayah: provinsi + 13 kabupaten/kota (sumber: SultengRegions).
        $wilayah = [['kode' => '72', 'nama' => SultengRegions::PROVINCE_NAME, 'tingkat' => 'provinsi']];
        foreach (SultengRegions::KEMENDAGRI_CODES as $nama => $kode) {
            $wilayah[] = [
                'kode' => $kode,
                'nama' => $nama,
                'tingkat' => str_starts_with($nama, 'Kota ') ? 'kota' : 'kabupaten',
            ];
        }
        DB::table('dw_dim_wilayah')->upsert($wilayah, ['kode'], ['nama', 'tingkat']);
        $this->wilayahKeys = DB::table('dw_dim_wilayah')->pluck('id', 'nama')->all();

        $opd = Organization::query()->get(['id', 'code', 'name'])
            ->map(fn (Organization $organization): array => [
                'opd_id' => $organization->id,
                'kode' => $organization->code,
                'nama' => (string) $organization->name,
            ])->all();
        if ($opd !== []) {
            DB::table('dw_dim_opd')->upsert($opd, ['opd_id'], ['kode', 'nama']);
        }
        $this->opdKeys = DB::table('dw_dim_opd')->pluck('id', 'opd_id')->all();

        $kategori = Category::query()->get(['id', 'name'])
            ->map(fn (Category $category): array => ['kategori_id' => $category->id, 'nama' => (string) $category->name])
            ->all();
        if ($kategori !== []) {
            DB::table('dw_dim_kategori')->upsert($kategori, ['kategori_id'], ['nama']);
        }
        $this->kategoriKeys = DB::table('dw_dim_kategori')->pluck('id', 'kategori_id')->all();

        $indikator = DataMaster::query()->get(['id', 'code', 'name', 'access_level', 'category_id', 'organization_id'])
            ->map(fn (DataMaster $master): array => [
                'data_master_id' => $master->id,
                'kode' => $master->code,
                'nama' => (string) $master->name,
                'akses' => (string) $master->access_level,
                'kategori_key' => $this->kategoriKeys[$master->category_id] ?? null,
                'opd_key' => $this->opdKeys[$master->organization_id] ?? null,
            ])->all();
        if ($indikator !== []) {
            DB::table('dw_dim_indikator')->upsert($indikator, ['data_master_id'], ['kode', 'nama', 'akses', 'kategori_key', 'opd_key']);
        }
        $this->indikatorKeys = DB::table('dw_dim_indikator')->pluck('id', 'data_master_id')->all();
    }

    /**
     * Fakta pengumpulan: satu baris per tugas pengumpulan (collection_tasks).
     * Tahun = tahun batas waktu periode (collection_periods.ends_on).
     *
     * @param  array{extracted: int, loaded: int, rejected: int}  $counts
     */
    private function loadPengumpulan(array &$counts): void
    {
        CollectionTask::query()
            ->with(['collectionPeriod.dataMaster', 'submission.contentAnchor'])
            ->chunkById(200, function ($tasks) use (&$counts): void {
                $rows = [];

                foreach ($tasks as $task) {
                    $period = $task->collectionPeriod;
                    $master = $period?->dataMaster;
                    $opdKey = $this->opdKeys[$task->organization_id] ?? null;
                    $indikatorKey = $master !== null ? ($this->indikatorKeys[$master->id] ?? null) : null;

                    if ($period === null || $opdKey === null || $indikatorKey === null) {
                        continue;
                    }

                    $submission = $task->submission;
                    $submitted = $submission !== null && $submission->submitted_at !== null;

                    if ($submitted) {
                        $late = (bool) $submission->is_late;
                        $onTime = ! $late;
                    } else {
                        $late = $task->hasPassedDeadline();
                        $onTime = false;
                    }

                    $reviewDays = null;
                    if ($submitted && $submission->reviewed_at !== null) {
                        $reviewDays = round(max(0, $submission->submitted_at->diffInSeconds($submission->reviewed_at)) / 86400, 2);
                    }

                    $anchor = $submission?->contentAnchor;
                    $rows[] = [
                        'task_id' => $task->id,
                        'opd_key' => $opdKey,
                        'indikator_key' => $indikatorKey,
                        'kategori_key' => $this->kategoriKeys[$master->category_id] ?? null,
                        'waktu_key' => $this->waktuKey((int) $period->ends_on->format('Y')),
                        'status' => (string) $task->status,
                        'diserahkan' => $submitted ? 1 : 0,
                        'tepat_waktu' => $onTime ? 1 : 0,
                        'terlambat' => $late ? 1 : 0,
                        'jumlah_revisi' => (int) ($submission?->revision_count ?? 0),
                        'lama_review_hari' => $reviewDays,
                        'dipublikasikan' => $submission !== null
                            && $submission->status === StatisticalSubmission::STATUS_APPROVED
                            && $submission->published_at !== null ? 1 : 0,
                        'tercatat_blockchain' => $anchor !== null && $anchor->isConfirmed() ? 1 : 0,
                        'loaded_at' => now(),
                    ];
                }

                if ($rows !== []) {
                    DB::table('dw_fact_pengumpulan')->upsert($rows, ['task_id'], [
                        'opd_key', 'indikator_key', 'kategori_key', 'waktu_key', 'status', 'diserahkan', 'tepat_waktu',
                        'terlambat', 'jumlah_revisi', 'lama_review_hari', 'dipublikasikan', 'tercatat_blockchain', 'loaded_at',
                    ]);
                }
            });
    }

    /**
     * Fakta nilai indikator: hanya submission berstatus "disetujui" pada data induk bertipe indicator_table.
     *
     * @param  array{extracted: int, loaded: int, rejected: int}  $counts
     */
    private function loadNilaiIndikator(int $runId, array &$counts): void
    {
        StatisticalSubmission::query()
            ->where('status', StatisticalSubmission::STATUS_APPROVED)
            ->whereNotNull('table_data')
            ->with(['collectionTask.collectionPeriod.dataMaster', 'contentAnchor'])
            ->chunkById(100, function ($submissions) use ($runId, &$counts): void {
                foreach ($submissions as $submission) {
                    $this->loadSubmission($submission, $runId, $counts);
                }
            });
    }

    /**
     * @param  array{extracted: int, loaded: int, rejected: int}  $counts
     */
    private function loadSubmission(StatisticalSubmission $submission, int $runId, array &$counts): void
    {
        $task = $submission->collectionTask;
        $period = $task?->collectionPeriod;
        $master = $period?->dataMaster;

        if ($master === null || $master->type !== 'indicator_table' || ! is_array($submission->table_data)) {
            return;
        }

        $indikatorKey = $this->indikatorKeys[$master->id] ?? null;

        if ($indikatorKey === null) {
            return;
        }

        $counts['extracted']++;

        $fallbackYear = IndicatorTableFlattener::extractYear($submission->metadata['data_year'] ?? null)
            ?? (int) $period->starts_on->format('Y');
        $result = $this->flattener->flatten($submission->table_data, (string) $period->name, $fallbackYear);

        $anchor = $submission->contentAnchor;
        $confirmed = $anchor !== null && $anchor->isConfirmed();
        $opdKey = $this->opdKeys[$task->organization_id] ?? null;
        $kategoriKey = $this->kategoriKeys[$master->category_id] ?? null;

        $facts = [];
        foreach ($result['rows'] as $row) {
            $wilayahKey = $this->wilayahKeys[$row['wilayah']] ?? null;

            if ($wilayahKey === null) {
                $result['rejects'][] = ['alasan' => 'Wilayah belum ada di dimensi: '.$row['wilayah'], 'data' => $row];

                continue;
            }

            $facts[] = [
                'submission_id' => $submission->id,
                'indikator_key' => $indikatorKey,
                'wilayah_key' => $wilayahKey,
                'opd_key' => $opdKey,
                'kategori_key' => $kategoriKey,
                'waktu_key' => $this->waktuKey($row['tahun']),
                'periode' => mb_substr($row['periode'], 0, 120),
                'nilai' => $row['nilai'],
                'akses' => (string) $master->access_level,
                'data_hash' => $confirmed ? $anchor->data_hash : null,
                'tx_hash' => $confirmed ? $anchor->tx_hash : null,
                'block_number' => $confirmed ? $anchor->block_number : null,
                'loaded_at' => now(),
            ];
        }

        DB::transaction(function () use ($submission, $facts, $result, $runId): void {
            DB::table('dw_fact_nilai_indikator')->where('submission_id', $submission->id)->delete();

            foreach (array_chunk($facts, 500) as $chunk) {
                DB::table('dw_fact_nilai_indikator')->insert($chunk);
            }

            foreach (array_chunk($result['rejects'], 200) as $chunk) {
                DB::table('dw_rejected_rows')->insert(array_map(fn (array $reject): array => [
                    'etl_run_id' => $runId,
                    'submission_id' => $submission->id,
                    'alasan' => mb_substr($reject['alasan'], 0, 255),
                    'data' => json_encode($reject['data'], JSON_UNESCAPED_UNICODE),
                    'created_at' => now(),
                ], $chunk));
            }
        });

        $counts['loaded'] += count($facts);
        $counts['rejected'] += count($result['rejects']);
    }

    /** Buang fakta milik submission yang tidak lagi disetujui dan tugas yang sudah dihapus. */
    private function pruneOrphans(): void
    {
        DB::table('dw_fact_nilai_indikator')
            ->whereNotIn('submission_id', fn ($query) => $query
                ->select('id')->from('statistical_submissions')->where('status', StatisticalSubmission::STATUS_APPROVED))
            ->delete();

        DB::table('dw_fact_pengumpulan')
            ->whereNotIn('task_id', fn ($query) => $query->select('id')->from('collection_tasks'))
            ->delete();
    }

    private function waktuKey(int $tahun): int
    {
        if (! isset($this->waktuKeys[$tahun])) {
            DB::table('dw_dim_waktu')->insertOrIgnore(['tahun' => $tahun]);
            $this->waktuKeys[$tahun] = (int) DB::table('dw_dim_waktu')->where('tahun', $tahun)->value('id');
        }

        return $this->waktuKeys[$tahun];
    }
}
