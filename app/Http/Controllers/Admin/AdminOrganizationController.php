<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminOrganizationController extends Controller
{
    public function index(): View
    {
        return view('admin.index', [
            'organizations' => Organization::query()->orderBy('code')->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:organizations,code'],
            'name' => ['required', 'string', 'max:255'],
            'alias' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $organization = Organization::create($validated);
            ActivityLogger::record(
                $request->user(),
                'Menambahkan Perangkat Daerah',
                "Perangkat daerah {$organization->name} ditambahkan.",
                $organization->id,
            );
        });

        return to_route('admin.organizations.index')->with('status', 'Perangkat daerah berhasil ditambahkan.');
    }

    public function update(Request $request, Organization $organization): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', Rule::unique('organizations', 'code')->ignore($organization)],
            'name' => ['required', 'string', 'max:255'],
            'alias' => ['nullable', 'string', 'max:100'],
        ]);

        DB::transaction(function () use ($organization, $validated, $request): void {
            $organization->update($validated);
            ActivityLogger::record(
                $request->user(),
                'Memperbarui Perangkat Daerah',
                "Data perangkat daerah {$organization->name} diperbarui.",
                $organization->id,
            );
        });

        return to_route('admin.organizations.index')->with('status', 'Perangkat daerah berhasil diperbarui.');
    }

    public function destroy(Request $request, Organization $organization): RedirectResponse
    {
        DB::transaction(function () use ($organization, $request): void {
            ActivityLogger::record(
                $request->user(),
                'Menghapus Perangkat Daerah',
                "Perangkat daerah {$organization->name} dihapus.",
                $organization->id,
            );
            $organization->delete();
        });

        return to_route('admin.organizations.index')->with('status', 'Perangkat daerah berhasil dihapus.');
    }
}