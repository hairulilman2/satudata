<?php

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('records category management by an administrator and shows the event in the admin log', function (): void {
    $admin = User::factory()->create([
        'name' => 'Admin Statistik',
        'role' => 'admin',
    ]);

    $response = $this->actingAs($admin)
        ->postJson(route('admin.categories.store'), [
            'name' => 'Pendidikan',
            'code' => 'PEND',
        ]);

    $response->assertCreated();
    $category = Category::query()->where('code', 'PEND')->firstOrFail();
    $this->assertModelExists($category);
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $admin->id,
        'actor_name' => 'Admin Statistik',
        'actor_role' => 'admin',
        'activity' => 'Menambahkan Kategori',
        'details' => 'Kategori Pendidikan ditambahkan.',
    ]);

    $this->get(route('admin.activity-logs.index'))
        ->assertOk()
        ->assertSee('LOG AKTIVITAS')
        ->assertSee('Waktu')
        ->assertSee('Aktor')
        ->assertSee('Aktivitas')
        ->assertSee('Keterangan')
        ->assertSee('Admin Statistik')
        ->assertSee('Menambahkan Kategori')
        ->assertSee('Kategori Pendidikan ditambahkan.');
});

it('shows an operator only activity related to their own organization', function (): void {
    $ownOrganization = Organization::query()->create([
        'code' => '001',
        'name' => 'Dinas Pendidikan',
    ]);
    $otherOrganization = Organization::query()->create([
        'code' => '002',
        'name' => 'Dinas Kesehatan',
    ]);
    $operator = User::factory()->create([
        'name' => 'Operator Pendidikan',
        'role' => 'operator',
        'organization_id' => $ownOrganization->id,
    ]);
    $otherOperator = User::factory()->create([
        'name' => 'Operator Kesehatan',
        'role' => 'operator',
        'organization_id' => $otherOrganization->id,
    ]);

    ActivityLog::query()->create([
        'actor_id' => $operator->id,
        'actor_name' => $operator->name,
        'actor_role' => 'operator',
        'organization_id' => $ownOrganization->id,
        'activity' => 'Mengirim Data',
        'details' => 'Data Jumlah Sekolah telah dikirim.',
        'occurred_at' => now(),
    ]);
    ActivityLog::query()->create([
        'actor_id' => $otherOperator->id,
        'actor_name' => $otherOperator->name,
        'actor_role' => 'operator',
        'organization_id' => $otherOrganization->id,
        'activity' => 'Mengirim Data',
        'details' => 'Rahasia OPD lain.',
        'occurred_at' => now(),
    ]);

    $this->actingAs($operator)
        ->get(route('operator.activity-logs.index'))
        ->assertOk()
        ->assertSee('Jejak aktivitas DINAS PENDIDIKAN.')
        ->assertSee('Operator Pendidikan')
        ->assertSee('Data Jumlah Sekolah telah dikirim.')
        ->assertDontSee('Operator Kesehatan')
        ->assertDontSee('Rahasia OPD lain.')
        ->assertDontSee('Dinas Kesehatan');
});

it('shows only administrator activity in the admin log', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'name' => 'Admin Statistik',
        'role' => 'admin',
    ]);
    $organization = Organization::query()->create([
        'code' => '001',
        'name' => 'Dinas Pendidikan',
    ]);
    $operator = User::factory()->create([
        'name' => 'Operator Pendidikan',
        'role' => 'operator',
        'organization_id' => $organization->id,
    ]);

    ActivityLog::query()->create([
        'actor_id' => $admin->id,
        'actor_name' => $admin->name,
        'actor_role' => 'admin',
        'activity' => 'Menambahkan Kategori',
        'details' => 'Kategori Pendidikan ditambahkan.',
        'occurred_at' => now(),
    ]);
    ActivityLog::query()->create([
        'actor_id' => $operator->id,
        'actor_name' => $operator->name,
        'actor_role' => 'operator',
        'organization_id' => $organization->id,
        'activity' => 'Mengirim Data',
        'details' => 'Data dari operator OPD.',
        'occurred_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.activity-logs.index'))
        ->assertOk()
        ->assertSee('Admin Statistik')
        ->assertSee('Menambahkan Kategori')
        ->assertDontSee('Operator Pendidikan')
        ->assertDontSee('Data dari operator OPD.');
});

it('shows only operator activity in the operator log', function (): void {
    $organization = Organization::query()->create([
        'code' => '001',
        'name' => 'Dinas Pendidikan',
    ]);
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'name' => 'Admin Statistik',
        'role' => 'admin',
    ]);
    $operator = User::factory()->create([
        'email' => 'operator@example.test',
        'name' => 'Operator Pendidikan',
        'role' => 'operator',
        'organization_id' => $organization->id,
    ]);

    ActivityLog::query()->create([
        'actor_id' => $admin->id,
        'actor_name' => $admin->name,
        'actor_role' => 'admin',
        'activity' => 'Menambahkan Pengguna OPD',
        'details' => 'Akun operator dibuat.',
        'occurred_at' => now(),
    ]);
    ActivityLog::query()->create([
        'actor_id' => $operator->id,
        'actor_name' => $operator->name,
        'actor_role' => 'operator',
        'organization_id' => $organization->id,
        'activity' => 'Mengirim Data',
        'details' => 'Data Jumlah Sekolah telah dikirim.',
        'occurred_at' => now(),
    ]);

    $this->actingAs($operator)
        ->get(route('operator.activity-logs.index'))
        ->assertOk()
        ->assertSee('Operator Pendidikan')
        ->assertSee('Data Jumlah Sekolah telah dikirim.')
        ->assertDontSee('Admin Statistik')
        ->assertDontSee('Menambahkan Pengguna OPD');
});

it('restricts activity logs by role and redirects the old menu URLs', function (): void {
    $admin = User::factory()->create(['role' => 'admin']);
    $organization = Organization::query()->create([
        'code' => '001',
        'name' => 'Dinas Pendidikan',
    ]);
    $operator = User::factory()->create([
        'role' => 'operator',
        'organization_id' => $organization->id,
    ]);

    $this->actingAs($operator)
        ->get(route('admin.activity-logs.index'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('operator.activity-logs.index'))
        ->assertForbidden();

    $this->get(route('admin.pages.show', 'log-aktivitas'))
        ->assertRedirect(route('admin.activity-logs.index'));

    $this->actingAs($operator)
        ->get(route('operator.pages.show', 'log-aktivitas'))
        ->assertRedirect(route('operator.activity-logs.index'));
});
