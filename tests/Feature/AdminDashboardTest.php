<?php

use App\Models\Category;
use App\Models\CollectionPeriod;
use App\Models\DataMaster;
use App\Models\Organization;
use App\Models\RecommendationRequest;
use App\Models\StatisticalSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows live submission and organization compliance data', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $organization = Organization::query()->create([
        'code' => '001',
        'name' => 'Dinas Pendidikan',
    ]);
    $operator = User::factory()->create([
        'role' => 'operator',
        'organization_id' => $organization->id,
    ]);
    $dataMaster = DataMaster::query()->create([
        'name' => 'Jumlah Sekolah',
        'organization_id' => $organization->id,
        'access_level' => 'public',
        'type' => 'indicator_table',
        'required_metadata' => [],
    ]);

    $submittedPeriod = CollectionPeriod::query()->create([
        'data_master_id' => $dataMaster->id,
        'name' => 'Pengumpulan Tahunan',
        'starts_on' => today()->subDay(),
        'ends_on' => today()->addDays(10),
        'status' => 'open',
    ]);
    $submittedTask = $submittedPeriod->tasks()->create([
        'organization_id' => $organization->id,
        'status' => 'assigned',
        'issued_at' => now(),
    ]);
    StatisticalSubmission::query()->create([
        'collection_task_id' => $submittedTask->id,
        'submitted_by' => $operator->id,
        'metadata' => ['proposal' => 'Tambahkan cakupan sekolah swasta'],
        'submitted_at' => now(),
    ]);
    $category = Category::query()->create(['name' => 'Pendidikan']);
    RecommendationRequest::query()->create([
        'organization_id' => $organization->id,
        'requested_by' => $operator->id,
        'table_name' => 'Data Pendidikan',
        'category_id' => $category->id,
        'region' => 'Kota Palu',
        'requested_columns' => 'Tahun, Jumlah',
        'justification' => 'Untuk perencanaan pendidikan daerah.',
        'status' => 'pending',
    ]);
    RecommendationRequest::query()->create([
        'organization_id' => $organization->id,
        'requested_by' => $operator->id,
        'table_name' => 'Rekomendasi selesai',
        'category_id' => $category->id,
        'region' => 'Kota Palu',
        'requested_columns' => 'Tahun, Jumlah',
        'justification' => 'Permintaan yang sudah diproses.',
        'status' => 'approved',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('publishedPercentage', 0)
        ->assertViewHas('pendingSubmissionsCount', 1)
        ->assertViewHas('recommendationRequestsCount', 1)
        ->assertSee('Capaian Terbit')
        ->assertSee('Draf')
        ->assertSee('Menunggu Review')
        ->assertSee('Perlu Revisi')
        ->assertSee('Terkunci')
        ->assertSee('0%')
        ->assertSee('Pengiriman data dari OPD')
        ->assertSee('Tambahkan cakupan sekolah swasta')
        ->assertSee('Rekomendasi data dari OPD')
        ->assertSee('DINAS PENDIDIKAN · Data Pendidikan')
        ->assertSee('Untuk perencanaan pendidikan daerah.')
        ->assertDontSee('Rekomendasi selesai')
        ->assertSee('DINAS PENDIDIKAN')
        ->assertSee('1 dari 1 tugas')
        ->assertSee('100%')
        ->assertDontSee('adminLeafletMap');
});

it('shows dashboard publication and task status metrics', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $organization = Organization::query()->create([
        'code' => '002',
        'name' => 'Dinas Statistik',
    ]);
    $operator = User::factory()->create([
        'role' => 'operator',
        'organization_id' => $organization->id,
    ]);
    $dataMaster = DataMaster::query()->create([
        'name' => 'Indikator Statistik',
        'organization_id' => $organization->id,
        'access_level' => 'public',
        'type' => 'indicator_table',
        'required_metadata' => [],
    ]);

    $createTask = function (string $status) use ($dataMaster, $organization) {
        $period = CollectionPeriod::query()->create([
            'data_master_id' => $dataMaster->id,
            'name' => 'Periode '.$status,
            'starts_on' => today()->subDay(),
            'ends_on' => today()->addDays(10),
            'status' => 'open',
        ]);

        return $period->tasks()->create([
            'organization_id' => $organization->id,
            'status' => $status,
            'issued_at' => now(),
        ]);
    };

    $approvedTask = $createTask('submitted');
    $draftTask = $createTask('assigned');
    $pendingTask = $createTask('submitted');
    $revisionTask = $createTask('revision');
    $createTask('locked');

    foreach ([
        [$approvedTask, 'approved'],
        [$pendingTask, 'pending'],
        [$revisionTask, 'revision'],
    ] as [$task, $status]) {
        StatisticalSubmission::query()->create([
            'collection_task_id' => $task->id,
            'submitted_by' => $operator->id,
            'status' => $status,
            'submitted_at' => now(),
        ]);
    }

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('publishedPercentage', 20)
        ->assertViewHas('draftTasksCount', 1)
        ->assertViewHas('pendingReviewCount', 1)
        ->assertViewHas('revisionTasksCount', 1)
        ->assertViewHas('lockedTasksCount', 1)
        ->assertViewHas('pendingSubmissionsCount', 1)
        ->assertSee('Capaian Terbit')
        ->assertSee('20%')
        ->assertSee('Draf')
        ->assertSee('Menunggu Review')
        ->assertSee('Perlu Revisi')
        ->assertSee('Terkunci')
        ->assertSee('Pengiriman data menunggu tinjauan Admin.')
        ->assertSee('aria-valuenow="20"', false)
        ->assertSee('>1</span><span class="metric-unit">Tugas</span>', false);
});
