<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('logs an administrator into the administrator dashboard', function (): void {
    $user = User::factory()->create([
        'email' => 'admin@example.test',
        'password' => Hash::make('correct-password'),
        'role' => 'admin',
    ]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'correct-password',
    ])->assertRedirect(route('admin.dashboard'));

    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Dashboard Monitoring Data Statistik')
        ->assertSee('Perlu tindakan Admin')
        ->assertSee('Matriks Kepatuhan OPD')
        ->assertDontSee('adminLeafletMap')
        ->assertDontSee('Ringkasan portal');
});

it('logs an operator into the operator dashboard', function (): void {
    $user = User::factory()->create([
        'email' => 'operator@example.test',
        'password' => Hash::make('correct-password'),
        'role' => 'operator',
    ]);

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'correct-password',
    ])->assertRedirect(route('operator.dashboard'));

    $this->get(route('operator.dashboard'))->assertOk()->assertSee('Dashboard Staf / Operator');
});

it('does not require role selection on the login page', function (): void {
    $user = User::factory()->create([
        'email' => 'operator@example.test',
        'password' => Hash::make('correct-password'),
        'role' => 'operator',
    ]);

    $this->get('/login')->assertOk()->assertDontSee('Masuk sebagai');

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'correct-password',
    ])->assertRedirect(route('operator.dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('adds security headers and a nonce to inline scripts', function (): void {
    $response = $this->get(route('dashboard'));
    $contentSecurityPolicy = $response->headers->get('Content-Security-Policy');

    $response->assertOk()
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

    expect($contentSecurityPolicy)->toContain("script-src 'self' 'nonce-");
    expect($response->getContent())->toMatch('/<script nonce="[A-Za-z0-9]{40}">/');
});

it('keeps an administrator and an operator signed in at the same time', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'password' => Hash::make('correct-password'),
        'role' => 'admin',
    ]);
    $operator = User::factory()->create([
        'email' => 'operator@example.test',
        'password' => Hash::make('correct-password'),
        'role' => 'operator',
    ]);

    $this->post('/login', [
        'email' => $admin->email,
        'password' => 'correct-password',
    ])->assertRedirect(route('admin.dashboard'));

    $this->post('/login', [
        'email' => $operator->email,
        'password' => 'correct-password',
    ])->assertRedirect(route('operator.dashboard'));

    $this->assertAuthenticatedAs($admin, 'admin');
    $this->assertAuthenticatedAs($operator, 'operator');

    $this->get(route('admin.dashboard'))->assertOk();
    $this->get(route('operator.dashboard'))->assertOk();

    $this->post(route('admin.logout'))->assertRedirect(route('operator.dashboard'));

    $this->assertGuest('admin');
    $this->assertAuthenticatedAs($operator, 'operator');
});

it('prevents administrators and operators from opening each other dashboards', function (): void {
    $admin = User::factory()->create(['role' => 'admin']);
    $operator = User::factory()->create(['role' => 'operator']);

    $this->actingAs($admin)->get(route('operator.dashboard'))->assertForbidden();
    $this->actingAs($operator)->get(route('admin.dashboard'))->assertForbidden();
});

it('requires authentication to open role dashboards and logs users out securely', function (): void {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));

    $user = User::factory()->create(['role' => 'operator']);

    $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));
    $this->assertGuest();
});
