<?php

use App\Models\BlockchainAnchor;
use App\Models\Category;
use App\Models\DataMaster;
use App\Services\Warehouse\ArMapData;
use App\Services\Warehouse\WarehouseLoader;
use App\Support\SultengRegions;
use Illuminate\Foundation\Testing\RefreshDatabase;

require_once __DIR__.'/../Support/warehouse-helpers.php';

uses(RefreshDatabase::class);

function arSeed(string $access = 'public'): DataMaster
{
    $master = dwMaster(dwOrganization('Dinas Kependudukan'), null, 'Jumlah Penduduk');
    $master->update(['access_level' => $access]);

    return $master;
}

it('serves the AR page without logging in', function (): void {
    $html = $this->get(route('ar.index'))
        ->assertOk()
        ->assertSee('mindar-image-aframe.prod.js', false)
        ->assertSee('peta-target.mind', false)
        ->assertSee('id="scan-prompt"', false)
        ->assertSee('id="peta-3d"', false)
        ->assertSee('id="dataset-panel"', false)
        ->assertSee('id="dataset-chart-view"', false)
        ->assertSee('id="dataset-chart-back"', false)
        ->assertSee('id="dataset-chart-3d"', false)
        ->assertSee('data-chart-mode="bar"', false)
        ->assertSee('data-chart-mode="donut"', false)
        ->assertDontSee('dataset-bar-chart', false)
        ->assertDontSee('dataset-donut-chart', false)
        ->assertSee('id="peta-kontrol"', false)
        ->assertSee('id="peta-zoom-in"', false)
        ->assertSee('id="peta-putar-atas"', false)
        ->assertSee('peta-layout.json', false)
        ->assertSee('aframe@1.5.0/dist/aframe-v1.5.0.min.js', false)
        ->assertDontSee('id="pilih-indikator"', false)
        ->assertDontSee('id="ar-info"', false)
        ->assertDontSee('id="ar-panel"', false)
        ->getContent();

    expect(public_path('ar-assets/peta-layout.json'))->toBeFile()
        ->and(public_path('ar-assets/peta-target.mind'))->toBeFile()
        ->and(strpos($html, 'aframe-v1.5.0.min.js'))->toBeLessThan(strpos($html, 'mindar-image-aframe.prod.js'))
        ->and(strpos($html, 'mindar-image-aframe.prod.js'))->toBeLessThan(strpos($html, '<a-scene'));
});

it('returns published dataset cards for only the selected mapped region', function (): void {
    $category = Category::query()->create(['name' => 'data sektoral']);
    $master = arSeed('excluded');
    $master->update([
        'name' => 'penghasilan per daerah sulawesi tengah',
        'category_id' => $category->id,
    ]);
    dwTask($master, [
        'table_data' => dwGrid([['Kabupaten Banggai', '125', '150']], ['Wilayah', '2025', '2026']),
        'metadata' => ['definition' => 'test', 'data_year' => 2026],
        'published_at' => now(),
    ], 2026);

    $draft = arSeed();
    $draft->update(['name' => 'Dataset belum diterbitkan']);
    dwTask($draft, [
        'table_data' => dwGrid([['Kabupaten Banggai', '1', '2']], ['Wilayah', '2025', '2026']),
        'metadata' => ['definition' => 'Draf', 'data_year' => 2026],
    ], 2026);

    $banggai = $this->getJson(route('ar.region', ['code' => '72.02']))->assertOk();
    $palu = $this->getJson(route('ar.region', ['code' => '72.71']))->assertOk();

    expect($banggai->json('kartu_dataset'))->toHaveCount(1)
        ->and($banggai->json('kartu_dataset.0'))->toMatchArray([
            'nama' => 'penghasilan per daerah sulawesi tengah',
            'deskripsi' => 'test',
            'tahun' => '2026',
            'kategori' => 'data sektoral',
        ])
        ->and($palu->json('kartu_dataset'))->toBe([]);
});

it('returns chart points for a published dataset and 404 for an unpublished dataset', function (): void {
    $published = arSeed('excluded');
    $published->update(['name' => 'Penduduk Menurut Wilayah']);
    $table = dwGrid([
        ['Kabupaten Banggai', '125', '150'],
        ['Kota Palu', '100', '130'],
    ], ['Wilayah', '2025', '2026']);
    $table['visualization'] = ['label_column' => 'region', 'value_column' => 2];
    dwTask($published, [
        'table_data' => $table,
        'metadata' => ['definition' => 'Jumlah penduduk', 'data_year' => 2026, 'unit' => 'jiwa'],
        'published_at' => now(),
    ], 2026);

    $draft = arSeed();
    dwTask($draft, ['table_data' => dwGrid([['Kabupaten Banggai', '1', '2']])]);

    $this->getJson(route('ar.dataset', ['dataMasterId' => $published->id]))
        ->assertOk()
        ->assertJsonPath('data.name', 'Penduduk Menurut Wilayah')
        ->assertJsonPath('data.unit', 'jiwa')
        ->assertJsonPath('data.chart_points.0.label', 'Kabupaten Banggai')
        ->assertJsonPath('data.chart_points.0.value', 150);

    $this->getJson(route('ar.dataset', ['dataMasterId' => $draft->id]))->assertNotFound();
});

it('returns the 3D map values for the selected indicator and year, public data only', function (): void {
    $master = arSeed();
    $secret = arSeed('excluded');
    $secret->update(['name' => 'Data Rahasia']);
    dwTask($master, ['table_data' => dwGrid([
        ['Kota Palu', '100', '300'],
        ['Kabupaten Sigi', '50', '150'],
        ['Kabupaten Poso', null, '30'],
        ['Sulawesi Tengah', '1000', '2000'],
    ])]);
    dwTask($secret, ['table_data' => dwGrid([['Kota Palu', '9', '9']])]);
    app(WarehouseLoader::class)->run();

    $response = $this->getJson(route('ar.map'))->assertOk();
    $data = $response->json();
    $regions = collect($data['wilayah'])->keyBy('nama');

    expect($data['indikator'])->toBe(['id' => $master->id, 'nama' => 'Jumlah Penduduk'])
        ->and($data['tahun'])->toBe(2023)
        ->and($data['tahun_list'])->toBe([2023, 2022])
        ->and(collect($data['indikator_list'])->pluck('nama')->all())->toBe(['Jumlah Penduduk'])
        ->and($data['wilayah'])->toHaveCount(13)
        ->and($regions['Kota Palu'])->toMatchArray(['kunci' => 'palu', 'nilai' => 300.0, 'rank' => 1, 'level' => 'tinggi', 'tinggi' => 1.0])
        ->and($regions['Kabupaten Sigi'])->toMatchArray(['nilai' => 150.0, 'rank' => 2, 'level' => 'sedang', 'tinggi' => 0.5])
        ->and($regions['Kabupaten Poso'])->toMatchArray(['rank' => 3, 'level' => 'rendah'])
        ->and($regions['Kabupaten Buol'])->toMatchArray(['nilai' => null, 'level' => 'kosong', 'tinggi' => 0.0]);

    $this->getJson(route('ar.map', ['indikator' => $master->id, 'tahun' => 2022]))
        ->assertOk()
        ->assertJsonPath('tahun', 2022)
        ->assertJsonPath('wilayah.0.kunci', 'banggai');
    $this->getJson(route('ar.map', ['tahun' => 1999]))->assertUnprocessable();
});

it('returns an empty map before the warehouse holds any public data', function (): void {
    arSeed('excluded');
    app(WarehouseLoader::class)->run();

    $data = $this->getJson(route('ar.map'))->assertOk()->json();

    expect($data['indikator'])->toBeNull()
        ->and($data['wilayah'])->toHaveCount(13)
        ->and(collect($data['wilayah'])->pluck('level')->unique()->all())->toBe(['kosong']);
});

it('lists the public datasets of a regency with change and blockchain proof', function (): void {
    config(['blockchain.explorer_tx_url' => 'https://explorer.example/tx/{hash}']);
    $master = arSeed();
    $task = dwTask($master, ['table_data' => dwGrid([['Kota Palu', '100', '150'], ['Kabupaten Sigi', '5', '6']])]);
    $anchor = new BlockchainAnchor;
    $anchor->forceFill([
        'statistical_submission_id' => $task->submission->id,
        'action' => BlockchainAnchor::ACTION_PUBLISHED,
        'data_hash' => str_repeat('b', 64),
        'status' => BlockchainAnchor::STATUS_CONFIRMED,
        'tx_hash' => '0xfeed',
        'block_number' => 77,
        'anchored_at' => now(),
    ])->save();
    app(WarehouseLoader::class)->run();

    $json = $this->getJson(route('ar.region', ['code' => '72.71']))->assertOk()->json();

    expect($json['wilayah'])->toBe(['kode' => '72.71', 'nama' => 'Kota Palu'])
        ->and($json['tahun'])->toBe(2023)
        ->and($json['dataset'])->toHaveCount(1)
        ->and($json['dataset'][0])->toMatchArray([
            'id' => $master->id,
            'nama' => 'Jumlah Penduduk',
            'opd' => 'DINAS KEPENDUDUKAN',
            'nilai' => 150.0,
            'tahun_pembanding' => 2022,
            'perubahan_persen' => 50.0,
            'tren' => 'naik',
            'terverifikasi' => true,
            'blok' => 77,
            'url_transaksi' => 'https://explorer.example/tx/0xfeed',
            'url' => route('dataset.show', $master->id),
        ]);

    $this->getJson(route('ar.region', ['code' => '72.71', 'tahun' => 2022]))
        ->assertOk()
        ->assertJsonPath('dataset.0.nilai', 100)
        ->assertJsonPath('dataset.0.tren', null);
    $this->getJson(route('ar.region', ['code' => '72.99']))->assertNotFound();
    $this->getJson('/ar/wilayah/abc')->assertNotFound();
});

it('never exposes restricted data through the region endpoint', function (): void {
    $secret = arSeed('excluded');
    dwTask($secret, ['table_data' => dwGrid([['Kota Palu', '9', '9']])]);
    app(WarehouseLoader::class)->run();

    $this->getJson(route('ar.region', ['code' => '72.71']))
        ->assertOk()
        ->assertJsonPath('dataset', []);
});

it('matches every region of the GeoJSON used by the AR map with a warehouse region', function (): void {
    $geojson = json_decode(ltrim((string) file_get_contents(public_path('data/sulawesi-tengah-adm2.geojson')), "\xEF\xBB\xBF"), true);
    $shapeKeys = collect($geojson['features'])->map(fn (array $feature): string => ArMapData::key($feature['properties']['shapeName']))->sort()->values()->all();
    $regionKeys = collect(array_keys(SultengRegions::KEMENDAGRI_CODES))->map(fn (string $name): string => ArMapData::key($name))->sort()->values()->all();

    expect($shapeKeys)->toBe($regionKeys)->and($shapeKeys)->toHaveCount(13);
});

it('relaxes the security headers only for the AR page', function (): void {
    $ar = $this->get(route('ar.index'));
    $csp = (string) $ar->headers->get('Content-Security-Policy');

    $ar->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
    expect($csp)
        ->toContain('https://cdn.jsdelivr.net')
        ->toContain("worker-src 'self' blob:");

    preg_match("/'nonce-([^']+)'/", $csp, $nonce);
    $ar->assertSee('<script nonce="'.($nonce[1] ?? 'tidak-ada').'">', false);

    $other = $this->get('/up');
    $other->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
    expect((string) $other->headers->get('Content-Security-Policy'))
        ->not->toContain('cdn.jsdelivr.net')
        ->not->toContain('unsafe-eval');
});
