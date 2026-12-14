<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Warehouse\IndicatorTrendReport;
use App\Services\Warehouse\OpdPerformanceReport;
use App\Services\Warehouse\RegionCompletenessReport;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
    /** Laporan yang dihitung dari tabel data warehouse (dw_*) dan memakai pilihan tahun. */
    public const WAREHOUSE_REPORTS = ['kinerja-opd', 'sumber-data', 'tren-indikator'];

    public const REPORTS = [
        'pengguna' => [
            'title' => 'Laporan Pengguna',
            'description' => 'Daftar semua operator OPD',
            'theme' => 'red',
            'icon' => 'users',
        ],
        'kinerja-opd' => [
            'title' => 'Laporan Kinerja OPD',
            'description' => 'Ketepatan dan kelengkapan data per OPD',
            'theme' => 'blue',
            'icon' => 'trend',
        ],
        'sumber-data' => [
            'title' => 'Laporan Sumber Data',
            'description' => 'Kelengkapan data tiap indikator per kabupaten/kota',
            'theme' => 'yellow',
            'icon' => 'chart',
        ],
        'tren-indikator' => [
            'title' => 'Laporan Tren Indikator',
            'description' => 'Perubahan nilai indikator tiap kabupaten/kota dari tahun ke tahun',
            'theme' => 'green',
            'icon' => 'map',
        ],
    ];

    public function export(Request $request, string $report, string $format, OpdPerformanceReport $performance, RegionCompletenessReport $completeness, IndicatorTrendReport $trend): View|StreamedResponse
    {
        abort_unless(array_key_exists($report, self::REPORTS), 404);
        abort_unless(in_array($format, ['pdf', 'csv'], true), 404);

        $title = self::REPORTS[$report]['title'];
        $printTitle = $title;
        $note = null;

        if (in_array($report, self::WAREHOUSE_REPORTS, true)) {
            $loadedAt = $performance->lastLoadedAt();
            $loadedNote = $loadedAt === null
                ? 'Data warehouse belum dimuat. Jalankan: php artisan dw:load'
                : 'Sumber: data warehouse, terakhir dimuat '.$loadedAt->setTimezone(config('app.timezone'))->format('d/m/Y H:i').'.';

            [$source, $caveat, $headers] = match ($report) {
                'kinerja-opd' => [
                    $performance,
                    'Skor = 50% ketepatan waktu + 30% kelengkapan + 20% skor revisi.',
                    OpdPerformanceReport::HEADERS,
                ],
                'sumber-data' => [
                    $completeness,
                    'Kelengkapan dihitung dari 13 kabupaten/kota yang punya nilai pada tahun data tersebut.',
                    RegionCompletenessReport::HEADERS,
                ],
                'tren-indikator' => [
                    $trend,
                    'Nilai dibandingkan dengan tahun terdekat sebelumnya yang punya data; peringkat hanya antarkabupaten/kota.',
                    IndicatorTrendReport::HEADERS,
                ],
            };

            $year = $this->requestedYear($request, $source->years()[0]);
            $rows = $source->forYear($year)['csv_rows'];
            $printTitle = "{$title} Tahun {$year}";
            $note = "{$loadedNote} {$caveat}";
        } else {
            [$headers, $rows] = $this->reportRows($report);
        }

        if ($format === 'pdf') {
            return view('admin.reports.print', [
                'title' => $printTitle,
                'headers' => $headers,
                'rows' => $rows,
                'note' => $note,
            ]);
        }

        return response()->streamDownload(function () use ($headers, $rows): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Tidak dapat membuat berkas laporan.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $headers, ';', '"', '');

            foreach ($rows as $row) {
                fputcsv($output, array_map($this->spreadsheetSafeValue(...), $row), ';', '"', '');
            }

            fclose($output);
        }, Str::slug($title).'-'.now()->format('Ymd').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function requestedYear(Request $request, int $default): int
    {
        $year = (int) $request->query('tahun', $default);

        return $year >= 2000 && $year <= 2100 ? $year : $default;
    }

    /**
     * @return array{0: array<int, string>, 1: array<int, array<int, string>>}
     */
    private function reportRows(string $report): array
    {
        return match ($report) {
            'pengguna' => [
                ['Nama Pengguna', 'Email', 'Perangkat Daerah', 'Status'],
                User::query()
                    ->where('role', 'operator')
                    ->with('organization:id,name')
                    ->orderBy('name')
                    ->get()
                    ->map(fn (User $user): array => [
                        $user->name,
                        $user->email,
                        $user->organization?->name ?? '-',
                        $user->is_active ? 'Aktif' : 'Nonaktif',
                    ])
                    ->all(),
            ],
            default => [[], []],
        };
    }

    private function spreadsheetSafeValue(string $value): string
    {
        return preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $value) === 1
            ? "'".$value
            : $value;
    }
}
