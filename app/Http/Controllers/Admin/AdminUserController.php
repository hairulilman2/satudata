<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\User;
use App\Support\ActivityLogger;
use App\Support\PortalAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');

        $users = User::query()
            ->where('role', 'operator')
            ->with('organization')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhereHas('organization', fn (Builder $organizationQuery) => $organizationQuery
                            ->where('name', 'like', "%{$search}%"));
                });
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'organizations' => Organization::query()->orderBy('name')->get(['id', 'name', 'alias']),
            'search' => $search,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'organization_id' => ['required', 'integer', 'exists:organizations,id'],
        ]);

        $user = DB::transaction(function () use ($validated, $request): User {
            $user = User::query()->create([
                'name' => Str::headline(Str::before($validated['email'], '@')),
                'email' => $validated['email'],
                'password' => $validated['password'],
                'password_visible' => $validated['password'],
                'role' => 'operator',
                'organization_id' => $validated['organization_id'],
                'is_active' => true,
            ]);

            ActivityLogger::record(
                $request->user(),
                'Menambahkan Pengguna OPD',
                "Akun {$user->name} dibuat untuk {$user->organization->name}.",
                $user->organization_id,
            );

            return $user;
        });

        return to_route('admin.users.index')->with([
            'status' => 'Pengguna berhasil ditambahkan.',
            'portal_access_warning' => ! PortalAccess::allowsUser($user),
        ]);
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === 'operator', 404);

        DB::transaction(function () use ($user, $request): void {
            $user->is_active = ! $user->is_active;
            $user->save();

            ActivityLogger::record(
                $request->user(),
                $user->is_active ? 'Mengaktifkan Pengguna OPD' : 'Menonaktifkan Pengguna OPD',
                "Akun {$user->name} untuk " . ($user->organization?->name ?? 'OPD') . " diperbarui.",
                $user->organization_id,
            );
        });

        return to_route('admin.users.index')->with(
            'status',
            $user->is_active ? 'Pengguna berhasil diaktifkan.' : 'Pengguna berhasil dinonaktifkan.',
        );
    }
}
