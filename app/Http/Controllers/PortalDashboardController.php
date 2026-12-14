<?php

namespace App\Http\Controllers;

use App\Models\CollectionPeriod;
use App\Models\CollectionTask;
use App\Models\Organization;
use App\Models\RecommendationRequest;
use App\Models\StatisticalSubmission;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalDashboardController extends Controller
{
    public function admin(): View
    {
        $taskCount = CollectionTask::query()->count();
        $publishedTaskCount = StatisticalSubmission::query()
            ->where('status', StatisticalSubmission::STATUS_APPROVED)
            ->count();
        $pendingSubmissions = StatisticalSubmission::query()
            ->where('status', StatisticalSubmission::STATUS_PENDING);
        $pendingRecommendations = RecommendationRequest::query()
            ->where('status', 'pending');

        $draftTasksCount = CollectionTask::query()
            ->whereDoesntHave('submission')
            ->where('status', CollectionTask::STATUS_ASSIGNED)
            ->where(function ($query): void {
                $query->where(function ($query): void {
                    $query->whereNull('deadline_at')
                        ->whereHas('collectionPeriod', fn ($periodQuery) => $periodQuery
                            ->whereDate('ends_on', '>=', today()));
                })->orWhere(function ($query): void {
                    $query->whereNotNull('deadline_at')
                        ->where('deadline_at', '>=', now());
                });
            })
            ->count();

        $lockedTasksCount = CollectionTask::query()
            ->whereDoesntHave('submission')
            ->where(function ($query): void {
                $query->where('status', CollectionTask::STATUS_LOCKED)
                    ->orWhere(function ($query): void {
                        $query->where('status', CollectionTask::STATUS_ASSIGNED)
                            ->whereNotNull('deadline_at')
                            ->where('deadline_at', '<', now());
                    })
                    ->orWhere(function ($query): void {
                        $query->where('status', CollectionTask::STATUS_ASSIGNED)
                            ->whereNull('deadline_at')
                            ->whereHas('collectionPeriod', fn ($periodQuery) => $periodQuery->whereDate('ends_on', '<', today()));
                    });
            })
            ->count();

        $organizations = $this->organizationDashboardSummaries();

        $activePeriods = CollectionPeriod::query()
            ->where('status', 'open')
            ->whereDate('starts_on', '<=', today())
            ->whereDate('ends_on', '>=', today())
            ->with('dataMaster:id,name')
            ->withCount('tasks')
            ->withCount([
                'tasks as submitted_tasks_count' => fn ($query) => $query->whereHas('submission'),
            ])
            ->orderBy('ends_on')
            ->limit(4)
            ->get();

        return view('admin.dashboard', [
            'taskCount' => $taskCount,
            'publishedPercentage' => $taskCount > 0
                ? (int) round($publishedTaskCount / $taskCount * 100)
                : 0,
            'draftTasksCount' => $draftTasksCount,
            'pendingReviewCount' => StatisticalSubmission::query()
                ->where('status', StatisticalSubmission::STATUS_PENDING)
                ->count(),
            'revisionTasksCount' => StatisticalSubmission::query()
                ->where('status', StatisticalSubmission::STATUS_REVISION)
                ->count(),
            'lockedTasksCount' => $lockedTasksCount,
            'pendingSubmissionsCount' => (clone $pendingSubmissions)->count(),
            'recommendationRequestsCount' => (clone $pendingRecommendations)->count(),
            'organizations' => $organizations,
            'activePeriods' => $activePeriods,
            'pendingSubmissions' => $pendingSubmissions
                ->with([
                    'collectionTask.collectionPeriod.dataMaster',
                    'collectionTask.organization',
                ])
                ->orderByDesc('submitted_at')
                ->limit(4)
                ->get(),
            'recommendationRequests' => $pendingRecommendations
                ->with('organization:id,name')
                ->orderByDesc('created_at')
                ->limit(4)
                ->get(),
        ]);
    }

    /**
     * @return array<int, array{name: string, task_count: int, submitted_count: int, completion_percentage: int}>
     */
    private function organizationDashboardSummaries(): array
    {
        $organizationModels = Organization::query()
            ->withCount('collectionTasks')
            ->withCount([
                'collectionTasks as submitted_tasks_count' => fn ($query) => $query->whereHas('submission'),
            ])
            ->orderBy('name')
            ->get(['id', 'name']);

        $organizations = [];

        foreach ($organizationModels as $organization) {
            $taskCount = (int) $organization->getAttribute('collection_tasks_count');
            $submittedCount = (int) $organization->getAttribute('submitted_tasks_count');
            $name = $organization->getAttribute('name');

            $organizations[] = [
                'name' => \is_string($name) && $name !== '' ? $name : 'OPD '.$organization->getKey(),
                'task_count' => $taskCount,
                'submitted_count' => $submittedCount,
                'completion_percentage' => $taskCount > 0
                    ? (int) round($submittedCount / $taskCount * 100)
                    : 0,
            ];
        }

        return collect($organizations)
            ->sortBy('completion_percentage')
            ->values()
            ->all();
    }

    public function operator(Request $request): View
    {
        $organizationId = $request->user()->organization_id;
        $today = today()->toDateString();
        $now = now();

        $availableDraftTasks = static fn (Builder $query): Builder => $query
            ->where('organization_id', $organizationId)
            ->where('status', CollectionTask::STATUS_ASSIGNED)
            ->whereDoesntHave('submission')
            ->whereHas('collectionPeriod', fn (Builder $periodQuery) => $periodQuery
                ->where('status', 'open')
                ->whereDate('starts_on', '<=', $today))
            ->where(function (Builder $query) use ($today, $now): void {
                $query->where(function (Builder $query) use ($today): void {
                    $query->whereNull('deadline_at')
                        ->whereHas('collectionPeriod', fn (Builder $periodQuery) => $periodQuery
                            ->whereDate('ends_on', '>=', $today));
                })->orWhere(function (Builder $query) use ($now): void {
                    $query->whereNotNull('deadline_at')
                        ->where('deadline_at', '>=', $now);
                });
            });

        $lockedTasks = static fn (Builder $query): Builder => $query
            ->where('organization_id', $organizationId)
            ->where(function (Builder $query) use ($today, $now): void {
                $query->where('status', CollectionTask::STATUS_LOCKED)
                    ->orWhere(function (Builder $query) use ($today, $now): void {
                        $query->whereIn('status', [
                            CollectionTask::STATUS_ASSIGNED,
                            CollectionTask::STATUS_REVISION,
                        ])->where(function (Builder $query) use ($today, $now): void {
                            $query->where(function (Builder $query) use ($now): void {
                                $query->whereNotNull('deadline_at')
                                    ->where('deadline_at', '<', $now);
                            })->orWhere(function (Builder $query) use ($today): void {
                                $query->whereNull('deadline_at')
                                    ->whereHas('collectionPeriod', fn (Builder $periodQuery) => $periodQuery
                                        ->whereDate('ends_on', '<', $today));
                            });
                        });
                    });
            });

        $taskCount = CollectionTask::query()
            ->where('organization_id', $organizationId)
            ->count();
        $publishedTaskCount = StatisticalSubmission::query()
            ->where('status', StatisticalSubmission::STATUS_APPROVED)
            ->whereHas('collectionTask', fn (Builder $query) => $query
                ->where('organization_id', $organizationId))
            ->count();
        $draftTaskCount = $availableDraftTasks(CollectionTask::query())->count();
        $lockedTaskCount = $lockedTasks(CollectionTask::query())->count();

        $activePeriods = CollectionPeriod::query()
            ->where('status', 'open')
            ->whereDate('starts_on', '<=', $today)
            ->whereDate('ends_on', '>=', $today)
            ->whereHas('tasks', fn (Builder $query) => $query
                ->where('organization_id', $organizationId))
            ->with('dataMaster:id,name')
            ->withCount([
                'tasks as operator_tasks_count' => fn (Builder $query) => $query
                    ->where('organization_id', $organizationId),
                'tasks as submitted_tasks_count' => fn (Builder $query) => $query
                    ->where('organization_id', $organizationId)
                    ->whereHas('submission'),
                'tasks as revision_tasks_count' => fn (Builder $query) => $query
                    ->where('organization_id', $organizationId)
                    ->whereHas('submission', fn (Builder $submissionQuery) => $submissionQuery
                        ->where('status', StatisticalSubmission::STATUS_REVISION)),
                'tasks as draft_tasks_count' => $availableDraftTasks,
                'tasks as locked_tasks_count' => $lockedTasks,
            ])
            ->orderBy('ends_on')
            ->limit(4)
            ->get();

        return view('operator.dashboard', [
            'activePage' => null,
            'publishedPercentage' => $taskCount > 0
                ? (int) round($publishedTaskCount / $taskCount * 100)
                : 0,
            'draftTasksCount' => $draftTaskCount,
            'pendingReviewCount' => StatisticalSubmission::query()
                ->where('status', StatisticalSubmission::STATUS_PENDING)
                ->whereHas('collectionTask', fn (Builder $query) => $query
                    ->where('organization_id', $organizationId))
                ->count(),
            'revisionTasksCount' => StatisticalSubmission::query()
                ->where('status', StatisticalSubmission::STATUS_REVISION)
                ->whereHas('collectionTask', fn (Builder $query) => $query
                    ->where('organization_id', $organizationId))
                ->count(),
            'lockedTasksCount' => $lockedTaskCount,
            'tasks' => CollectionTask::query()
                ->where('organization_id', $organizationId)
                ->with(['collectionPeriod.dataMaster', 'submission'])
                ->orderByRaw(
                    'CASE WHEN status = ? THEN 0 WHEN status = ? THEN 1 WHEN status = ? THEN 2 ELSE 3 END',
                    [
                        CollectionTask::STATUS_LOCKED,
                        CollectionTask::STATUS_REVISION,
                        CollectionTask::STATUS_ASSIGNED,
                    ],
                )
                ->orderByRaw('CASE WHEN deadline_at IS NULL THEN 1 ELSE 0 END')
                ->orderBy('deadline_at')
                ->orderByDesc('issued_at')
                ->limit(8)
                ->get(),
            'activePeriods' => $activePeriods,
            'taskCount' => $taskCount,
        ]);
    }
}
