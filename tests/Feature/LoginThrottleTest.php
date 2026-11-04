<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function throttleUser(): User
{
    return User::factory()->create([
        'email' => 'admin@example.test',
        'password' => Hash::make('correct-password'),
        'role' => 'admin',
    ]);
}

it('removes the forgot password link from the login page', function (): void {
    $this->get('/login')->assertOk()->assertDontSee('Lupa kata sandi');
});

it('locks login for three minutes after five failed attempts', function (): void {
    $user = throttleUser();

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        if ($attempt < 5) {
            $response->assertSessionHasErrors([
                'email' => "Email atau kata sandi salah. Anda memiliki ".(5 - $attempt)." percobaan lagi.",
            ]);
        }
    }

    expect(session('errors')->first('email'))->toContain('3 menit');

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'correct-password',
    ])->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toContain('3 menit');
    $this->assertGuest();

    $this->travel(4)->minutes();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'correct-password',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('escalates the lockout to five minutes and then ten minutes', function (): void {
    $user = throttleUser();

    for ($attempt = 1; $attempt <= 5; $attempt++) {
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    expect(session('errors')->first('email'))->toContain('3 menit');

    $this->travel(181)->seconds();

    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');
    }

    expect(session('errors')->first('email'))->toContain('5 menit');

    $this->travel(301)->seconds();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toContain('10 menit');

    $this->travel(601)->seconds();

    $this->post('/login', [
        'email' => $user->email,
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toContain('10 menit');
    $this->assertGuest();
});
