<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CollectionPeriod;
use App\Models\CollectionTask;
use App\Models\DataMaster;
use App\Models\StatisticalSubmission;
use App\Support\ActivityLogger;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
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
        $validator = Validator::make($request->all(), [
            'data_master_id' => ['required', 'integer', Rule::exists('data_masters', 'id')],
            'starts_on' => ['required', 'date_format:d/m/Y,Y-m-d'],
            'ends_on' => ['required', 'date_format:d/m/Y,Y-m-d'],
        ]);
        $this->validateDateOrder($validator, $request);
        $validated = $validator->validate();
        $validated['starts_on'] = $this->normalizeDateInput($validated['starts_on']);
        $validated['ends_on'] = $this->normalizeDateInput($validated['ends_on']);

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
                "{$period->name} untuk {$dataMaster->name} dibuka bagi {$dataMaster->organization->name} sampai "
                    .CarbonImmutable::parse($period->ends_on)->translatedFormat('d M Y').'.',
                $dataMaster->organization_id,
            );
        });

        return to_route('admin.collection-periods.index')
            ->with('status', 'Periode dibuka dan satu lembar tugas diterbitkan kepada OPD.');
    }

    public function update(Request $request, CollectionPeriod $period): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => ['required', 'string', 'max:255'],
            'starts_on' => ['required', 'date_format:d/m/Y,Y-m-d'],
            'ends_on' => ['required', 'date_format:d/m/Y,Y-m-d'],
        ]);
        $this->validateDateOrder($validator, $request);

        if ($validator->fails()) {
            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('editing_period_id', $period->id);
        }

        $validated = $validator->validated();
        $validated['starts_on'] = $this->normalizeDateInput($validated['starts_on']);
        $validated['ends_on'] = $this->normalizeDateInput($validated['ends_on']);

        DB::transaction(function () use ($period, $validated, $request): void {
            $period->update($validated);

            ActivityLogger::record(
                $request->user(),
                'Memperbarui Periode Pengumpulan',
                "Periode {$period->name} diperbarui.",
                $period->dataMaster->organization_id,
            );
        });

        return to_route('admin.collection-periods.index')
            ->with('status', 'Periode pengumpulan berhasil diperbarui.');
    }

    public function destroy(Request $request, CollectionPeriod $period): RedirectResponse
    {
        $deleted = DB::transaction(function () use ($period, $request): bool {
            $period = CollectionPeriod::query()
                ->lockForUpdate()
                ->findOrFail($period->id);

            if ($period->tasks()->whereHas('submission')->exists()) {
                return false;
            }

            ActivityLogger::record(
                $request->user(),
                'Menghapus Periode Pengumpulan',
                "Periode {$period->name} dihapus.",
                $period->dataMaster->organization_id,
            );
            $period->delete();

            return true;
        });

        if (! $deleted) {
            return to_route('admin.collection-periods.index')
                ->with('error', 'Periode tidak dapat dihapus karena sudah memiliki kiriman data.');
        }

        return to_route('admin.collection-periods.index')
            ->with('status', 'Periode pengumpulan berhasil dihapus.');
    }

    private function validateDateOrder(\Illuminate\Validation\Validator $validator, Request $request): void
    {
        $validator->after(function (\Illuminate\Validation\Validator $validator) use ($request): void {
            if ($validator->errors()->has('starts_on') || $validator->errors()->has('ends_on')) {
                return;
            }

            $startsOn = $this->normalizeDateInput((string) $request->input('starts_on'));
            $endsOn = $this->normalizeDateInput((string) $request->input('ends_on'));

            if ($endsOn < $startsOn) {
                $validator->errors()->add('ends_on', 'Batas akhir harus sama dengan atau setelah tanggal mulai.');
            }
        });
    }

    private function normalizeDateInput(string $date): string
    {
        return str_contains($date, '/')
            ? CarbonImmutable::createFromFormat('!d/m/Y', $date)->format('Y-m-d')
            : $date;
    }
}
