<?php

use App\Models\Category;
use App\Models\CollectionPeriod;
use App\Models\CollectionTask;
use App\Models\DataMaster;
use App\Models\Organization;
use App\Models\RecommendationRequest;
use App\Models\StatisticalSubmission;
use App\Models\User;
use App\Support\SultengRegions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function createOperatorTask(array $dataMasterAttributes = []): array
{
    $organization = Organization::query()->create([
        'code' => fake()->unique()->numerify('###'),
        'name' => 'Dinas Uji',
    ]);
    $operator = User::factory()->create([
        'role' => 'operator',
        'organization_id' => $organization->id,
    ]);
    $dataMaster = DataMaster::query()->create(array_merge([
        'name' => 'Indikator Uji',
        'organization_id' => $organization->id,
        'type' => 'indicator_table',
        'access_level' => 'public',
        'required_metadata' => [],
        'default_region' => 'Kota Palu',
        'column_format' => 'year',
    ], $dataMasterAttributes));
    $period = CollectionPeriod::query()->create([
        'data_master_id' => $dataMaster->id,
        'name' => 'Data Tahunan '.now()->year,
        'starts_on' => now()->subDay()->toDateString(),
        'ends_on' => now()->addMonth()->toDateString(),
        'status' => 'open',
    ]);
    $task = CollectionTask::query()->create([
        'collection_period_id' => $period->id,
        'organization_id' => $organization->id,
        'status' => 'assigned',
        'issued_at' => now(),
    ]);

    return compact('organization', 'operator', 'dataMaster', 'period', 'task');
}

it('shows available tasks as drafts until the operator submits them', function (): void {
    $context = createOperatorTask();

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.index', ['status' => 'pending']))
        ->assertOk()
        ->assertSee('DRAF')
        ->assertSee('value="pending"', false)
        ->assertSee('class="statistics-action statistics-filter-submit"', false)
        ->assertDontSee('Menunggu pengisian');

    $this->get(route('operator.data-statistics.show', $context['task']))
        ->assertOk()
        ->assertSee('class="entry-status">DRAF</span>', false)
        ->assertSee('Tugas ini belum dikirim.')
        ->assertDontSee('Menunggu pengisian');

    $this->assertDatabaseMissing('statistical_submissions', [
        'collection_task_id' => $context['task']->id,
    ]);

});

it('requires the operator to provide the five publication metadata fields', function (): void {
    $context = createOperatorTask();

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']))
        ->assertSee('Deskripsi')
        ->assertSee('Cakupan Wilayah')
        ->assertSee('Frekuensi Pembaruan')
        ->assertSee('Tahun Data')
        ->assertSee('Sumber Data')
        ->assertSee('name="metadata[coverage]"', false)
        ->assertSee('<option value="Provinsi Sulawesi Tengah"', false)
        ->assertSee('<option value="Kabupaten Banggai"', false)
        ->assertSee('value="Kota Palu"', false)
        ->assertSee('name="metadata[frequency]"', false)
        ->assertSee('<option value="Tahunan"', false)
        ->assertSee('<option value="Semesteran"', false)
        ->assertSee('<option value="Triwulanan"', false)
        ->assertDontSee('<option value="Bulanan">', false)
        ->assertSee('name="metadata[data_year]"', false)
        ->assertSee('name="metadata[source]"', false)
        ->assertSee('Satuan')
        ->assertSee('name="metadata[unit]"', false)
        ->assertDontSee('name="metadata[unit]" required', false);

    $this->post(route('operator.data-statistics.store', $context['task']), [
        'input_mode' => 'grid',
        'chart_type' => 'bar',
        'mapping_confirmed' => '1',
        'values' => ['125'],
        'metadata' => [],
    ])->assertSessionHasErrors([
        'metadata.definition',
        'metadata.coverage',
        'metadata.frequency',
        'metadata.data_year',
        'metadata.source',
    ]);

    $this->assertDatabaseMissing('statistical_submissions', [
        'collection_task_id' => $context['task']->id,
    ]);

    $this->post(route('operator.data-statistics.store', $context['task']), [
        'input_mode' => 'grid',
        'chart_type' => 'bar',
        'mapping_confirmed' => '1',
        'values' => ['125'],
        'metadata' => [
            'definition' => 'Deskripsi data.',
            'coverage' => 'Provinsi Sulawesi Tengah',
            'frequency' => 'Bulanan',
            'data_year' => (string) now()->year,
            'source' => 'Dinas Uji',
        ],
    ])->assertSessionHasErrors('metadata.frequency');

    $this->assertDatabaseMissing('statistical_submissions', [
        'collection_task_id' => $context['task']->id,
    ]);

    $this->post(route('operator.data-statistics.store', $context['task']), [
        'input_mode' => 'grid',
        'chart_type' => 'bar',
        'mapping_confirmed' => '1',
        'values' => ['125'],
        'metadata' => [
            'definition' => 'Deskripsi data.',
            'coverage' => 'Kota Palu',
            'frequency' => 'Tahunan',
            'data_year' => 'dua ribu dua puluh enam',
            'source' => 'Dinas Uji',
        ],
    ])->assertSessionHasErrors('metadata.data_year');

    $this->assertDatabaseMissing('statistical_submissions', [
        'collection_task_id' => $context['task']->id,
    ]);

    $this->post(route('operator.data-statistics.store', $context['task']), [
        'input_mode' => 'grid',
        'chart_type' => 'bar',
        'mapping_confirmed' => '1',
        'values' => ['125'],
        'metadata' => [
            'definition' => 'Deskripsi data.',
            'producer' => 'Dinas Uji',
            'coverage' => 'Kota Palu',
            'frequency' => 'Tahunan',
            'data_year' => (string) now()->year,
            'source' => 'Dinas Uji',
        ],
    ])->assertRedirect(route('operator.data-statistics.index'));

    expect(StatisticalSubmission::query()->firstOrFail()->status)->toBe(StatisticalSubmission::STATUS_PENDING);
});

it('lets the owning operator withdraw an unopened pending submission and return the task to draft', function (): void {
    Storage::fake('local');
    $context = createOperatorTask();
    $filePath = 'statistical-submissions/report.pdf';
    Storage::disk('local')->put($filePath, 'report');
    $context['task']->update(['status' => CollectionTask::STATUS_SUBMITTED]);
    StatisticalSubmission::query()->create([
        'collection_task_id' => $context['task']->id,
        'submitted_by' => $context['operator']->id,
        'status' => StatisticalSubmission::STATUS_PENDING,
        'file_path' => $filePath,
        'original_filename' => 'report.pdf',
        'submitted_at' => now(),
    ]);

    $this->actingAs($context['operator'])
        ->post(route('operator.data-statistics.withdraw', $context['task']))
        ->assertRedirect(route('operator.data-statistics.show', $context['task']))
        ->assertSessionHas('status', 'Kiriman berhasil ditarik kembali. Status data sekarang draf.');

    $this->assertDatabaseMissing('statistical_submissions', [
        'collection_task_id' => $context['task']->id,
    ]);
    $this->assertDatabaseHas('collection_tasks', [
        'id' => $context['task']->id,
        'status' => CollectionTask::STATUS_ASSIGNED,
    ]);
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $context['operator']->id,
        'activity' => 'Menarik Kembali Data Statistik',
    ]);
    Storage::disk('local')->assertMissing($filePath);
});

it('prevents withdrawing a submission after an administrator has opened it', function (): void {
    $context = createOperatorTask();
    $context['task']->update(['status' => CollectionTask::STATUS_SUBMITTED]);
    $submission = StatisticalSubmission::query()->create([
        'collection_task_id' => $context['task']->id,
        'submitted_by' => $context['operator']->id,
        'status' => StatisticalSubmission::STATUS_PENDING,
        'submitted_at' => now(),
        'admin_opened_at' => now(),
    ]);

    $this->actingAs($context['operator'])
        ->post(route('operator.data-statistics.withdraw', $context['task']))
        ->assertConflict();

    $this->assertModelExists($submission->fresh());
    $this->assertDatabaseHas('collection_tasks', [
        'id' => $context['task']->id,
        'status' => CollectionTask::STATUS_SUBMITTED,
    ]);
});

it('does not let another organization withdraw an operator submission', function (): void {
    $context = createOperatorTask();
    $otherOrganization = Organization::query()->create([
        'code' => fake()->unique()->numerify('###'),
        'name' => 'Dinas Lain',
    ]);
    $otherOperator = User::factory()->create([
        'role' => 'operator',
        'organization_id' => $otherOrganization->id,
    ]);
    $context['task']->update(['status' => CollectionTask::STATUS_SUBMITTED]);
    StatisticalSubmission::query()->create([
        'collection_task_id' => $context['task']->id,
        'submitted_by' => $context['operator']->id,
        'status' => StatisticalSubmission::STATUS_PENDING,
        'submitted_at' => now(),
    ]);

    $this->actingAs($otherOperator)
        ->post(route('operator.data-statistics.withdraw', $context['task']))
        ->assertNotFound();

    $this->assertDatabaseHas('statistical_submissions', [
        'collection_task_id' => $context['task']->id,
    ]);
});

it('lets an operator submit an indicator value for the task assigned to their organization', function (): void {
    ['operator' => $operator, 'task' => $task] = createOperatorTask([
        'required_metadata' => ['producer'],
    ]);

    $this->actingAs($operator)
        ->post(route('operator.data-statistics.store', $task), [
            ...requiredStatisticalSubmissionMetadata(),
            'metadata' => [
                'definition' => 'test',
                'producer' => 'DINAS KOMUNIKASI INFORMASI, INFORMATIKA DAN STATISTIKA (SULAWESI TENGAH)',
                'coverage' => 'Provinsi Sulawesi Tengah',
                'frequency' => 'Tahunan',
                'data_year' => (string) now()->year,
                'source' => 'dinas',
            ],
            'input_mode' => 'grid',
            'chart_type' => 'bar',
            'mapping_confirmed' => '1',
            'values' => ['125'],
        ])
        ->assertRedirect(route('operator.data-statistics.index'))
        ->assertSessionHas('status', 'Data statistik berhasil dikirim.');

    $submission = StatisticalSubmission::query()->firstOrFail();
    expect($submission->status)->toBe(StatisticalSubmission::STATUS_PENDING);
    expect($submission->metadata['coverage'])->toBe('Provinsi Sulawesi Tengah')
        ->and($submission->metadata['frequency'])->toBe('Tahunan');
    $this->assertDatabaseHas('statistical_submissions', [
        'id' => $submission->id,
        'status' => StatisticalSubmission::STATUS_PENDING,
    ]);

    expect($submission->table_data['period'])->toBe('Data Tahunan '.now()->year)
        ->and($submission->table_data['chart_type'])->toBe('bar')
        ->and($submission->table_data['values'][0])->toMatchArray([
            'region' => 'Kota Palu',
            'value' => '125',
        ]);

    $this->actingAs($operator)
        ->get(route('operator.data-statistics.index'))
        ->assertSee('Menunggu review');

    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.data-statistics.index', ['status' => 'pending']))
        ->assertSee($task->collectionPeriod->dataMaster->name)
        ->assertSee('Menunggu tinjauan');

    $this->assertDatabaseHas('collection_tasks', [
        'id' => $task->id,
        'status' => 'submitted',
    ]);
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $operator->id,
        'actor_role' => 'operator',
        'organization_id' => $operator->organization_id,
        'activity' => 'Mengirim Data',
    ]);
});

it('renders and stores the columns defined on the data master with Sulteng areas prefilled', function (): void {
    $context = createOperatorTask([
        'name' => 'Tabel Luas Lahan',
        'default_region' => null,
        'table_columns' => ['Daerah', 'Jumlah', 'Luas', 'Lebar'],
    ]);

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']))
        ->assertDontSee('Alur pengisian data statistik')
        ->assertDontSee('Input Mode Ganda')
        ->assertDontSee('TABEL INDIKATOR BERULANG')
        ->assertSee('Daerah')
        ->assertSee('Jumlah')
        ->assertSee('Luas')
        ->assertSee('Lebar')
        ->assertSee('Kabupaten Banggai')
        ->assertSee('Kabupaten Tolitoli')
        ->assertSee('name="custom_values[0][0]"', false)
        ->assertSee('name="custom_values[0][1]"', false)
        ->assertSee('2. Pemetaan wilayah');

    $customValues = array_map(
        fn (string $region): array => [$region, '120', '45.5', '9'],
        SultengRegions::NAMES,
    );

    $this->actingAs($context['operator'])
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'custom_values' => $customValues,
            'visualization' => [
                'chart_type' => 'line',
                'label_column' => '0',
                'value_column' => '2',
            ],
        ])
        ->assertRedirect(route('operator.data-statistics.index'))
        ->assertSessionHas('status', 'Data statistik berhasil dikirim.');

    $submission = StatisticalSubmission::query()->firstOrFail();
    expect($submission->table_data['columns'])->toBe(['Daerah', 'Jumlah', 'Luas', 'Lebar'])
        ->and($submission->table_data['rows'])->toHaveCount(13)
        ->and($submission->table_data['rows'][0])->toBe(['Kabupaten Banggai', '120', '45.5', '9'])
        ->and($submission->table_data['rows'][12][0])->toBe('Kota Palu')
        ->and($submission->table_data['visualization'])->toBe([
            'chart_type' => 'line',
            'label_column' => '0',
            'value_column' => 2,
        ]);

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']))
        ->assertSee('Data sudah dikirim')
        ->assertSee('Kabupaten Banggai')
        ->assertSee('45.5');

    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.data-statistics.index'))
        ->assertSee('Tabel Luas Lahan')
        ->assertSee('Menunggu tinjauan');

    $this->actingAs($admin)
        ->get(route('admin.data-statistics.review.show', $submission))
        ->assertSee('Kabupaten Banggai')
        ->assertSee('120')
        ->assertSee('Lebar');
});

it('submits only Sulteng area names when the table contains only the Daerah column', function (): void {
    $context = createOperatorTask([
        'name' => 'Daftar Daerah',
        'default_region' => 'Sulawesi Tengah',
        'table_columns' => ['Daerah'],
    ]);

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']))
        ->assertOk()
        ->assertSee('Kabupaten Tolitoli')
        ->assertSee('Kota Palu')
        ->assertDontSee('Kolom angka untuk grafik')
        ->assertDontSee('Isi Daerah');

    $this->actingAs($context['operator'])
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'custom_values' => array_map(
                static fn (string $region): array => [$region],
                SultengRegions::NAMES,
            ),
        ])
        ->assertRedirect(route('operator.data-statistics.index'))
        ->assertSessionHas('status', 'Data statistik berhasil dikirim.');

    $submission = StatisticalSubmission::query()->firstOrFail();
    expect($submission->table_data['columns'])->toBe(['Daerah'])
        ->and($submission->table_data['rows'])->toHaveCount(13)
        ->and($submission->table_data['rows'][0])->toBe(['Kabupaten Banggai'])
        ->and($submission->table_data['rows'][12])->toBe(['Kota Palu'])
        ->and($submission->table_data)->not->toHaveKey('visualization');
});

it('uses the table columns of an indicator created directly by the administrator', function (): void {
    $context = createOperatorTask([
        'name' => 'Produksi Pangan Admin',
        'table_columns' => ['Daerah', 'Komoditas', 'Produksi'],
    ]);

    expect($context['dataMaster']->recommendation_request_id)->toBeNull();

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']))
        ->assertOk()
        ->assertSee('Daerah')
        ->assertSee('Komoditas')
        ->assertSee('Produksi')
        ->assertSee('1. Isi data')
        ->assertSee('2. Pemetaan wilayah')
        ->assertSee('Upload Excel')
        ->assertSee('name="table_file"', false)
        ->assertSee('data-recommendation-import-success', false)
        ->assertSee('data-recommendation-row-template', false)
        ->assertSee('data-remove-recommendation-row', false);

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.template', $context['task']))
        ->assertDownload('template-data-statistik-rekomendasi.csv');

    $this->actingAs($context['operator'])
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'custom_values' => [
                ['Banggai', 'Padi', '120'],
                ['Palu', 'Jagung', '80'],
            ],
            'visualization' => [
                'chart_type' => 'bar',
                'label_column' => '1',
                'value_column' => '2',
            ],
        ])
        ->assertRedirect(route('operator.data-statistics.index'))
        ->assertSessionHas('status', 'Data statistik berhasil dikirim.');

    $submission = StatisticalSubmission::query()->firstOrFail();
    expect($submission->table_data['columns'])->toBe(['Daerah', 'Komoditas', 'Produksi'])
        ->and($submission->table_data['rows'])->toBe([
            ['Banggai', 'Padi', '120'],
            ['Palu', 'Jagung', '80'],
        ]);
});

it('allows operators to upload a CSV for an administrator-defined indicator table', function (): void {
    $context = createOperatorTask([
        'name' => 'Produksi Pangan Admin',
        'table_columns' => ['Daerah', 'Komoditas', 'Produksi'],
    ]);
    Storage::fake('local');

    $this->actingAs($context['operator'])
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'custom_values' => [['Kota Palu', 'Padi', '120']],
            'visualization' => [
                'chart_type' => 'bar',
                'label_column' => 'region',
                'value_column' => '2',
            ],
            'table_file' => UploadedFile::fake()->createWithContent(
                'data.csv',
                "Daerah,Komoditas,Produksi\nKota Palu,Padi,120",
            ),
        ])
        ->assertRedirect(route('operator.data-statistics.index'));

    $submission = StatisticalSubmission::query()->firstOrFail();
    expect($submission->table_data['rows'])->toBe([['Kota Palu', 'Padi', '120']])
        ->and($submission->file_path)->not->toBeNull();
    Storage::disk('local')->assertExists($submission->file_path);
});

it('lets an operator add and remove rows for an indicator created from a recommendation', function (): void {
    $context = createOperatorTask([
        'name' => 'Tabel Luas Lahan',
        'table_columns' => ['Daerah', 'Jumlah', 'Luas', 'Lebar'],
    ]);
    $recommendation = RecommendationRequest::query()->create([
        'organization_id' => $context['organization']->id,
        'requested_by' => $context['operator']->id,
        'table_name' => 'Tabel Luas Lahan',
        'requested_columns' => 'Daerah, Jumlah, Luas, Lebar',
        'requested_schedule' => 'Tahunan',
        'justification' => 'Mencatat luas lahan per daerah.',
        'status' => 'approved',
    ]);
    $context['dataMaster']->update([
        'recommendation_request_id' => $recommendation->id,
    ]);

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']))
        ->assertOk()
        ->assertSee('Daerah')
        ->assertSee('Jumlah')
        ->assertSee('Luas')
        ->assertSee('Lebar')
        ->assertSee('1. Isi data')
        ->assertSee('2. Pemetaan wilayah')
        ->assertSee('3. Visualisasi')
        ->assertSee('4. Metadata')
        ->assertSee('data-recommendation-panel="3"', false)
        ->assertSee('class="entry-fields entry-metadata-fields"', false)
        ->assertDontSee('Upload file</button>')
        ->assertSee('name="recommendation_input_mode"', false)
        ->assertSee('name="table_file"', false)
        ->assertSee('data-recommendation-upload disabled', false)
        ->assertSee('.entry-recommendation-upload[hidden]{display:none;}', false)
        ->assertSee('data-recommendation-mapping-rows', false)
        ->assertSee('data-recommendation-chart', false)
        ->assertSee('Kolom label grafik')
        ->assertSee('Kolom angka untuk grafik')
        ->assertSee('data-recommendation-chart-label-column', false)
        ->assertSee('data-recommendation-chart-column', false)
        ->assertSee('name="visualization[chart_type]"', false)
        ->assertSee('name="visualization[label_column]"', false)
        ->assertSee('name="visualization[value_column]"', false)
        ->assertSeeInOrder([
            'data-recommendation-upload-panel',
            'id="recommendation-table-file"',
            'data-recommendation-rows',
        ], false)
        ->assertSee('No')
        ->assertSee('Baris baru muncul otomatis')
        ->assertSee('data-recommendation-row-template', false)
        ->assertDontSee('Tambah Baris')
        ->assertSee('data-remove-recommendation-row', false)
        ->assertSee('placeholder="Isi Daerah"', false)
        ->assertDontSee('Kabupaten Banggai');

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.template', $context['task']))
        ->assertDownload('template-data-statistik-rekomendasi.csv');

    $this->actingAs($context['operator'])
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'custom_values' => [
                ['Banggai', '12', '40', '5'],
                ['', '', '', ''],
                ['Palu', '8', '20', '3'],
            ],
            'visualization' => [
                'chart_type' => 'donut',
                'label_column' => '0',
                'value_column' => '2',
            ],
        ])
        ->assertRedirect(route('operator.data-statistics.index'))
        ->assertSessionHas('status', 'Data statistik berhasil dikirim.');

    $submission = StatisticalSubmission::query()->firstOrFail();
    expect($submission->table_data['columns'])->toBe(['Daerah', 'Jumlah', 'Luas', 'Lebar'])
        ->and($submission->table_data['rows'])->toBe([
            ['Banggai', '12', '40', '5'],
            ['Palu', '8', '20', '3'],
        ])
        ->and($submission->table_data['visualization'])->toBe([
            'chart_type' => 'donut',
            'label_column' => '0',
            'value_column' => 2,
        ]);

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']))
        ->assertSee('Daerah')
        ->assertSee('Banggai')
        ->assertSee('Palu')
        ->assertDontSee('Kabupaten Banggai');

    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $this->actingAs($admin)
        ->get(route('admin.data-statistics.review.show', $submission))
        ->assertSee('Pilihan visualisasi OPD: Donat')
        ->assertSee('data-chart-type="donut"', false)
        ->assertSee('<h3>Luas</h3>', false)
        ->assertDontSee('<h3>Jumlah</h3>', false)
        ->assertSee('Banggai')
        ->assertSee('Palu');

    $this->actingAs($admin)
        ->get(route('admin.data-statistics.index'))
        ->assertSee('Tabel Luas Lahan');
});

it('maps recommendation rows to listed regions when the requested columns have no region field', function (): void {
    $context = createOperatorTask([
        'default_region' => null,
        'table_columns' => ['Jumlah', 'Luas'],
    ]);
    $recommendation = RecommendationRequest::query()->create([
        'organization_id' => $context['organization']->id,
        'requested_by' => $context['operator']->id,
        'table_name' => 'Luas Ruang Terbuka Hijau',
        'requested_columns' => 'Jumlah, Luas',
        'requested_schedule' => 'Tahunan',
        'justification' => 'Mencatat jumlah dan luas ruang terbuka hijau.',
        'status' => 'approved',
    ]);
    $context['dataMaster']->update([
        'recommendation_request_id' => $recommendation->id,
    ]);

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']))
        ->assertOk()
        ->assertSee('Pemetaan wilayah')
        ->assertSee('data-recommendation-mapping-rows', false)
        ->assertDontSee('Tabel ini tidak memiliki kolom wilayah; pemetaan tidak diperlukan.');

    $this->actingAs($context['operator'])
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'custom_values' => [
                ['120', '45'],
                ['80', '20'],
                ['', ''],
            ],
            'visualization' => [
                'chart_type' => 'bar',
                'label_column' => 'region',
                'value_column' => '1',
            ],
            'region_mapping' => [
                '0' => 'Kabupaten Banggai',
                '1' => 'Kota Palu',
            ],
        ])
        ->assertRedirect(route('operator.data-statistics.index'))
        ->assertSessionHas('status', 'Data statistik berhasil dikirim.');

    $submission = StatisticalSubmission::query()->firstOrFail();
    expect($submission->table_data['rows'])->toBe([
        ['120', '45'],
        ['80', '20'],
    ])->and($submission->table_data['region_mapping'])->toBe([
        'Kabupaten Banggai',
        'Kota Palu',
    ]);

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']))
        ->assertSee('Wilayah')
        ->assertSee('Kabupaten Banggai')
        ->assertSee('Kota Palu');
});

it('persists OPD visualization choices and renders exactly one matching admin chart', function (): void {
    $context = createOperatorTask([
        'name' => 'Tabel Luas Lahan',
        'table_columns' => ['Daerah', 'Jumlah', 'Luas'],
    ]);
    $recommendation = RecommendationRequest::query()->create([
        'organization_id' => $context['organization']->id,
        'requested_by' => $context['operator']->id,
        'table_name' => 'Tabel Luas Lahan',
        'requested_columns' => 'Daerah, Jumlah, Luas',
        'requested_schedule' => 'Tahunan',
        'justification' => 'Mencatat luas lahan per daerah.',
        'status' => 'approved',
    ]);
    $context['dataMaster']->update(['recommendation_request_id' => $recommendation->id]);

    $this->actingAs($context['operator'])
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'custom_values' => [
                ['Banggai', '12', '40'],
                ['Palu', '8', '20'],
            ],
            'visualization' => [
                'chart_type' => 'donut',
                'label_column' => '0',
                'value_column' => '2',
            ],
        ])
        ->assertRedirect(route('operator.data-statistics.index'));

    $submission = StatisticalSubmission::query()->firstOrFail();
    expect($submission->table_data['visualization'])->toBe([
        'chart_type' => 'donut',
        'label_column' => '0',
        'value_column' => 2,
    ]);

    $response = $this->actingAs(User::factory()->create([
        'role' => 'admin',
        'email' => 'admin@example.test',
    ]))
        ->get(route('admin.data-statistics.review.show', $submission))
        ->assertOk()
        ->assertSee('Pilihan visualisasi OPD: Donat')
        ->assertSee('<h3>Luas</h3>', false)
        ->assertDontSee('<h3>Jumlah</h3>', false)
        ->assertSee('data-admin-chart-type="line"', false)
        ->assertSee('data-admin-chart-type="donut" aria-pressed="true"', false)
        ->assertSee('data-chart-type="donut"', false);

    expect(substr_count($response->getContent(), '<svg class="admin-review-chart"'))->toBe(1);
});

it('limits recommendation row mappings to the region selected by the OPD', function (): void {
    $context = createOperatorTask([
        'default_region' => 'Kabupaten Banggai',
        'table_columns' => ['Jumlah', 'Luas'],
    ]);
    $recommendation = RecommendationRequest::query()->create([
        'organization_id' => $context['organization']->id,
        'requested_by' => $context['operator']->id,
        'table_name' => 'Luas Ruang Terbuka Hijau',
        'region' => 'Kabupaten Banggai',
        'requested_columns' => 'Jumlah, Luas',
        'requested_schedule' => 'Tahunan',
        'justification' => 'Mencatat jumlah dan luas ruang terbuka hijau.',
        'status' => 'approved',
    ]);
    $context['dataMaster']->update([
        'recommendation_request_id' => $recommendation->id,
    ]);

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']))
        ->assertOk()
        ->assertSee('const recommendationRegions = JSON.parse', false)
        ->assertSee('Kabupaten Banggai')
        ->assertDontSee('Kabupaten Tolitoli');

    $submission = [
        'input_mode' => 'grid',
        'custom_values' => [['120', '45']],
        'visualization' => [
            'chart_type' => 'bar',
            'label_column' => 'region',
            'value_column' => '1',
        ],
        'metadata' => [
            'definition' => 'Luas ruang terbuka hijau.',
            'producer' => 'Dinas Uji',
            'unit' => 'Hektare',
            'coverage' => 'Kota Palu',
            'frequency' => 'Tahunan',
            'data_year' => (string) now()->year,
            'source' => 'Dinas Uji',
        ],
    ];

    $this->actingAs($context['operator'])
        ->from(route('operator.data-statistics.show', $context['task']))
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            ...$submission,
            'region_mapping' => ['Kota Palu'],
        ])
        ->assertRedirect(route('operator.data-statistics.show', $context['task']))
        ->assertSessionHasErrors('region_mapping.0');

    $this->actingAs($context['operator'])
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            ...$submission,
            'region_mapping' => ['Kabupaten Banggai'],
        ])
        ->assertRedirect(route('operator.data-statistics.index'))
        ->assertSessionHas('status', 'Data statistik berhasil dikirim.');

    expect(StatisticalSubmission::query()->firstOrFail()->table_data['region_mapping'])
        ->toBe(['Kabupaten Banggai']);
});

it('renders separate label and numeric column controls for recommendation visualizations', function (): void {
    $context = createOperatorTask([
        'default_region' => null,
        'table_columns' => ['Nama Sekolah', 'Jumlah Siswa'],
    ]);
    $recommendation = RecommendationRequest::query()->create([
        'organization_id' => $context['organization']->id,
        'requested_by' => $context['operator']->id,
        'table_name' => 'Jumlah Siswa per Sekolah',
        'requested_columns' => 'Nama Sekolah, Jumlah Siswa',
        'requested_schedule' => 'Tahunan',
        'justification' => 'Melihat jumlah siswa pada setiap sekolah.',
        'status' => 'approved',
    ]);
    $context['dataMaster']->update([
        'recommendation_request_id' => $recommendation->id,
    ]);

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']))
        ->assertOk()
        ->assertSee('Kolom label grafik')
        ->assertSee('Kolom angka untuk grafik')
        ->assertSee('data-recommendation-chart-label-column', false)
        ->assertSee('data-recommendation-chart-column', false)
        ->assertSee('data-recommendation-chart-legend', false);
});

it('requires every populated recommendation row without a region column to be mapped', function (): void {
    $context = createOperatorTask([
        'default_region' => null,
        'table_columns' => ['Jumlah', 'Luas'],
    ]);
    $recommendation = RecommendationRequest::query()->create([
        'organization_id' => $context['organization']->id,
        'requested_by' => $context['operator']->id,
        'table_name' => 'Luas Ruang Terbuka Hijau',
        'requested_columns' => 'Jumlah, Luas',
        'requested_schedule' => 'Tahunan',
        'justification' => 'Mencatat jumlah dan luas ruang terbuka hijau.',
        'status' => 'approved',
    ]);
    $context['dataMaster']->update([
        'recommendation_request_id' => $recommendation->id,
    ]);

    $this->actingAs($context['operator'])
        ->from(route('operator.data-statistics.show', $context['task']))
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'custom_values' => [
                ['120', '45'],
            ],
            'visualization' => [
                'chart_type' => 'bar',
                'label_column' => 'region',
                'value_column' => '1',
            ],
        ])
        ->assertRedirect(route('operator.data-statistics.show', $context['task']))
        ->assertSessionHasErrors('region_mapping');

    $this->assertDatabaseMissing('statistical_submissions', [
        'collection_task_id' => $context['task']->id,
    ]);
});

it('rejects recommendation row mappings outside the available region list', function (): void {
    $context = createOperatorTask([
        'default_region' => 'Kota Palu',
        'table_columns' => ['Jumlah', 'Luas'],
    ]);
    $recommendation = RecommendationRequest::query()->create([
        'organization_id' => $context['organization']->id,
        'requested_by' => $context['operator']->id,
        'table_name' => 'Luas Ruang Terbuka Hijau',
        'requested_columns' => 'Jumlah, Luas',
        'requested_schedule' => 'Tahunan',
        'justification' => 'Mencatat jumlah dan luas ruang terbuka hijau.',
        'status' => 'approved',
    ]);
    $context['dataMaster']->update([
        'recommendation_request_id' => $recommendation->id,
    ]);

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']))
        ->assertOk()
        ->assertSee('data-default-region="Kota Palu"', false);

    $this->actingAs($context['operator'])
        ->from(route('operator.data-statistics.show', $context['task']))
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'custom_values' => [
                ['120', '45'],
            ],
            'visualization' => [
                'chart_type' => 'bar',
                'label_column' => 'region',
                'value_column' => '1',
            ],
            'region_mapping' => [
                '0' => 'Wilayah Tidak Terdaftar',
            ],
        ])
        ->assertRedirect(route('operator.data-statistics.show', $context['task']))
        ->assertSessionHasErrors('region_mapping.0');

    $this->assertDatabaseMissing('statistical_submissions', [
        'collection_task_id' => $context['task']->id,
    ]);
});

it('prefills all Sulteng regions and accepts an uploaded recommendation spreadsheet', function (): void {
    Storage::fake('local');
    $context = createOperatorTask([
        'name' => 'Tabel Luas Lahan',
        'default_region' => 'Sulawesi Tengah',
        'table_columns' => ['daerah', 'jumlah', 'luas', 'lebar'],
    ]);
    $recommendation = RecommendationRequest::query()->create([
        'organization_id' => $context['organization']->id,
        'requested_by' => $context['operator']->id,
        'table_name' => 'Tabel Luas Lahan',
        'requested_columns' => 'daerah,jumlah,luas,lebar',
        'requested_schedule' => 'Tahunan',
        'justification' => 'Mencatat luas lahan setiap daerah.',
        'status' => 'approved',
    ]);
    $context['dataMaster']->update([
        'recommendation_request_id' => $recommendation->id,
    ]);

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']))
        ->assertOk()
        ->assertSee('Baris seluruh kabupaten/kota Sulawesi Tengah sudah disediakan.')
        ->assertSee('Kabupaten Banggai')
        ->assertSee('Kabupaten Banggai Kepulauan')
        ->assertSee('Kabupaten Tolitoli')
        ->assertSee('Kota Palu')
        ->assertSee('accept=".xlsx,.csv"', false)
        ->assertSee('Unduh template Excel/CSV')
        ->assertDontSee('Tambah Baris');

    $submittedRows = array_map(
        fn (string $region): array => ['Manipulasi Wilayah', '12', '40', '5'],
        SultengRegions::NAMES,
    );
    $this->actingAs($context['operator'])
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'custom_values' => $submittedRows,
            'visualization' => [
                'chart_type' => 'line',
                'label_column' => '0',
                'value_column' => '2',
            ],
            'table_file' => UploadedFile::fake()->createWithContent(
                'data-daerah.csv',
                "daerah;jumlah;luas;lebar\n",
            ),
        ])
        ->assertRedirect(route('operator.data-statistics.index'))
        ->assertSessionHas('status', 'Data statistik berhasil dikirim.');

    $submission = StatisticalSubmission::query()->firstOrFail();
    expect($submission->table_data['rows'])->toHaveCount(13)
        ->and($submission->table_data['rows'][0])->toBe(['Kabupaten Banggai', '12', '40', '5'])
        ->and($submission->table_data['rows'][12])->toBe(['Kota Palu', '12', '40', '5']);
    Storage::disk('local')->assertExists($submission->file_path);
});

it('requires at least one populated row in an indicator created from a recommendation', function (): void {
    $context = createOperatorTask([
        'table_columns' => ['Daerah', 'Jumlah'],
    ]);
    $recommendation = RecommendationRequest::query()->create([
        'organization_id' => $context['organization']->id,
        'requested_by' => $context['operator']->id,
        'table_name' => $context['dataMaster']->name,
        'requested_columns' => 'Daerah, Jumlah',
        'requested_schedule' => 'Tahunan',
        'justification' => 'Mencatat jumlah per daerah.',
        'status' => 'approved',
    ]);
    $context['dataMaster']->update([
        'recommendation_request_id' => $recommendation->id,
    ]);

    $this->actingAs($context['operator'])
        ->from(route('operator.data-statistics.show', $context['task']))
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'custom_values' => [['', ''], ['', '']],
            'visualization' => [
                'chart_type' => 'bar',
                'label_column' => 'region',
                'value_column' => '1',
            ],
        ])
        ->assertRedirect(route('operator.data-statistics.show', $context['task']))
        ->assertSessionHasErrors('custom_values');

    $this->assertDatabaseMissing('statistical_submissions', [
        'collection_task_id' => $context['task']->id,
    ]);
});

it('requires the OPD to fill at least one value in its requested table before submitting', function (): void {
    $context = createOperatorTask([
        'default_region' => 'Sulawesi Tengah',
        'table_columns' => ['Daerah', 'Jumlah', 'Luas'],
    ]);
    $emptyRows = array_fill(0, count(SultengRegions::NAMES), ['', '', '']);

    $this->actingAs($context['operator'])
        ->from(route('operator.data-statistics.show', $context['task']))
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'custom_values' => $emptyRows,
            'visualization' => [
                'chart_type' => 'bar',
                'label_column' => '0',
                'value_column' => '1',
            ],
        ])
        ->assertRedirect(route('operator.data-statistics.show', $context['task']))
        ->assertSessionHasErrors('custom_values');

    $this->assertDatabaseMissing('statistical_submissions', [
        'collection_task_id' => $context['task']->id,
    ]);
});

it('shows only the operator data statistics tasks on their page', function (): void {
    $ownContext = createOperatorTask();
    createOperatorTask(['name' => 'Data OPD lain']);

    $this->actingAs($ownContext['operator'])
        ->get(route('operator.data-statistics.index'))
        ->assertOk()
        ->assertSee('Data Statistik')
        ->assertDontSee('Alur Batas Waktu Pengumpulan')
        ->assertDontSee('Admin Memberi Tambahan Waktu')
        ->assertSee('Indikator Uji')
        ->assertDontSee('Data OPD lain');
});

it('shows submitted public indicators using the chart type selected by the operator', function (): void {
    $publicContext = createOperatorTask(['name' => 'Indikator Grafik Publik']);
    $privateContext = createOperatorTask([
        'name' => 'Indikator Internal',
        'access_level' => 'shared',
    ]);

    foreach ([
        [$publicContext, 'donut'],
        [$privateContext, 'bar'],
    ] as [$context, $chartType]) {
        $this->actingAs($context['operator'])
            ->post(route('operator.data-statistics.store', $context['task']), [
                ...requiredStatisticalSubmissionMetadata(),
                'input_mode' => 'grid',
                'chart_type' => $chartType,
                'mapping_confirmed' => '1',
                'values' => ['125'],
            ])
            ->assertRedirect(route('operator.data-statistics.index'));

        StatisticalSubmission::query()
            ->where('collection_task_id', $context['task']->id)
            ->update([
                'status' => StatisticalSubmission::STATUS_APPROVED,
                'published_at' => now(),
            ]);
    }

    $this->app['auth']->logout();

    $this->get(route('dataset'))
        ->assertSee('Indikator Grafik Publik')
        ->assertSee('Indikator Internal')
        ->assertSee('data-chart-type="donut"', false)
        ->assertSee('data-public-map', false)
        ->assertSee('Unduh CSV')
        ->assertSee('REST API (JSON)');
});

it('renders public datasets as compact cards with description and metadata badges', function (): void {
    $category = Category::query()->create([
        'code' => 'EKON',
        'name' => 'Ekonomi dan Industri',
    ]);
    $context = createOperatorTask([
        'name' => 'Kinerja Ekonomi Tahunan',
        'code' => '3.01.02',
        'category_id' => $category->id,
    ]);

    $this->actingAs($context['operator'])
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'chart_type' => 'bar',
            'mapping_confirmed' => '1',
            'values' => ['125'],
            'metadata' => [
                'definition' => 'Nilai kinerja ekonomi menurut wilayah.',
                'producer' => 'Dinas Uji',
                'unit' => 'persen',
                'coverage' => 'Kota Palu',
                'frequency' => 'Tahunan',
                'data_year' => (string) now()->year,
                'source' => 'Dinas Uji',
            ],
        ])
        ->assertRedirect(route('operator.data-statistics.index'));

    StatisticalSubmission::query()
        ->where('collection_task_id', $context['task']->id)
        ->update([
            'status' => StatisticalSubmission::STATUS_APPROVED,
            'published_at' => now(),
        ]);
    $this->app['auth']->logout();

    $this->get(route('dataset'))
        ->assertSee('class="dataset-grid"', false)
        ->assertSee('class="dataset-card"', false)
        ->assertSee('Kinerja Ekonomi Tahunan')
        ->assertSee('Nilai kinerja ekonomi menurut wilayah.')
        ->assertDontSee('Kode:')
        ->assertSee('Data '.now()->year)
        ->assertSee('Ekonomi dan Industri')
        ->assertSee('Lihat data dan visualisasi')
        ->assertSee('data-public-map', false);
});

it('lists categories from the category records in the dataset filter', function (): void {
    $economy = Category::query()->create(['name' => 'Ekonomi']);
    $education = Category::query()->create(['name' => 'Pendidikan']);

    $this->get(route('dataset'))
        ->assertSee('<option value="">Kategori</option>', false)
        ->assertSee('<option value="'.$economy->id.'">Ekonomi</option>', false)
        ->assertSee('<option value="'.$education->id.'">Pendidikan</option>', false);
});

it('shows a published standard dataset on its own detail page', function (): void {
    $context = createOperatorTask(['name' => 'Detail Indikator Penduduk']);
    Storage::fake('public');
    Storage::disk('public')->put('organization-logos/dinas-uji.png', 'logo');
    $context['operator']->update(['profile_photo_path' => 'organization-logos/dinas-uji.png']);
    StatisticalSubmission::query()->create([
        'collection_task_id' => $context['task']->id,
        'submitted_by' => $context['operator']->id,
        'status' => StatisticalSubmission::STATUS_APPROVED,
        'published_at' => now(),
        'table_data' => [
            'period' => 'Data Tahunan '.now()->year,
            'chart_type' => 'donut',
            'values' => [
                ['region' => 'Kota Palu', 'value' => '125'],
                ['region' => 'Kabupaten Sigi', 'value' => '75'],
            ],
        ],
        'metadata' => [
            'definition' => 'Jumlah penduduk menurut wilayah.',
            'producer' => 'Produsen Penduduk',
            'unit' => 'jiwa',
            'coverage' => 'Sulawesi Tengah',
            'frequency' => 'Tahunan',
            'data_year' => (string) now()->year,
            'source' => 'Sensus Penduduk',
        ],
        'submitted_at' => now(),
    ]);

    $this->get(route('dataset.show', $context['dataMaster']))
        ->assertOk()
        ->assertSee('id="loader" class="hide"', false)
        ->assertSee('Kembali ke Daftar Dataset')
        ->assertSee('href="'.route('dataset').'"', false)
        ->assertSee('window.showPageLoader()', false)
        ->assertSee('Detail Indikator Penduduk')
        ->assertSee(Storage::disk('public')->url('organization-logos/dinas-uji.png'))
        ->assertSee('id="sd-tab-metadata"', false)
        ->assertSee('aria-controls="sd-panel-metadata"', false)
        ->assertSee('id="sd-panel-metadata"', false)
        ->assertSee('Jumlah penduduk menurut wilayah.')
        ->assertSee('Kota Palu')
        ->assertSee('Kabupaten Sigi')
        ->assertSee('Metadata &amp; Riwayat Versi', false)
        ->assertSee('Waktu Dibuat')
        ->assertSee('Terakhir Diperbarui')
        ->assertSee('Pembuat (Author)')
        ->assertSee('Produsen Penduduk')
        ->assertSee('Pengelola (Maintainer)')
        ->assertSee('Tahun Data')
        ->assertSee('Sulawesi Tengah')
        ->assertSee('Frekuensi Pembaruan')
        ->assertSee('Sensus Penduduk')
        ->assertSee('Informasi Dataset')
        ->assertSee('Tanggal Rilis Resmi')
        ->assertSee('Ekspor')
        ->assertSee('href="'.route('api.datasets.show', $context['dataMaster']).'"', false)
        ->assertSee('Donat')
        ->assertSee('"label":"Kota Palu","value":125', false)
        ->assertSee('Kamus Data')
        ->assertSee('Unduh CSV');
});

it('uses the selected label and value columns for a published custom dataset chart', function (): void {
    $context = createOperatorTask([
        'name' => 'Detail Tabel Rekomendasi',
        'table_columns' => ['Kategori', 'Jumlah'],
    ]);
    StatisticalSubmission::query()->create([
        'collection_task_id' => $context['task']->id,
        'submitted_by' => $context['operator']->id,
        'status' => StatisticalSubmission::STATUS_APPROVED,
        'published_at' => now(),
        'table_data' => [
            'period' => 'Data Tahunan '.now()->year,
            'columns' => ['Kategori', 'Jumlah'],
            'rows' => [['Pangan', '12'], ['Energi', '8']],
            'visualization' => [
                'chart_type' => 'donut',
                'label_column' => '0',
                'value_column' => '1',
            ],
        ],
        'metadata' => ['unit' => 'program'],
        'submitted_at' => now(),
    ]);

    $this->get(route('dataset.show', $context['dataMaster']))
        ->assertOk()
        ->assertSee('Detail Tabel Rekomendasi')
        ->assertSee('Kategori')
        ->assertSee('Jumlah')
        ->assertSee('Pangan')
        ->assertSee('Energi')
        ->assertSee('"label":"Pangan","value":12', false)
        ->assertSee('"label":"Energi","value":8', false)
        ->assertSee('let chartType = "donut"', false);
});

it('hides unpublished datasets from their public detail page', function (): void {
    $context = createOperatorTask(['name' => 'Dataset Belum Terbit']);
    StatisticalSubmission::query()->create([
        'collection_task_id' => $context['task']->id,
        'submitted_by' => $context['operator']->id,
        'status' => StatisticalSubmission::STATUS_APPROVED,
        'published_at' => null,
        'table_data' => ['values' => [['region' => 'Kota Palu', 'value' => '125']]],
        'metadata' => [],
        'submitted_at' => now(),
    ]);

    $this->get(route('dataset.show', $context['dataMaster']))
        ->assertNotFound();
});

it('distinguishes recommendation indicators from collection-period indicators by their submitted table name', function (): void {
    $regularContext = createOperatorTask(['name' => 'Indikator Periode Reguler']);
    $recommendationContext = createOperatorTask(['name' => 'Nama Awal']);
    $recommendation = RecommendationRequest::query()->create([
        'organization_id' => $recommendationContext['organization']->id,
        'requested_by' => $recommendationContext['operator']->id,
        'table_name' => 'Tabel Usulan OPD',
        'requested_schedule' => 'Tahunan',
        'justification' => 'Tabel ini dibutuhkan oleh OPD.',
        'status' => 'approved',
    ]);
    $recommendationContext['dataMaster']->update([
        'name' => $recommendation->table_name,
        'recommendation_request_id' => $recommendation->id,
    ]);

    foreach ([$regularContext, $recommendationContext] as $context) {
        StatisticalSubmission::query()->create([
            'collection_task_id' => $context['task']->id,
            'submitted_by' => $context['operator']->id,
            'status' => StatisticalSubmission::STATUS_PENDING,
            'table_data' => [
                'period' => 'Tahun '.now()->year,
                'values' => [['region' => 'Kota Palu', 'value' => '125']],
            ],
            'metadata' => [],
            'submitted_at' => now(),
        ]);
    }

    $this->actingAs(User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]))
        ->get(route('admin.data-statistics.index'))
        ->assertOk()
        ->assertSee('Indikator Periode Reguler')
        ->assertSee('Tabel Usulan OPD')
        ->assertSee('Periode Pengumpulan')
        ->assertSee('Rekomendasi OPD');
});

it('shows manually published datasets on the dataset portal regardless of access level', function (): void {
    config(['portal.allowed_emails' => ['@example.test']]);

    $publicContext = createOperatorTask([
        'name' => 'Data Hak Akses Publik',
        'access_level' => 'public',
    ]);
    $sharedContext = createOperatorTask([
        'name' => 'Data Hak Akses Bagi Pakai',
        'access_level' => 'shared',
    ]);
    $selectedSharedContext = createOperatorTask([
        'name' => 'Data Bagi Pakai OPD Terpilih',
        'access_level' => 'shared',
    ]);
    $excludedContext = createOperatorTask([
        'name' => 'Data Hak Akses Dikecualikan',
        'access_level' => 'excluded',
    ]);
    $responsibleContext = createOperatorTask([
        'name' => 'Data OPD Penanggung Jawab',
        'access_level' => 'excluded',
    ]);
    $selectedSharedContext['dataMaster']->assignedOrganizations()->attach($sharedContext['organization']);
    $responsibleContext['organization']->update([
        'name' => 'Dinas Komunikasi, Informatika, Persandian dan Statistik',
        'alias' => 'Diskominfo',
    ]);
    $assignedOrganization = Organization::query()->create([
        'name' => 'OPD yang Ditugaskan',
    ]);
    $assignedOperator = User::factory()->create([
        'role' => 'operator',
        'organization_id' => $assignedOrganization->id,
    ]);
    $excludedContext['dataMaster']->assignedOrganizations()->attach($assignedOrganization);

    foreach ([$publicContext, $sharedContext, $selectedSharedContext, $excludedContext, $responsibleContext] as $context) {
        StatisticalSubmission::query()->create([
            'collection_task_id' => $context['task']->id,
            'submitted_by' => $context['operator']->id,
            'status' => StatisticalSubmission::STATUS_APPROVED,
            'published_at' => now(),
            'table_data' => [
                'period' => 'Tahun '.now()->year,
                'values' => [['region' => 'Kota Palu', 'value' => '125']],
            ],
            'metadata' => [],
            'submitted_at' => now(),
        ]);
    }

    $unpublishedContext = createOperatorTask([
        'name' => 'Data Belum Dipublikasikan',
        'access_level' => 'excluded',
    ]);
    StatisticalSubmission::query()->create([
        'collection_task_id' => $unpublishedContext['task']->id,
        'submitted_by' => $unpublishedContext['operator']->id,
        'status' => StatisticalSubmission::STATUS_APPROVED,
        'published_at' => null,
        'table_data' => [
            'period' => 'Tahun '.now()->year,
            'values' => [['region' => 'Kota Palu', 'value' => '125']],
        ],
        'metadata' => [],
        'submitted_at' => now(),
    ]);

    $this->get(route('dataset'))
        ->assertSee('Data Hak Akses Publik')
        ->assertSee('Data Hak Akses Bagi Pakai')
        ->assertSee('Data Bagi Pakai OPD Terpilih')
        ->assertSee('Data Hak Akses Dikecualikan')
        ->assertSee('Data OPD Penanggung Jawab')
        ->assertDontSee('Data Belum Dipublikasikan');

    $this->actingAs($sharedContext['operator'])
        ->get(route('dataset'))
        ->assertSee('Data Hak Akses Publik')
        ->assertSee('Data Hak Akses Bagi Pakai')
        ->assertSee('Data Bagi Pakai OPD Terpilih')
        ->assertSee('Data Hak Akses Dikecualikan')
        ->assertSee('Data OPD Penanggung Jawab')
        ->assertDontSee('Data Belum Dipublikasikan');

    $this->actingAs($assignedOperator)
        ->get(route('dataset'))
        ->assertSee('Data Hak Akses Publik')
        ->assertSee('Data Hak Akses Bagi Pakai')
        ->assertSee('Data Bagi Pakai OPD Terpilih')
        ->assertSee('Data Hak Akses Dikecualikan')
        ->assertSee('Data OPD Penanggung Jawab')
        ->assertDontSee('Data Belum Dipublikasikan');

    $this->actingAs($responsibleContext['operator'])
        ->get(route('dataset'))
        ->assertSee('Data Hak Akses Publik')
        ->assertSee('Data Hak Akses Bagi Pakai')
        ->assertSee('Data Bagi Pakai OPD Terpilih')
        ->assertSee('Data Hak Akses Dikecualikan')
        ->assertSee('Data OPD Penanggung Jawab')
        ->assertDontSee('Data Belum Dipublikasikan');

    $this->actingAs($excludedContext['operator'])
        ->get(route('dataset'))
        ->assertSee('Data Hak Akses Dikecualikan')
        ->assertSee('Data OPD Penanggung Jawab')
        ->assertSee('Data Hak Akses Bagi Pakai')
        ->assertSee('Data Bagi Pakai OPD Terpilih')
        ->assertDontSee('Data Belum Dipublikasikan');

    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);

    $this->actingAs($admin)
        ->get(route('dataset'))
        ->assertSee('Data Hak Akses Publik')
        ->assertSee('Data Hak Akses Bagi Pakai')
        ->assertSee('Data Hak Akses Dikecualikan')
        ->assertSee('Data OPD Penanggung Jawab')
        ->assertDontSee('Data Belum Dipublikasikan');

    $this->get(route('dataset.show', $selectedSharedContext['dataMaster']))
        ->assertOk()
        ->assertSee('Data Bagi Pakai OPD Terpilih');
});

it('allows administrators to assign organizations to shared data', function (): void {
    config(['portal.allowed_emails' => ['@example.test']]);

    $context = createOperatorTask([
        'name' => 'Data Bagi Pakai untuk Penugasan',
        'access_level' => 'shared',
    ]);
    $assignedOrganization = Organization::query()->create([
        'name' => 'OPD Baru Ditugaskan',
    ]);
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.data-masters.assignments', $context['dataMaster']), [
            'assigned_organization_ids' => [$assignedOrganization->id],
        ])
        ->assertRedirect(route('admin.data-masters.index'));

    $this->assertDatabaseHas('data_master_organization', [
        'data_master_id' => $context['dataMaster']->id,
        'organization_id' => $assignedOrganization->id,
    ]);

    $excludedContext = createOperatorTask([
        'name' => 'Data Dikecualikan tanpa penugasan',
        'access_level' => 'excluded',
    ]);

    $this->patch(route('admin.data-masters.assignments', $excludedContext['dataMaster']), [
        'assigned_organization_ids' => [$assignedOrganization->id],
    ])->assertNotFound();
});

it('allows excluded data without an assignment and limits access to its responsible OPD', function (): void {
    config(['portal.allowed_emails' => ['@example.test']]);

    $context = createOperatorTask();
    $otherOrganization = Organization::query()->create([
        'name' => 'OPD Lain',
    ]);
    $category = Category::query()->create([
        'name' => 'Kategori Uji',
    ]);
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $payload = [
        'name' => 'Data Baru Dikecualikan',
        'category_id' => $category->id,
        'organization_id' => $context['organization']->id,
        'access_level' => 'excluded',
        'type' => 'indicator_table',
        'assigned_organization_ids' => [$otherOrganization->id],
    ];

    $this->actingAs($admin)
        ->from(route('admin.data-masters.index'))
        ->post(route('admin.data-masters.store'), $payload)
        ->assertRedirect(route('admin.data-masters.index'))
        ->assertSessionHas('status', 'Data induk berhasil ditambahkan.');

    $dataMaster = DataMaster::query()
        ->where('name', 'Data Baru Dikecualikan')
        ->firstOrFail();
    $this->assertDatabaseMissing('data_master_organization', [
        'data_master_id' => $dataMaster->id,
    ]);

    expect(DataMaster::query()
        ->visibleTo($context['operator'])
        ->whereKey($dataMaster->id)
        ->exists())->toBeTrue();

    $otherOperator = User::factory()->create([
        'role' => 'operator',
        'organization_id' => $otherOrganization->id,
    ]);

    expect(DataMaster::query()
        ->visibleTo($otherOperator)
        ->whereKey($dataMaster->id)
        ->exists())->toBeFalse();
});

it('accepts a short region alias like Palu as the single default map origin', function (): void {
    $context = createOperatorTask([
        'default_region' => 'Palu',
        'name' => 'Indikator Peta Palu',
    ]);

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']))
        ->assertOk()
        ->assertSee('Kota Palu', false);
});

it('keeps a single default region fixed to the configured map origin instead of overwriting it with all row regions', function (): void {
    $context = createOperatorTask([
        'default_region' => 'Kota Palu',
        'name' => 'Indikator Peta Palu',
    ]);

    StatisticalSubmission::query()->create([
        'collection_task_id' => $context['task']->id,
        'submitted_by' => $context['operator']->id,
        'status' => StatisticalSubmission::STATUS_APPROVED,
        'published_at' => now(),
        'table_data' => [
            'period' => 'Tahun '.now()->year,
            'columns' => ['Wilayah', 'Jumlah'],
            'rows' => [
                ['Kota Palu', '125'],
                ['Kabupaten Donggala', '50'],
            ],
            'region_mapping' => ['Kota Palu', 'Kabupaten Donggala'],
            'values' => [
                ['region' => 'Kota Palu', 'value' => '125'],
                ['region' => 'Kabupaten Donggala', 'value' => '50'],
            ],
        ],
        'metadata' => ['unit' => 'orang'],
        'submitted_at' => now(),
    ]);

    $this->getJson(route('api.datasets.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data.0.map_regions')
        ->assertJsonPath('data.0.map_regions.0', 'Kota Palu');
});

it('publishes only approved public datasets through the REST API and CSV download', function (): void {
    $publicContext = createOperatorTask([
        'name' => 'Indikator API Publik',
        'access_level' => 'public',
    ]);
    $sharedContext = createOperatorTask([
        'name' => 'Indikator API Internal',
        'access_level' => 'shared',
    ]);
    $excludedContext = createOperatorTask([
        'name' => 'Indikator API Dikecualikan',
        'access_level' => 'excluded',
    ]);
    $pendingContext = createOperatorTask([
        'name' => 'Indikator Belum Disetujui',
        'access_level' => 'public',
    ]);

    foreach ([$publicContext, $sharedContext, $excludedContext, $pendingContext] as $context) {
        StatisticalSubmission::query()->create([
            'collection_task_id' => $context['task']->id,
            'submitted_by' => $context['operator']->id,
            'status' => $context === $pendingContext
                ? StatisticalSubmission::STATUS_PENDING
                : StatisticalSubmission::STATUS_APPROVED,
            'published_at' => $context === $pendingContext ? null : now(),
            'table_data' => [
                'period' => 'Tahun '.now()->year,
                'columns' => ['Tahun', 'Jumlah'],
                'rows' => [[(string) now()->year, '125']],
                'region_mapping' => ['Kota Palu'],
                'values' => [['region' => 'Kota Palu', 'value' => '125']],
            ],
            'metadata' => ['unit' => 'orang'],
            'submitted_at' => now(),
        ]);
    }

    $this->getJson(route('api.datasets.index'))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'Indikator API Publik')
        ->assertJsonPath('data.0.regions.0.name', 'Kota Palu');

    $this->getJson(route('api.datasets.show', $publicContext['dataMaster']))
        ->assertOk()
        ->assertJsonPath('data.name', 'Indikator API Publik');

    $this->getJson(route('api.datasets.show', $sharedContext['dataMaster']))
        ->assertNotFound();
    $this->getJson(route('api.datasets.show', $excludedContext['dataMaster']))
        ->assertNotFound();

    $download = $this->get(route('api.datasets.download', $publicContext['dataMaster']));
    $download->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    $csv = preg_replace('/^\xEF\xBB\xBF/', '', $download->streamedContent());
    expect(array_map(
        fn (string $row): array => str_getcsv($row, ';'),
        explode("\n", trim($csv)),
    ))->toBe([
        ['Wilayah', 'Tahun', 'Jumlah'],
        ['Kota Palu', (string) now()->year, '125'],
    ]);

    $this->get(route('api.datasets.download', $sharedContext['dataMaster']))
        ->assertNotFound();
    $this->get(route('api.datasets.download', $excludedContext['dataMaster']))
        ->assertNotFound();
});

it('filters assigned tasks by name, period year, and submission status', function (): void {
    $context = createOperatorTask(['name' => 'Jumlah Penduduk']);
    $context['period']->update([
        'name' => 'Pengumpulan '.now()->year,
        'starts_on' => now()->subDay()->toDateString(),
        'ends_on' => now()->addMonth()->toDateString(),
    ]);
    $otherDataMaster = DataMaster::query()->create([
        'name' => 'Jumlah Sekolah',
        'organization_id' => $context['organization']->id,
        'type' => 'indicator_table',
        'access_level' => 'public',
        'required_metadata' => [],
        'default_region' => 'Kota Palu',
        'column_format' => 'year',
    ]);
    $otherPeriod = CollectionPeriod::query()->create([
        'data_master_id' => $otherDataMaster->id,
        'name' => 'Pengumpulan Tahun Lalu',
        'starts_on' => now()->subYear()->subDay()->toDateString(),
        'ends_on' => now()->addMonth()->toDateString(),
        'status' => 'open',
    ]);
    $submittedTask = $otherPeriod->tasks()->create([
        'organization_id' => $context['organization']->id,
        'status' => 'submitted',
        'issued_at' => now(),
    ]);
    StatisticalSubmission::query()->create([
        'collection_task_id' => $submittedTask->id,
        'submitted_by' => $context['operator']->id,
        'table_data' => ['values' => []],
        'metadata' => [],
        'submitted_at' => now(),
    ]);

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.index', [
            'search' => 'Penduduk',
            'year' => now()->year,
            'status' => 'pending',
        ]))
        ->assertOk()
        ->assertSee('Jumlah Penduduk')
        ->assertDontSee('Jumlah Sekolah');

    $this->get(route('operator.data-statistics.index', [
        'search' => 'Sekolah',
        'year' => now()->subYear()->year,
        'status' => 'submitted',
    ]))
        ->assertOk()
        ->assertSee('Jumlah Sekolah')
        ->assertDontSee('Jumlah Penduduk');
});

it('shows an empty data statistics report to administrators before submissions arrive', function (): void {
    $admin = User::factory()->create([
        'role' => 'admin',
        'email' => 'admin@example.test',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.data-statistics.index'))
        ->assertOk()
        ->assertSee('Data Statistik')
        ->assertSee('Belum ada tugas atau kiriman data statistik.');
});

it('does not let an operator read another organization task', function (): void {
    ['task' => $task] = createOperatorTask();
    $otherTaskData = createOperatorTask();

    $this->actingAs($otherTaskData['operator'])
        ->get(route('operator.data-statistics.show', $task))
        ->assertNotFound();
});

it('shows the operator data statistics input grid and template action', function (): void {
    $context = createOperatorTask(['default_region' => null]);

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']))
        ->assertOk()
        ->assertSee('Isi data indikator')
        ->assertSee('Pemetaan wilayah')
        ->assertSee('Visualisasi')
        ->assertSee('Metadata')
        ->assertSee((string) now()->year)
        ->assertSee('Kabupaten Banggai')
        ->assertSee('Kabupaten Tolitoli')
        ->assertSee('Kota Palu')
        ->assertSee('Ketik di tabel')
        ->assertSee('Upload Excel')
        ->assertSeeInOrder([
            'data-entry-panel="template"',
            'id="entry-template"',
            'data-entry-panel="grid"',
            'id="entry-panel-1"',
        ], false)
        ->assertSee('Tren total antar tahun')
        ->assertSee('Perbandingan antarwilayah')
        ->assertSee('Proporsi nilai per wilayah')
        ->assertSee('Usulan tambah/hapus metadata (opsional)')
        ->assertSee('Pembaruan');
});

it('shows locked historical values from earlier submissions in the task input table', function (): void {
    $context = createOperatorTask();
    $context['period']->update(['starts_on' => now()->year.'-01-01']);
    $historicalValues = [];

    foreach ([now()->year - 2 => '20000', now()->year - 1 => '20800'] as $year => $value) {
        $period = CollectionPeriod::query()->create([
            'data_master_id' => $context['dataMaster']->id,
            'name' => "Data Tahunan {$year}",
            'starts_on' => "{$year}-01-01",
            'ends_on' => "{$year}-12-31",
            'status' => 'closed',
        ]);
        $task = $period->tasks()->create([
            'organization_id' => $context['organization']->id,
            'status' => 'submitted',
            'issued_at' => now(),
        ]);
        StatisticalSubmission::query()->create([
            'collection_task_id' => $task->id,
            'submitted_by' => $context['operator']->id,
            'table_data' => [
                'period' => "Data Tahunan {$year}",
                'values' => [['region' => 'Kota Palu', 'value' => $value]],
            ],
            'metadata' => [],
            'submitted_at' => now(),
        ]);
        $historicalValues[] = $value;
    }

    $response = $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']));

    $response->assertOk()
        ->assertSee((string) (now()->year - 2))
        ->assertSee((string) (now()->year - 1))
        ->assertSee((string) now()->year)
        ->assertSee('value="'.$historicalValues[0].'" readonly', false)
        ->assertSee('value="'.$historicalValues[1].'" readonly', false);
});

it('requires the operator to confirm the locked region mapping before submission', function (): void {
    $context = createOperatorTask();

    $this->actingAs($context['operator'])
        ->from(route('operator.data-statistics.show', $context['task']))
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'chart_type' => 'line',
            'values' => ['125'],
        ])
        ->assertRedirect(route('operator.data-statistics.show', $context['task']))
        ->assertSessionHasErrors('mapping_confirmed');

    expect(StatisticalSubmission::query()->count())->toBe(0);
});

it('provides a CSV template and imports its indicator values', function (): void {
    Storage::fake('local');
    $context = createOperatorTask();

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.template', $context['task']))
        ->assertDownload('template-data-statistik.csv');

    $this->post(route('operator.data-statistics.store', $context['task']), [
        ...requiredStatisticalSubmissionMetadata(),
        'input_mode' => 'template',
        'chart_type' => 'donut',
        'mapping_confirmed' => '1',
        'import_rows' => [
            [
                'region' => 'Palu',
                'code' => '72.71',
                'value' => '125',
            ],
        ],
        'region_mapping' => ['Kota Palu'],
        'template_file' => UploadedFile::fake()->createWithContent(
            'nilai.csv',
            "\xEF\xBB\xBFWilayah;Kode Kemendagri;".now()->year."\nPalu;72.71;125\n",
        ),
    ])->assertRedirect(route('operator.data-statistics.index'));

    $submission = StatisticalSubmission::query()->firstOrFail();
    expect($submission->table_data['input_mode'])->toBe('template')
        ->and($submission->table_data['chart_type'])->toBe('donut')
        ->and($submission->table_data['values'][0])->toMatchArray([
            'region' => 'Kota Palu',
            'value' => '125',
        ]);
    Storage::disk('local')->assertExists($submission->file_path);
});

it('rejects an Excel import that maps multiple rows to the same region', function (): void {
    Storage::fake('local');
    $context = createOperatorTask();

    $this->actingAs($context['operator'])
        ->from(route('operator.data-statistics.show', $context['task']))
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'template',
            'chart_type' => 'line',
            'mapping_confirmed' => '1',
            'import_rows' => [
                ['region' => 'Palu', 'code' => '', 'value' => '125'],
                ['region' => 'Kota Palu', 'code' => '72.71', 'value' => '126'],
            ],
            'region_mapping' => ['Kota Palu', 'Kota Palu'],
            'template_file' => UploadedFile::fake()->createWithContent(
                'nilai.csv',
                "Wilayah;nilai\nPalu;125\nKota Palu;126\n",
            ),
        ])
        ->assertRedirect(route('operator.data-statistics.show', $context['task']))
        ->assertSessionHasErrors('region_mapping');

    expect(StatisticalSubmission::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles('statistical-submissions'))->toBe([]);
});

it('rejects an imported region mapped to a destination that does not match its name or code', function (): void {
    Storage::fake('local');
    $context = createOperatorTask(['default_region' => null]);

    $this->actingAs($context['operator'])
        ->from(route('operator.data-statistics.show', $context['task']))
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'template',
            'chart_type' => 'line',
            'mapping_confirmed' => '1',
            'import_rows' => [
                ['region' => 'Palu', 'code' => '72.71', 'value' => '125'],
            ],
            'region_mapping' => ['Kabupaten Donggala'],
            'template_file' => UploadedFile::fake()->createWithContent(
                'nilai.csv',
                "Wilayah;Kode Kemendagri;nilai\nPalu;72.71;125\n",
            ),
        ])
        ->assertRedirect(route('operator.data-statistics.show', $context['task']))
        ->assertSessionHasErrors('region_mapping');

    expect(StatisticalSubmission::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles('statistical-submissions'))->toBe([]);
});

it('rejects an imported region with an unrecognized regional code', function (): void {
    Storage::fake('local');
    $context = createOperatorTask();

    $this->actingAs($context['operator'])
        ->from(route('operator.data-statistics.show', $context['task']))
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'template',
            'chart_type' => 'line',
            'mapping_confirmed' => '1',
            'import_rows' => [
                ['region' => 'Kota Palu', 'code' => '99.99', 'value' => '125'],
            ],
            'region_mapping' => ['Kota Palu'],
            'template_file' => UploadedFile::fake()->createWithContent(
                'nilai.csv',
                "Wilayah;Kode Kemendagri;nilai\nKota Palu;99.99;125\n",
            ),
        ])
        ->assertRedirect(route('operator.data-statistics.show', $context['task']))
        ->assertSessionHasErrors('region_mapping');

    expect(StatisticalSubmission::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles('statistical-submissions'))->toBe([]);
});

it('accepts a private attachment and shows it in the administrator data statistics page', function (): void {
    Storage::fake('local');
    $context = createOperatorTask([
        'name' => 'Laporan Tahunan',
        'type' => 'attachment',
        'required_metadata' => ['producer'],
        'default_region' => null,
    ]);

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']))
        ->assertOk()
        ->assertSee('name="metadata[producer]"', false)
        ->assertSee('name="metadata[definition]"', false)
        ->assertSee('name="metadata[coverage]"', false)
        ->assertSee('name="metadata[frequency]"', false)
        ->assertSee('name="metadata[data_year]"', false)
        ->assertSee('name="metadata[source]"', false)
        ->assertSee('type="number" name="metadata[data_year]"', false)
        ->assertSee('<select id="metadata-coverage" name="metadata[coverage]"', false)
        ->assertSee('<option value="Provinsi Sulawesi Tengah"', false)
        ->assertSee('Isi wilayah yang benar-benar dicakup data, misalnya Provinsi Sulawesi Tengah atau Kabupaten/Kota Palu.')
        ->assertSee('class="entry-fields entry-metadata-fields"', false)
        ->assertSee('.entry-panel .entry-metadata-fields,.entry-section .entry-metadata-fields{display:grid;grid-template-columns:minmax(0,1fr);', false)
        ->assertDontSee('name="metadata[unit]"', false);

    $this->actingAs($context['operator'])
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'file' => UploadedFile::fake()->create('laporan.pdf', 10, 'application/pdf'),
            'metadata' => [
                'definition' => 'Laporan tahunan organisasi.',
                'producer' => 'Dinas Uji',
                'unit' => 'dokumen',
                'coverage' => 'Kota Palu',
                'frequency' => 'Tahunan',
                'data_year' => (string) now()->year,
                'source' => 'Dinas Uji',
                'proposal' => 'Tambahkan periode referensi.',
            ],
        ])
        ->assertRedirect(route('operator.data-statistics.index'));

    $submission = StatisticalSubmission::query()->firstOrFail();
    Storage::disk('local')->assertExists($submission->file_path);

    $admin = User::factory()->create([
        'role' => 'admin',
        'email' => 'admin@example.test',
    ]);
    $this->actingAs($admin)
        ->get(route('admin.data-statistics.index'))
        ->assertOk()
        ->assertSee('Laporan Tahunan')
        ->assertSee('Unduh laporan.pdf');

    $this->get(route('admin.data-statistics.review.show', $submission))
        ->assertSee('Deskripsi')
        ->assertSee('Cakupan Wilayah')
        ->assertSee('Frekuensi Pembaruan')
        ->assertSee('Tahun Data')
        ->assertSee('Sumber Data')
        ->assertSee('Dinas Uji')
        ->assertSee('Tambahkan periode referensi.');

    $this->actingAs($context['operator'])
        ->get(route('admin.data-statistics.download', $submission))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('admin.data-statistics.download', $submission))
        ->assertDownload('laporan.pdf');

    expect($submission->fresh()->admin_opened_at)->not->toBeNull();
});

it('prevents duplicate submission of a collection task', function (): void {
    $context = createOperatorTask();

    $this->actingAs($context['operator'])
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'chart_type' => 'line',
            'mapping_confirmed' => '1',
            'values' => ['125'],
        ])
        ->assertRedirect(route('operator.data-statistics.index'));

    $this->post(route('operator.data-statistics.store', $context['task']), [
        ...requiredStatisticalSubmissionMetadata(),
        'input_mode' => 'grid',
        'mapping_confirmed' => '1',
        'values' => ['126'],
    ])->assertStatus(409);

    expect(StatisticalSubmission::query()->count())->toBe(1);
});

it('prevents submission outside the collection period', function (): void {
    $context = createOperatorTask();
    $context['period']->update([
        'starts_on' => now()->subDays(3)->toDateString(),
        'ends_on' => now()->subDay()->toDateString(),
    ]);

    $this->actingAs($context['operator'])
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'chart_type' => 'line',
            'mapping_confirmed' => '1',
            'values' => ['125'],
        ])
        ->assertForbidden();

    expect(StatisticalSubmission::query()->count())->toBe(0);
});

it('prevents an operator from submitting a task assigned to a different organization', function (): void {
    $context = createOperatorTask();
    $otherContext = createOperatorTask();

    $this->actingAs($context['operator'])
        ->post(route('operator.data-statistics.store', $otherContext['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'chart_type' => 'line',
            'mapping_confirmed' => '1',
            'values' => ['10'],
        ])
        ->assertNotFound();

    expect(StatisticalSubmission::query()->count())->toBe(0);
});

it('validates unsupported files before storing a statistical submission', function (): void {
    Storage::fake('local');
    $context = createOperatorTask([
        'type' => 'attachment',
        'default_region' => null,
    ]);

    $this->actingAs($context['operator'])
        ->from(route('operator.data-statistics.show', $context['task']))
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'file' => UploadedFile::fake()->create('script.exe', 10, 'application/x-msdownload'),
        ])
        ->assertRedirect(route('operator.data-statistics.show', $context['task']))
        ->assertSessionHasErrors('file');

    expect(StatisticalSubmission::query()->count())->toBe(0)
        ->and(Storage::disk('local')->allFiles('statistical-submissions'))->toBe([]);
});

it('requires the publication metadata even if the administrator selected none', function (): void {
    $context = createOperatorTask([
        'required_metadata' => ['definition'],
    ]);

    $this->actingAs($context['operator'])
        ->from(route('operator.data-statistics.show', $context['task']))
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'chart_type' => 'line',
            'mapping_confirmed' => '1',
            'values' => ['10'],
            'metadata' => [],
        ])
        ->assertRedirect(route('operator.data-statistics.show', $context['task']))
        ->assertSessionHasErrors([
            'metadata.definition',
            'metadata.coverage',
            'metadata.frequency',
            'metadata.data_year',
            'metadata.source',
        ]);

    expect(StatisticalSubmission::query()->count())->toBe(0);
});

it('allows metadata not selected by the administrator to be omitted', function (): void {
    $context = createOperatorTask([
        'required_metadata' => ['definition'],
    ]);

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']))
        ->assertOk()
        ->assertSee('Deskripsi <span class="entry-required">*</span>', false)
        ->assertDontSee('Produsen Data <span class="entry-required">*</span>', false);

    $this->actingAs($context['operator'])
        ->post(route('operator.data-statistics.store', $context['task']), [
            'input_mode' => 'grid',
            'chart_type' => 'line',
            'mapping_confirmed' => '1',
            'values' => ['10'],
            'metadata' => [
                'definition' => 'Keterangan definisi data.',
                'coverage' => 'Kota Palu',
                'frequency' => 'Tahunan',
                'data_year' => (string) now()->year,
                'source' => 'Dinas Uji',
            ],
        ])
        ->assertRedirect(route('operator.data-statistics.index'));

    expect(StatisticalSubmission::query()->firstOrFail()->metadata)->toBe([
        'definition' => 'Keterangan definisi data.',
        'coverage' => 'Kota Palu',
        'frequency' => 'Tahunan',
        'data_year' => (string) now()->year,
        'source' => 'Dinas Uji',
    ]);
});

it('accepts a submission when no metadata is selected as required', function (): void {
    Storage::fake('local');
    $context = createOperatorTask([
        'type' => 'attachment',
        'required_metadata' => [],
        'default_region' => null,
    ]);

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']))
        ->assertOk()
        ->assertSee('name="metadata[definition]"', false)
        ->assertSee('name="metadata[source]"', false)
        ->assertDontSee('name="metadata[producer]"', false)
        ->assertSee('Usulan tambah/hapus metadata', false);

    $this->actingAs($context['operator'])
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'file' => UploadedFile::fake()->create('laporan.pdf', 10, 'application/pdf'),
        ])
        ->assertRedirect(route('operator.data-statistics.index'));

    expect(StatisticalSubmission::query()->firstOrFail()->metadata)->toBe(
        requiredStatisticalSubmissionMetadata()['metadata'],
    );
});

it('restricts data statistics pages to their intended roles', function (): void {
    $context = createOperatorTask([
        'type' => 'attachment',
        'default_region' => null,
    ]);
    $admin = User::factory()->create(['role' => 'admin']);

    $this->actingAs($admin)
        ->get(route('operator.data-statistics.index'))
        ->assertForbidden();
});
