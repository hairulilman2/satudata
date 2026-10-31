<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\PortalAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const FAILED_MESSAGE = 'Email, kata sandi, atau jenis akun tidak sesuai.';

    private const PORTAL_GUARDS = ['admin', 'operator'];

    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $credentials['email'] = mb_strtolower(trim($credentials['email']));

        $user = User::query()
            ->where('email', $credentials['email'])
            ->where('is_active', true)
            ->first();

        if (
            ! $user instanceof User
            || ! in_array($user->role, self::PORTAL_GUARDS, true)
            || ! Hash::check($credentials['password'], $user->password)
        ) {
            return back()
                ->withErrors(['email' => self::FAILED_MESSAGE])
                ->onlyInput('email');
        }

        if (! PortalAccess::allowsUser($user)) {
            Log::warning('Login ditolak karena akun tidak memiliki akses portal.', [
                'email' => $credentials['email'],
                'ip' => $request->ip(),
                'daftar_akses_terisi' => PortalAccess::isConfigured(),
            ]);

            return back()
                ->withErrors(['email' => PortalAccess::isConfigured()
                    ? self::FAILED_MESSAGE
                    : 'Akses portal belum dikonfigurasi. Isi PORTAL_ALLOWED_EMAILS di file .env.'])
                ->onlyInput('email');
        }

        Auth::guard($user->role)->login($user, $request->boolean('remember'));

        $request->session()->regenerate();

        if ($user->role === 'operator' && $user->profile_completed_at === null) {
            return redirect()->route('operator.profile.edit');
        }

        return redirect()->intended(route($this->dashboardRouteForRole($user->role)));
    }

    public function logout(Request $request): RedirectResponse
    {
        foreach (self::PORTAL_GUARDS as $guard) {
            Auth::guard($guard)->logout();
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function logoutAdmin(Request $request): RedirectResponse
    {
        return $this->logoutPortalGuard($request, 'admin');
    }

    public function logoutOperator(Request $request): RedirectResponse
    {
        return $this->logoutPortalGuard($request, 'operator');
    }

    private function logoutPortalGuard(Request $request, string $guard): RedirectResponse
    {
        Auth::guard($guard)->logout();
        $request->session()->regenerateToken();

        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }

        if (Auth::guard('operator')->check()) {
            return redirect()->route('operator.dashboard');
        }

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
