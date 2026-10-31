<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Visitor;
use App\Services\DatasetCatalog;
use App\Support\SultengRegions;

class DashboardController extends Controller
{
    /**
     * Menampilkan halaman dashboard utama Satu Data Sulteng
     */
    public function index(DatasetCatalog $catalog)
    {
        $indicators = $catalog->indicators(null);
        $normalizeRegionName = static fn (string $name): string => mb_strtolower(
            preg_replace(
                '/[\s-]+/',
                '',
                preg_replace('/^(kabupaten|kab\.?|kota)\s*/i', '', trim($name)) ?? '',
            ),
        );
        $datasetCountsByRegion = [];

        foreach (SultengRegions::NAMES as $regionName) {
            $datasetCountsByRegion[$normalizeRegionName($regionName)] = 0;
        }

        foreach ($indicators as $indicator) {
            $regions = collect($indicator['regions'] ?? [])
                ->pluck('name')
                ->filter(fn (mixed $name): bool => is_string($name))
                ->map($normalizeRegionName)
                ->unique();

            foreach ($regions as $region) {
                if (array_key_exists($region, $datasetCountsByRegion)) {
                    $datasetCountsByRegion[$region]++;
                }
            }
        }

        return view('landing.home', [
            'totalDataset' => $indicators->count(),
            'totalOrganisasi' => Organization::query()->count(),
            'totalPengunjung' => Visitor::query()->count(),
            'datasetCountsByRegion' => $datasetCountsByRegion,
        ]);
    }
}
