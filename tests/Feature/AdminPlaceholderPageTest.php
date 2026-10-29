<?php

use App\Http\Controllers\Admin\AdminPageController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('renders the category page with the shared administrator sidebar', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.pages.show', 'kategori'))
        ->assertOk()
        ->assertSee('Data Kategori')
        ->assertSee('Navigasi administrator')
        ->assertSee('Daftar Data Induk')
        ->assertSee('Perangkat Daerah')
        ->assertDontSee('Sumber Data')
        ->assertSee('id="add-category"', false)
        ->assertSee('id="category-modal"', false)
        ->assertSee('id="catCodeFeedback"', false)
        ->assertSee('<script nonce=', false)
        ->assertSee('Tambah Kategori')
        ->assertSee('aria-current="page"', false);
});

it('renders each unfinished admin menu as a blank page with shared navigation', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);

    $this->actingAs($admin);

    foreach (AdminPageController::PAGES as $slug => $title) {
        if (in_array($slug, ['kategori', 'cetak-laporan', 'data-statistik', 'log-aktivitas', 'rekomendasi'], true)) {
            continue;
        }

        $this->get(route('admin.pages.show', $slug))
            ->assertOk()
            ->assertSee($title)
            ->assertSee('SATU DATA')
            ->assertSee('Menu Utama')
            ->assertSee('Master Data')
            ->assertSee('Laporan')
            ->assertSee('Lainnya')
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('<main', false);
    }

    $this->get(route('admin.pages.show', 'data-statistik'))
        ->assertRedirect(route('admin.data-statistics.index'));

    $this->get(route('admin.pages.show', 'log-aktivitas'))
        ->assertRedirect(route('admin.activity-logs.index'));

    $this->get(route('admin.pages.show', 'rekomendasi'))
        ->assertRedirect(route('admin.recommendations.index'));
});

it('shows an empty collection period page with a new period form', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.collection-periods.index'))
        ->assertOk()
        ->assertSee('Periode Pengumpulan')
        ->assertSee('Belum ada periode pengumpulan.')
        ->assertSee('Semua Periode')
        ->assertSee('Periode Baru')
        ->assertSee('<script nonce=', false)
        ->assertSee('Tambahkan Data Induk dan Perangkat Daerah terlebih dahulu sebelum membuka periode.')
        ->assertSee('<button class="periode-submit" type="submit" disabled>', false)
        ->assertSee('OPD penanggung jawab Data Induk')
        ->assertSee('Tanggal mulai')
        ->assertSee('Batas akhir')
        ->assertSee('Buka Periode')
        ->assertSee('aria-current="page"', false);
});

it('shows an empty data master page and an add form', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.data-masters.index'))
        ->assertOk()
        ->assertSee('Daftar Data Induk')
        ->assertSee('Belum ada data induk.')
        ->assertSee('Tambah Data')
        ->assertSee('<script nonce=', false)
        ->assertSee('Kategori')
        ->assertSee('Pilih kategori')
        ->assertSee(['Kabupaten Banggai', 'Kabupaten Tolitoli', 'Kota Palu'])
        ->assertDontSee('Provinsi')
        ->assertSee('OPD Penanggung Jawab')
        ->assertSee('Metadata Wajib')
        ->assertSee('Simpan Data Induk')
        ->assertSee('aria-current="page"', false);
});

it('keeps unfinished admin pages restricted to administrators', function (): void {
    $operator = User::factory()->create([
        'email' => 'operator@example.test',
        'role' => 'operator',
    ]);

    $this->actingAs($operator)
        ->get(route('admin.pages.show', 'data-statistik'))
        ->assertForbidden();
});

it('does not resolve unregistered admin placeholder pages', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);

    $this->actingAs($admin)
        ->get('/admin/halaman/tidak-tersedia')
        ->assertNotFound();
});
