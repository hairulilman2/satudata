<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Warehouse\IndicatorTrendReport;
use App\Services\Warehouse\OpdPerformanceReport;
use App\Services\Warehouse\RegionCompletenessReport;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class AdminPageController extends Controller
{
    public const PAGES = [
        'data-statistik' => 'Data Statistik',
        'rekomendasi' => 'Rekomendasi',
        'kategori' => 'Kategori',
        'sumber-data' => 'Sumber Data',
        'cetak-laporan' => 'Cetak Laporan',
        'log-aktivitas' => 'Log Aktivitas',
    ];

    public function __invoke(string $page, OpdPerformanceReport $performance, RegionCompletenessReport $completeness, IndicatorTrendReport $trend): View|RedirectResponse
    {
        abort_unless(array_key_exists($page, self::PAGES), 404);

        if ($page === 'data-statistik') {
            return redirect()->route('admin.data-statistics.index');
        }

        if ($page === 'log-aktivitas') {
            return redirect()->route('admin.activity-logs.index');
        }

        if ($page === 'rekomendasi') {
            return redirect()->route('admin.recommendations.index');
        }

        if ($page === 'kategori') {
            return view('admin.kategori', [
                'title' => self::PAGES[$page],
                'activePage' => $page,
            ]);
        }

        if ($page === 'cetak-laporan') {
            return view('admin.reports.index', [
                'title' => self::PAGES[$page],
                'activePage' => $page,
                'reports' => AdminReportController::REPORTS,
                'reportYears' => [
                    'kinerja-opd' => $performance->years(),
                    'sumber-data' => $completeness->years(),
                    'tren-indikator' => $trend->years(),
                ],
            ]);
        }

        return view('admin.placeholder', [
            'title' => self::PAGES[$page],
            'activePage' => $page,
        ]);
    }
}
