<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CollectionTask;
use App\Support\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminCollectionTaskExtensionController extends Controller
{
    public function extend(Request $request, CollectionTask $task): RedirectResponse
    {
        $validated = $request->validate([
            'extension_hours' => ['required', 'integer', 'between:1,720'],
            'extension_note' => ['nullable', 'string', 'max:2000'],
            'return_to' => ['nullable', Rule::in(['data-statistics'])],
        ]);

        DB::transaction(function () use ($request, $task, $validated): void {
            $lockedTask = CollectionTask::query()
                ->with(['collectionPeriod', 'submission'])
                ->lockForUpdate()
                ->findOrFail($task->id);

            $isRevisionTask = $lockedTask->submission?->needsRevision() ?? false;

            abort_if(
                $lockedTask->submission()->exists() && ! $isRevisionTask,
                409,
                'Data untuk tugas ini sudah dikirim.',
            );

            $extensionHours = (int) $validated['extension_hours'];
            $grantedUntil = now()->addHours($extensionHours);

            $lockedTask->update([
                'status' => $isRevisionTask
                    ? CollectionTask::STATUS_REVISION
                    : CollectionTask::STATUS_ASSIGNED,
                'deadline_at' => $grantedUntil,
                'extension_hours' => $extensionHours,
                'extension_granted_at' => now(),
                'extension_note' => $validated['extension_note'] ?? null,
            ]);

            ActivityLogger::record(
                $request->user(),
                'Memberi Tambahan Waktu',
                "Tugas {$lockedTask->collectionPeriod->dataMaster->name} untuk {$lockedTask->collectionPeriod->name} diberi tambahan waktu {$extensionHours} jam sampai {$grantedUntil->translatedFormat('d M Y, H:i')}.",
                $lockedTask->organization_id,
            );
        });

        $route = ($validated['return_to'] ?? null) === 'data-statistics'
            ? 'admin.data-statistics.index'
            : 'admin.collection-periods.index';

        return to_route($route)
            ->with('status', 'Tambahan waktu keterlambatan diberikan kepada Perangkat Daerah.');
    }
}
