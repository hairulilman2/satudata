<?php

namespace App\Http\Controllers\Operator;

use App\Actions\Operator\SubmitStatisticalSubmission;
use App\Models\CollectionTask;
use App\Models\StatisticalSubmission;
use App\Support\ActivityLogger;
use App\Services\Operator\StatisticalSubmissionInput;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class OperatorStatisticalSubmissionController extends OperatorDataStatisticsTaskController
{
    public function store(
        Request $request,
        int $task,
        StatisticalSubmissionInput $submissionInput,
        SubmitStatisticalSubmission $submitSubmission,
    ): RedirectResponse {
        $collectionTask = $this->taskForOperator($request, $task);
        $isRevision = $collectionTask->needsRevision();

        abort_if($collectionTask->submission()->exists() && ! $isRevision, 409, 'Tugas ini sudah dikirim.');
        abort_unless(
            $isRevision
                ? ! $collectionTask->hasPassedDeadline()
                : ($collectionTask->status === 'assigned' && $this->isOpen($collectionTask)),
            403,
        );

        $dataMaster = $collectionTask->collectionPeriod->dataMaster;
        $regions = $this->regionsFor($collectionTask);
        $editableRecommendationRows = ($dataMaster->table_columns ?? []) !== [];
        $regionColumnIndex = collect($dataMaster->table_columns ?? [])->search(
            fn (string $column): bool => in_array(mb_strtolower(trim($column)), ['daerah', 'wilayah'], true),
        );
        $sultengRegionListOnly = $dataMaster->default_region === 'Sulawesi Tengah'
            && count($dataMaster->table_columns ?? []) === 1
            && $regionColumnIndex === 0;
        $canImportTableFile = $editableRecommendationRows && ! $sultengRegionListOnly;
        $recommendationUsesSultengRegions = $editableRecommendationRows
            && $regionColumnIndex !== false
            && $dataMaster->default_region === 'Sulawesi Tengah'
            && ! $sultengRegionListOnly;
        $validated = $request->validate($submissionInput->validationRules(
            $dataMaster->required_metadata ?? [],
            $dataMaster->type === 'indicator_table',
            $regions,
            $dataMaster->table_columns ?? [],
            $editableRecommendationRows,
            $recommendationUsesSultengRegions,
            $canImportTableFile,
            $sultengRegionListOnly,
        ));
        $tableData = null;
        $upload = null;

        if ($dataMaster->type === 'indicator_table') {
            $tableData = $submissionInput->build(
                $collectionTask,
                $validated,
                $regions,
                $dataMaster->table_columns ?? [],
                $editableRecommendationRows,
                $recommendationUsesSultengRegions,
                $sultengRegionListOnly,
            );
            $upload = $editableRecommendationRows
                ? $request->file('table_file')
                : (($validated['input_mode'] ?? null) === 'template' ? $request->file('template_file') : null);
        } else {
            $upload = $request->file('file');
        }

        $submitSubmission->handle($collectionTask, $request->user(), $validated, $upload, $tableData, $isRevision);

        return to_route('operator.data-statistics.index')
            ->with('status', $isRevision
                ? 'Revisi data statistik berhasil dikirim dan menunggu tinjauan Admin.'
                : 'Data statistik berhasil dikirim.');
    }

    public function withdraw(Request $request, int $task): RedirectResponse
    {
        $filePath = DB::transaction(function () use ($request, $task): ?string {
            $submission = StatisticalSubmission::query()
                ->where('collection_task_id', $task)
                ->whereHas('collectionTask', fn (Builder $query) => $query
                    ->where('organization_id', $request->user()->organization_id))
                ->lockForUpdate()
                ->firstOrFail();
            $collectionTask = CollectionTask::query()
                ->with('collectionPeriod.dataMaster')
                ->lockForUpdate()
                ->findOrFail($submission->collection_task_id);

            abort_unless(
                $submission->isPendingReview(),
                409,
                'Kiriman sudah ditinjau dan tidak dapat ditarik kembali.',
            );
            abort_if(
                $submission->admin_opened_at !== null,
                409,
                'Admin sudah membuka kiriman ini sehingga tidak dapat ditarik kembali.',
            );
            abort_unless(
                $collectionTask->status === CollectionTask::STATUS_SUBMITTED
                    && $collectionTask->collectionPeriod->status === 'open'
                    && $collectionTask->collectionPeriod->starts_on->toDateString() <= today()->toDateString()
                    && ! $collectionTask->hasPassedDeadline(),
                403,
                'Tugas tidak lagi tersedia untuk ditarik kembali.',
            );

            $filePath = $submission->file_path;
            $dataName = $collectionTask->collectionPeriod->dataMaster->name;
            $periodName = $collectionTask->collectionPeriod->name;
            $organizationId = $collectionTask->organization_id;

            $submission->delete();
            $collectionTask->update(['status' => CollectionTask::STATUS_ASSIGNED]);

            ActivityLogger::record(
                $request->user(),
                'Menarik Kembali Data Statistik',
                "Kiriman {$dataName} untuk {$periodName} ditarik kembali sebelum dibuka Admin.",
                $organizationId,
            );

            return $filePath;
        });

        if ($filePath !== null && ! Storage::disk('local')->delete($filePath)) {
            report(new RuntimeException('Berkas kiriman gagal dihapus setelah data statistik ditarik kembali.'));
        }

        return to_route('operator.data-statistics.show', $task)
            ->with('status', 'Kiriman berhasil ditarik kembali. Status data sekarang draf.');
    }
}
