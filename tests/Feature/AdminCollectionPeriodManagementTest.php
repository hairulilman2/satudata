<?php

use App\Models\CollectionPeriod;
use App\Models\CollectionTask;
use App\Models\DataMaster;
use App\Models\Organization;
use App\Models\StatisticalSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createManagedCollectionPeriod(): array
{
    $organization = Organization::query()->create([
        'code' => fake()->unique()->numerify('###'),
        'name' => 'Dinas Uji',
    ]);
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $dataMaster = DataMaster::query()->create([
        'name' => 'Indikator Uji',
        'organization_id' => $organization->id,
        'access_level' => 'public',
        'type' => 'indicator_table',
        'required_metadata' => [],
        'default_region' => 'Kota Palu',
    ]);
    $period = CollectionPeriod::query()->create([
        'data_master_id' => $dataMaster->id,
        'name' => 'Pengumpulan Awal Indikator Uji 2026',
        'starts_on' => '2026-01-01',
        'ends_on' => '2026-01-31',
        'status' => 'open',
    ]);
    $task = $period->tasks()->create([
        'organization_id' => $organization->id,
        'status' => CollectionTask::STATUS_ASSIGNED,
        'issued_at' => now(),
    ]);

    return compact('admin', 'dataMaster', 'organization', 'period', 'task');
}

it('shows edit and delete actions for collection periods', function (): void {
    ['admin' => $admin] = createManagedCollectionPeriod();

    $this->actingAs($admin)
        ->get(route('admin.collection-periods.index'))
        ->assertOk()
        ->assertSee('data-edit-period', false)
        ->assertSee('data-delete-period', false)
        ->assertSee('id="periode-start" name="starts_on" type="date"', false)
        ->assertSee('id="periode-end" name="ends_on" type="date"', false)
        ->assertSee('id="edit-periode-start" name="starts_on" type="date"', false)
        ->assertSee('id="edit-periode-end" name="ends_on" type="date"', false);
});

it('allows an admin to update a collection period', function (): void {
    ['admin' => $admin, 'period' => $period] = createManagedCollectionPeriod();

    $this->actingAs($admin)
        ->patch(route('admin.collection-periods.update', $period), [
            'name' => 'Pengumpulan Data Revisi',
            'starts_on' => '01/02/2026',
            'ends_on' => '28/02/2026',
        ])
        ->assertRedirect(route('admin.collection-periods.index'))
        ->assertSessionHas('status', 'Periode pengumpulan berhasil diperbarui.');

    $this->assertDatabaseHas('collection_periods', [
        'id' => $period->id,
        'name' => 'Pengumpulan Data Revisi',
        'starts_on' => '2026-02-01 00:00:00',
        'ends_on' => '2026-02-28 00:00:00',
    ]);
});

it('accepts Indonesian date format when opening a collection period', function (): void {
    ['admin' => $admin, 'dataMaster' => $dataMaster] = createManagedCollectionPeriod();

    $this->actingAs($admin)
        ->post(route('admin.collection-periods.store'), [
            'data_master_id' => $dataMaster->id,
            'starts_on' => '03/04/2026',
            'ends_on' => '05/04/2026',
        ])
        ->assertRedirect(route('admin.collection-periods.index'));

    $this->assertDatabaseHas('collection_periods', [
        'data_master_id' => $dataMaster->id,
        'starts_on' => '2026-04-03 00:00:00',
        'ends_on' => '2026-04-05 00:00:00',
    ]);
});

it('allows an admin to delete a collection period without submissions', function (): void {
    ['admin' => $admin, 'period' => $period, 'task' => $task] = createManagedCollectionPeriod();

    $this->actingAs($admin)
        ->delete(route('admin.collection-periods.destroy', $period))
        ->assertRedirect(route('admin.collection-periods.index'))
        ->assertSessionHas('status', 'Periode pengumpulan berhasil dihapus.');

    $this->assertDatabaseMissing('collection_periods', ['id' => $period->id]);
    $this->assertDatabaseMissing('collection_tasks', ['id' => $task->id]);
});

it('prevents deleting a collection period with a submission', function (): void {
    ['admin' => $admin, 'period' => $period, 'task' => $task] = createManagedCollectionPeriod();
    StatisticalSubmission::query()->create([
        'collection_task_id' => $task->id,
        'status' => StatisticalSubmission::STATUS_PENDING,
        'submitted_at' => now(),
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.collection-periods.destroy', $period))
        ->assertRedirect(route('admin.collection-periods.index'))
        ->assertSessionHas('error', 'Periode tidak dapat dihapus karena sudah memiliki kiriman data.');

    $this->assertDatabaseHas('collection_periods', ['id' => $period->id]);
    $this->assertDatabaseHas('collection_tasks', ['id' => $task->id]);
    $this->assertDatabaseHas('statistical_submissions', ['collection_task_id' => $task->id]);
});
