<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CollectionTask;
use App\Models\StatisticalSubmission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminDataStatisticsController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['pending', 'approved', 'revision', 'late', 'locked'])],
        ]);
        $search = trim($validated['search'] ?? '');
        $status = $validated['status'] ?? '';

        $expiredTask = fn (Builder $query) => $query
            ->where(function (Builder $query): void {
                $query->where('status', CollectionTask::STATUS_LOCKED)
                    ->orWhere(function (Builder $query): void {
                        $query->whereIn('status', [CollectionTask::STATUS_ASSIGNED, CollectionTask::STATUS_REVISION])
                            ->where(function (Builder $query): void {
                                $query->where(function (Builder $query): void {
                                    $query->whereNotNull('deadline_at')
                                        ->where('deadline_at', '<', now());
                                })->orWhere(function (Builder $query): void {
                                    $query->whereNull('deadline_at')
                                        ->whereHas('collectionPeriod', fn (Builder $periodQuery) => $periodQuery
                                            ->whereDate('ends_on', '<', today()));
                                });
                            });
                    });
            });

        $tasks = CollectionTask::query()
            ->with([
                'collectionPeriod.dataMaster',
                'organization',
                'submission.submitter',
                'submission.reviewer',
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->whereHas('collectionPeriod.dataMaster', function (Builder $dataQuery) use ($search): void {
                        $dataQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    })->orWhereHas('organization', function (Builder $organizationQuery) use ($search): void {
                        $organizationQuery->where('name', 'like', "%{$search}%");
                    });
                });
            })
            ->when($status === 'pending', fn (Builder $query) => $query->whereHas('submission', fn (Builder $submissionQuery) => $submissionQuery->where('status', StatisticalSubmission::STATUS_PENDING)))
            ->when($status === 'approved', fn (Builder $query) => $query->whereHas('submission', fn (Builder $submissionQuery) => $submissionQuery->where('status', StatisticalSubmission::STATUS_APPROVED)))
            ->when($status === 'revision', fn (Builder $query) => $query->whereHas('submission', fn (Builder $submissionQuery) => $submissionQuery->where('status', StatisticalSubmission::STATUS_REVISION)))
            ->when($status === 'late', fn (Builder $query) => $query->where(function (Builder $query) use ($expiredTask): void {
                $query->whereHas('submission', fn (Builder $submissionQuery) => $submissionQuery->where('is_late', true))
                    ->orWhere($expiredTask);
            }))
            ->when($status === 'locked', fn (Builder $query) => $query->where($expiredTask))
            ->orderByDesc('issued_at')
            ->paginate(10)
            ->withQueryString();

        return view('admin.data-statistik', [
            'title' => 'Data Statistik',
            'activePage' => 'data-statistik',
            'tasks' => $tasks,
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'defaultRevisionHours' => 72,
        ]);
    }
}
