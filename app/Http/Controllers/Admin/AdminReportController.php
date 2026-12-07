<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RecommendationRequest;
use App\Models\User;
use App\Services\Warehouse\OpdPerformanceReport;
use App\Services\Warehouse\RegionCompletenessReport;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminReportController extends Controller
{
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
        'rekomendasi' => [
            'title' => 'Izin Rekomendasi',
            'description' => 'Rekapitulasi izin statistik',
            'theme' => 'green',
            'icon' => 'document',
        ],
    ];

    public function export(Request $request, string $report, string $format, OpdPerformanceReport $performance, RegionCompletenessReport $completeness): View|StreamedResponse
    {
        abort_unless(array_key_exists($report, self::REPORTS), 404);
        abort_unless(in_array($format, ['pdf', 'csv'], true), 404);

        $title = self::REPORTS[$report]['title'];
        $printTitle = $title;
        $note = null;

        if ($report === 'kinerja-opd' || $report === 'sumber-data') {
            $loadedAt = $performance->lastLoadedAt();
            $loadedNote = $loadedAt === null
                ? 'Data warehouse belum dimuat. Jalankan: php artisan dw:load'
                : 'Sumber: data warehouse, terakhir dimuat '.$loadedAt->setTimezone(config('app.timezone'))->format('d/m/Y H:i').'.';

            if ($report === 'kinerja-opd') {
                $year = $this->requestedYear($request, $performance->years()[0]);
                $headers = OpdPerformanceReport::HEADERS;
                $rows = $performance->forYear($year)['csv_rows'];
                $printTitle = "{$title} Tahun {$year}";
                $note = $loadedNote.' Skor = 50% ketepatan waktu + 30% kelengkapan + 20% skor revisi.';
            } else {
                $year = $this->requestedYear($request, $completeness->years()[0]);
                $headers = RegionCompletenessReport::HEADERS;
                $rows = $completeness->forYear($year)['csv_rows'];
                $printTitle = "{$title} Tahun {$year}";
                $note = $loadedNote.' Kelengkapan dihitung dari 13 kabupaten/kota yang punya nilai pada tahun data tersebut.';
            }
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
            'rekomendasi' => [
                ['Nama Data', 'Perangkat Daerah', 'Pemohon', 'Jadwal', 'Status', 'Tanggal Pengajuan'],
                RecommendationRequest::query()
                    ->with(['organization:id,name', 'requester:id,name'])
                    ->orderByDesc('created_at')
                    ->get()
                    ->map(fn (RecommendationRequest $request): array => [
                        $request->table_name,
                        $request->organization?->name ?? '-',
                        $request->requester?->name ?? '-',
                        $request->requested_schedule,
                        match ($request->status) {
                            'pending' => 'Menunggu',
                            'approved' => 'Disetujui',
                            'rejected' => 'Ditolak',
                            'revision' => 'Perlu revisi',
                            default => $request->status,
                        },
                        $request->created_at?->format('d/m/Y H:i') ?? '-',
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
