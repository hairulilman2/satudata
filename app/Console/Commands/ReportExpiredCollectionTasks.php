<?php

namespace App\Console\Commands;

use App\Models\CollectionTask;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

class ReportExpiredCollectionTasks extends Command
{
    protected $signature = 'collection-tasks:report-expired';

    protected $description = 'Lock collection tasks that passed their submission deadline';

    public function handle(): int
    {
        $lockedCount = CollectionTask::query()
            ->whereIn('status', [CollectionTask::STATUS_ASSIGNED, CollectionTask::STATUS_REVISION])
            ->where(function (Builder $query): void {
                $query->where(function (Builder $query): void {
                    $query->whereNotNull('deadline_at')
                        ->where('deadline_at', '<', now());
                })->orWhere(function (Builder $query): void {
                    $query->whereNull('deadline_at')
                        ->whereHas('collectionPeriod', fn (Builder $periodQuery) => $periodQuery
                            ->whereDate('ends_on', '<', today()));
                });
            })
            ->update(['status' => CollectionTask::STATUS_LOCKED]);

        $this->info("{$lockedCount} tugas dikunci karena melewati batas pengumpulan.");

        return self::SUCCESS;
    }
}
