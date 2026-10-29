<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\CollectionPeriod;
use App\Models\CollectionTask;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OperatorDataStatisticsController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'between:2000,2100'],
            'status' => ['nullable', Rule::in(['pending', 'submitted', 'revision', 'unavailable'])],
        ]);
        $organizationId = $request->user()->organization_id;
        $today = now()->toDateString();
        $search = trim($validated['search'] ?? '');

        $tasks = CollectionTask::query()
            ->where('organization_id', $organizationId)
            ->with(['collectionPeriod.dataMaster', 'submission'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->whereHas('collectionPeriod.dataMaster', function (Builder $dataQuery) use ($search): void {
                    $dataQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('code', 'like', "%{$search}%");
                });
            })
            ->when(isset($validated['year']), fn (Builder $query) => $query->whereHas(
                'collectionPeriod',
                fn (Builder $periodQuery) => $periodQuery->whereYear('starts_on', $validated['year']),
            ))
            ->when(($validated['status'] ?? null) === 'pending', function (Builder $query) use ($today): void {
                $query->where('status', 'assigned')
                    ->whereHas('collectionPeriod', fn (Builder $periodQuery) => $periodQuery
                        ->where('status', 'open')
                        ->whereDate('starts_on', '<=', $today))
                    ->where(function (Builder $query) use ($today): void {
                        $query->where(function (Builder $query) use ($today): void {
                            $query->whereNull('deadline_at')
                                ->whereHas('collectionPeriod', fn (Builder $periodQuery) => $periodQuery
                                    ->whereDate('ends_on', '>=', $today));
                        })->orWhere(function (Builder $query): void {
                            $query->whereNotNull('deadline_at')
                                ->where('deadline_at', '>=', now());
                        });
                    });
            })
            ->when(($validated['status'] ?? null) === 'submitted', fn (Builder $query) => $query
                ->where('status', 'submitted'))
            ->when(($validated['status'] ?? null) === 'revision', fn (Builder $query) => $query
                ->where('status', 'revision'))
            ->when(($validated['status'] ?? null) === 'unavailable', function (Builder $query) use ($today): void {
                $query->where(function (Builder $query) use ($today): void {
                    $query->where('status', 'locked')
                        ->orWhere(function (Builder $query) use ($today): void {
                            $query->where('status', 'assigned')
                                ->where(function (Builder $query) use ($today): void {
                                    $query->where(function (Builder $query): void {
                                        $query->whereNotNull('deadline_at')
                                            ->where('deadline_at', '<', now());
                                    })
                                        ->orWhere(function (Builder $query) use ($today): void {
                                            $query->whereNull('deadline_at')
                                                ->whereHas('collectionPeriod', fn (Builder $periodQuery) => $periodQuery
                                                    ->whereDate('ends_on', '<', $today));
                                        })
                                        ->orWhereHas('collectionPeriod', fn (Builder $periodQuery) => $periodQuery
                                            ->where('status', '!=', 'open')
                                            ->orWhereDate('starts_on', '>', $today));
                                });
                        });
                });
            })
            ->orderByDesc('issued_at')
            ->paginate(10)
            ->withQueryString();

        $years = CollectionPeriod::query()
            ->whereHas('tasks', fn (Builder $query) => $query->where('organization_id', $organizationId))
            ->orderByDesc('starts_on')
            ->pluck('starts_on')
            ->map(fn ($date): string => substr((string) $date, 0, 4))
            ->unique()
            ->sortDesc()
            ->values();

        return view('operator.data-statistik.index', [
            'activePage' => 'data-statistik',
            'tasks' => $tasks,
            'years' => $years,
            'filters' => [
                'search' => $search,
                'year' => $validated['year'] ?? '',
                'status' => $validated['status'] ?? '',
            ],
        ]);
    }
}
