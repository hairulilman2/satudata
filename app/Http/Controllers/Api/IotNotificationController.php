<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CollectionTask;
use App\Models\RecommendationRequest;
use App\Models\StatisticalSubmission;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IotNotificationController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $token = (string) config('services.iot.token');

        if ($token === '' || ! hash_equals($token, (string) $request->header('X-IOT-TOKEN'))) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $pendingRecommendations = RecommendationRequest::query()
            ->where('status', 'pending')
            ->count();

        $pendingSubmissions = StatisticalSubmission::query()
            ->where('status', StatisticalSubmission::STATUS_PENDING)
            ->count();

        $lockedTasksQuery = CollectionTask::query()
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
                            ->whereHas('collectionPeriod', fn ($periodQuery) => $periodQuery
                                ->whereDate('ends_on', '<', today()));
                    });
            });

        $lockedTasks = (clone $lockedTasksQuery)->count();
        $lockedOpds = (clone $lockedTasksQuery)
            ->whereNotNull('organization_id')
            ->distinct()
            ->count('organization_id');

        $pending = $pendingRecommendations + $pendingSubmissions + $lockedTasks;

        return response()->json([
            'pending' => $pending,
            'recommendations' => $pendingRecommendations,
            'review_data' => $pendingSubmissions,
            'locked_opds' => $lockedOpds,
            'pending_recommendations' => $pendingRecommendations,
            'pending_submissions' => $pendingSubmissions,
            'locked_tasks' => $lockedTasks,
            'message' => $pending > 0
                ? 'Ada rekomendasi, data untuk direview, atau OPD yang terkunci'
                : 'Tidak ada rekomendasi, data untuk direview, atau OPD terkunci',
        ]);
    }
}
