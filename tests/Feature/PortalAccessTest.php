<?php

use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

uses(RefreshDatabase::class);

function whitelistUser(array $attributes = []): User
{
    return User::factory()->create(array_merge([
        'password' => Hash::make('correct-password'),
    ], $attributes));
}

it('lets a whitelisted email sign in', function (): void {
    $user = whitelistUser(['email' => 'admin@example.test', 'role' => 'admin']);

    $this->post('/login', [
        'email' => 'admin@example.test',
        'password' => 'correct-password',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('lets any email on a whitelisted domain sign in', function (): void {
    $user = whitelistUser(['email' => 'staf@sulteng.go.id', 'role' => 'operator']);

    $this->post('/login', [
        'email' => 'staf@sulteng.go.id',
        'password' => 'correct-password',
    ])->assertRedirect(route('operator.dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('lets an active operator assigned to an organization sign in without an email whitelist entry', function (): void {
    $organization = Organization::query()->create([
        'code' => '001',
        'name' => 'Dinas Pendidikan',
        'alias' => 'Dispen',
    ]);
    $user = whitelistUser([
        'email' => 'dispen@opd.com',
        'role' => 'operator',
        'organization_id' => $organization->getKey(),
    ]);

    $this->post('/login', [
        'email' => 'dispen@opd.com',
        'password' => 'correct-password',
    ])->assertRedirect(route('operator.dashboard'));

    $this->assertAuthenticatedAs($user);
    $this->get(route('operator.dashboard'))->assertOk();
});

it('rejects an email outside the access list even with the correct password', function (): void {
    whitelistUser(['email' => 'orang-luar@example.com', 'role' => 'operator']);

    $this->post('/login', [
        'email' => 'orang-luar@example.com',
        'password' => 'correct-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('keeps administrators restricted to the configured email access list', function (): void {
    config(['portal.allowed_emails' => ['@sulteng.go.id']]);
    whitelistUser(['email' => 'admin@example.test', 'role' => 'admin']);

    $this->post('/login', [
        'email' => 'admin@example.test',
        'password' => 'correct-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('does not reveal whether the email exists when access is denied', function (): void {
    whitelistUser(['email' => 'admin@example.test', 'role' => 'admin']);

    $response = $this->post('/login', [
        'email' => 'tidak-ada@example.test',
        'password' => 'correct-password',
    ]);

    $response->assertSessionHasErrors([
        'email' => 'Email atau kata sandi salah. Anda memiliki 4 percobaan lagi.',
    ]);

    $this->assertGuest();
});

it('logs denied login attempts with the email and ip address', function (): void {
    Log::spy();

    $this->post('/login', [
        'email' => 'orang-luar@example.com',
        'password' => 'correct-password',
    ]);

    Log::shouldHaveReceived('warning')
        ->withArgs(fn (string $message, array $context): bool => ($context['email'] ?? null) === 'orang-luar@example.com'
            && isset($context['ip']));
});

it('normalises the email before matching the access list', function (): void {
    whitelistUser(['email' => 'admin@example.test', 'role' => 'admin']);

    $this->post('/login', [
        'email' => '  Admin@Example.Test ',
        'password' => 'correct-password',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticated();
});

it('blocks a signed in user whose email is no longer on the access list', function (): void {
    config(['portal.allowed_emails' => ['admin@example.test']]);

    $operator = whitelistUser(['email' => 'dicabut@example.com', 'role' => 'operator']);

    $this->actingAs($operator)->get(route('operator.dashboard'))->assertForbidden();
});

it('blocks a signed in user when the access list is empty', function (): void {
    config(['portal.allowed_emails' => []]);

    $admin = whitelistUser(['email' => 'admin@example.test', 'role' => 'admin']);

    $this->actingAs($admin)->get(route('admin.dashboard'))->assertForbidden();
});

it('shows a configuration notice when the access list is empty', function (): void {
    config(['portal.allowed_emails' => []]);
    whitelistUser(['email' => 'admin@example.test', 'role' => 'admin']);

    $this->post('/login', [
        'email' => 'admin@example.test',
        'password' => 'correct-password',
    ])->assertSessionHasErrors([
        'email' => 'Akses portal belum dikonfigurasi. Isi PORTAL_ALLOWED_EMAILS di file .env.',
    ]);

    $this->assertGuest();
});

it('still sends guests to the login page', function (): void {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    $this->get(route('operator.dashboard'))->assertRedirect(route('login'));
});

it('keeps the public pages reachable without signing in', function (): void {
    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('id="backToTop"', false);
    $this->get(route('dataset'))
        ->assertOk()
        ->assertSee('id="backToTop"', false)
        ->assertSee('aria-label="Kembali ke atas"', false);
    $this->get(route('organisasi'))
        ->assertOk()
        ->assertSee('id="backToTop"', false)
        ->assertSee('aria-label="Kembali ke atas"', false);
});
