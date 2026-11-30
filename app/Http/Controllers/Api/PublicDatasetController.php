<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DataMaster;
use App\Models\StatisticalSubmission;
use App\Services\Blockchain\VerifySubmissionAnchor;
use App\Services\DatasetCatalog;
use App\Services\DatasetCsv;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicDatasetController extends Controller
{
    public function index(DatasetCatalog $catalog): JsonResponse
    {
        return response()->json([
            'data' => $catalog->indicators(null)->map(fn (array $indicator): array => $this->addLinks($indicator))->values(),
        ]);
    }

    public function show(DataMaster $dataMaster, DatasetCatalog $catalog): JsonResponse
    {
        $indicator = $catalog->indicators(null, $dataMaster->id)->first();
        abort_if($indicator === null, 404);

        return response()->json(['data' => $this->addLinks($indicator)]);
    }

    public function verify(DataMaster $dataMaster, DatasetCatalog $catalog, VerifySubmissionAnchor $verifier, DatasetCsv $csv): JsonResponse
    {
        abort_unless(config('blockchain.enabled'), 404);

        $indicator = $catalog->indicators(null, $dataMaster->id)->first();
        abort_if($indicator === null || $indicator['blockchain'] === null, 404);

        $submission = StatisticalSubmission::query()
            ->with('collectionTask.collectionPeriod')
            ->findOrFail($indicator['blockchain']['submission_id']);

        return response()->json(['data' => $verifier->handle($submission, $csv->hash($indicator))]);
    }

    public function download(DataMaster $dataMaster, DatasetCatalog $catalog, DatasetCsv $csv): StreamedResponse
    {
        $indicator = $catalog->indicators(null, $dataMaster->id)->first();
        abort_if($indicator === null, 404);

        $content = $csv->render($indicator);

        return response()->streamDownload(function () use ($content): void {
            echo $content;
        }, 'dataset-'.$dataMaster->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function addLinks(array $indicator): array
    {
        $indicator['links'] = [
            'self' => route('api.datasets.show', $indicator['id']),
            'download' => route('api.datasets.download', $indicator['id']),
        ];

        return $indicator;
    }
}
