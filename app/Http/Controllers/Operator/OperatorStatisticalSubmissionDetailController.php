<?php

namespace App\Http\Controllers\Operator;

use App\Models\CollectionTask;
use App\Models\DataMaster;
use App\Services\Blockchain\SubmissionChainSummary;
use App\Services\Blockchain\VerifySubmissionAnchor;
use App\Support\SultengRegions;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OperatorStatisticalSubmissionDetailController extends OperatorDataStatisticsTaskController
{
    private const METADATA_LABELS = [
        'definition' => 'Deskripsi',
        'producer' => 'Produsen Data',
        'unit' => 'Satuan',
        'coverage' => 'Cakupan Wilayah',
        'frequency' => 'Frekuensi Pembaruan',
        'data_year' => 'Tahun Data',
        'source' => 'Sumber Data',
    ];

    /** Verifikasi keaslian data milik OPD ini terhadap catatan blockchain. */
    public function verifyBlockchain(Request $request, int $task, VerifySubmissionAnchor $verifier): JsonResponse
    {
        $submission = $this->taskForOperator($request, $task)->submission;

        abort_unless(config('blockchain.enabled') && $submission?->isApproved(), 404);

        $submission->loadMissing('collectionTask.collectionPeriod');

        return response()->json(['data' => $verifier->handle($submission, null, true)]);
    }

    public function show(Request $request, int $task, SubmissionChainSummary $chainSummary): View
    {
        $collectionTask = $this->taskForOperator($request, $task);
        $dataMaster = $collectionTask->collectionPeriod->dataMaster;
        $tableColumns = $dataMaster->table_columns ?? [];
        $regions = $this->regionsFor($collectionTask);
        $editableRecommendationRows = $tableColumns !== [];
        $regionColumnIndex = collect($tableColumns)->search(
            fn (string $column): bool => in_array(mb_strtolower(trim($column)), ['daerah', 'wilayah'], true),
        );
        $sultengRegionListOnly = $dataMaster->default_region === 'Sulawesi Tengah'
            && count($tableColumns) === 1
            && $regionColumnIndex === 0;
        $editableRecommendationRows = $editableRecommendationRows && ! $sultengRegionListOnly;
        $canImportTableFile = $editableRecommendationRows;
        $recommendationUsesSultengRegions = $editableRecommendationRows
            && $regionColumnIndex !== false
            && $dataMaster->default_region === 'Sulawesi Tengah';
        $currentYear = (int) $collectionTask->collectionPeriod->starts_on->format('Y');
        $historicalYears = [$currentYear - 2, $currentYear - 1];
        $historicalValues = array_fill_keys($historicalYears, array_fill_keys($regions, null));

        if ($dataMaster->type === 'indicator_table' && $tableColumns === []) {
            $from = sprintf('%d-01-01', $currentYear - 2);
            $until = sprintf('%d-01-01', $currentYear);

            $pastTasks = CollectionTask::query()
                ->where('organization_id', $collectionTask->organization_id)
                ->whereHas('collectionPeriod', fn (Builder $query) => $query
                    ->where('data_master_id', $collectionTask->collectionPeriod->data_master_id)
                    ->where('starts_on', '>=', $from)
                    ->where('starts_on', '<', $until))
                ->with(['collectionPeriod', 'submission'])
                ->orderByDesc('issued_at')
                ->get();

            foreach ($pastTasks as $pastTask) {
                $year = (int) $pastTask->collectionPeriod->starts_on->format('Y');
                $pastValues = $pastTask->submission?->table_data['values'] ?? [];

                foreach ($pastValues as $row) {
                    $region = $row['region'] ?? null;
                    $value = $row['value'] ?? null;

                    if (isset($historicalValues[$year])
                        && array_key_exists($region, $historicalValues[$year])
                        && $historicalValues[$year][$region] === null
                        && $value !== null) {
                        $historicalValues[$year][$region] = $value;
                    }
                }
            }
        }

        $submission = $collectionTask->submission;
        $needsRevision = $submission !== null && $submission->needsRevision();
        $canRevise = $needsRevision
            && $collectionTask->needsRevision()
            && ! $collectionTask->hasPassedDeadline();
        $revisionValues = [];
        $revisionRows = [];
        $revisionRegionMapping = [];
        $revisionMetadata = $submission?->metadata ?? [];
        $revisionVisualization = $submission?->table_data['visualization'] ?? [];
        $revisionChartType = 'line';
        $revisionInputMode = 'grid';

        if ($submission?->table_data !== null) {
            $revisionRows = $submission->table_data['rows'] ?? [];
            $revisionRegionMapping = $submission->table_data['region_mapping'] ?? [];
            foreach ($submission->table_data['values'] ?? [] as $row) {
                $index = array_search($row['region'] ?? null, $regions, true);

                if ($index !== false) {
                    $revisionValues[$index] = $row['value'] ?? null;
                }
            }

            $revisionChartType = in_array($submission->table_data['chart_type'] ?? null, ['line', 'bar', 'donut'], true)
                ? $submission->table_data['chart_type']
                : 'line';
            $revisionInputMode = $submission->table_data['input_mode'] ?? 'grid';
        }

        $isOpen = $this->isOpen($collectionTask);
        $canWithdrawSubmission = ($submission?->isPendingReview() ?? false)
            && $submission->admin_opened_at === null
            && $collectionTask->status === CollectionTask::STATUS_SUBMITTED
            && $collectionTask->collectionPeriod->status === 'open'
            && $collectionTask->collectionPeriod->starts_on->toDateString() <= now()->toDateString()
            && ! $collectionTask->hasPassedDeadline();

        return view('operator.data-statistik.show', [
            'activePage' => 'data-statistik',
            'task' => $collectionTask,
            'regions' => $regions,
            'tableColumns' => $tableColumns,
            'editableRecommendationRows' => $editableRecommendationRows,
            'canImportTableFile' => $canImportTableFile,
            'recommendationUsesSultengRegions' => $recommendationUsesSultengRegions,
            'sultengRegionListOnly' => $sultengRegionListOnly,
            'recommendationRegionColumnIndex' => $regionColumnIndex === false ? null : $regionColumnIndex,
            'currentYear' => $currentYear,
            'historicalYears' => $historicalYears,
            'historicalValues' => $historicalValues,
            'regionCodes' => SultengRegions::KEMENDAGRI_CODES,
            'recommendationRegionCodes' => $editableRecommendationRows
                ? array_intersect_key(SultengRegions::KEMENDAGRI_CODES, array_flip($regions))
                : [],
            'metadataLabels' => self::METADATA_LABELS,
            'metadataCoverageOptions' => SultengRegions::metadataCoverageOptions(),
            'metadataFrequencyOptions' => ['Tahunan', 'Semesteran', 'Triwulanan'],
            'requiredMetadata' => array_values(array_intersect(
                array_keys(self::METADATA_LABELS),
                array_unique([
                    ...DataMaster::SUBMISSION_REQUIRED_METADATA,
                    ...($dataMaster->required_metadata ?? []),
                ]),
            )),
            'metadataDefaults' => [
                'coverage' => $dataMaster->default_region ?? '',
                'frequency' => [
                    'year' => 'Tahunan',
                    'quarter' => 'Triwulanan',
                    'semester' => 'Semesteran',
                ][$dataMaster->column_format] ?? '',
                'data_year' => $currentYear,
                'producer' => $collectionTask->organization->name,
            ],
            'chain' => $submission === null ? null : $chainSummary->for($submission),
            'isOpen' => $isOpen,
            'canWithdrawSubmission' => $canWithdrawSubmission,
            'needsRevision' => $needsRevision,
            'canRevise' => $canRevise,
            'showForm' => $canRevise || ($isOpen && $submission === null),
            'revisionValues' => $revisionValues,
            'revisionRows' => $revisionRows,
            'revisionRegionMapping' => $revisionRegionMapping,
            'revisionVisualization' => $revisionVisualization,
            'revisionMetadata' => $revisionMetadata,
            'revisionChartType' => $revisionChartType,
            'revisionInputMode' => $revisionInputMode,
        ]);
    }
}
