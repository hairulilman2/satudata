<?php

namespace App\Http\Controllers;

use App\Services\Warehouse\ArMapData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Prototipe AR: arahkan kamera HP ke gambar peta Sulawesi Tengah, peta 3D muncul, lalu sentuh kabupaten/kota
 * untuk melihat dataset publiknya. Data diambil dari warehouse dan hanya yang berakses publik.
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

    public function region(Request $request, string $code, ArMapData $data): JsonResponse
    {
        $validated = $request->validate(['tahun' => ['nullable', 'integer', 'between:2000,2100']]);
        $result = $data->region($code, $validated['tahun'] ?? null);

        abort_if($result === null, 404);

        return response()->json($result)->header('Cache-Control', 'public, max-age=60');
    }
}
