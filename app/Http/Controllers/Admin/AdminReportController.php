<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DataMaster;
use App\Models\Organization;
use App\Models\RecommendationRequest;
use App\Models\User;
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
        'opd' => [
            'title' => 'Laporan OPD',
            'description' => 'Master data perangkat daerah',
            'theme' => 'blue',
            'icon' => 'building',
        ],
        'sumber-data' => [
            'title' => 'Laporan Sumber Data',
            'description' => 'Katalog rujukan data statistik',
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

    public function export(string $report, string $format): View|StreamedResponse
    {
        abort_unless(array_key_exists($report, self::REPORTS), 404);
        abort_unless(in_array($format, ['pdf', 'csv'], true), 404);

        [$headers, $rows] = $this->reportRows($report);
        $title = self::REPORTS[$report]['title'];

        if ($format === 'pdf') {
            return view('admin.reports.print', [
                'title' => $title,
                'headers' => $headers,
                'rows' => $rows,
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
            'opd' => [
                ['Kode', 'Nama Perangkat Daerah', 'Alias', 'Jenis', 'Email', 'Telepon'],
                Organization::query()
                    ->orderBy('name')
                    ->get(['code', 'name', 'alias', 'organization_type', 'organization_email', 'phone'])
                    ->map(fn (Organization $organization): array => [
                        $organization->code ?? '-',
                        $organization->name ?? '-',
                        $organization->alias ?? '-',
                        $organization->organization_type ?? '-',
                        $organization->organization_email ?? '-',
                        $organization->phone ?? '-',
                    ])
                    ->all(),
            ],
            'sumber-data' => [
                ['Kode', 'Nama Data', 'Kategori', 'OPD Penanggung Jawab', 'Tingkat Akses'],
                DataMaster::query()
                    ->with(['category:id,name', 'organization:id,name'])
                    ->orderBy('name')
                    ->get(['code', 'name', 'category_id', 'organization_id', 'access_level'])
                    ->map(fn (DataMaster $dataMaster): array => [
                        $dataMaster->code ?? '-',
                        $dataMaster->name,
                        $dataMaster->category?->name ?? '-',
                        $dataMaster->organization?->name ?? '-',
                        $dataMaster->access_level,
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
        };
    }

    private function spreadsheetSafeValue(string $value): string
    {
        return preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $value) === 1
            ? "'".$value
            : $value;
    }
}
