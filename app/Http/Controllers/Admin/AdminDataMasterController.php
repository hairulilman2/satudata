<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\DataMaster;
use App\Models\Organization;
use App\Services\IndicatorTableFileParser;
use App\Support\ActivityLogger;
use App\Support\SultengRegions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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

    public function store(Request $request, IndicatorTableFileParser $tableFileParser): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:50', Rule::unique('data_masters', 'code')],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'organization_id' => ['required', 'integer', Rule::exists('organizations', 'id')],
            'access_level' => ['required', Rule::in(['public', 'shared', 'excluded'])],
            ...$this->assignedOrganizationValidationRules($request),
            'type' => ['required', Rule::in(['indicator_table', 'attachment'])],
            'metadata_required' => ['nullable', 'boolean'],
            'default_region' => ['nullable', Rule::in(SultengRegions::NAMES)],
            'table_columns' => ['nullable', 'string', 'max:2000'],
            'table_file' => ['prohibited_unless:type,attachment', 'nullable', 'file', 'extensions:csv,xlsx', 'max:10240'],
        ]);

        $tableColumns = isset($validated['table_file'])
            ? $tableFileParser->parse($validated['table_file'])
            : $this->parseTableColumns($validated['type'], $validated['table_columns'] ?? null);
        if (isset($validated['table_file']) && $validated['type'] === 'attachment') {
            $validated['type'] = 'indicator_table';
        }
        unset($validated['table_columns'], $validated['table_file']);
        if ($validated['type'] === 'attachment') {
            $validated['column_format'] = null;
        }

        DB::transaction(function () use ($validated, $tableColumns, $request): void {
            $organization = Organization::query()->findOrFail($validated['organization_id']);
            $assignedOrganizationIds = $this->normalizeAssignedOrganizationIds($validated['assigned_organization_ids'] ?? []);
            unset($validated['assigned_organization_ids']);
            $dataMaster = DataMaster::query()->create([
                ...$validated,
                'required_metadata' => ($validated['metadata_required'] ?? false)
                    ? DataMaster::METADATA_KEYS
                    : [],
                'table_columns' => $tableColumns,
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

    public function update(Request $request, DataMaster $dataMaster, IndicatorTableFileParser $tableFileParser): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'code' => ['nullable', 'string', 'max:50', Rule::unique('data_masters', 'code')->ignore($dataMaster)],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'organization_id' => ['required', 'integer', Rule::exists('organizations', 'id')],
            'access_level' => ['required', Rule::in(['public', 'shared', 'excluded'])],
            ...$this->assignedOrganizationValidationRules($request),
            'type' => ['required', Rule::in(['indicator_table', 'attachment'])],
            'metadata_required' => ['nullable', 'boolean'],
            'default_region' => ['nullable', Rule::in(SultengRegions::NAMES)],
            'table_columns' => ['nullable', 'string', 'max:2000'],
            'table_file' => ['prohibited_unless:type,attachment', 'nullable', 'file', 'extensions:csv,xlsx', 'max:10240'],
        ]);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('editing_data_master_id', $dataMaster->id);
        }

        $validated = $validator->validated();
        $tableColumns = isset($validated['table_file'])
            ? $tableFileParser->parse($validated['table_file'])
            : $this->parseTableColumns($validated['type'], $validated['table_columns'] ?? null);
        if (isset($validated['table_file']) && $validated['type'] === 'attachment') {
            $validated['type'] = 'indicator_table';
        }
        unset($validated['table_columns'], $validated['table_file']);
        if ($validated['type'] === 'attachment') {
            $validated['column_format'] = null;
        }

        DB::transaction(function () use ($dataMaster, $validated, $tableColumns, $request): void {
            $organization = Organization::query()->findOrFail($validated['organization_id']);
            $assignedOrganizationIds = $this->normalizeAssignedOrganizationIds($validated['assigned_organization_ids'] ?? []);
            unset($validated['assigned_organization_ids']);
            $dataMaster->update([
                ...$validated,
                'required_metadata' => array_key_exists('metadata_required', $validated)
                    ? ($validated['metadata_required'] ? DataMaster::METADATA_KEYS : [])
                    : ($dataMaster->required_metadata ?? []),
                'table_columns' => $tableColumns,
            ]);
            $dataMaster->assignedOrganizations()->sync($assignedOrganizationIds);

            ActivityLogger::record(
                $request->user(),
                'Memperbarui Data Induk',
                "{$dataMaster->name} diperbarui untuk {$organization->name}.",
                $organization->id,
            );
        });

        return to_route('admin.data-masters.index')->with('status', 'Data induk berhasil diperbarui.');
    }

    public function destroy(Request $request, DataMaster $dataMaster): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($dataMaster, $request): bool {
            $dataMaster = DataMaster::query()
                ->lockForUpdate()
                ->findOrFail($dataMaster->id);

            if ($dataMaster->collectionPeriods()->exists()) {
                return false;
            }

            ActivityLogger::record(
                $request->user(),
                'Menghapus Data Induk',
                "{$dataMaster->name} dihapus.",
                $dataMaster->organization_id,
            );
            $dataMaster->delete();

            return true;
        });

        if (! $deleted) {
            return to_route('admin.data-masters.index')
                ->with('error', 'Data induk tidak dapat dihapus karena sudah memiliki periode pengumpulan.');
        }

        return to_route('admin.data-masters.index')->with('status', 'Data induk berhasil dihapus.');
    }

    private function parseTableColumns(string $type, ?string $value): ?array
    {
        if ($type !== 'indicator_table' || ! filled($value)) {
            return null;
        }

        $columns = array_map('trim', explode(',', $value));
        $normalizedColumns = array_map('mb_strtolower', $columns);

        if (count($columns) > 20
            || in_array('', $columns, true)
            || count(array_unique($normalizedColumns)) !== count($columns)
            || array_filter($columns, fn (string $column): bool => mb_strlen($column) > 80) !== []) {
            throw ValidationException::withMessages([
                'table_columns' => 'Susunan kolom harus unik, maksimal 20 kolom, dan setiap nama kolom maksimal 80 karakter.',
            ]);
        }

        return $columns;
    }

    public function updateAssignments(Request $request, DataMaster $dataMaster): RedirectResponse
    {
        abort_unless($dataMaster->access_level === 'shared', 404);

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

        return to_route('admin.data-masters.index')->with('status', 'OPD penerima akses bagi pakai berhasil diperbarui.');
    }

    private function assignedOrganizationValidationRules(Request $request): array
    {
        $allowedOrganizationIds = $request->input('access_level') === 'shared'
            ? Organization::query()->pluck('id')->all()
            : [];
        if ($request->input('access_level') === 'shared') {
            $allowedOrganizationIds[] = 'all';
        }

        return [
            'assigned_organization_ids' => [
                'exclude_unless:access_level,shared',
                'required',
                'array',
                'min:1',
                function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                    if ($request->input('access_level') === 'shared'
                        && is_array($value)
                        && in_array('all', $value, true)
                        && count($value) > 1) {
                        $fail('Pilih Semua OPD atau OPD tertentu, bukan keduanya.');
                    }
                },
            ],
            'assigned_organization_ids.*' => [
                'exclude_unless:access_level,shared',
                'distinct',
                Rule::in($allowedOrganizationIds),
            ],
        ];
    }

    private function normalizeAssignedOrganizationIds(array $assignedOrganizationIds): array
    {
        return in_array('all', $assignedOrganizationIds, true)
            ? []
            : $assignedOrganizationIds;
    }
}
