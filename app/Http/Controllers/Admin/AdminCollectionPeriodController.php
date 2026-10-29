<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CollectionPeriod;
use App\Models\CollectionTask;
use App\Models\DataMaster;
use App\Models\StatisticalSubmission;
use App\Support\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminCollectionPeriodController extends Controller
{
    public function index(): View
    {
        return view('admin.periode-pengumpulan', [
            'title' => 'Periode Pengumpulan',
            'activePage' => 'periode-pengumpulan',
            'tasks' => CollectionTask::query()
                ->with(['collectionPeriod.dataMaster', 'organization', 'submission'])
                ->orderByDesc('issued_at')
                ->paginate(10),
            'dataMasters' => DataMaster::query()
                ->with('organization:id,name')
                ->withCount([
                    'collectionPeriods as approved_submissions_count' => fn (Builder $query) => $query
                        ->whereHas('tasks.submission', fn (Builder $submissionQuery) => $submissionQuery
                            ->where('status', StatisticalSubmission::STATUS_APPROVED)),
                ])
                ->orderBy('name')
                ->get(['id', 'code', 'name', 'organization_id']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'data_master_id' => ['required', 'integer', Rule::exists('data_masters', 'id')],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $dataMaster = DataMaster::query()
                ->lockForUpdate()
                ->findOrFail($validated['data_master_id']);
            $hasApprovedSubmission = StatisticalSubmission::query()
                ->where('status', StatisticalSubmission::STATUS_APPROVED)
                ->whereHas('collectionTask.collectionPeriod', fn (Builder $query) => $query
                    ->where('data_master_id', $dataMaster->id))
                ->exists();
            $periodType = $hasApprovedSubmission ? 'Pembaruan' : 'Pengumpulan Awal';
            $period = CollectionPeriod::query()->create([
                'data_master_id' => $dataMaster->id,
                'name' => mb_substr("{$periodType} {$dataMaster->name} ".substr($validated['starts_on'], 0, 4), 0, 255),
                'starts_on' => $validated['starts_on'],
                'ends_on' => $validated['ends_on'],
                'status' => 'open',
            ]);

            $period->tasks()->create([
                'organization_id' => $dataMaster->organization_id,
                'status' => 'assigned',
                'issued_at' => now(),
            ]);

            ActivityLogger::record(
                $request->user(),
                'Membuka Periode Pengumpulan',
                "{$period->name} untuk {$dataMaster->name} dibuka bagi {$dataMaster->organization->name} sampai {$period->ends_on->translatedFormat('d M Y')}.",
                $dataMaster->organization_id,
            );
        });

        return to_route('admin.collection-periods.index')
            ->with('status', 'Periode dibuka dan satu lembar tugas diterbitkan kepada OPD.');
    }
}
