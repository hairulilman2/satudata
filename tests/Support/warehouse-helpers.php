<?php

use App\Models\Category;
use App\Models\CollectionPeriod;
use App\Models\CollectionTask;
use App\Models\DataMaster;
use App\Models\Organization;
use App\Models\StatisticalSubmission;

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
