<?php

use App\Http\Controllers\Admin\AdminReportController;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('shows the report center and its four export options to administrators', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.pages.show', 'cetak-laporan'))
        ->assertOk()
        ->assertSee('Pusat Laporan')
        ->assertSee('Laporan Pengguna')
        ->assertSee('Laporan Sumber Data')
        ->assertSee('Laporan Tren Indikator')
        ->assertSee('Laporan Kinerja OPD')
        ->assertSee('name="tahun"', false)
        ->assertSee(route('admin.reports.export', ['pengguna', 'pdf']))
        ->assertSee(route('admin.reports.export', ['kinerja-opd', 'csv']))
        ->assertSee('aria-current="page"', false);
});

it('exports operator data as spreadsheet-safe CSV', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $organization = Organization::query()->create([
        'code' => '001',
        'name' => 'Dinas Pendidikan',
    ]);
    User::factory()->create([
        'name' => '=HYPERLINK("https://example.test")',
        'email' => 'operator@example.test',
        'role' => 'operator',
        'organization_id' => $organization->id,
    ]);

    $response = $this->actingAs($admin)
        ->get(route('admin.reports.export', ['pengguna', 'csv']));

    $response->assertOk()
        ->assertDownload('laporan-pengguna-'.now()->format('Ymd').'.csv');

    $content = $response->streamedContent();
    expect($content)
        ->toContain("\xEF\xBB\xBF")
        ->toContain('Nama Pengguna')
        ->toContain('Perangkat Daerah')
        ->toContain("'=HYPERLINK")
        ->toContain('operator@example.test')
        ->toContain('DINAS PENDIDIKAN');
});

it('provides a CSV export for every report card', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);

    $this->actingAs($admin);

    foreach (array_keys(AdminReportController::REPORTS) as $report) {
        $response = $this->get(route('admin.reports.export', [$report, 'csv']));

        $response->assertOk()
            ->assertDownload(\Illuminate\Support\Str::slug(AdminReportController::REPORTS[$report]['title']).'-'.now()->format('Ymd').'.csv')
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        expect($response->streamedContent())
            ->toStartWith("\xEF\xBB\xBF")
            ->toContain(match ($report) {
                'pengguna' => 'Nama Pengguna',
                'sumber-data' => 'Nama Data',
                'tren-indikator' => 'Perubahan (%)',
                'kinerja-opd' => 'Skor Kinerja',
            });
    }
});

it('provides a printable PDF report for every report card and restricts exports to administrators', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $operator = User::factory()->create([
        'email' => 'operator@example.test',
        'role' => 'operator',
    ]);

    $this->actingAs($admin);

    foreach (array_keys(AdminReportController::REPORTS) as $report) {
        $this->get(route('admin.reports.export', [$report, 'pdf']))
            ->assertOk()
            ->assertSee(AdminReportController::REPORTS[$report]['title'])
            ->assertSee('Cetak / Simpan PDF')
            ->assertSee('window.print()', false)
            ->assertSee('#content{opacity:1!important}', false)
            ->assertSee('#loader{display:none!important}', false)
            ->assertSee('<script nonce=', false);
    }

    $this->actingAs($operator)
        ->get(route('admin.reports.export', ['kinerja-opd', 'csv']))
        ->assertForbidden();
});
