<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\PortalAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const FAILED_MESSAGE = 'Email, kata sandi, atau jenis akun tidak sesuai.';

    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route($this->dashboardRouteForRole(Auth::user()->role));
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $credentials['email'] = mb_strtolower(trim($credentials['email']));

        if (! Auth::attempt($credentials + ['is_active' => true], $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => self::FAILED_MESSAGE])
                ->onlyInput('email');
        }

        $user = Auth::user();

        if (! $user instanceof User || ! PortalAccess::allowsUser($user)) {
            Log::warning('Login ditolak karena akun tidak memiliki akses portal.', [
                'email' => $credentials['email'],
                'ip' => $request->ip(),
                'daftar_akses_terisi' => PortalAccess::isConfigured(),
            ]);

            Auth::logout();

            return back()
                ->withErrors(['email' => PortalAccess::isConfigured()
                    ? self::FAILED_MESSAGE
                    : 'Akses portal belum dikonfigurasi. Isi PORTAL_ALLOWED_EMAILS di file .env.'])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        if ($user->role === 'operator' && $user->profile_completed_at === null) {
            return redirect()->route('operator.profile.edit');
        }

        return redirect()->intended(route($this->dashboardRouteForRole($user->role)));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function showRegisterForm(): RedirectResponse
    {
        return redirect()->route('login');
    }

    private function dashboardRouteForRole(string $role): string
    {
        return match ($role) {
            'admin' => 'admin.dashboard',
            'operator' => 'operator.dashboard',
            default => 'dashboard',
        };
    }
}
