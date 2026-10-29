<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    config(['portal.allowed_emails' => ['admin@example.test', 'updated@example.test']]);
});

it('shows the combined profile form with one save button', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.profile.edit'));

    $response->assertOk()
        ->assertSee('Informasi Profil')
        ->assertSee('Ubah Password')
        ->assertDontSee('name="current_password"', false)
        ->assertSee('name="new_password_confirmation"', false)
        ->assertSee('data-password-feedback', false)
        ->assertSee('data-password-match-feedback', false)
        ->assertSee('SIMPAN');

    expect(substr_count($response->getContent(), 'type="submit"'))->toBe(1);
});

it('requires authentication to open the profile page', function (): void {
    $this->get(route('admin.profile.edit'))->assertRedirect(route('login'));
});

it('updates profile information and password in one request', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'password' => 'current-password',
        'role' => 'admin',
    ]);

    $this->actingAs($admin)->put(route('admin.profile.update'), [
        'name' => 'Admin Satu Data',
        'email' => 'updated@example.test',
        'new_password' => 'new-password-123',
        'new_password_confirmation' => 'new-password-123',
    ])->assertRedirect(route('admin.profile.edit'))
        ->assertSessionHas('status', 'Profil berhasil diperbarui.');

    $admin->refresh();

    expect($admin->name)->toBe('Admin Satu Data')
        ->and($admin->email)->toBe('updated@example.test')
        ->and(Hash::check('new-password-123', $admin->password))->toBeTrue();
});

it('updates profile information without changing the password', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'password' => 'current-password',
        'role' => 'admin',
    ]);

    $this->actingAs($admin)->put(route('admin.profile.update'), [
        'name' => 'Admin Satu Data',
        'email' => 'updated@example.test',
    ])->assertRedirect(route('admin.profile.edit'));

    $admin->refresh();

    expect($admin->name)->toBe('Admin Satu Data')
        ->and($admin->email)->toBe('updated@example.test')
        ->and(Hash::check('current-password', $admin->password))->toBeTrue();
});

it('rejects a new password identical to the current password', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'password' => 'current-password1',
        'role' => 'admin',
    ]);

    $this->actingAs($admin)->put(route('admin.profile.update'), [
        'name' => 'Changed Name',
        'email' => 'admin@example.test',
        'new_password' => 'current-password1',
        'new_password_confirmation' => 'current-password1',
    ])->assertSessionHasErrors([
        'new_password' => 'Password baru tidak boleh sama dengan password saat ini.',
    ]);

    expect($admin->fresh()->name)->not->toBe('Changed Name')
        ->and(Hash::check('current-password1', $admin->fresh()->password))->toBeTrue();
});

it('rejects email addresses outside the portal allowlist', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);

    $this->actingAs($admin)->put(route('admin.profile.update'), [
        'name' => $admin->name,
        'email' => 'outside@example.test',
    ])->assertSessionHasErrors('email');

    expect($admin->fresh()->email)->toBe('admin@example.test');
});

it('requires the new admin password to contain a number', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'password' => 'current-password',
        'role' => 'admin',
    ]);

    $this->actingAs($admin)->put(route('admin.profile.update'), [
        'name' => $admin->name,
        'email' => $admin->email,
        'new_password' => 'passwordwithoutnumber',
        'new_password_confirmation' => 'passwordwithoutnumber',
    ])->assertSessionHasErrors([
        'new_password' => 'Password baru harus mengandung minimal 1 angka dan 1 simbol.',
    ]);

    expect(Hash::check('current-password', $admin->fresh()->password))->toBeTrue();
});

it('requires the new admin password to contain a symbol', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'password' => 'current-password',
        'role' => 'admin',
    ]);

    $this->actingAs($admin)->put(route('admin.profile.update'), [
        'name' => $admin->name,
        'email' => $admin->email,
        'new_password' => 'passwordwithoutnumber1',
        'new_password_confirmation' => 'passwordwithoutnumber1',
    ])->assertSessionHasErrors([
        'new_password' => 'Password baru harus mengandung minimal 1 angka dan 1 simbol.',
    ]);
});

it('does not allow operators to open the admin profile', function (): void {
    $operator = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'operator',
    ]);

    $this->actingAs($operator)->get(route('admin.profile.edit'))->assertForbidden();
});

it('stores an uploaded admin profile photo and replaces the previous one', function (): void {
    Storage::fake('public');

    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
        'profile_photo_path' => null,
    ]);

    $this->actingAs($admin)->put(route('admin.profile.update'), [
        'name' => $admin->name,
        'email' => $admin->email,
        'profile_photo' => UploadedFile::fake()->image('admin.jpg', 300, 300),
    ])->assertRedirect(route('admin.profile.edit'));

    $firstPhoto = $admin->fresh()->profile_photo_path;
    expect($firstPhoto)->not->toBeNull();
    Storage::disk('public')->assertExists($firstPhoto);

    $this->actingAs($admin)->put(route('admin.profile.update'), [
        'name' => $admin->name,
        'email' => $admin->email,
        'profile_photo' => UploadedFile::fake()->image('admin-new.png', 300, 300),
    ])->assertRedirect(route('admin.profile.edit'));

    $secondPhoto = $admin->fresh()->profile_photo_path;
    expect($secondPhoto)->not->toBeNull()->and($secondPhoto)->not->toBe($firstPhoto);
    Storage::disk('public')->assertExists($secondPhoto);
    Storage::disk('public')->assertMissing($firstPhoto);
});
