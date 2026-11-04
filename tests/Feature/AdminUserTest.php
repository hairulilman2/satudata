<?php

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['portal.allowed_emails' => ['@example.test']]);
});

it('shows operator accounts with their organization and status', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $organization = Organization::query()->create([
        'code' => '001',
        'name' => 'Dinas Kominfo',
        'alias' => 'Diskominfo',
    ]);
    $operator = User::factory()->create([
        'name' => 'Operator Kominfo',
        'email' => 'operator@example.test',
        'role' => 'operator',
        'organization_id' => $organization->getKey(),
        'is_active' => true,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('Akun Operator OPD dibuat oleh Admin')
        ->assertSee('Operator Kominfo')
        ->assertSee('operator@example.test')
        ->assertSee('DINAS KOMINFO')
        ->assertSee('Aktif')
        ->assertSee('Nonaktifkan')
        ->assertSee('Tambah Pengguna')
        ->assertSee('name="password"', false)
        ->assertDontSee('id="userName"', false);
});

it('places the organization first and provides its alias for the suggested email', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    Organization::query()->create([
        'code' => '001',
        'name' => 'Dinas Pendidikan',
        'alias' => 'Dispen',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.users.index'));
    $content = $response->getContent();
    $organizationPosition = strpos($content, 'id="userOrganization"');
    $emailPosition = strpos($content, 'id="userEmail"');

    $response->assertSee('data-email-source="DISPEN"', false);
    expect($organizationPosition)->toBeInt()
        ->and($emailPosition)->toBeInt()
        ->and($organizationPosition)->toBeLessThan($emailPosition);
});

it('creates an active operator with an organization and a password provided by the administrator', function (): void {
    config(['portal.allowed_emails' => ['admin@example.test']]);

    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $organization = Organization::query()->create([
        'code' => '001',
        'name' => 'Dinas Kominfo',
        'alias' => 'Diskominfo',
    ]);

    $response = $this->actingAs($admin)->post(route('admin.users.store'), [
        'email' => ' OPERATOR@OPD.COM ',
        'password' => 'secure-password',
        'organization_id' => $organization->getKey(),
    ]);

    $response->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('status', 'Pengguna berhasil ditambahkan.')
        ->assertSessionHas('portal_access_warning', false)
        ->assertSessionMissing('temporary_password');

    $operator = User::query()->where('email', 'operator@opd.com')->firstOrFail();
    $this->assertDatabaseHas('users', [
        'id' => $operator->getKey(),
        'name' => 'Operator',
        'role' => 'operator',
        'organization_id' => $organization->getKey(),
        'is_active' => true,
        'profile_completed_at' => null,
    ]);
    expect(Hash::check('secure-password', $operator->password))->toBeTrue();

    $this->post('/login', [
        'email' => 'operator@opd.com',
        'password' => 'secure-password',
    ])->assertRedirect(route('operator.profile.edit'));

    $this->assertAuthenticatedAs($operator);
    $this->put(route('operator.profile.update'), [
        'name' => 'Operator',
        'email' => 'operator@opd.com',
        'profile_description' => 'Mengelola data statistik perangkat daerah.',
    ])->assertRedirect(route('operator.dashboard'));
    $this->get(route('operator.dashboard'))->assertOk();
});

it('shows the operator password to the administrator', function (): void {
    config(['portal.allowed_emails' => ['admin@example.test']]);

    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $organization = Organization::query()->create([
        'code' => '001',
        'name' => 'Dinas Kominfo',
        'alias' => 'Diskominfo',
    ]);

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'email' => 'operator@opd.com',
        'password' => 'secure-password',
        'organization_id' => $organization->getKey(),
    ])->assertRedirect(route('admin.users.index'));

    $operator = User::query()->where('email', 'operator@opd.com')->firstOrFail();

    expect($operator->password_visible)->toBe('secure-password');
    $this->assertDatabaseMissing('users', ['password_visible' => 'secure-password']);

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('Password')
        ->assertSee('secure-password');
});

it('requires a password when creating an operator', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $organization = Organization::query()->create([
        'code' => '001',
        'name' => 'Dinas Kominfo',
        'alias' => 'Diskominfo',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->post(route('admin.users.store'), [
            'email' => 'operator@example.test',
            'organization_id' => $organization->getKey(),
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasErrors('password');

    $this->assertDatabaseMissing('users', ['email' => 'operator@example.test']);
});

it('rejects operator creation for an unknown organization', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.users.index'))
        ->post(route('admin.users.store'), [
            'email' => 'operator@example.test',
            'password' => 'secure-password',
            'organization_id' => 999,
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHasErrors('organization_id');

    $this->assertDatabaseMissing('users', ['email' => 'operator@example.test']);
});

it('filters operator accounts by name email or organization', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $kominfo = Organization::query()->create([
        'code' => '001',
        'name' => 'Dinas Kominfo',
        'alias' => 'Diskominfo',
    ]);
    $health = Organization::query()->create([
        'code' => '002',
        'name' => 'Dinas Kesehatan',
        'alias' => 'Dinkes',
    ]);
    User::factory()->create([
        'name' => 'Operator Kominfo',
        'email' => 'kominfo@example.test',
        'role' => 'operator',
        'organization_id' => $kominfo->getKey(),
    ]);
    User::factory()->create([
        'name' => 'Operator Kesehatan',
        'email' => 'kesehatan@example.test',
        'role' => 'operator',
        'organization_id' => $health->getKey(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['search' => 'Dinas Kesehatan']))
        ->assertSee('Operator Kesehatan')
        ->assertDontSee('Operator Kominfo');
});

it('allows administrators to deactivate an operator and blocks inactive login', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $operator = User::factory()->create([
        'email' => 'operator@example.test',
        'role' => 'operator',
        'password' => 'operator-password',
        'profile_completed_at' => now(),
        'profile_description' => 'Operator',
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.users.status', $operator))
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('status', 'Pengguna berhasil dinonaktifkan.');

    $this->assertDatabaseHas('users', [
        'id' => $operator->getKey(),
        'is_active' => false,
    ]);

    auth()->logout();

    $this->post(route('login'), [
        'email' => 'operator@example.test',
        'password' => 'operator-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('prevents operators from managing user accounts', function (): void {
    $operator = User::factory()->create([
        'email' => 'operator@example.test',
        'role' => 'operator',
    ]);

    $this->actingAs($operator)
        ->get(route('admin.users.index'))
        ->assertForbidden();
});
