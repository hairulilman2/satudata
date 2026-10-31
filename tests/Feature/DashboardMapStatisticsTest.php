<?php

use App\Models\CollectionPeriod;
use App\Models\DataMaster;
use App\Models\Organization;
use App\Models\StatisticalSubmission;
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
    $addIndicator('Data belum disetujui', 'public', StatisticalSubmission::STATUS_PENDING, [
        ['region' => 'Kabupaten Banggai', 'value' => 12],
    ]);
    $addIndicator('Data internal', 'shared', StatisticalSubmission::STATUS_APPROVED, [
        ['region' => 'Kota Palu', 'value' => 25],
    ]);
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertViewHas('totalDataset', 2)
        ->assertViewHas('totalOrganisasi', 1)
        ->assertViewHas('totalPengunjung', 0)
        ->assertViewHas('datasetCountsByRegion', fn (array $counts): bool => $counts['banggai'] === 2
            && $counts['palu'] === 1
            && $counts['donggala'] === 0)
        ->assertSee('<span>2 Dataset</span>', false);
});
