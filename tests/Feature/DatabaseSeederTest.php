<?php

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('creates one usable administrator when seeded repeatedly', function (): void {
    $this->seed(DatabaseSeeder::class);
    $this->seed(DatabaseSeeder::class);

    $admin = User::query()->where('email', 'admin@satudata.com')->firstOrFail();

    expect($admin->role)->toBe('admin')
        ->and(Hash::check('password12', $admin->password))->toBeTrue();

    $this->assertDatabaseCount('users', 1);
});

it('allows the seeded administrator to sign in and reach the administrator dashboard', function (): void {
    $this->seed(DatabaseSeeder::class);

    $this->post('/login', [
        'email' => 'admin@satudata.com',
        'password' => 'password12',
    ])->assertRedirect(route('admin.dashboard'));

    $this->get(route('admin.dashboard'))->assertOk()->assertSee('Dashboard Admin');
});
