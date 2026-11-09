<?php

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('sends an operator to profile completion on the first login', function (): void {
    $operator = User::factory()->create([
        'email' => 'operator@example.test',
        'password' => Hash::make('correct-password'),
        'role' => 'operator',
        'profile_description' => null,
        'profile_completed_at' => null,
    ]);

    $this->post('/login', [
        'email' => $operator->email,
        'password' => 'correct-password',
    ])->assertRedirect(route('operator.profile.edit'));

    $this->get(route('operator.profile.edit'))
        ->assertOk()
        ->assertSee('Lengkapi profil dan deskripsi OPD Anda')
        ->assertSee('Deskripsi Profil / OPD')
        ->assertDontSee('Nama Operator')
        ->assertDontSee('name="name"', false)
        ->assertSee('name="organization_category"', false)
        ->assertSee('id="phone" name="phone" type="text" inputmode="numeric" pattern="[0-9]*"', false)
        ->assertSee('Organisasi')
        ->assertSee('Pemerintahan')
        ->assertSee('Sekretariat')
        ->assertSee('Inspektorat')
        ->assertSee('Unsur Badan')
        ->assertSee('Unsur Dinas')
        ->assertSee('Kepala Dinas')
        ->assertSee('Website (Opsional)')
        ->assertDontSee('Jenis OPD')
        ->assertDontSee('name="current_password"', false)
        ->assertSee('name="new_password_confirmation"', false)
        ->assertSee('.profile-submit:disabled{background:#aebbd0;color:#f5f7fb;cursor:not-allowed;opacity:.8;}', false);
});

it('keeps an operator with an incomplete profile on the profile page', function (): void {
    $operator = User::factory()->create([
        'email' => 'operator@example.test',
        'role' => 'operator',
        'profile_completed_at' => null,
    ]);

    $this->actingAs($operator)
        ->get(route('operator.dashboard'))
        ->assertRedirect(route('operator.profile.edit'));
});

it('saves the operator description and unlocks the portal', function (): void {
    $organization = Organization::query()->create([
        'code' => 'OPD-001',
        'name' => 'Dinas Statistik',
    ]);
    $operator = User::factory()->create([
        'email' => 'operator@example.test',
        'role' => 'operator',
        'organization_id' => $organization->id,
        'profile_description' => null,
        'profile_completed_at' => null,
    ]);
    $originalName = $operator->name;

    $this->actingAs($operator)->put(route('operator.profile.update'), [
        'organization_name' => 'Dinas Statistik',
        'email' => $operator->email,
        'profile_description' => 'Mengelola dan memvalidasi data statistik OPD.',
        'organization_category' => 'Pemerintahan',
        'head_name' => 'Dr. Ahmad',
        'address' => 'Jl. Statistik No. 1, Palu',
        'website' => 'https://statistik.example.test',
        'organization_email' => 'kontak@statistik.example.test',
        'phone' => '6281234567890',
    ])->assertRedirect(route('operator.dashboard'))
        ->assertSessionHas('status', 'Profil berhasil disimpan.');

    $operator->refresh();
    expect($operator->name)->toBe($originalName)
        ->and($operator->profile_description)->toBe('Mengelola dan memvalidasi data statistik OPD.')
        ->and($operator->profile_completed_at)->not->toBeNull();

    $this->assertDatabaseHas('organizations', [
        'id' => $organization->id,
        'description' => 'Mengelola dan memvalidasi data statistik OPD.',
        'organization_category' => 'Pemerintahan',
        'head_name' => 'Dr. Ahmad',
        'address' => 'Jl. Statistik No. 1, Palu',
        'website' => 'https://statistik.example.test',
        'organization_email' => 'kontak@statistik.example.test',
        'phone' => '6281234567890',
    ]);

    $this->get(route('organisasi'))
        ->assertOk()
        ->assertSee('DINAS STATISTIK')
        ->assertSee('Mengelola dan memvalidasi data statistik OPD.')
        ->assertDontSee('Belum Ada Data Organisasi');

    $this->get(route('operator.dashboard'))
        ->assertOk()
        ->assertSee('Dashboard Staf / Operator');
});

it('allows an operator to update the full OPD name instead of its abbreviation', function (): void {
    $organization = Organization::query()->create([
        'code' => 'OPD-001',
        'name' => 'Diskomfo',
        'alias' => 'Diskomfo',
    ]);
    $operator = User::factory()->create([
        'role' => 'operator',
        'organization_id' => $organization->id,
    ]);
    $originalName = $operator->name;

    $this->actingAs($operator)
        ->get(route('operator.profile.edit'))
        ->assertOk()
        ->assertSee('Nama Lengkap Satuan')
        ->assertDontSee('Nama Operator')
        ->assertSee('value="DISKOMFO"', false);

    $this->put(route('operator.profile.update'), [
        'organization_name' => 'Dinas Komunikasi dan Informatika Provinsi Sulawesi Tengah',
        'email' => $operator->email,
        'profile_description' => 'Mengelola data statistik perangkat daerah.',
    ])
        ->assertRedirect(route('operator.profile.edit'))
        ->assertSessionHas('status', 'Profil berhasil diperbarui.');

    $this->assertDatabaseHas('organizations', [
        'id' => $organization->id,
        'name' => 'DINAS KOMUNIKASI DAN INFORMATIKA PROVINSI SULAWESI TENGAH',
    ]);
    expect($operator->fresh()->name)->toBe($originalName);
});

it('saves the operator profile without a website', function (): void {
    $organization = Organization::query()->create([
        'code' => 'OPD-001',
        'name' => 'Dinas Statistik',
        'website' => null,
    ]);
    $operator = User::factory()->create([
        'email' => 'operator@example.test',
        'role' => 'operator',
        'organization_id' => $organization->id,
        'profile_description' => null,
        'profile_completed_at' => null,
    ]);

    $this->actingAs($operator)->put(route('operator.profile.update'), [
        'name' => $operator->name,
        'organization_name' => 'Dinas Statistik',
        'email' => $operator->email,
        'profile_description' => 'Deskripsi OPD tanpa website.',
        'website' => '',
    ])->assertRedirect(route('operator.dashboard'))
        ->assertSessionHas('status', 'Profil berhasil disimpan.');

    expect($organization->fresh()->website)->toBeNull();
});

it('rejects organization categories outside the allowed list', function (): void {
    $operator = User::factory()->create([
        'email' => 'operator@example.test',
        'role' => 'operator',
        'profile_description' => 'Operator deskripsi',
        'profile_completed_at' => now(),
    ]);

    $this->actingAs($operator)->put(route('operator.profile.update'), [
        'name' => $operator->name,
        'email' => $operator->email,
        'profile_description' => $operator->profile_description,
        'organization_category' => 'Badan',
    ])->assertSessionHasErrors([
        'organization_category' => 'Kategori OPD tidak valid.',
    ]);
});

it('rejects non-numeric characters in the OPD phone number', function (): void {
    $organization = Organization::query()->create([
        'code' => 'OPD-003',
        'name' => 'Dinas Statistik',
    ]);
    $operator = User::factory()->create([
        'role' => 'operator',
        'organization_id' => $organization->id,
        'profile_description' => 'Profil OPD',
        'profile_completed_at' => now(),
    ]);

    $response = $this->actingAs($operator)->put(route('operator.profile.update'), [
        'email' => $operator->email,
        'profile_description' => $operator->profile_description,
        'phone' => 'nomor-telepon',
    ]);

    $response->assertSessionHasErrors([
        'phone' => 'Telepon OPD hanya boleh berisi angka.',
    ]);
});

it('saves an OPD phone number containing only digits', function (): void {
    $organization = Organization::query()->create([
        'code' => 'OPD-004',
        'name' => 'Dinas Statistik',
    ]);
    $operator = User::factory()->create([
        'role' => 'operator',
        'organization_id' => $organization->id,
        'profile_description' => 'Profil OPD',
        'profile_completed_at' => now(),
    ]);

    $this->actingAs($operator)->put(route('operator.profile.update'), [
        'email' => $operator->email,
        'profile_description' => $operator->profile_description,
        'phone' => '081234567890',
    ])->assertRedirect(route('operator.profile.edit'));

    $this->assertDatabaseHas('organizations', [
        'id' => $organization->id,
        'phone' => '081234567890',
    ]);
});

it('saves an OPD category from the category dropdown', function (): void {
    $organization = Organization::query()->create([
        'code' => 'OPD-002',
        'name' => 'Sekretariat Daerah',
    ]);
    $operator = User::factory()->create([
        'role' => 'operator',
        'organization_id' => $organization->id,
        'profile_description' => 'Profil OPD',
        'profile_completed_at' => now(),
    ]);

    $this->actingAs($operator)->put(route('operator.profile.update'), [
        'name' => $operator->name,
        'email' => $operator->email,
        'profile_description' => $operator->profile_description,
        'organization_category' => 'Sekretariat',
    ])->assertRedirect(route('operator.profile.edit'));

    $this->assertDatabaseHas('organizations', [
        'id' => $organization->id,
        'organization_category' => 'Sekretariat',
    ]);
});

it('requires a description before completing the operator profile', function (): void {
    $operator = User::factory()->create([
        'email' => 'operator@example.test',
        'role' => 'operator',
        'profile_completed_at' => null,
    ]);

    $this->actingAs($operator)->put(route('operator.profile.update'), [
        'name' => $operator->name,
        'email' => $operator->email,
        'profile_description' => '',
    ])->assertSessionHasErrors([
        'profile_description' => 'Deskripsi profil wajib diisi.',
    ]);

    expect($operator->fresh()->profile_completed_at)->toBeNull();
});

it('does not allow administrators to open the operator profile', function (): void {
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)->get(route('operator.profile.edit'))->assertForbidden();
});

it('stores an uploaded operator profile photo on the public disk', function (): void {
    Storage::fake('public');

    $operator = User::factory()->create([
        'email' => 'operator@example.test',
        'role' => 'operator',
        'profile_description' => 'Operator deskripsi',
        'profile_completed_at' => now(),
        'profile_photo_path' => null,
    ]);

    $this->actingAs($operator)->put(route('operator.profile.update'), [
        'name' => $operator->name,
        'email' => $operator->email,
        'profile_description' => $operator->profile_description,
        'profile_photo' => UploadedFile::fake()->image('avatar.jpg', 400, 400),
    ])->assertRedirect(route('operator.profile.edit'));

    $operator->refresh();

    expect($operator->profile_photo_path)->not->toBeNull();
    Storage::disk('public')->assertExists($operator->profile_photo_path);
});

it('rejects non-image operator profile photo uploads', function (): void {
    Storage::fake('public');

    $operator = User::factory()->create([
        'email' => 'operator@example.test',
        'role' => 'operator',
        'profile_description' => 'Operator deskripsi',
        'profile_completed_at' => now(),
        'profile_photo_path' => null,
    ]);

    $this->actingAs($operator)->put(route('operator.profile.update'), [
        'name' => $operator->name,
        'email' => $operator->email,
        'profile_description' => $operator->profile_description,
        'profile_photo' => UploadedFile::fake()->create('document.pdf', 100, 'application/pdf'),
    ])->assertSessionHasErrors('profile_photo');

    expect($operator->fresh()->profile_photo_path)->toBeNull();
});

it('requires the new operator password to contain a number', function (): void {
    $operator = User::factory()->create([
        'email' => 'operator@example.test',
        'role' => 'operator',
        'password' => 'current-password',
        'profile_description' => 'Operator deskripsi',
        'profile_completed_at' => now(),
    ]);

    $this->actingAs($operator)->put(route('operator.profile.update'), [
        'name' => $operator->name,
        'email' => $operator->email,
        'profile_description' => $operator->profile_description,
        'new_password' => 'passwordwithoutnumber',
        'new_password_confirmation' => 'passwordwithoutnumber',
    ])->assertSessionHasErrors([
        'new_password' => 'Password baru harus mengandung minimal 1 angka dan 1 simbol.',
    ]);

    expect(Hash::check('current-password', $operator->fresh()->password))->toBeTrue();
});

it('requires the new operator password to contain a symbol', function (): void {
    $operator = User::factory()->create([
        'email' => 'operator@example.test',
        'role' => 'operator',
        'password' => 'current-password',
        'profile_description' => 'Operator deskripsi',
        'profile_completed_at' => now(),
    ]);

    $this->actingAs($operator)->put(route('operator.profile.update'), [
        'name' => $operator->name,
        'email' => $operator->email,
        'profile_description' => $operator->profile_description,
        'new_password' => 'passwordwithoutnumber1',
        'new_password_confirmation' => 'passwordwithoutnumber1',
    ])->assertSessionHasErrors([
        'new_password' => 'Password baru harus mengandung minimal 1 angka dan 1 simbol.',
    ]);
});

it('rejects a new operator password identical to the current password', function (): void {
    $operator = User::factory()->create([
        'email' => 'operator@example.test',
        'role' => 'operator',
        'password' => 'current-password1',
        'profile_description' => 'Operator deskripsi',
        'profile_completed_at' => now(),
    ]);

    $this->actingAs($operator)->put(route('operator.profile.update'), [
        'name' => $operator->name,
        'email' => $operator->email,
        'profile_description' => $operator->profile_description,
        'new_password' => 'current-password1',
        'new_password_confirmation' => 'current-password1',
    ])->assertSessionHasErrors([
        'new_password' => 'Password baru tidak boleh sama dengan password saat ini.',
    ]);

    expect(Hash::check('current-password1', $operator->fresh()->password))->toBeTrue();
});
