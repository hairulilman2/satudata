<?php

namespace App\Http\Controllers;

use App\Services\DatasetCatalog;
use App\Services\Warehouse\ArMapData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Pindai penanda sekali untuk membuka peta AR, lalu sentuh kabupaten/kota untuk melihat dataset terbit.
 */
class ArController extends Controller
{
    public function index(): View
    {
        return view('ar.index');
    }

    public function map(Request $request, ArMapData $data): JsonResponse
    {
        $validated = $request->validate([
            'indikator' => ['nullable', 'integer', 'min:1'],
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
        ]);

        return response()
            ->json($data->map($validated['indikator'] ?? null, $validated['tahun'] ?? null))
            ->header('Cache-Control', 'public, max-age=60');
    }

    public function dataset(int $dataMasterId, DatasetCatalog $catalog): JsonResponse
    {
        $indicator = $catalog->indicators(
            null,
            dataMasterId: $dataMasterId,
            includePublishedRestrictedAccess: true,
        )->first();

        abort_if($indicator === null, 404);

        return response()->json([
            'data' => [
                'id' => (int) $indicator['id'],
                'name' => (string) $indicator['name'],
                'category' => $indicator['category'],
                'organization' => (string) $indicator['organization'],
                'year' => (string) $indicator['year'],
                'unit' => $indicator['unit'],
                'chart_points' => $indicator['chart_points'],
            ],
        ])->header('Cache-Control', 'public, max-age=60');
    }

    public function region(Request $request, string $code, ArMapData $data, DatasetCatalog $catalog): JsonResponse
    {
        $validated = $request->validate(['tahun' => ['nullable', 'integer', 'between:2000,2100']]);
        $result = $data->region($code, $validated['tahun'] ?? null);

        abort_if($result === null, 404);

        $regionKey = ArMapData::key($result['wilayah']['nama']);
        $result['kartu_dataset'] = $catalog->indicators(null, includePublishedRestrictedAccess: true)
            ->filter(fn (array $indicator): bool => collect($indicator['map_regions'] ?? [])
                ->contains(fn (mixed $region): bool => is_string($region) && ArMapData::key($region) === $regionKey))
            ->map(fn (array $indicator): array => [
                'id' => (int) $indicator['id'],
                'nama' => (string) $indicator['name'],
                'deskripsi' => $indicator['description'],
                'tahun' => (string) $indicator['year'],
                'kategori' => $indicator['category'],
                'opd' => (string) $indicator['organization'],
                'url' => route('dataset.show', $indicator['id']),
            ])
            ->values()
            ->all();

        return response()->json($result)->header('Cache-Control', 'public, max-age=60');
    }
}
