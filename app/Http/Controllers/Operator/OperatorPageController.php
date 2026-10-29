<?php

namespace App\Http\Controllers\Operator;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OperatorPageController extends Controller
{
    public const PAGES = [
        'data-statistik' => 'Data Statistik',
        'rekomendasi' => 'Rekomendasi',
        'log-aktivitas' => 'Log Aktivitas',
    ];

    public function __invoke(string $page): View|RedirectResponse
    {
        abort_unless(array_key_exists($page, self::PAGES), 404);

        if ($page === 'data-statistik') {
            return redirect()->route('operator.data-statistics.index');
        }

        if ($page === 'log-aktivitas') {
            return redirect()->route('operator.activity-logs.index');
        }

        if ($page === 'rekomendasi') {
            return redirect()->route('operator.recommendations.index');
        }

        return view('operator.placeholder', [
            'title' => self::PAGES[$page],
            'activePage' => $page,
        ]);
    }
}
