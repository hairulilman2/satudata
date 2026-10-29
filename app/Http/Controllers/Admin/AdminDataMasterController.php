<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\DataMaster;
use App\Models\Organization;
use App\Support\ActivityLogger;
use App\Support\SultengRegions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminDataMasterController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['search'] ?? '');

        return view('admin.data-induk', [
            'title' => 'Daftar Data Induk',
            'activePage' => 'daftar-data-induk',
            'dataMasters' => DataMaster::query()
                ->with(['category', 'organization', 'assignedOrganizations'])
                ->when($search !== '', function (Builder $query) use ($search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query->where('code', 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%")
                            ->orWhereHas('organization', fn (Builder $organizationQuery) => $organizationQuery
                                ->where('name', 'like', "%{$search}%"));
                    });
                })
                ->orderBy('name')
                ->paginate(10)
                ->withQueryString(),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'organizations' => Organization::query()->orderBy('name')->get(['id', 'name']),
            'defaultRegions' => SultengRegions::NAMES,
            'search' => $search,
        ]);
    }

    public function lookupByCode(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:50'],
        ]);

        $dataMaster = DataMaster::query()
            ->with(['organization:id,name', 'category:id,name'])
            ->where('code', $validated['code'])
            ->first();

        if ($dataMaster === null) {
            return response()->json(['found' => false]);
        }

        return response()->json([
            'found' => true,
            'data' => [
                'name' => $dataMaster->name,
                'organization_id' => $dataMaster->organization_id,
                'organization_name' => $dataMaster->organization->name,
                'category_id' => $dataMaster->category_id,
                'category_name' => $dataMaster->category?->name,
                'source' => $dataMaster->recommendation_request_id ? 'Rekomendasi OPD' : 'Dibuat Admin',
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:50', Rule::unique('data_masters', 'code')],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'organization_id' => ['required', 'integer', Rule::exists('organizations', 'id')],
            'access_level' => ['required', Rule::in(['public', 'shared', 'excluded'])],
            'assigned_organization_ids' => [
                'exclude_unless:access_level,excluded',
                'required',
                'array',
                'min:1',
            ],
            'assigned_organization_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('organizations', 'id'),
            ],
            'type' => ['required', Rule::in(['indicator_table', 'attachment'])],
            'required_metadata' => ['nullable', 'array'],
            'required_metadata.*' => ['string', Rule::in(['definition', 'producer', 'unit'])],
            'default_region' => ['nullable', Rule::in(SultengRegions::NAMES)],
            'column_format' => ['nullable', Rule::in(['year', 'month', 'quarter', 'semester'])],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $organization = Organization::query()->findOrFail($validated['organization_id']);
            $assignedOrganizationIds = $validated['assigned_organization_ids'] ?? [];
            unset($validated['assigned_organization_ids']);
            $dataMaster = DataMaster::query()->create([
                ...$validated,
                'required_metadata' => $validated['required_metadata'] ?? [],
            ]);
            $dataMaster->assignedOrganizations()->sync($assignedOrganizationIds);

            ActivityLogger::record(
                $request->user(),
                'Membuat Data Induk',
                "{$dataMaster->name} ditambahkan untuk {$organization->name}.",
                $organization->id,
            );
        });

        return to_route('admin.data-masters.index')->with('status', 'Data induk berhasil ditambahkan.');
    }

    public function updateAssignments(Request $request, DataMaster $dataMaster): RedirectResponse
    {
        abort_unless($dataMaster->access_level === 'excluded', 404);

        $validated = $request->validateWithBag('assignments', [
            'assigned_organization_ids' => ['required', 'array', 'min:1'],
            'assigned_organization_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('organizations', 'id'),
            ],
        ]);

        DB::transaction(fn () => $dataMaster->assignedOrganizations()->sync($validated['assigned_organization_ids']));

        return to_route('admin.data-masters.index')->with('status', 'OPD yang ditugaskan berhasil diperbarui.');
    }
}
