<?php

use App\Models\CollectionPeriod;
use App\Models\DataMaster;
use App\Models\Organization;
use App\Models\StatisticalSubmission;
use App\Models\Visitor;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows published dataset counts for each Sulawesi Tengah region', function (): void {
    $organization = Organization::query()->create([
        'code' => 'MAP-001',
        'name' => 'Dinas Data',
    ]);

    $addIndicator = function (string $name, string $accessLevel, string $status, array $values) use ($organization): void {
        $dataMaster = DataMaster::query()->create([
            'name' => $name,
            'organization_id' => $organization->getKey(),
            'type' => 'indicator_table',
            'access_level' => $accessLevel,
            'required_metadata' => [],
            'default_region' => 'Sulawesi Tengah',
        ]);
        $period = CollectionPeriod::query()->create([
            'data_master_id' => $dataMaster->getKey(),
            'name' => 'Periode '.now()->year,
            'starts_on' => now()->startOfYear()->toDateString(),
            'ends_on' => now()->endOfYear()->toDateString(),
            'status' => 'closed',
        ]);
        $task = $period->tasks()->create([
            'organization_id' => $organization->getKey(),
            'status' => 'submitted',
            'issued_at' => now(),
        ]);

        StatisticalSubmission::query()->create([
            'collection_task_id' => $task->getKey(),
            'status' => $status,
            'table_data' => ['values' => $values],
            'metadata' => [],
            'submitted_at' => now(),
            'published_at' => $status === StatisticalSubmission::STATUS_APPROVED ? now() : null,
        ]);
    };

    $addIndicator('Data wilayah 1', 'public', StatisticalSubmission::STATUS_APPROVED, [
        ['region' => 'Kabupaten Banggai', 'value' => 10],
        ['region' => 'Banggai', 'value' => 11],
        ['region' => 'Kota Palu', 'value' => 20],
    ]);
    $addIndicator('Data wilayah 2', 'public', StatisticalSubmission::STATUS_APPROVED, [
        ['region' => 'Kab. Banggai', 'value' => 15],
    ]);
    $addIndicator('Dataset terbaru 3', 'public', StatisticalSubmission::STATUS_APPROVED, []);
    $addIndicator('Dataset terbaru 4', 'public', StatisticalSubmission::STATUS_APPROVED, []);
    $addIndicator('Dataset terbaru 5', 'public', StatisticalSubmission::STATUS_APPROVED, []);
    $addIndicator('Data belum disetujui', 'public', StatisticalSubmission::STATUS_PENDING, [
        ['region' => 'Kabupaten Banggai', 'value' => 12],
    ]);
    $addIndicator('Data internal', 'shared', StatisticalSubmission::STATUS_APPROVED, [
        ['region' => 'Kota Palu', 'value' => 25],
    ]);
    $addIndicator('Data dikecualikan', 'excluded', StatisticalSubmission::STATUS_APPROVED, []);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('totalDataset', 7)
        ->assertViewHas('totalOrganisasi', 1)
        ->assertViewHas('totalPengunjung', 0)
        ->assertViewHas('yearlyGrowth', fn (array $growth): bool => $growth['datasets']['label'] === '↑Baru'
            && $growth['organizations']['label'] === '↑Baru'
            && $growth['visitors']['label'] === '→0%')
        ->assertViewHas('datasetCountsByRegion', fn (array $counts): bool => $counts['banggai'] === 2
            && $counts['palu'] === 2
            && $counts['donggala'] === 0)
        ->assertViewHas('recentDatasets', fn ($datasets): bool => $datasets->count() === 4
            && $datasets->total() === 7
            && $datasets->currentPage() === 1)
        ->assertSee('<span>7 Dataset</span>', false)
        ->assertSee('Standar Data')
        ->assertSee('Metadata Baku')
        ->assertSee('Interoperabilitas')
        ->assertSee('Dataset Terbaru')
        ->assertSee('id="backToTop"', false)
        ->assertSee('aria-label="Kembali ke atas"', false)
        ->assertDontSee('onclick="window.scrollTo', false)
        ->assertSee('dari 7 dataset terbaru');

    $this->get(route('dashboard', ['dataset_page' => 2]))
        ->assertOk()
        ->assertViewHas('recentDatasets', fn ($datasets): bool => $datasets->count() === 3
            && $datasets->total() === 7
            && $datasets->currentPage() === 2)
        ->assertSee('dari 7 dataset terbaru');

    $this->get(route('dashboard', ['dataset_page' => 99]))
        ->assertOk()
        ->assertViewHas('recentDatasets', fn ($datasets): bool => $datasets->currentPage() === 2);
});

it('plots published datasets by month and counts public dataset detail views', function (): void {
    $this->freezeTime();
    $currentMonth = CarbonImmutable::now()->startOfMonth();
    $organization = Organization::query()->create(['name' => 'Dinas Statistik']);
    $previousOrganization = Organization::query()->create(['name' => 'Dinas Tahun Lalu']);
    $anotherPreviousOrganization = Organization::query()->create(['name' => 'Dinas Tahun Lalu 2']);
    $previousYearStart = $currentMonth->subYear()->startOfYear();
    $previousOrganization->forceFill(['created_at' => $previousYearStart])->saveQuietly();
    $anotherPreviousOrganization->forceFill(['created_at' => $previousYearStart])->saveQuietly();

    $previousVisitor = Visitor::query()->create([]);
    $previousVisitor->forceFill(['created_at' => $previousYearStart])->saveQuietly();

    $createPublishedDataset = function (string $name, CarbonImmutable $publishedAt, string $accessLevel = 'public') use ($organization): DataMaster {
        $dataMaster = DataMaster::query()->create([
            'name' => $name,
            'organization_id' => $organization->getKey(),
            'type' => 'indicator_table',
            'access_level' => $accessLevel,
            'required_metadata' => [],
            'default_region' => 'Sulawesi Tengah',
        ]);
        $period = CollectionPeriod::query()->create([
            'data_master_id' => $dataMaster->getKey(),
            'name' => 'Periode '.$publishedAt->year,
            'starts_on' => $publishedAt->startOfMonth()->toDateString(),
            'ends_on' => $publishedAt->endOfMonth()->toDateString(),
            'status' => 'closed',
        ]);
        $task = $period->tasks()->create([
            'organization_id' => $organization->getKey(),
            'status' => 'submitted',
            'issued_at' => $publishedAt,
        ]);

        StatisticalSubmission::query()->create([
            'collection_task_id' => $task->getKey(),
            'status' => StatisticalSubmission::STATUS_APPROVED,
            'table_data' => ['values' => []],
            'metadata' => [],
            'submitted_at' => $publishedAt,
            'published_at' => $publishedAt,
        ]);

        return $dataMaster;
    };

    $currentDataset = $createPublishedDataset('Dataset bulan ini', $currentMonth);
    $createPublishedDataset('Dataset lain bulan ini', $currentMonth);
    $createPublishedDataset('Dataset ketiga bulan ini', $currentMonth);
    $createPublishedDataset('Dataset tahun lalu', $currentMonth->subYear()->startOfYear());
    $createPublishedDataset('Dataset tahun lalu', $currentMonth->subYear()->startOfYear(), 'shared');

    $this->get(route('dataset.show', $currentDataset))
        ->assertOk();
    $this->get(route('dataset.show', DataMaster::query()->where('access_level', 'shared')->first()))
        ->assertOk();

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('monthlyStatistics', function (array $statistics) use ($currentMonth): bool {
            $currentYear = $currentMonth->year;
            $currentMonthIndex = $currentMonth->month - 1;
            $previousYear = $currentYear - 1;

            return $statistics[$currentYear]['datasets'][$currentMonthIndex] === 3
                && $statistics[$currentYear]['views'][$currentMonthIndex] === 1
                && $statistics[$previousYear]['datasets'][0] === 2;
        })
        ->assertViewHas('yearlyGrowth', fn (array $growth): bool => $growth['datasets'] === [
            'current' => 3,
            'previous' => 2,
            'direction' => 'up',
            'label' => '↑50%',
        ] && $growth['organizations'] === [
            'current' => 1,
            'previous' => 2,
            'direction' => 'down',
            'label' => '↓50%',
        ] && $growth['visitors'] === [
            'current' => 1,
            'previous' => 1,
            'direction' => 'neutral',
            'label' => '→0%',
        ])
        ->assertSee('id="statsYear"', false)
        ->assertSee('id="datasetMonthlyChart"', false)
        ->assertSee('id="datasetViewsMonthlyChart"', false)
        ->assertSee('↑50%')
        ->assertSee('addEventListener(\'change\', updateStatisticsCharts)', false);

    expect(Visitor::query()->count())->toBe(2);
});

it('uses the data master origin region to count its dataset on the landing map', function (): void {
    $organization = Organization::query()->create([
        'code' => 'MAP-ORIGIN',
        'name' => 'Dinas Data',
    ]);
    $dataMaster = DataMaster::query()->create([
        'name' => 'Data Asal Poso',
        'organization_id' => $organization->getKey(),
        'type' => 'indicator_table',
        'access_level' => 'public',
        'required_metadata' => [],
        'default_region' => 'Kabupaten Poso',
    ]);
    $period = CollectionPeriod::query()->create([
        'data_master_id' => $dataMaster->getKey(),
        'name' => 'Periode '.now()->year,
        'starts_on' => now()->startOfYear()->toDateString(),
        'ends_on' => now()->endOfYear()->toDateString(),
        'status' => 'closed',
    ]);
    $task = $period->tasks()->create([
        'organization_id' => $organization->getKey(),
        'status' => 'submitted',
        'issued_at' => now(),
    ]);
    StatisticalSubmission::query()->create([
        'collection_task_id' => $task->getKey(),
        'status' => StatisticalSubmission::STATUS_APPROVED,
        'table_data' => [
            'columns' => ['Tahun', 'Jumlah'],
            'rows' => [[now()->year, 12]],
        ],
        'metadata' => [],
        'submitted_at' => now(),
        'published_at' => now(),
    ]);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('datasetCountsByRegion', fn (array $counts): bool => $counts['poso'] === 1
            && $counts['banggai'] === 0);
});

it('counts submitted Sulteng table regions when the province is selected as origin', function (): void {
    $organization = Organization::query()->create([
        'code' => 'MAP-TABLE',
        'name' => 'Dinas Data',
    ]);
    $dataMaster = DataMaster::query()->create([
        'name' => 'Data Seluruh Wilayah',
        'organization_id' => $organization->getKey(),
        'type' => 'indicator_table',
        'access_level' => 'public',
        'required_metadata' => [],
        'default_region' => 'Sulawesi Tengah',
    ]);
    $period = CollectionPeriod::query()->create([
        'data_master_id' => $dataMaster->getKey(),
        'name' => 'Periode '.now()->year,
        'starts_on' => now()->startOfYear()->toDateString(),
        'ends_on' => now()->endOfYear()->toDateString(),
        'status' => 'closed',
    ]);
    $task = $period->tasks()->create([
        'organization_id' => $organization->getKey(),
        'status' => 'submitted',
        'issued_at' => now(),
    ]);
    StatisticalSubmission::query()->create([
        'collection_task_id' => $task->getKey(),
        'status' => StatisticalSubmission::STATUS_APPROVED,
        'table_data' => [
            'columns' => ['Daerah', 'Jumlah'],
            'rows' => [
                ['Kabupaten Banggai', 12],
                ['Kota Palu', 8],
            ],
        ],
        'metadata' => [],
        'submitted_at' => now(),
        'published_at' => now(),
    ]);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('datasetCountsByRegion', fn (array $counts): bool => $counts['banggai'] === 1
            && $counts['palu'] === 1
            && $counts['donggala'] === 0);
});

it('counts every region listed in the submitted table instead of only the selected origin', function (): void {
    $organization = Organization::query()->create([
        'code' => 'MAP-MULTI',
        'name' => 'Dinas Data',
    ]);
    $dataMaster = DataMaster::query()->create([
        'name' => 'Data Tolitoli Poso Palu',
        'organization_id' => $organization->getKey(),
        'type' => 'indicator_table',
        'access_level' => 'public',
        'required_metadata' => [],
        'default_region' => 'Kabupaten Banggai',
    ]);
    $period = CollectionPeriod::query()->create([
        'data_master_id' => $dataMaster->getKey(),
        'name' => 'Periode '.now()->year,
        'starts_on' => now()->startOfYear()->toDateString(),
        'ends_on' => now()->endOfYear()->toDateString(),
        'status' => 'closed',
    ]);
    $task = $period->tasks()->create([
        'organization_id' => $organization->getKey(),
        'status' => 'submitted',
        'issued_at' => now(),
    ]);
    StatisticalSubmission::query()->create([
        'collection_task_id' => $task->getKey(),
        'status' => StatisticalSubmission::STATUS_APPROVED,
        'table_data' => [
            'columns' => ['Daerah', 'Jumlah'],
            'rows' => [
                ['toli toli', 5],
                ['Poso', 8],
                ['Palu', 12],
            ],
        ],
        'metadata' => [],
        'submitted_at' => now(),
        'published_at' => now(),
    ]);

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('datasetCountsByRegion', fn (array $counts): bool => $counts['tolitoli'] === 1
            && $counts['poso'] === 1
            && $counts['palu'] === 1
            && $counts['banggai'] === 0);
});
