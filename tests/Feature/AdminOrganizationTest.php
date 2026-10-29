<?php

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('lets an administrator manage perangkat daerah records', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $this->actingAs($admin);

    $this->get(route('admin.organizations.index'))
        ->assertSee('PERANGKAT DAERAH')
        ->assertSee('Nama opd')
        ->assertSee('Tambah')
        ->assertSee('Dashboard')
        ->assertSee('Perangkat Daerah')
        ->assertSee('Menu Utama')
        ->assertSee('Data Statistik')
        ->assertSee('Rekomendasi')
        ->assertSee('Master Data')
        ->assertSee('Kategori')
        ->assertSee('Daftar Data Induk')
        ->assertSee('Laporan')
        ->assertSee('Cetak Laporan')
        ->assertSee('Lainnya')
        ->assertSee('Pengguna')
        ->assertSee('Log Aktivitas')
        ->assertSee('Profil')
        ->assertSee('Keluar')
        ->assertSee('id="organizationModal"', false)
        ->assertSee('Tambah Perangkat Daerah')
        ->assertSee('label for="organizationCode"', false)
        ->assertSee('label for="organizationName"', false)
        ->assertSee('label for="organizationAlias"', false)
        ->assertSee('Simpan')
        ->assertSee('<script nonce="', false)
        ->assertSee('href="' . route('admin.organizations.index') . '"', false)
        ->assertSee('action="' . route('logout') . '"', false);

    $this->post(route('admin.organizations.store'), [
        'code' => '001',
        'name' => 'DINAS KESEHATAN',
        'alias' => 'DINKES',
    ])->assertRedirect(route('admin.organizations.index'));

    $organization = Organization::query()->firstOrFail();
    $this->assertDatabaseHas('organizations', [
        'id' => $organization->getKey(),
        'code' => '001',
        'name' => 'DINAS KESEHATAN',
        'alias' => 'DINKES',
    ]);

    $this->put(route('admin.organizations.update', $organization), [
        'code' => '001',
        'name' => 'DINAS KESEHATAN PROVINSI',
        'alias' => 'DINKES',
    ])->assertRedirect(route('admin.organizations.index'));

    $this->assertDatabaseHas('organizations', [
        'id' => $organization->getKey(),
        'name' => 'DINAS KESEHATAN PROVINSI',
    ]);

    $this->delete(route('admin.organizations.destroy', $organization))
        ->assertRedirect(route('admin.organizations.index'));

    $this->assertDatabaseMissing('organizations', ['id' => $organization->getKey()]);
});

it('validates required fields and unique perangkat daerah codes', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    Organization::query()->create([
        'code' => '001',
        'name' => 'DINAS KESEHATAN',
        'alias' => 'DINKES',
    ]);

    $this->actingAs($admin)->from(route('admin.organizations.index'))
        ->post(route('admin.organizations.store'), [
            'code' => '001',
            'name' => '',
        ])
        ->assertRedirect(route('admin.organizations.index'))
        ->assertSessionHasErrors(['code', 'name']);

    expect(Organization::query()->count())->toBe(1);
});

it('forbids operators from managing perangkat daerah', function (): void {
    $operator = User::factory()->create([
        'email' => 'operator@example.test',
        'role' => 'operator',
    ]);

    $this->actingAs($operator)
        ->get(route('admin.organizations.index'))
        ->assertForbidden();
});