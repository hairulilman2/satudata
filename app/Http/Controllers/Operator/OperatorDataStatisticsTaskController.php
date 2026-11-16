<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use App\Models\CollectionTask;
use App\Support\SultengRegions;
use Illuminate\Http\Request;

abstract class OperatorDataStatisticsTaskController extends Controller
{
    protected function taskForOperator(Request $request, int $task): CollectionTask
    {
        return CollectionTask::query()
            ->where('organization_id', $request->user()->organization_id)
            ->with([
                'collectionPeriod.dataMaster',
                'organization',
                'submission',
            ])
            ->findOrFail($task);
    }

    protected function isOpen(CollectionTask $task): bool
    {
        $today = now()->toDateString();

        return $task->collectionPeriod->status === 'open'
            && $task->collectionPeriod->starts_on->toDateString() <= $today
            && $task->status === 'assigned'
            && ! $task->hasPassedDeadline();
    }

    protected function regionsFor(CollectionTask $task): array
    {
        $defaultRegion = SultengRegions::canonicalize((string) ($task->collectionPeriod->dataMaster->default_region ?? ''));

        if ($defaultRegion !== null && $defaultRegion !== 'Sulawesi Tengah') {
            return [$defaultRegion];
        }

        return SultengRegions::NAMES;
    }
}
