<?php

use App\Http\Controllers\Operator\OperatorPageController;
use App\Models\CollectionPeriod;
use App\Models\CollectionTask;
use App\Models\DataMaster;
use App\Models\Organization;
use App\Models\StatisticalSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function operatorWithOrganization(): User
{
    $organization = Organization::query()->create([
        'code' => '001',
        'name' => 'Dinas Pendidikan',
        'alias' => 'Dispen',
    ]);

    return User::factory()->create([
        'email' => 'dispen@opd.com',
        'role' => 'operator',
        'organization_id' => $organization->getKey(),
    ]);
}

function createOperatorDashboardTask(
    Organization $organization,
    string $dataName,
    string $taskStatus,
    ?string $submissionStatus = null,
    bool $expired = false,
): CollectionTask {
    $dataMaster = DataMaster::query()->create([
        'name' => $dataName,
        'organization_id' => $organization->getKey(),
        'type' => 'indicator_table',
        'access_level' => 'public',
        'required_metadata' => [],
        'default_region' => 'Kota Palu',
        'column_format' => 'year',
    ]);
    $period = CollectionPeriod::query()->create([
        'data_master_id' => $dataMaster->getKey(),
        'name' => 'Periode '.$dataName,
        'starts_on' => now()->subDays(2)->toDateString(),
        'ends_on' => now()->addDays(5)->toDateString(),
        'status' => 'open',
    ]);
    $task = CollectionTask::query()->create([
        'collection_period_id' => $period->getKey(),
        'organization_id' => $organization->getKey(),
        'status' => $taskStatus,
        'issued_at' => now(),
        'deadline_at' => $expired ? now()->subHour() : null,
    ]);

    if ($submissionStatus !== null) {
        StatisticalSubmission::query()->create([
            'collection_task_id' => $task->getKey(),
            'status' => $submissionStatus,
            'submitted_at' => now(),
            'published_at' => $submissionStatus === StatisticalSubmission::STATUS_APPROVED ? now() : null,
        ]);
    }

    return $task;
}

it('renders the operator dashboard with the OPD navigation', function (): void {
    $operator = operatorWithOrganization();

    $this->actingAs($operator)
        ->get(route('operator.dashboard'))
        ->assertOk()
        ->assertSee('SATU DATA')
        ->assertSee('Dashboard')
        ->assertSee('Data Statistik')
        ->assertDontSee('Tugas Pengumpulan')
        ->assertSee('Perlu saya kerjakan')
        ->assertSee('Periode pengumpulan aktif')
        ->assertDontSee('Buka katalog dataset portal.')
        ->assertDontSee('Lihat daftar organisasi dan produsen data.')
        ->assertSee('Rekomendasi')
        ->assertSee('Log Aktivitas')
        ->assertSee('aria-current="page"', false);
});

it('shows organization-scoped task metrics and active collection periods', function (): void {
    $operator = operatorWithOrganization();
    $organization = Organization::query()->findOrFail($operator->organization_id);

    createOperatorDashboardTask($organization, 'Data Draf OPD', CollectionTask::STATUS_ASSIGNED);
    createOperatorDashboardTask($organization, 'Data Menunggu Review', CollectionTask::STATUS_SUBMITTED, StatisticalSubmission::STATUS_PENDING);
    createOperatorDashboardTask($organization, 'Data Perlu Revisi', CollectionTask::STATUS_REVISION, StatisticalSubmission::STATUS_REVISION);
    createOperatorDashboardTask($organization, 'Data Terbit', CollectionTask::STATUS_SUBMITTED, StatisticalSubmission::STATUS_APPROVED);
    createOperatorDashboardTask($organization, 'Data Terkunci', CollectionTask::STATUS_ASSIGNED, expired: true);

    $otherOrganization = Organization::query()->create([
        'code' => '002',
        'name' => 'Dinas Lain',
    ]);
    createOperatorDashboardTask($otherOrganization, 'Data Dinas Lain', CollectionTask::STATUS_ASSIGNED);

    $this->actingAs($operator)
        ->get(route('operator.dashboard'))
        ->assertOk()
        ->assertSee('Data Draf OPD')
        ->assertSee('Data Menunggu Review')
        ->assertSee('Data Perlu Revisi')
        ->assertSee('Data Terbit')
        ->assertSee('Data Terkunci')
        ->assertSee('20%')
        ->assertDontSee('Data Dinas Lain')
        ->assertViewHas('publishedPercentage', 20)
        ->assertViewHas('draftTasksCount', 1)
        ->assertViewHas('pendingReviewCount', 1)
        ->assertViewHas('revisionTasksCount', 1)
        ->assertViewHas('lockedTasksCount', 1)
        ->assertViewHas('taskCount', 5);
});

it('renders each operator menu page with the shared navigation', function (): void {
    $operator = operatorWithOrganization();

    $this->actingAs($operator);

    foreach (OperatorPageController::PAGES as $slug => $title) {
        if ($slug !== 'rekomendasi') {
            $this->get(route('operator.pages.show', $slug))
                ->assertRedirect($slug === 'data-statistik'
                    ? route('operator.data-statistics.index')
                    : route('operator.activity-logs.index'));

            continue;
        }

        $this->get(route('operator.pages.show', $slug))
            ->assertRedirect(route('operator.recommendations.index'));

        $this->get(route('operator.recommendations.index'))
            ->assertOk()
            ->assertSee('Manajemen Rekomendasi')
            ->assertSee('Minta Rekomendasi Baru')
            ->assertSee('SATU DATA')
            ->assertSee('Data Statistik')
            ->assertSee('Rekomendasi')
            ->assertSee('Log Aktivitas')
            ->assertSee('aria-current="page"', false);
    }
});

it('keeps operator pages restricted to operators', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);

    $this->actingAs($admin)
        ->get(route('operator.pages.show', 'data-statistik'))
        ->assertForbidden();
});

it('does not resolve unregistered operator placeholder pages', function (): void {
    $operator = operatorWithOrganization();

    $this->actingAs($operator)
        ->get('/operator/halaman/tidak-tersedia')
        ->assertNotFound();
});
