<?php

use App\Models\Category;
use App\Models\CollectionPeriod;
use App\Models\CollectionTask;
use App\Models\DataMaster;
use App\Models\Organization;
use App\Models\RecommendationRequest;
use App\Models\StatisticalSubmission;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

function createExpiredCollectionTaskContext(): array
{
    $organization = Organization::query()->create([
        'code' => fake()->unique()->numerify('###'),
        'name' => 'Dinas Uji',
    ]);
    $operator = User::factory()->create([
        'email' => 'operator@dinas-uji.example.test',
        'role' => 'operator',
        'organization_id' => $organization->id,
    ]);
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $dataMaster = DataMaster::query()->create([
        'name' => 'Indikator Uji',
        'organization_id' => $organization->id,
        'access_level' => 'public',
        'type' => 'indicator_table',
        'required_metadata' => [],
        'default_region' => 'Kota Palu',
    ]);
    $period = CollectionPeriod::query()->create([
        'data_master_id' => $dataMaster->id,
        'name' => 'Periode Terlambat',
        'starts_on' => now()->subDays(10)->toDateString(),
        'ends_on' => now()->subDay()->toDateString(),
        'status' => 'open',
    ]);
    $task = $period->tasks()->create([
        'organization_id' => $organization->id,
        'status' => 'assigned',
        'issued_at' => now()->subDays(10),
    ]);

    return compact('organization', 'operator', 'admin', 'dataMaster', 'period', 'task');
}

it('creates a data master and issues one collection task to the selected organization', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $category = Category::query()->create(['name' => 'Pendidikan']);
    $organization = Organization::query()->create([
        'code' => '001',
        'name' => 'Dinas Pendidikan',
        'alias' => 'DISDIK',
    ]);
    $otherOrganization = Organization::query()->create([
        'code' => '002',
        'name' => 'Dinas Kesehatan',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.data-masters.store'), [
            'code' => '3.01.02',
            'name' => 'Jumlah Sekolah',
            'category_id' => $category->id,
            'organization_id' => $organization->id,
            'access_level' => 'public',
            'type' => 'indicator_table',
            'metadata_required' => '1',
            'default_region' => 'Kabupaten Banggai',
        ])
        ->assertRedirect(route('admin.data-masters.index'));

    $dataMaster = DataMaster::query()->firstOrFail();
    expect($dataMaster->required_metadata)->toBe(['definition', 'producer', 'unit']);

    $this->assertDatabaseHas('data_masters', [
        'id' => $dataMaster->id,
        'code' => '3.01.02',
        'name' => 'Jumlah Sekolah',
        'organization_id' => $organization->id,
        'default_region' => 'Kabupaten Banggai',
    ]);
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $admin->id,
        'organization_id' => $organization->id,
        'activity' => 'Membuat Data Induk',
    ]);

    $this->post(route('admin.collection-periods.store'), [
        'data_master_id' => $dataMaster->id,
        'organization_id' => $otherOrganization->id,
        'starts_on' => '2026-01-01',
        'ends_on' => now()->addDay()->toDateString(),
    ])->assertRedirect(route('admin.collection-periods.index'));

    $period = CollectionPeriod::query()->firstOrFail();
    $task = CollectionTask::query()->firstOrFail();

    $this->assertDatabaseHas('collection_tasks', [
        'id' => $task->id,
        'collection_period_id' => $period->id,
        'organization_id' => $organization->id,
        'status' => 'assigned',
    ]);
    expect($period->name)->toBe('Pengumpulan Awal Jumlah Sekolah 2026');
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $admin->id,
        'organization_id' => $organization->id,
        'activity' => 'Membuka Periode Pengumpulan',
    ]);

    $this->get(route('admin.data-masters.index'))
        ->assertOk()
        ->assertSeeInOrder(['Hak Akses', 'Jenis', 'Kategori', 'Wilayah asal untuk peta'])
        ->assertDontSee('Format kolom');

    $this->get(route('admin.collection-periods.index'))
        ->assertOk()
        ->assertSee('Pengumpulan Awal Jumlah Sekolah 2026')
        ->assertSee('Jumlah Sekolah')
        ->assertSee('DINAS PENDIDIKAN')
        ->assertSee('Tugas diterbitkan')
        ->assertDontSee('Format kolom');

    $operator = User::factory()->create([
        'email' => 'operator@disdik.example.test',
        'role' => 'operator',
        'organization_id' => $organization->id,
    ]);

    $this->actingAs($operator)
        ->get(route('operator.collection-tasks.index'))
        ->assertOk()
        ->assertSee('Tugas Pengumpulan')
        ->assertSee('Jumlah Sekolah')
        ->assertSee('Pengumpulan Awal Jumlah Sekolah 2026')
        ->assertSee('Menunggu Pengisian');

    $this->get(route('operator.data-statistics.index'))
        ->assertOk()
        ->assertSee('Daftar tugas dari admin')
        ->assertSee('3.01.02')
        ->assertSee('Jumlah Sekolah');
});

it('stores indicator table columns defined directly by the administrator', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $category = Category::query()->create(['name' => 'Pertanian']);
    $organization = Organization::query()->create([
        'code' => '020',
        'name' => 'Dinas Pertanian',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.data-masters.store'), [
            'code' => '3.02.01',
            'name' => 'Produksi Pangan',
            'category_id' => $category->id,
            'organization_id' => $organization->id,
            'access_level' => 'public',
            'type' => 'indicator_table',
            'table_columns' => 'Daerah, Komoditas, Produksi',
        ])
        ->assertRedirect(route('admin.data-masters.index'));

    $dataMaster = DataMaster::query()->firstOrFail();
    expect($dataMaster->table_columns)->toBe(['Daerah', 'Komoditas', 'Produksi']);

    $this->actingAs($admin)
        ->get(route('admin.data-masters.index'))
        ->assertOk()
        ->assertSee('Susunan kolom (pemisah koma)')
        ->assertSee('name="table_columns"', false)
        ->assertSee('id="induk-attachment-file-field"', false)
        ->assertDontSee('<option value="Sulawesi Tengah"', false)
        ->assertDontSee('name="column_format"', false);
});

it('rejects Sulawesi Tengah as a default region choice', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $category = Category::query()->create(['name' => 'Pertanian']);
    $organization = Organization::query()->create([
        'code' => '025',
        'name' => 'Dinas Pertanian',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.data-masters.index'))
        ->post(route('admin.data-masters.store'), [
            'name' => 'Data Seluruh Daerah',
            'category_id' => $category->id,
            'organization_id' => $organization->id,
            'access_level' => 'public',
            'type' => 'indicator_table',
            'default_region' => 'Sulawesi Tengah',
            'table_columns' => 'Tahun, Jumlah',
        ])
        ->assertRedirect(route('admin.data-masters.index'))
        ->assertSessionHasErrors('default_region');

    expect(DataMaster::query()->count())->toBe(0);
});

it('does not accept an uploaded template when the selected type is indicator table', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $category = Category::query()->create(['name' => 'Pertanian']);
    $organization = Organization::query()->create([
        'code' => '024',
        'name' => 'Dinas Pertanian',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.data-masters.index'))
        ->post(route('admin.data-masters.store'), [
            'name' => 'Data Pendidikan',
            'category_id' => $category->id,
            'organization_id' => $organization->id,
            'access_level' => 'public',
            'type' => 'indicator_table',
            'table_file' => UploadedFile::fake()->createWithContent('indikator.csv', "Tahun,Daerah,Jumlah\n"),
        ])
        ->assertRedirect(route('admin.data-masters.index'))
        ->assertSessionHasErrors('table_file');

    expect(DataMaster::query()->count())->toBe(0);
});

it('converts an uploaded Excel template into indicator table columns', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $category = Category::query()->create(['name' => 'Pertanian']);
    $organization = Organization::query()->create([
        'code' => '023',
        'name' => 'Dinas Pertanian',
    ]);
    $zip = static function (array $files): string {
        $localFiles = '';
        $centralDirectory = '';

        foreach ($files as $name => $contents) {
            $compressed = gzdeflate($contents);
            $checksum = crc32($contents);
            $nameLength = strlen($name);
            $localOffset = strlen($localFiles);
            $localFiles .= pack(
                'VvvvvvVVVvv',
                0x04034b50,
                20,
                0,
                8,
                0,
                0,
                $checksum,
                strlen($compressed),
                strlen($contents),
                $nameLength,
                0,
            ).$name.$compressed;
            $centralDirectory .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50,
                20,
                20,
                0,
                8,
                0,
                0,
                $checksum,
                strlen($compressed),
                strlen($contents),
                $nameLength,
                0,
                0,
                0,
                0,
                0,
                $localOffset,
            ).$name;
        }

        return $localFiles.$centralDirectory.pack(
            'VvvvvVVv',
            0x06054b50,
            0,
            0,
            count($files),
            count($files),
            strlen($centralDirectory),
            strlen($localFiles),
            0,
        );
    };
    $headers = ['Tahun', 'Daerah', 'Jumlah'];
    $cells = '';
    foreach ($headers as $index => $header) {
        $column = chr(ord('A') + $index);
        $cells .= '<c r="'.$column.'1" t="inlineStr"><is><t>'.$header.'</t></is></c>';
    }
    $excel = $zip([
        '[Content_Types].xml' => '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/></Types>',
        '_rels/.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
        'xl/workbook.xml' => '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="Data" sheetId="1" r:id="rId1"/></sheets></workbook>',
        'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/></Relationships>',
        'xl/worksheets/sheet1.xml' => '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData><row r="1">'.$cells.'</row></sheetData></worksheet>',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.data-masters.store'), [
            'name' => 'Data Pendidikan',
            'category_id' => $category->id,
            'organization_id' => $organization->id,
            'access_level' => 'public',
            'type' => 'attachment',
            'table_file' => UploadedFile::fake()->createWithContent('indikator.xlsx', $excel),
        ])
        ->assertRedirect(route('admin.data-masters.index'));

    $dataMaster = DataMaster::query()->firstOrFail();
    expect($dataMaster->type)->toBe('indicator_table')
        ->and($dataMaster->table_columns)->toBe($headers);
});

it('preserves the map origin while ignoring table columns for attachment data', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $category = Category::query()->create(['name' => 'Pertanian']);
    $organization = Organization::query()->create([
        'code' => '021',
        'name' => 'Dinas Pertanian',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.data-masters.store'), [
            'name' => 'Laporan Produksi Pangan',
            'category_id' => $category->id,
            'organization_id' => $organization->id,
            'access_level' => 'public',
            'type' => 'attachment',
            'default_region' => 'Kota Palu',
            'column_format' => 'year',
            'table_columns' => 'Daerah, Komoditas, Produksi',
        ])
        ->assertRedirect(route('admin.data-masters.index'));

    $dataMaster = DataMaster::query()->firstOrFail();
    expect($dataMaster->table_columns)->toBeNull()
        ->and($dataMaster->default_region)->toBe('Kota Palu')
        ->and($dataMaster->column_format)->toBeNull();

    $this->actingAs($admin)
        ->get(route('admin.data-masters.index'))
        ->assertOk()
        ->assertSee('<div class="induk-field" id="induk-region-field">', false)
        ->assertSee('Wilayah asal untuk peta');
});

it('rejects invalid indicator table column definitions', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $category = Category::query()->create(['name' => 'Pertanian']);
    $organization = Organization::query()->create([
        'code' => '022',
        'name' => 'Dinas Pertanian',
    ]);
    $payload = [
        'name' => 'Produksi Pangan',
        'category_id' => $category->id,
        'organization_id' => $organization->id,
        'access_level' => 'public',
        'type' => 'indicator_table',
    ];

    foreach ([
        'Daerah, daerah, Produksi',
        implode(', ', array_map(fn (int $index): string => 'Kolom '.$index, range(1, 21))),
        str_repeat('A', 81).', Produksi',
        'Daerah, , Produksi',
    ] as $columns) {
        $this->actingAs($admin)
            ->from(route('admin.data-masters.index'))
            ->post(route('admin.data-masters.store'), [
                ...$payload,
                'table_columns' => $columns,
            ])
            ->assertRedirect(route('admin.data-masters.index'))
            ->assertSessionHasErrors('table_columns');
    }

    expect(DataMaster::query()->count())->toBe(0);
});

it('names a collection period as an update only after an approved submission exists', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $organization = Organization::query()->create([
        'code' => '011',
        'name' => 'Dinas Pendidikan',
    ]);
    $dataMaster = DataMaster::query()->create([
        'name' => 'Daftar Siswa SNBP',
        'organization_id' => $organization->id,
        'access_level' => 'public',
        'type' => 'indicator_table',
        'required_metadata' => [],
    ]);
    $firstPeriod = CollectionPeriod::query()->create([
        'data_master_id' => $dataMaster->id,
        'name' => 'Pengumpulan Awal Daftar Siswa SNBP 2025',
        'starts_on' => '2025-01-01',
        'ends_on' => '2025-12-31',
        'status' => 'open',
    ]);
    $firstTask = $firstPeriod->tasks()->create([
        'organization_id' => $organization->id,
        'status' => 'submitted',
        'issued_at' => '2025-01-01',
    ]);
    $firstTask->submission()->create([
        'submitted_by' => $admin->id,
        'status' => StatisticalSubmission::STATUS_APPROVED,
        'table_data' => ['rows' => []],
        'metadata' => [],
        'submitted_at' => '2025-01-02',
        'reviewed_by' => $admin->id,
        'reviewed_at' => '2025-01-03',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.collection-periods.index'))
        ->assertOk()
        ->assertSee('data-has-approved-submission="1"', false)
        ->assertSee('Pembaruan');

    $this->post(route('admin.collection-periods.store'), [
        'data_master_id' => $dataMaster->id,
        'starts_on' => '2026-01-01',
        'ends_on' => '2026-12-31',
    ])->assertRedirect(route('admin.collection-periods.index'));

    $this->assertDatabaseHas('collection_periods', [
        'data_master_id' => $dataMaster->id,
        'name' => 'Pembaruan Daftar Siswa SNBP 2026',
    ]);
});

it('keeps a dataset as a first collection when an earlier period has no approved submission', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $organization = Organization::query()->create([
        'code' => '012',
        'name' => 'Dinas Pendidikan',
    ]);
    $dataMaster = DataMaster::query()->create([
        'name' => 'Daftar Siswa SNBP',
        'organization_id' => $organization->id,
        'access_level' => 'public',
        'type' => 'indicator_table',
        'required_metadata' => [],
    ]);
    CollectionPeriod::query()->create([
        'data_master_id' => $dataMaster->id,
        'name' => 'Periode yang belum menghasilkan rilis',
        'starts_on' => '2025-01-01',
        'ends_on' => '2025-12-31',
        'status' => 'open',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.collection-periods.store'), [
            'data_master_id' => $dataMaster->id,
            'starts_on' => '2026-01-01',
            'ends_on' => '2026-12-31',
        ])
        ->assertRedirect(route('admin.collection-periods.index'));

    $this->assertDatabaseHas('collection_periods', [
        'data_master_id' => $dataMaster->id,
        'name' => 'Pengumpulan Awal Daftar Siswa SNBP 2026',
    ]);
});

it('looks up existing data by code and returns its name, organization, and category', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $category = Category::query()->create(['name' => 'Pendidikan']);
    $organization = Organization::query()->create([
        'code' => '009',
        'name' => 'Dinas Pendidikan',
    ]);
    DataMaster::query()->create([
        'code' => '3.01.02',
        'name' => 'Daftar Siswa SNBP',
        'category_id' => $category->id,
        'organization_id' => $organization->id,
        'access_level' => 'public',
        'type' => 'indicator_table',
        'required_metadata' => [],
    ]);

    $this->actingAs($admin)
        ->getJson(route('admin.data-masters.lookup', ['code' => '3.01.02']))
        ->assertOk()
        ->assertExactJson([
            'found' => true,
            'data' => [
                'name' => 'Daftar Siswa SNBP',
                'organization_id' => $organization->id,
                'organization_name' => 'DINAS PENDIDIKAN',
                'category_id' => $category->id,
                'category_name' => 'Pendidikan',
                'source' => 'Dibuat Admin',
            ],
        ]);

    $this->get(route('admin.data-masters.index'))
        ->assertOk()
        ->assertSee('data-code-lookup-url="'.route('admin.data-masters.lookup').'"', false)
        ->assertSee('Dibuat Admin')
        ->assertDontSee('Buka Periode Pengumpulan');

    $operator = User::factory()->create([
        'role' => 'operator',
        'organization_id' => $organization->id,
    ]);
    $recommendation = RecommendationRequest::query()->create([
        'organization_id' => $organization->id,
        'requested_by' => $operator->id,
        'table_name' => 'Rekomendasi Data Siswa',
        'category_id' => $category->id,
        'justification' => 'Data siswa untuk kebutuhan pembaruan tahunan.',
        'status' => 'approved',
    ]);
    DataMaster::query()->create([
        'code' => '3.01.03',
        'name' => 'Rekomendasi Data Siswa',
        'category_id' => $category->id,
        'organization_id' => $organization->id,
        'recommendation_request_id' => $recommendation->id,
        'access_level' => 'excluded',
        'type' => 'indicator_table',
        'required_metadata' => [],
    ]);

    $this->getJson(route('admin.data-masters.lookup', ['code' => '3.01.03']))
        ->assertOk()
        ->assertJsonPath('data.source', 'Rekomendasi OPD');

    $this->get(route('admin.data-masters.index'))
        ->assertOk()
        ->assertSee('Rekomendasi OPD');
});

it('allows a new data code when no existing data master matches', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $category = Category::query()->create(['name' => 'Pendidikan']);
    $organization = Organization::query()->create([
        'code' => '010',
        'name' => 'Dinas Pendidikan',
    ]);

    $this->actingAs($admin)
        ->getJson(route('admin.data-masters.lookup', ['code' => '3.01.99']))
        ->assertOk()
        ->assertExactJson(['found' => false]);

    $this->post(route('admin.data-masters.store'), [
        'code' => '3.01.99',
        'name' => 'Dataset Siswa Baru',
        'category_id' => $category->id,
        'organization_id' => $organization->id,
        'access_level' => 'public',
        'type' => 'indicator_table',
    ])
        ->assertRedirect(route('admin.data-masters.index'));

    $this->assertDatabaseHas('data_masters', [
        'code' => '3.01.99',
        'name' => 'Dataset Siswa Baru',
        'organization_id' => $organization->id,
        'category_id' => $category->id,
    ]);
});

it('rejects a default region outside the Sulawesi Tengah options', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $category = Category::query()->create(['name' => 'Pendidikan']);
    $organization = Organization::query()->create([
        'code' => '001',
        'name' => 'Dinas Pendidikan',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.data-masters.index'))
        ->post(route('admin.data-masters.store'), [
            'name' => 'Jumlah Sekolah',
            'category_id' => $category->id,
            'organization_id' => $organization->id,
            'access_level' => 'public',
            'type' => 'indicator_table',
            'default_region' => 'province',
        ])
        ->assertRedirect(route('admin.data-masters.index'))
        ->assertSessionHasErrors('default_region');

    expect(DataMaster::query()->count())->toBe(0);
});

it('rejects a collection period whose deadline is before its start date', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $organization = Organization::query()->create([
        'code' => '001',
        'name' => 'Dinas Pendidikan',
    ]);
    $dataMaster = DataMaster::query()->create([
        'name' => 'Jumlah Sekolah',
        'organization_id' => $organization->id,
        'access_level' => 'public',
        'type' => 'indicator_table',
        'required_metadata' => [],
    ]);

    $this->actingAs($admin)
        ->from(route('admin.collection-periods.index'))
        ->post(route('admin.collection-periods.store'), [
            'data_master_id' => $dataMaster->id,
            'name' => 'Data Tahunan 2026',
            'starts_on' => '2026-03-31',
            'ends_on' => '2026-01-01',
        ])
        ->assertRedirect(route('admin.collection-periods.index'))
        ->assertSessionHasErrors('ends_on');

    expect(CollectionPeriod::query()->count())->toBe(0)
        ->and(CollectionTask::query()->count())->toBe(0);
});

it('prevents operators from creating data masters or collection periods', function (): void {
    $operator = User::factory()->create([
        'email' => 'operator@example.test',
        'role' => 'operator',
    ]);

    $this->actingAs($operator)
        ->post(route('admin.data-masters.store'), ['name' => 'Tidak boleh'])
        ->assertForbidden();

    $this->post(route('admin.collection-periods.store'), ['name' => 'Tidak boleh'])
        ->assertForbidden();
});

it('shows operators only tasks assigned to their own organization', function (): void {
    $ownOrganization = Organization::query()->create([
        'code' => '001',
        'name' => 'Dinas Pendidikan',
    ]);
    $otherOrganization = Organization::query()->create([
        'code' => '002',
        'name' => 'Dinas Kesehatan',
    ]);
    $dataMaster = DataMaster::query()->create([
        'name' => 'Indikator Uji',
        'organization_id' => $ownOrganization->id,
        'access_level' => 'public',
        'type' => 'indicator_table',
        'required_metadata' => [],
    ]);
    $period = CollectionPeriod::query()->create([
        'data_master_id' => $dataMaster->id,
        'name' => 'Periode Uji',
        'starts_on' => '2026-01-01',
        'ends_on' => '2026-12-31',
        'status' => 'open',
    ]);
    $period->tasks()->create([
        'organization_id' => $ownOrganization->id,
        'status' => 'assigned',
        'issued_at' => now(),
    ]);
    $otherPeriod = CollectionPeriod::query()->create([
        'data_master_id' => $dataMaster->id,
        'name' => 'Periode OPD Lain',
        'starts_on' => '2026-01-01',
        'ends_on' => '2026-12-31',
        'status' => 'open',
    ]);
    $otherPeriod->tasks()->create([
        'organization_id' => $otherOrganization->id,
        'status' => 'assigned',
        'issued_at' => now(),
    ]);
    $operator = User::factory()->create([
        'email' => 'operator@disdik.example.test',
        'role' => 'operator',
        'organization_id' => $ownOrganization->id,
    ]);

    $this->actingAs($operator)
        ->get(route('operator.collection-tasks.index'))
        ->assertOk()
        ->assertSee('Periode Uji')
        ->assertDontSee('Periode OPD Lain');
});

it('opens a collection period at midnight in the Sulawesi Tengah timezone', function (): void {
    $organization = Organization::query()->create([
        'code' => '008',
        'name' => 'Dinas Pendidikan',
    ]);
    $dataMaster = DataMaster::query()->create([
        'name' => 'Daftar Siswa SNBP',
        'organization_id' => $organization->id,
        'access_level' => 'public',
        'type' => 'indicator_table',
        'required_metadata' => [],
    ]);
    $period = CollectionPeriod::query()->create([
        'data_master_id' => $dataMaster->id,
        'name' => 'Data Siswa Tahun 2026',
        'starts_on' => '2026-10-27',
        'ends_on' => '2026-10-29',
        'status' => 'open',
    ]);
    $period->tasks()->create([
        'organization_id' => $organization->id,
        'status' => 'assigned',
        'issued_at' => '2026-10-26 16:00:00',
    ]);
    $operator = User::factory()->create([
        'email' => 'operator@disdik.example.test',
        'role' => 'operator',
        'organization_id' => $organization->id,
    ]);

    $originalTimezone = date_default_timezone_get();
    config(['app.timezone' => 'Asia/Makassar']);
    date_default_timezone_set('Asia/Makassar');
    $this->travelTo(Carbon::parse('2026-10-27 00:01:00', 'Asia/Makassar'));

    try {
        $this->actingAs($operator)
            ->get(route('operator.data-statistics.index'))
            ->assertOk()
            ->assertSee('DRAF')
            ->assertDontSee('Belum dibuka');
    } finally {
        date_default_timezone_set($originalTimezone);
    }
});

it('locks expired tasks and marks them unavailable', function (): void {
    ['operator' => $operator, 'task' => $task] = createExpiredCollectionTaskContext();

    $this->artisan('collection-tasks:report-expired')->assertExitCode(0);

    $this->assertDatabaseHas('collection_tasks', [
        'id' => $task->id,
        'status' => 'locked',
    ]);

    $this->actingAs($operator)
        ->get(route('operator.data-statistics.index', ['status' => 'unavailable']))
        ->assertOk()
        ->assertSee('Waktu Habis')
        ->assertSee('Terkunci')
        ->assertSee('Terlambat · Aksi ditolak')
        ->assertSee('statistics-action-denied', false)
        ->assertSee('background:#fff0f0;color:#b42318;', false)
        ->assertDontSee('title="Lihat"', false);

    $this->actingAs($operator)
        ->get(route('operator.collection-tasks.index'))
        ->assertOk()
        ->assertSee('Waktu Habis')
        ->assertSee('Terkunci');
});

it('locks a task after its extended deadline expires', function (): void {
    ['task' => $task] = createExpiredCollectionTaskContext();
    $task->update([
        'status' => 'assigned',
        'deadline_at' => now()->addHours(72),
    ]);

    $this->artisan('collection-tasks:report-expired')->assertExitCode(0);
    $this->assertDatabaseHas('collection_tasks', [
        'id' => $task->id,
        'status' => 'assigned',
    ]);

    $this->travelTo($task->deadline_at->addMinute());
    $this->artisan('collection-tasks:report-expired')->assertExitCode(0);

    $this->assertDatabaseHas('collection_tasks', [
        'id' => $task->id,
        'status' => 'locked',
    ]);
});
