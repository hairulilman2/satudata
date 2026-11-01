<?php

use App\Models\Category;
use App\Models\CollectionPeriod;
use App\Models\DataMaster;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createManagedDataMaster(): array
{
    $organization = Organization::query()->create([
        'code' => fake()->unique()->numerify('###'),
        'name' => 'Dinas Uji',
    ]);
    $category = Category::query()->create(['name' => 'Kategori Uji']);
    $otherCategory = Category::query()->create(['name' => 'Kategori Baru']);
    $otherOrganization = Organization::query()->create([
        'code' => fake()->unique()->numerify('###'),
        'name' => 'Dinas Baru',
    ]);
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $dataMaster = DataMaster::query()->create([
        'code' => '001',
        'name' => 'Indikator Uji',
        'category_id' => $category->id,
        'organization_id' => $organization->id,
        'access_level' => 'public',
        'type' => 'indicator_table',
        'required_metadata' => ['definition'],
        'default_region' => 'Kota Palu',
        'table_columns' => ['Tahun', 'Jumlah'],
    ]);

    return compact('admin', 'category', 'dataMaster', 'organization', 'otherCategory', 'otherOrganization');
}

it('shows edit and delete actions for each data master', function (): void {
    ['admin' => $admin, 'dataMaster' => $dataMaster] = createManagedDataMaster();

    $this->actingAs($admin)
        ->get(route('admin.data-masters.index'))
        ->assertOk()
        ->assertSee('data-edit-data-master', false)
        ->assertSee(route('admin.data-masters.update', $dataMaster), false)
        ->assertSee('data-delete-data-master', false)
        ->assertSee(route('admin.data-masters.destroy', $dataMaster), false);
});

it('allows an admin to update a data master', function (): void {
    ['admin' => $admin, 'category' => $category, 'dataMaster' => $dataMaster, 'otherCategory' => $otherCategory, 'otherOrganization' => $otherOrganization] = createManagedDataMaster();

    $this->actingAs($admin)
        ->patch(route('admin.data-masters.update', $dataMaster), [
            'code' => '001',
            'name' => 'Indikator Diperbarui',
            'category_id' => $otherCategory->id,
            'organization_id' => $otherOrganization->id,
            'access_level' => 'public',
            'type' => 'indicator_table',
            'required_metadata' => ['producer', 'unit'],
            'default_region' => 'Kabupaten Banggai',
            'table_columns' => 'Tahun, Jumlah',
        ])
        ->assertRedirect(route('admin.data-masters.index'))
        ->assertSessionHas('status', 'Data induk berhasil diperbarui.');

    $this->assertDatabaseHas('data_masters', [
        'id' => $dataMaster->id,
        'code' => '001',
        'name' => 'Indikator Diperbarui',
        'category_id' => $otherCategory->id,
        'organization_id' => $otherOrganization->id,
        'default_region' => 'Kabupaten Banggai',
    ]);
    expect($dataMaster->fresh()->required_metadata)->toBe(['producer', 'unit'])
        ->and($dataMaster->fresh()->table_columns)->toBe(['Tahun', 'Jumlah'])
        ->and($category->id)->not->toBe($otherCategory->id);
});

it('allows an admin to delete a data master without collection periods', function (): void {
    ['admin' => $admin, 'dataMaster' => $dataMaster] = createManagedDataMaster();

    $this->actingAs($admin)
        ->delete(route('admin.data-masters.destroy', $dataMaster))
        ->assertRedirect(route('admin.data-masters.index'))
        ->assertSessionHas('status', 'Data induk berhasil dihapus.');

    $this->assertDatabaseMissing('data_masters', ['id' => $dataMaster->id]);
});

it('prevents deleting a data master with collection periods', function (): void {
    ['admin' => $admin, 'dataMaster' => $dataMaster, 'organization' => $organization] = createManagedDataMaster();
    $period = CollectionPeriod::query()->create([
        'data_master_id' => $dataMaster->id,
        'name' => 'Pengumpulan Awal Indikator Uji 2026',
        'starts_on' => '2026-01-01',
        'ends_on' => '2026-01-31',
        'status' => 'open',
    ]);
    $period->tasks()->create([
        'organization_id' => $organization->id,
        'status' => 'assigned',
        'issued_at' => now(),
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.data-masters.destroy', $dataMaster))
        ->assertRedirect(route('admin.data-masters.index'))
        ->assertSessionHas('error', 'Data induk tidak dapat dihapus karena sudah memiliki periode pengumpulan.');

    $this->assertDatabaseHas('data_masters', ['id' => $dataMaster->id]);
});
