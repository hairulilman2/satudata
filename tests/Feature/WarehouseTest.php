<?php

use App\Jobs\LoadWarehouse;
use App\Models\BlockchainAnchor;
use App\Models\Category;
use App\Models\CollectionPeriod;
use App\Models\CollectionTask;
use App\Models\DataMaster;
use App\Models\Organization;
use App\Models\StatisticalSubmission;
use App\Models\User;
use App\Services\Warehouse\IndicatorTableFlattener;
use App\Services\Warehouse\IndicatorTrendReport;
use App\Services\Warehouse\OpdPerformanceReport;
use App\Services\Warehouse\RegionCompletenessReport;
use App\Services\Warehouse\WarehouseLoader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

function dwOrganization(string $name): Organization
{
    return Organization::query()->create(['code' => fake()->unique()->numerify('###'), 'name' => $name]);
}

function dwMaster(Organization $organization, ?Category $category = null, string $name = 'Jumlah Penduduk'): DataMaster
{
    return DataMaster::query()->create([
        'name' => $name,
        'organization_id' => $organization->id,
        'category_id' => $category?->id,
        'type' => 'indicator_table',
        'access_level' => 'public',
        'required_metadata' => [],
        'default_region' => 'Kota Palu',
        'column_format' => 'year',
    ]);
}

/**
 * Tugas pengumpulan + (opsional) submission. Batas waktu periode 30 Juni $year.
 *
 * @param  array<string, mixed>  $submission  atribut submission; null = tidak ada kiriman
 */
function dwTask(DataMaster $master, ?array $submission, int $year = 2025, string $periodName = 'Data Tahunan'): CollectionTask
{
    static $sequence = 0;
    $sequence++;

    $period = CollectionPeriod::query()->create([
        'data_master_id' => $master->id,
        'name' => "{$periodName} {$year} #{$sequence}",
        'starts_on' => "{$year}-01-01",
        'ends_on' => "{$year}-06-30",
        'status' => 'open',
    ]);
    $task = CollectionTask::query()->create([
        'collection_period_id' => $period->id,
        'organization_id' => $master->organization_id,
        'status' => $submission === null ? 'assigned' : 'submitted',
        'issued_at' => now()->subYears(2),
    ]);

    if ($submission !== null) {
        StatisticalSubmission::query()->create(array_merge([
            'collection_task_id' => $task->id,
            'status' => StatisticalSubmission::STATUS_APPROVED,
            'submitted_at' => now()->subDays(3),
            'reviewed_at' => now()->subDay(),
            'is_late' => false,
            'revision_count' => 0,
            'metadata' => [],
        ], $submission));
    }

    return $task;
}

function dwGrid(array $rows, array $columns = ['Wilayah', '2022', '2023']): array
{
    return ['input_mode' => 'grid', 'period' => 'Data Tahunan', 'columns' => $columns, 'rows' => $rows];
}

it('flattens an approved submission into dimensions and facts', function (): void {
    $category = Category::query()->create(['code' => 'KEP', 'name' => 'Kependudukan']);
    $organization = dwOrganization('Dinas Kependudukan');
    $master = dwMaster($organization, $category);
    dwTask($master, ['table_data' => dwGrid([
        ['Kota Palu', '373.000', '380.000'],
        ['Kabupaten Sigi', '100', null],
        ['Kab. Poso', '50,5', '60'],
    ])]);

    $result = app(WarehouseLoader::class)->run();

    expect($result)->toMatchArray(['extracted' => 1, 'loaded' => 5, 'rejected' => 0])
        ->and(DB::table('dw_dim_wilayah')->count())->toBe(14)
        ->and(DB::table('dw_dim_waktu')->pluck('tahun')->sort()->values()->all())->toBe([2022, 2023, 2025])
        ->and(DB::table('dw_dim_kategori')->value('nama'))->toBe('Kependudukan');

    $palu2023 = DB::table('dw_fact_nilai_indikator as f')
        ->join('dw_dim_wilayah as w', 'w.id', '=', 'f.wilayah_key')
        ->join('dw_dim_waktu as t', 't.id', '=', 'f.waktu_key')
        ->join('dw_dim_opd as o', 'o.id', '=', 'f.opd_key')
        ->where('w.nama', 'Kota Palu')->where('f.periode', '2023')
        ->first(['f.nilai', 't.tahun', 'o.nama as opd', 'f.akses']);

    expect((float) $palu2023->nilai)->toBe(380000.0)
        ->and((int) $palu2023->tahun)->toBe(2023)
        ->and($palu2023->opd)->toBe('DINAS KEPENDUDUKAN')
        ->and($palu2023->akses)->toBe('public');

    $poso = DB::table('dw_fact_nilai_indikator as f')
        ->join('dw_dim_wilayah as w', 'w.id', '=', 'f.wilayah_key')
        ->where('w.nama', 'Kabupaten Poso')->where('f.periode', '2022')->value('f.nilai');
    expect((float) $poso)->toBe(50.5);
});

it('reads the single value format and a year column', function (): void {
    $master = dwMaster(dwOrganization('Dinas A'));
    dwTask($master, ['table_data' => [
        'input_mode' => 'grid',
        'period' => 'Tahun 2024',
        'values' => [['region' => 'Kota Palu', 'value' => '12,5'], ['region' => 'Kabupaten Sigi', 'value' => null]],
    ]]);
    dwTask($master, ['table_data' => dwGrid(
        [['Kota Palu', '2021', '7'], ['Kota Palu', '2022', '8']],
        ['Wilayah', 'Tahun', 'Jumlah'],
    )]);

    $result = app(WarehouseLoader::class)->run();

    expect($result['loaded'])->toBe(3)
        ->and(DB::table('dw_dim_waktu')->pluck('tahun')->sort()->values()->all())->toBe([2021, 2022, 2024, 2025]);
});

it('rejects unknown regions, non numeric values and duplicates and logs the reason', function (): void {
    $master = dwMaster(dwOrganization('Dinas A'));
    $task = dwTask($master, ['table_data' => dwGrid([
        ['Atlantis', '10'],
        ['Kota Palu', 'abc'],
        ['Kota Palu', '5'],
        ['Kota Palu', '6'],
        ['', null],
    ], ['Wilayah', '2023'])]);

    $result = app(WarehouseLoader::class)->run();

    expect($result)->toMatchArray(['loaded' => 1, 'rejected' => 3]);

    $reasons = DB::table('dw_rejected_rows')->where('submission_id', $task->submission->id)->pluck('alasan')->all();
    expect(implode(' | ', $reasons))
        ->toContain('Wilayah tidak dikenal: Atlantis')
        ->toContain('Nilai bukan angka')
        ->toContain('Duplikat wilayah/periode');
    expect(DB::table('dw_etl_runs')->latest('id')->value('status'))->toBe('success');
});

it('is idempotent and removes facts of data that is no longer approved', function (): void {
    $master = dwMaster(dwOrganization('Dinas A'));
    $task = dwTask($master, ['table_data' => dwGrid([['Kota Palu', '1', '2']])]);
    $loader = app(WarehouseLoader::class);

    $loader->run();
    $loader->run();

    expect(DB::table('dw_fact_nilai_indikator')->count())->toBe(2)
        ->and(DB::table('dw_fact_pengumpulan')->count())->toBe(1)
        ->and(DB::table('dw_etl_runs')->count())->toBe(2);

    $task->submission->update(['status' => StatisticalSubmission::STATUS_REVISION]);
    $loader->run();

    expect(DB::table('dw_fact_nilai_indikator')->count())->toBe(0)
        ->and(DB::table('dw_fact_pengumpulan')->count())->toBe(1);

    $loader->run(fresh: true);
    expect(DB::table('dw_fact_pengumpulan')->count())->toBe(1);
});

it('copies the blockchain proof next to the facts', function (): void {
    $master = dwMaster(dwOrganization('Dinas A'));
    $task = dwTask($master, [
        'table_data' => dwGrid([['Kota Palu', '1', '2']]),
        'published_at' => now()->subDay(),
    ]);
    $anchor = new BlockchainAnchor;
    $anchor->forceFill([
        'statistical_submission_id' => $task->submission->id,
        'action' => BlockchainAnchor::ACTION_PUBLISHED,
        'data_hash' => str_repeat('a', 64),
        'status' => BlockchainAnchor::STATUS_CONFIRMED,
        'tx_hash' => '0xabc123',
        'block_number' => 42,
        'anchored_at' => now(),
    ])->save();

    app(WarehouseLoader::class)->run();

    $fact = DB::table('dw_fact_nilai_indikator')->first();
    expect($fact->data_hash)->toBe(str_repeat('a', 64))
        ->and($fact->tx_hash)->toBe('0xabc123')
        ->and((int) $fact->block_number)->toBe(42)
        ->and((int) DB::table('dw_fact_pengumpulan')->value('tercatat_blockchain'))->toBe(1)
        ->and((int) DB::table('dw_fact_pengumpulan')->value('dipublikasikan'))->toBe(1);
});

it('measures collection performance per OPD, ranks them, and rolls up to the province', function (): void {
    $slow = dwOrganization('Dinas Lambat');
    $fast = dwOrganization('Dinas Cepat');
    $slowMaster = dwMaster($slow, null, 'Indikator Lambat');
    $fastMaster = dwMaster($fast, null, 'Indikator Cepat');
    $table = ['table_data' => dwGrid([['Kota Palu', '1', '2']])];

    // Dinas Lambat: satu tepat waktu (1 revisi, review 2 hari), satu terlambat, satu tidak dikirim.
    dwTask($slowMaster, $table + ['revision_count' => 1, 'submitted_at' => now()->subDays(3), 'reviewed_at' => now()->subDay()]);
    dwTask($slowMaster, $table + ['is_late' => true]);
    dwTask($slowMaster, null);
    // Dinas Cepat: satu tepat waktu tanpa revisi.
    dwTask($fastMaster, $table);

    app(WarehouseLoader::class)->run();
    $report = app(OpdPerformanceReport::class)->forYear(2025);

    expect($report['rows'])->toHaveCount(2)
        ->and($report['rows'][0])->toMatchArray(['peringkat' => 1, 'opd' => 'DINAS CEPAT', 'total' => 1, 'tepat_waktu' => 1, 'skor' => 100.0])
        ->and($report['rows'][1])->toMatchArray([
            'peringkat' => 2, 'opd' => 'DINAS LAMBAT', 'total' => 3, 'diserahkan' => 2, 'tepat_waktu' => 1, 'terlambat' => 2,
            'kelengkapan' => 66.7, 'ketepatan' => 33.3,
        ])
        ->and(round($report['rows'][1]['avg_revisi'], 2))->toBe(0.5)
        ->and(round($report['rows'][1]['avg_review'], 1))->toBe(2.0)
        ->and($report['summary'])->toMatchArray(['opd' => 'Provinsi Sulawesi Tengah (Total)', 'total' => 4, 'diserahkan' => 3, 'tepat_waktu' => 2])
        ->and(app(OpdPerformanceReport::class)->forYear(2024)['rows'])->toBe([])
        ->and(app(OpdPerformanceReport::class)->years())->toBe([2025]);
});

it('exports the OPD performance report from the report center as CSV and PDF', function (): void {
    $admin = User::factory()->create(['email' => 'admin@example.test', 'role' => 'admin']);
    $master = dwMaster(dwOrganization('Dinas Cepat'));
    dwTask($master, ['table_data' => dwGrid([['Kota Palu', '1', '2']])]);
    app(WarehouseLoader::class)->run();

    $this->actingAs($admin)
        ->get(route('admin.pages.show', 'cetak-laporan'))
        ->assertOk()
        ->assertSee('Laporan Kinerja OPD')
        ->assertSee('<option value="2025">2025</option>', false);

    $csv = $this->get(route('admin.reports.export', ['kinerja-opd', 'csv']).'?tahun=2025');
    $csv->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    expect($csv->streamedContent())
        ->toContain('Skor Kinerja')
        ->toContain('DINAS CEPAT')
        ->toContain('Provinsi Sulawesi Tengah (Total)');

    $this->get(route('admin.reports.export', ['kinerja-opd', 'pdf']).'?tahun=2025')
        ->assertOk()
        ->assertSee('Laporan Kinerja OPD Tahun 2025')
        ->assertSee('Sumber: data warehouse');

    $this->get(route('admin.reports.export', ['kinerja-opd', 'pdf']).'?tahun=abc')
        ->assertOk()
        ->assertSee('Laporan Kinerja OPD Tahun 2025');
});

it('reports how many regencies and cities have data for each indicator and which ones are missing', function (): void {
    $category = Category::query()->create(['code' => 'KEP', 'name' => 'Kependudukan']);
    $master = dwMaster(dwOrganization('Dinas Kependudukan'), $category);
    $other = dwMaster(dwOrganization('Dinas Lain'), null, 'Indikator Lain');
    dwTask($master, ['table_data' => dwGrid([
        ['Kota Palu', '1', '2'],
        ['Kabupaten Sigi', null, '3'],
        ['Sulawesi Tengah', '10', '20'],
    ])]);
    dwTask($other, ['table_data' => dwGrid([['Kota Palu', '5', null]])]);
    app(WarehouseLoader::class)->run();
    $report = app(RegionCompletenessReport::class);

    $y2023 = $report->forYear(2023);
    $population = collect($y2023['rows'])->firstWhere('indikator', 'Jumlah Penduduk');
    $otherRow = collect($y2023['rows'])->firstWhere('indikator', 'Indikator Lain');

    expect($population)->toMatchArray([
        'kategori' => 'Kependudukan', 'opd' => 'DINAS KEPENDUDUKAN', 'terisi' => 2, 'total' => 13, 'kelengkapan' => 15.4,
    ])
        ->and($population['belum_terisi'])->toHaveCount(11)
        ->and($population['belum_terisi'])->not->toContain('Kota Palu')
        ->and($population['belum_terisi'])->not->toContain('Kabupaten Sigi')
        ->and($otherRow)->toMatchArray(['terisi' => 0, 'kelengkapan' => 0.0])
        ->and($y2023['average'])->toBe(7.7)
        ->and(collect($report->forYear(2022)['rows'])->firstWhere('indikator', 'Jumlah Penduduk')['terisi'])->toBe(1)
        ->and($report->years())->toBe([2023, 2022]);
});

it('exports the data source completeness report for the selected year', function (): void {
    $admin = User::factory()->create(['email' => 'admin@example.test', 'role' => 'admin']);
    dwTask(dwMaster(dwOrganization('Dinas A')), ['table_data' => dwGrid([['Kota Palu', '1', '2']])]);
    app(WarehouseLoader::class)->run();

    $this->actingAs($admin)
        ->get(route('admin.pages.show', 'cetak-laporan'))
        ->assertOk()
        ->assertSee('Kelengkapan data tiap indikator per kabupaten/kota')
        ->assertSee('<option value="2023">2023</option>', false);

    $csv = $this->get(route('admin.reports.export', ['sumber-data', 'csv']).'?tahun=2023');
    $csv->assertOk();
    expect($csv->streamedContent())
        ->toContain('Wilayah Belum Terisi')
        ->toContain('Jumlah Penduduk')
        ->toContain('1 dari 13')
        ->toContain('Kabupaten Sigi')
        ->toContain('Rata-rata semua data');

    $this->get(route('admin.reports.export', ['sumber-data', 'pdf']))
        ->assertOk()
        ->assertSee('Laporan Sumber Data Tahun 2023')
        ->assertSee('Sumber: data warehouse');
});

it('shows the trend of each regency against the previous data year with ranking', function (): void {
    $master = dwMaster(dwOrganization('Dinas Kependudukan'));
    dwTask($master, ['table_data' => dwGrid([
        ['Kota Palu', '100', '150'],
        ['Kabupaten Sigi', '50', '40'],
        ['Kabupaten Poso', null, '200'],
        ['Kabupaten Buol', '30', '30'],
        ['Sulawesi Tengah', '1000', '2000'],
    ])]);
    app(WarehouseLoader::class)->run();
    $report = app(IndicatorTrendReport::class);

    $rows = collect($report->forYear(2023)['rows'])->keyBy('wilayah');

    expect($rows->keys()->all())->toBe(['Kabupaten Poso', 'Kota Palu', 'Kabupaten Sigi', 'Kabupaten Buol'])
        ->and($rows['Kabupaten Poso'])->toMatchArray(['peringkat' => 1, 'keterangan' => 'Tertinggi', 'tren' => '-', 'tahun_pembanding' => null])
        ->and($rows['Kota Palu'])->toMatchArray([
            'ukuran' => 'Nilai', 'nilai' => 150.0, 'tahun_pembanding' => 2022, 'nilai_pembanding' => 100.0,
            'selisih' => 50.0, 'persen' => 50.0, 'tren' => 'Naik', 'peringkat' => 2, 'keterangan' => '-',
        ])
        ->and($rows['Kabupaten Sigi'])->toMatchArray(['selisih' => -10.0, 'persen' => -20.0, 'tren' => 'Turun', 'peringkat' => 3])
        ->and($rows['Kabupaten Buol'])->toMatchArray(['tren' => 'Tetap', 'peringkat' => 4, 'keterangan' => 'Terendah'])
        ->and($report->forYear(2022)['rows'])->toHaveCount(3)
        ->and($report->forYear(2030)['rows'])->toBe([])
        ->and(IndicatorTrendReport::measureOf('2022 - Laki-laki'))->toBe('Laki-laki')
        ->and(IndicatorTrendReport::measureOf('2023'))->toBe('Nilai');
});

it('keeps separate trend series for each measure column of a year-per-row table', function (): void {
    $master = dwMaster(dwOrganization('Dinas A'));
    dwTask($master, ['table_data' => dwGrid([
        ['Kota Palu', '2021', '5', '6'],
        ['Kota Palu', '2022', '7', '8'],
    ], ['Wilayah', 'Tahun', 'Laki-laki', 'Perempuan'])]);
    app(WarehouseLoader::class)->run();

    $rows = collect(app(IndicatorTrendReport::class)->forYear(2022)['rows'])->keyBy('ukuran');

    expect($rows->keys()->sort()->values()->all())->toBe(['Laki-laki', 'Perempuan'])
        ->and($rows['Laki-laki'])->toMatchArray(['nilai' => 7.0, 'nilai_pembanding' => 5.0, 'selisih' => 2.0, 'persen' => 40.0])
        ->and($rows['Perempuan'])->toMatchArray(['nilai' => 8.0, 'nilai_pembanding' => 6.0, 'persen' => 33.3]);
});

it('exports the indicator trend report from the report center', function (): void {
    $admin = User::factory()->create(['email' => 'admin@example.test', 'role' => 'admin']);
    dwTask(dwMaster(dwOrganization('Dinas A')), ['table_data' => dwGrid([['Kota Palu', '100', '150'], ['Kabupaten Sigi', '50', '40']])]);
    app(WarehouseLoader::class)->run();

    $this->actingAs($admin)
        ->get(route('admin.pages.show', 'cetak-laporan'))
        ->assertOk()
        ->assertSee('Laporan Tren Indikator')
        ->assertSee(route('admin.reports.export', ['tren-indikator', 'pdf']), false);

    $csv = $this->get(route('admin.reports.export', ['tren-indikator', 'csv']).'?tahun=2023');
    $csv->assertOk();
    expect($csv->streamedContent())
        ->toContain('Perubahan (%)')
        ->toContain('Kota Palu')
        ->toContain('Tertinggi')
        ->toContain('Terendah')
        ->toContain('Naik')
        ->toContain('Turun');

    $this->get(route('admin.reports.export', ['tren-indikator', 'pdf']))
        ->assertOk()
        ->assertSee('Laporan Tren Indikator Tahun 2023')
        ->assertSee('Sumber: data warehouse');

    $this->get(route('admin.reports.export', ['rekomendasi', 'csv']))->assertNotFound();
});

it('tells the admin when the warehouse has not been loaded yet', function (): void {
    $admin = User::factory()->create(['email' => 'admin@example.test', 'role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('admin.reports.export', ['kinerja-opd', 'pdf']))
        ->assertOk()
        ->assertSee('php artisan dw:load')
        ->assertSee('Belum ada data untuk ditampilkan.');
});

it('keeps the report center usable before the warehouse migration has run', function (): void {
    $admin = User::factory()->create(['email' => 'admin@example.test', 'role' => 'admin']);
    foreach ([
        'dw_rejected_rows', 'dw_etl_runs', 'dw_fact_pengumpulan', 'dw_fact_nilai_indikator',
        'dw_dim_indikator', 'dw_dim_waktu', 'dw_dim_kategori', 'dw_dim_opd', 'dw_dim_wilayah',
    ] as $table) {
        Illuminate\Support\Facades\Schema::dropIfExists($table);
    }

    $this->actingAs($admin)
        ->get(route('admin.pages.show', 'cetak-laporan'))
        ->assertOk()
        ->assertSee('Laporan Kinerja OPD');

    $this->get(route('admin.reports.export', ['kinerja-opd', 'pdf']))
        ->assertOk()
        ->assertSee('php artisan dw:load');
});

it('runs from the artisan command and from the queue job', function (): void {
    $master = dwMaster(dwOrganization('Dinas A'));
    dwTask($master, ['table_data' => dwGrid([['Kota Palu', '1', '2']])]);

    $this->artisan('dw:load')->assertSuccessful();
    expect(DB::table('dw_fact_nilai_indikator')->count())->toBe(2);

    DB::table('dw_fact_nilai_indikator')->delete();
    LoadWarehouse::dispatchSync();

    expect(DB::table('dw_fact_nilai_indikator')->count())->toBe(2)
        ->and(DB::table('dw_etl_runs')->where('pemicu', 'persetujuan')->exists())->toBeTrue();
});

it('refreshes the warehouse when an administrator approves a submission', function (): void {
    config(['blockchain.enabled' => false]);

    $admin = User::factory()->create(['email' => 'admin@sulteng.go.id', 'role' => 'admin']);
    $master = dwMaster(dwOrganization('Dinas A'));
    $task = dwTask($master, [
        'status' => StatisticalSubmission::STATUS_PENDING,
        'reviewed_at' => null,
        'table_data' => dwGrid([['Kota Palu', '1', '2']]),
    ]);

    $this->actingAs($admin)
        ->post(route('admin.data-statistics.review', $task->submission), [
            'decision' => 'approved',
            'review_note' => 'Sesuai.',
            'publication_choice' => 'public',
        ])
        ->assertRedirect(route('admin.data-statistics.index'));

    expect(DB::table('dw_fact_nilai_indikator')->where('submission_id', $task->submission->id)->count())->toBe(2)
        ->and((int) DB::table('dw_fact_pengumpulan')->value('dipublikasikan'))->toBe(1);
});

it('parses Indonesian and English number formats', function (): void {
    expect(IndicatorTableFlattener::toNumber('1.234.567'))->toBe(1234567.0)
        ->and(IndicatorTableFlattener::toNumber('1.234,5'))->toBe(1234.5)
        ->and(IndicatorTableFlattener::toNumber('12,5'))->toBe(12.5)
        ->and(IndicatorTableFlattener::toNumber('1,234.5'))->toBe(1234.5)
        ->and(IndicatorTableFlattener::toNumber('3.5'))->toBe(3.5)
        ->and(IndicatorTableFlattener::toNumber('45%'))->toBe(45.0)
        ->and(IndicatorTableFlattener::toNumber(' '))->toBeNull()
        ->and(IndicatorTableFlattener::toNumber(null))->toBeNull()
        ->and(IndicatorTableFlattener::toNumber('n/a'))->toBeFalse();
});
