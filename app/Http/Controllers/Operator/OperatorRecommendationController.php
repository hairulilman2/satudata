<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\RecommendationRequest;
use App\Support\ActivityLogger;
use App\Support\SultengRegions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OperatorRecommendationController extends Controller
{
    public function index(Request $request): View
    {
        return view('operator.recommendations', [
            'activePage' => 'rekomendasi',
            'organizationName' => $request->user()->organization?->name ?? 'Perangkat Daerah',
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
            'regions' => SultengRegions::options(),
            'recommendations' => RecommendationRequest::query()
                ->where('organization_id', $request->user()->organization_id)
                ->with(['reviewer:id,name', 'category:id,name'])
                ->orderByDesc('created_at')
                ->paginate(10),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'table_name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'region' => ['required', 'string', Rule::in(SultengRegions::options())],
            'requested_columns' => ['required', 'string', 'max:2000'],
            'justification' => ['required', 'string', 'min:10', 'max:2000'],
        ]);
        $columns = array_map('trim', explode(',', $validated['requested_columns']));
        $normalizedColumns = array_map('mb_strtolower', $columns);

        if (count($columns) > 20
            || in_array('', $columns, true)
            || count(array_unique($normalizedColumns)) !== count($columns)
            || array_filter($columns, fn (string $column): bool => mb_strlen($column) > 80) !== []) {
            throw ValidationException::withMessages([
                'requested_columns' => 'Susunan kolom harus unik, maksimal 20 kolom, dan setiap nama kolom maksimal 80 karakter.',
            ]);
        }

        DB::transaction(function () use ($request, $validated): void {
            $recommendation = RecommendationRequest::query()->create([
                ...$validated,
                'requested_schedule' => null,
                'organization_id' => $request->user()->organization_id,
                'requested_by' => $request->user()->id,
                'status' => 'pending',
            ]);

            ActivityLogger::record(
                $request->user(),
                'Mengajukan Rekomendasi',
                "Permintaan rekomendasi #{$recommendation->id} untuk {$recommendation->table_name} dikirim.",
            );
        });

        return to_route('operator.recommendations.index')
            ->with('status', 'Permintaan rekomendasi berhasil dikirim kepada Admin.');
    }
}
