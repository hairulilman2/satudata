<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\LoginThrottle;
use App\Support\PortalAccess;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class AuthController extends Controller
{
    private const PORTAL_ACCESS_DENIED_MESSAGE = 'Email, kata sandi, atau jenis akun tidak sesuai.';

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
        $ip = $request->ip();

        if (($remaining = LoginThrottle::lockedSeconds($credentials['email'], $ip)) > 0) {
            return back()
                ->withErrors(['email' => self::lockoutMessage($remaining)])
                ->onlyInput('email');
        }

        $user = User::query()
            ->where('email', $credentials['email'])
            ->where('is_active', true)
            ->first();

        if (
            ! $user instanceof User
            || ! in_array($user->role, self::PORTAL_GUARDS, true)
            || ! Hash::check($credentials['password'], $user->password)
        ) {
            $lockSeconds = LoginThrottle::hit($credentials['email'], $ip);

            if ($user instanceof User) {
                Log::warning('Login ditolak karena kredensial tidak valid.', [
                    'email' => $credentials['email'],
                    'ip' => $ip,
                    'user_found' => true,
                ]);
            } else {
                Log::warning('Login ditolak karena akun tidak ditemukan.', [
                    'email' => $credentials['email'],
                    'ip' => $ip,
                    'user_found' => false,
                ]);
            }

            return back()
                ->withErrors(['email' => $lockSeconds > 0
                    ? self::lockoutMessage($lockSeconds)
                    : self::failedLoginMessage(
                        LoginThrottle::remainingAttempts($credentials['email'], $ip)
                    )])
                ->onlyInput('email');
        }

        if (! PortalAccess::allowsUserForLogin($user)) {
            Log::warning('Login ditolak karena akun tidak memiliki akses portal.', [
                'email' => $credentials['email'],
                'ip' => $request->ip(),
                'daftar_akses_terisi' => PortalAccess::isConfigured(),
                'user_found' => true,
            ]);

            return back()
                ->withErrors(['email' => PortalAccess::isConfigured()
                    ? self::PORTAL_ACCESS_DENIED_MESSAGE
                    : 'Akses portal belum dikonfigurasi. Isi PORTAL_ALLOWED_EMAILS di file .env.'])
                ->onlyInput('email');
        }

        LoginThrottle::clear($credentials['email'], $ip);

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

    private static function lockoutMessage(int $seconds): string
    {
        $minutes = max(1, (int) ceil($seconds / 60));

        return "Terlalu banyak percobaan login. Silakan tunggu {$minutes} menit sebelum mencoba lagi.";
    }

    private static function failedLoginMessage(int $remainingAttempts): string
    {
        return "Email atau kata sandi salah. Anda memiliki {$remainingAttempts} percobaan lagi.";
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
