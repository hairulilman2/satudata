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
            fputcsv($output, array_map(
                fn (string $column): ?string => $this->csvText($column),
                $indicator['table_columns'],
            ), ';');

            foreach ($indicator['table_rows'] as $row) {
                fputcsv($output, array_map(
                    fn (mixed $value): ?string => $this->csvText(
                        is_scalar($value) ? (string) $value : '—',
                    ),
                    $row,
                ), ';');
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
