<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Visitor;
use App\Services\DatasetCatalog;
use App\Support\SultengRegions;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Menampilkan halaman dashboard utama Satu Data Sulteng
     */
    public function index(Request $request, DatasetCatalog $catalog)
    {
        $indicators = $catalog->indicators(null, includePublishedRestrictedAccess: true);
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
            $regions = collect($indicator['map_regions'] ?? [])
                ->map($normalizeRegionName)
                ->unique();

            foreach ($regions as $region) {
                if (array_key_exists($region, $datasetCountsByRegion)) {
                    $datasetCountsByRegion[$region]++;
                }
            }
        }

        $monthlyStatistics = [];
        $years = [now()->year];
        foreach ($indicators as $indicator) {
            $publishedAt = CarbonImmutable::parse($indicator['published_at']);
            $year = $publishedAt->year;
            $month = $publishedAt->month - 1;
            $years[] = $year;
            $monthlyStatistics[$year]['datasets'][$month] = ($monthlyStatistics[$year]['datasets'][$month] ?? 0) + 1;
        }

        $driver = DB::connection()->getDriverName();
        $monthGrouping = match ($driver) {
            'sqlite' => "CAST(strftime('%Y', created_at) AS INTEGER) as year, CAST(strftime('%m', created_at) AS INTEGER) as month",
            'mysql', 'mariadb' => 'YEAR(created_at) as year, MONTH(created_at) as month',
            'pgsql' => 'EXTRACT(YEAR FROM created_at)::integer as year, EXTRACT(MONTH FROM created_at)::integer as month',
            'sqlsrv' => 'DATEPART(YEAR, created_at) as year, DATEPART(MONTH, created_at) as month',
            default => throw new \LogicException("Monthly visitor statistics are not supported for the [{$driver}] database driver."),
        };
        $visitorStatistics = Visitor::query()
            ->whereNotNull('created_at')
            ->selectRaw($monthGrouping)
            ->selectRaw('COUNT(*) as total')
            ->groupBy('year', 'month')
            ->get();

        foreach ($visitorStatistics as $statistic) {
            $year = (int) $statistic->year;
            $month = (int) $statistic->month - 1;
            $years[] = $year;
            $monthlyStatistics[$year]['views'][$month] = (int) $statistic->total;
        }

        $chartYears = range(min($years), max($years));
        foreach ($chartYears as $year) {
            $monthlyStatistics[$year] = [
                'datasets' => array_values(array_replace(array_fill(0, 12, 0), $monthlyStatistics[$year]['datasets'] ?? [])),
                'views' => array_values(array_replace(array_fill(0, 12, 0), $monthlyStatistics[$year]['views'] ?? [])),
            ];
        }

        $currentYear = now()->year;
        $previousYear = $currentYear - 1;
        $growthFor = static function (int $current, int $previous): array {
            $difference = $current - $previous;
            $direction = match (true) {
                $difference > 0 => 'up',
                $difference < 0 => 'down',
                default => 'neutral',
            };

            return [
                'current' => $current,
                'previous' => $previous,
                'direction' => $direction,
                'label' => $difference === 0
                    ? '→0%'
                    : ($previous === 0
                        ? '↑Baru'
                        : ($difference > 0 ? '↑' : '↓').(int) round(abs($difference) / $previous * 100).'%'),
            ];
        };
        $yearlyGrowth = [
            'datasets' => $growthFor(
                array_sum($monthlyStatistics[$currentYear]['datasets'] ?? []),
                array_sum($monthlyStatistics[$previousYear]['datasets'] ?? []),
            ),
            'organizations' => $growthFor(
                Organization::query()->whereYear('created_at', $currentYear)->count(),
                Organization::query()->whereYear('created_at', $previousYear)->count(),
            ),
            'visitors' => $growthFor(
                array_sum($monthlyStatistics[$currentYear]['views'] ?? []),
                array_sum($monthlyStatistics[$previousYear]['views'] ?? []),
            ),
        ];

        $perPage = 4;
        $totalDataset = $indicators->count();
        $lastPage = max(1, (int) ceil($totalDataset / $perPage));
        $currentPage = min(LengthAwarePaginator::resolveCurrentPage('dataset_page'), $lastPage);
        $recentDatasets = new LengthAwarePaginator(
            $indicators->forPage($currentPage, $perPage)->values(),
            $totalDataset,
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'query' => $request->query(),
                'pageName' => 'dataset_page',
            ],
        );

        return view('landing.home', [
            'totalDataset' => $totalDataset,
            'totalOrganisasi' => Organization::query()->count(),
            'totalPengunjung' => Visitor::query()->count(),
            'datasetCountsByRegion' => $datasetCountsByRegion,
            'recentDatasets' => $recentDatasets,
            'monthlyStatistics' => $monthlyStatistics,
            'chartYears' => $chartYears,
            'yearlyGrowth' => $yearlyGrowth,
        ]);
    }
}
