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

    $this->get(route('admin.dashboard'))->assertOk()->assertSee('Dashboard Admin');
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
