<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DataMaster;
use App\Services\DatasetCatalog;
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

    public function download(DataMaster $dataMaster, DatasetCatalog $catalog): StreamedResponse
    {
        $indicator = $catalog->indicators(null, $dataMaster->id)->first();
        abort_if($indicator === null, 404);

        return response()->streamDownload(function () use ($indicator): void {
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                abort(500, 'Berkas CSV gagal dibuat.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Kode Dataset', 'Nama Dataset', 'Tahun', 'Periode', 'Wilayah', 'Nilai', 'Satuan']);

            foreach ($indicator['observations'] as $observation) {
                fputcsv($output, [
                    $this->csvText($indicator['code']),
                    $this->csvText($indicator['name']),
                    $observation['year'],
                    $this->csvText($observation['period']),
                    $this->csvText($observation['region']),
                    $observation['value'],
                    $this->csvText($indicator['unit']),
                ]);
            }

            fclose($output);
        }, 'dataset-'.$dataMaster->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function csvText(?string $value): ?string
    {
        return $value !== null && preg_match('/^[\s]*[=+\-@]/u', $value)
            ? "'".$value
            : $value;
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
