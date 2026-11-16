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
        ->assertSee('<legend>Metadata Tambahan</legend>', false)
        ->assertSee('<th scope="col">Metadata Tambahan</th>', false)
        ->assertSee('wajib')
        ->assertDontSee('Definisi')
        ->assertDontSee('Produsen Data')
        ->assertDontSee('Satuan')
        ->assertSee('id="induk-metadata-required"', false)
        ->assertSee('name="metadata_required"', false)
        ->assertSee('value="1"', false)
        ->assertSee('value="0"', false)
        ->assertSee('role="radiogroup" aria-label="Status metadata tambahan"', false)
        ->assertSee('wajib')
        ->assertSee('tidak perlu')
        ->assertSee('Wilayah asal untuk peta')
        ->assertSee('name="default_region"', false)
        ->assertSee('name="metadata_required" value="1" checked', false)
        ->assertDontSee('name="required_metadata[]"', false)
        ->assertSee('data-metadata-required="true"', false)
        ->assertSee('value="all" data-shared-only', false)
        ->assertSee('Semua OPD')
        ->assertSee('OPD penerima akses bagi pakai')
        ->assertSee("const isShared = accessLevel.value === 'shared';", false)
        ->assertSee('assignedField.hidden = !isShared;', false)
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
            'metadata_required' => '1',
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
        'default_region' => 'Kota Palu',
    ]);
    expect($dataMaster->fresh()->required_metadata)->toBe(['producer', 'unit'])
        ->and($dataMaster->fresh()->table_columns)->toBe(['Tahun', 'Jumlah'])
        ->and($category->id)->not->toBe($otherCategory->id);
});

it('allows an admin to create data without required metadata', function (): void {
    ['admin' => $admin, 'category' => $category, 'organization' => $organization] = createManagedDataMaster();

    $this->actingAs($admin)
        ->post(route('admin.data-masters.store'), [
            'name' => 'Data Tanpa Metadata Wajib',
            'category_id' => $category->id,
            'organization_id' => $organization->id,
            'access_level' => 'public',
            'type' => 'attachment',
            'metadata_required' => '0',
        ])
        ->assertRedirect(route('admin.data-masters.index'))
        ->assertSessionHas('status', 'Data induk berhasil ditambahkan.');

    expect(DataMaster::query()->where('name', 'Data Tanpa Metadata Wajib')->firstOrFail()->required_metadata)->toBe([]);
});

it('allows an admin to share data with selected OPDs or all OPDs', function (): void {
    ['admin' => $admin, 'category' => $category, 'organization' => $organization, 'otherOrganization' => $otherOrganization] = createManagedDataMaster();
    $selectedPayload = [
        'name' => 'Data Bagi Pakai Terpilih',
        'category_id' => $category->id,
        'organization_id' => $organization->id,
        'access_level' => 'shared',
        'type' => 'attachment',
    ];

    $this->actingAs($admin)
        ->from(route('admin.data-masters.index'))
        ->post(route('admin.data-masters.store'), $selectedPayload)
        ->assertRedirect(route('admin.data-masters.index'))
        ->assertSessionHasErrors(['assigned_organization_ids']);

    $this->post(route('admin.data-masters.store'), [
        ...$selectedPayload,
        'assigned_organization_ids' => ['all', (string) $otherOrganization->id],
    ])
        ->assertRedirect(route('admin.data-masters.index'))
        ->assertSessionHasErrors([
            'assigned_organization_ids' => 'Pilih Semua OPD atau OPD tertentu, bukan keduanya.',
        ]);

    $this->actingAs($admin)
        ->post(route('admin.data-masters.store'), [
            ...$selectedPayload,
            'assigned_organization_ids' => [(string) $otherOrganization->id],
        ])
        ->assertRedirect(route('admin.data-masters.index'))
        ->assertSessionHas('status', 'Data induk berhasil ditambahkan.');

    $selectedDataMaster = DataMaster::query()->where('name', 'Data Bagi Pakai Terpilih')->firstOrFail();
    $this->assertDatabaseHas('data_master_organization', [
        'data_master_id' => $selectedDataMaster->id,
        'organization_id' => $otherOrganization->id,
    ]);
    $this->get(route('admin.data-masters.index'))
        ->assertOk()
        ->assertSee('<span class="induk-assigned-tag">DINAS BARU</span>', false);

    $this->patch(route('admin.data-masters.update', $selectedDataMaster), [
        'name' => 'Data Bagi Pakai Terpilih',
        'category_id' => $category->id,
        'organization_id' => $organization->id,
        'access_level' => 'shared',
        'assigned_organization_ids' => ['all'],
        'type' => 'attachment',
    ])
        ->assertRedirect(route('admin.data-masters.index'))
        ->assertSessionHas('status', 'Data induk berhasil diperbarui.');

    $this->assertDatabaseMissing('data_master_organization', [
        'data_master_id' => $selectedDataMaster->id,
    ]);

    $this->post(route('admin.data-masters.store'), [
        'name' => 'Data Bagi Pakai Semua OPD',
        'category_id' => $category->id,
        'organization_id' => $organization->id,
        'access_level' => 'shared',
        'assigned_organization_ids' => ['all'],
        'type' => 'attachment',
    ])
        ->assertRedirect(route('admin.data-masters.index'))
        ->assertSessionHas('status', 'Data induk berhasil ditambahkan.');

    $allOrganizationsDataMaster = DataMaster::query()->where('name', 'Data Bagi Pakai Semua OPD')->firstOrFail();
    $this->assertDatabaseMissing('data_master_organization', [
        'data_master_id' => $allOrganizationsDataMaster->id,
    ]);

    $this->get(route('admin.data-masters.index'))
        ->assertOk()
        ->assertSee('Semua OPD');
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
