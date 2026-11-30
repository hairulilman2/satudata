<?php

use App\Models\CollectionPeriod;
use App\Models\CollectionTask;
use App\Models\DataMaster;
use App\Models\Organization;
use App\Models\StatisticalSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createReviewContext(array $periodAttributes = []): array
{
    static $sequence = 0;
    $sequence++;

    $organization = Organization::query()->create([
        'code' => fake()->unique()->numerify('###'),
        'name' => 'Dinas Uji',
    ]);
    $operator = User::factory()->create([
        'email' => 'operator'.$sequence.'@dinas-uji.example.test',
        'role' => 'operator',
        'organization_id' => $organization->id,
    ]);
    $admin = User::factory()->create([
        'email' => 'admin'.$sequence.'@sulteng.go.id',
        'role' => 'admin',
    ]);
    $dataMaster = DataMaster::query()->create([
        'name' => 'Indikator Uji',
        'organization_id' => $organization->id,
        'type' => 'indicator_table',
        'access_level' => 'public',
        'required_metadata' => [],
        'default_region' => 'Kota Palu',
        'column_format' => 'year',
    ]);
    $period = CollectionPeriod::query()->create(array_merge([
        'data_master_id' => $dataMaster->id,
        'name' => 'Data Tahunan '.now()->year,
        'starts_on' => now()->subDay()->toDateString(),
        'ends_on' => now()->addMonth()->toDateString(),
        'status' => 'open',
    ], $periodAttributes));
    $task = CollectionTask::query()->create([
        'collection_period_id' => $period->id,
        'organization_id' => $organization->id,
        'status' => 'assigned',
        'issued_at' => now(),
    ]);

    return compact('organization', 'operator', 'admin', 'dataMaster', 'period', 'task');
}

function submitIndicatorPackage(array $context, string $value = '125'): StatisticalSubmission
{
    test()->actingAs($context['operator'])
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'chart_type' => 'bar',
            'mapping_confirmed' => '1',
            'values' => [$value],
            'metadata' => [
                'definition' => 'Definisi indikator uji.',
                'producer' => 'Dinas Uji',
                'unit' => 'orang',
                'coverage' => 'Kota Palu',
                'frequency' => 'Tahunan',
                'data_year' => (string) now()->year,
                'source' => 'Dinas Uji',
            ],
        ])
        ->assertRedirect(route('operator.data-statistics.index'));

    return StatisticalSubmission::query()->firstOrFail();
}

it('lets an administrator approve a submitted data statistics package', function (): void {
    $context = createReviewContext();
    $submission = submitIndicatorPackage($context);

    expect($submission->status)->toBe('pending');

    $this->actingAs($context['admin'])
        ->get(route('admin.data-statistics.index'))
        ->assertSee(route('admin.data-statistics.review.show', $submission));

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $submission), [
            'decision' => 'approved',
            'review_note' => 'Nilai sudah sesuai.',
            'publication_choice' => 'public',
        ])
        ->assertRedirect(route('admin.data-statistics.index'))
        ->assertSessionHas('status', 'Data statistik selesai diperiksa dan dipublikasikan.');

    $submission->refresh();

    expect($submission->status)->toBe('approved')
        ->and($submission->reviewed_by)->toBe($context['admin']->id)
        ->and($submission->reviewed_at)->not->toBeNull()
        ->and($submission->published_at)->not->toBeNull()
        ->and($submission->review_note)->toBe('Nilai sudah sesuai.');

    $this->actingAs($context['admin'])
        ->get(route('admin.data-statistics.index'))
        ->assertSee('admin-statistics-badge is-approved">Selesai', false)
        ->assertSee('Sudah dipublikasikan')
        ->assertSee('Batalkan Publikasi');

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.index'))
        ->assertSee('Selesai');

    $this->getJson(route('api.datasets.index'))
        ->assertOk()
        ->assertJsonPath('data.0.name', $context['dataMaster']->name);

    $this->actingAs($context['admin'])
        ->get(route('admin.data-statistics.index'))
        ->assertSee('Sudah dipublikasikan')
        ->assertSee('Batalkan Publikasi');

    $this->post(route('admin.data-statistics.publication', $submission), [
        'action' => 'unpublish',
    ])->assertRedirect(route('admin.data-statistics.index'))
        ->assertSessionHas('status', 'Publikasi data statistik berhasil dibatalkan.');

    expect($submission->fresh()->published_at)->toBeNull();
    $this->getJson(route('api.datasets.index'))->assertExactJson(['data' => []]);
    $this->get(route('dataset'))->assertDontSee($context['dataMaster']->name);

    $this->post(route('admin.data-statistics.publication', $submission), [
        'action' => 'publish',
    ])->assertRedirect(route('admin.data-statistics.index'))
        ->assertSessionHas('status', 'Data statistik berhasil dipublikasikan.');

    expect($submission->fresh()->published_at)->not->toBeNull();
    $this->getJson(route('api.datasets.index'))
        ->assertOk()
        ->assertJsonPath('data.0.name', $context['dataMaster']->name);

    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $context['admin']->id,
        'activity' => 'Menyetujui Data Statistik',
    ]);
});

it('does not automatically publish shared or excluded data after approval', function (): void {
    foreach (['shared', 'excluded'] as $accessLevel) {
        $context = createReviewContext();
        $context['dataMaster']->update(['access_level' => $accessLevel]);
        submitIndicatorPackage($context);
        $submission = StatisticalSubmission::query()
            ->where('collection_task_id', $context['task']->id)
            ->firstOrFail();

        $this->actingAs($context['admin'])
            ->get(route('admin.data-statistics.review.show', $submission))
            ->assertSee('lanjut')
            ->assertSee('data-review-confirmation', false)
            ->assertSee('Apakah Anda yakin seluruh data yang dikirimkan telah sesuai?')
            ->assertSee('Batal')
            ->assertSee('data-review-confirmation-submit', false)
            ->assertSee('data-review-publication-choice="public"', false)
            ->assertSee('data-review-publication-choice="private"', false)
            ->assertSee('Privat (untuk OPD)')
            ->assertDontSee('data-publication-choice')
            ->assertDontSee('<strong>Privat:</strong>', false);

        $this->actingAs($context['admin'])
            ->post(route('admin.data-statistics.review', $submission), [
                'decision' => 'approved',
                'publication_choice' => 'private',
            ])
            ->assertRedirect(route('admin.data-statistics.index'))
            ->assertSessionHas('status', 'Data statistik selesai diperiksa dan disetujui. Data belum dipublikasikan.');

        expect($submission->fresh()->status)->toBe(StatisticalSubmission::STATUS_APPROVED)
            ->and($submission->fresh()->published_at)->toBeNull();

        $this->actingAs($context['admin'])
            ->get(route('admin.data-statistics.index'))
            ->assertSee('Belum dipublikasikan')
            ->assertSee('Publikasikan');

        $this->post(route('admin.data-statistics.publication', $submission), [
            'action' => 'publish',
        ])->assertRedirect(route('admin.data-statistics.index'));

        expect($submission->fresh()->published_at)->not->toBeNull();
    }
});

it('allows an administrator to publish shared or excluded data while approving it', function (): void {
    foreach (['shared', 'excluded'] as $accessLevel) {
        $context = createReviewContext();
        $context['dataMaster']->update(['access_level' => $accessLevel]);
        submitIndicatorPackage($context);
        $submission = StatisticalSubmission::query()
            ->where('collection_task_id', $context['task']->id)
            ->firstOrFail();

        $this->actingAs($context['admin'])
            ->post(route('admin.data-statistics.review', $submission), [
                'decision' => 'approved',
                'publication_choice' => 'public',
            ])
            ->assertRedirect(route('admin.data-statistics.index'))
            ->assertSessionHas('status', 'Data statistik disetujui dan dipublikasikan sesuai hak akses.');

        expect($submission->fresh()->status)->toBe(StatisticalSubmission::STATUS_APPROVED)
            ->and($submission->fresh()->published_at)->not->toBeNull();

        $this->get(route('dataset'))
            ->assertOk()
            ->assertSee($context['dataMaster']->name);

        $this->assertDatabaseHas('activity_logs', [
            'actor_id' => $context['admin']->id,
            'organization_id' => $context['organization']->id,
            'activity' => 'Mempublikasikan Data Statistik',
        ]);
    }
});

it('allows an administrator to approve public data without publishing it', function (): void {
    $context = createReviewContext();
    $submission = submitIndicatorPackage($context);

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $submission), [
            'decision' => 'approved',
            'publication_choice' => 'private',
        ])
        ->assertRedirect(route('admin.data-statistics.index'))
        ->assertSessionHas('status', 'Data statistik selesai diperiksa dan disetujui. Data belum dipublikasikan.');

    expect($submission->fresh()->status)->toBe(StatisticalSubmission::STATUS_APPROVED)
        ->and($submission->fresh()->published_at)->toBeNull();
});

it('rejects an invalid publication choice before approving a submission', function (): void {
    $context = createReviewContext();
    $submission = submitIndicatorPackage($context);

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $submission), [
            'decision' => 'approved',
            'publication_choice' => 'unlisted',
        ])
        ->assertSessionHasErrors('publication_choice');

    expect($submission->fresh()->status)->toBe(StatisticalSubmission::STATUS_PENDING);
});

it('requires a publication choice before approving a submission', function (): void {
    $context = createReviewContext();
    $submission = submitIndicatorPackage($context);

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $submission), [
            'decision' => 'approved',
        ])
        ->assertSessionHasErrors('publication_choice');

    expect($submission->fresh()->status)->toBe(StatisticalSubmission::STATUS_PENDING);
});

it('shows the staged review screen and records the administrator opening the submission', function (): void {
    $context = createReviewContext();
    $submission = submitIndicatorPackage($context);
    $submission->update([
        'metadata' => [
            'definition' => 'Definisi indikator uji.',
            'producer' => 'Dinas Uji',
            'unit' => 'orang',
            'coverage' => 'Kota Palu',
            'frequency' => 'Tahunan',
            'data_year' => (string) now()->year,
            'source' => 'Dinas Uji',
            'proposal' => 'Tambahkan cakupan wilayah.',
        ],
    ]);

    $this->actingAs($context['admin'])
        ->get(route('admin.data-statistics.review.show', $submission))
        ->assertSee('1. File / angka data')
        ->assertSee('2. Metadata')
        ->assertSee('3. Visualisasi')
        ->assertSee('4. Keputusan')
        ->assertSee('Saya telah memeriksa dan menyetujui usulan metadata ini.')
        ->assertSee('Hak Akses')
        ->assertSee('Cakupan Wilayah')
        ->assertSee('Frekuensi Pembaruan')
        ->assertSee('Tahun Data')
        ->assertSee('Sumber Data')
        ->assertSee('Dinas Uji')
        ->assertSee('125');

    expect($submission->fresh()->admin_opened_at)->not->toBeNull();
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $context['admin']->id,
        'activity' => 'Membuka Kiriman Data Statistik',
    ]);
});

it('prevents publishing a submission before administrator approval', function (): void {
    $context = createReviewContext();
    $submission = submitIndicatorPackage($context);

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.publication', $submission), [
            'action' => 'publish',
        ])
        ->assertStatus(409);

    expect($submission->fresh()->published_at)->toBeNull();
});

it('shows one fallback visualization for older operator table submissions', function (): void {
    $context = createReviewContext();
    $submission = submitIndicatorPackage($context);
    $submission->update([
        'table_data' => [
            'input_mode' => 'grid',
            'period' => 'Data Tahunan '.now()->year,
            'columns' => ['Wilayah', 'Jumlah UMKM', 'Tenaga Kerja', 'Kode'],
            'rows' => [
                ['Kota Palu', '21.600', '3500', '7210'],
                ['Donggala', '15.120', '2400', '7201'],
            ],
        ],
    ]);

    $this->actingAs($context['admin'])
        ->get(route('admin.data-statistics.review.show', $submission))
        ->assertSee('Grafik batang ditampilkan sebagai default untuk kiriman lama')
        ->assertSee('Jumlah UMKM')
        ->assertSee('Kota Palu')
        ->assertSee('21.600')
        ->assertDontSee('<h3>Tenaga Kerja</h3>', false)
        ->assertSee('for="admin-review-label-column"', false)
        ->assertSee('for="admin-review-value-column"', false)
        ->assertSee('data-review-chart-type="bar"', false)
        ->assertSee('data-review-chart-type="line"', false)
        ->assertSee('data-review-chart-type="donut"', false)
        ->assertSee('Tenaga Kerja')
        ->assertDontSee('<h3>Kode</h3>', false);
});

it('requires confirmation of a metadata proposal before accepting a submission', function (): void {
    $context = createReviewContext();
    $submission = submitIndicatorPackage($context);
    $submission->update([
        'metadata' => [
            'definition' => 'Definisi indikator uji.',
            'producer' => 'Dinas Uji',
            'unit' => 'orang',
            'proposal' => 'Tambahkan cakupan wilayah.',
        ],
    ]);

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $submission), [
            'decision' => 'approved',
            'publication_choice' => 'public',
        ])
        ->assertSessionHasErrors('metadata_confirmed');

    expect($submission->fresh()->status)->toBe('pending');

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $submission), [
            'decision' => 'approved',
            'metadata_confirmed' => '1',
            'publication_choice' => 'public',
        ])
        ->assertRedirect(route('admin.data-statistics.index'));

    expect($submission->fresh()->status)->toBe('approved');
});

it('links to staged review and provides export actions in the row actions menu', function (): void {
    $context = createReviewContext();
    $submission = submitIndicatorPackage($context);

    $this->actingAs($context['admin'])
        ->get(route('admin.data-statistics.index'))
        ->assertSee('Aksi lainnya untuk '.$context['dataMaster']->name)
        ->assertSee('Lihat Data')
        ->assertSee(route('admin.data-statistics.review.show', $submission))
        ->assertDontSee('Publikasikan')
        ->assertSee('Unduh Excel (CSV)')
        ->assertSee('Unduh PDF')
        ->assertSee(route('admin.data-statistics.excel', $submission))
        ->assertSee(route('admin.data-statistics.pdf', $submission));
});

it('exports a submission as an Excel-compatible CSV and printable PDF report', function (): void {
    $context = createReviewContext();
    $submission = submitIndicatorPackage($context);

    $excelResponse = $this->actingAs($context['admin'])
        ->get(route('admin.data-statistics.excel', $submission));

    $excelResponse
        ->assertDownload('indikator-uji-'.now()->format('Ymd').'.csv')
        ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    expect($excelResponse->streamedContent())->toContain('Kota Palu')
        ->and($excelResponse->streamedContent())->toContain('125')
        ->and($submission->fresh()->admin_opened_at)->not->toBeNull();

    $this->actingAs($context['admin'])
        ->get(route('admin.data-statistics.pdf', $submission))
        ->assertOk()
        ->assertSee('Cetak / Simpan PDF')
        ->assertSee('Indikator Uji')
        ->assertSee('Kota Palu')
        ->assertSee('125');
});

it('tracks when an administrator opens a pending submission and disables withdrawal', function (): void {
    $context = createReviewContext();
    $submission = submitIndicatorPackage($context);

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']))
        ->assertSee('MENUNGGU REVIEW')
        ->assertSee('Direview Admin')
        ->assertSee('Diterima')
        ->assertDontSee('Terbit')
        ->assertSee('Tarik Kembali');

    $this->actingAs($context['admin'])
        ->get(route('admin.data-statistics.index'))
        ->assertSee(route('admin.data-statistics.review.show', $submission));

    $this->get(route('admin.data-statistics.review.show', $submission))
        ->assertSee('1. File / angka data');

    $this->postJson(route('admin.data-statistics.opened', $submission))
        ->assertNoContent();
    $this->postJson(route('admin.data-statistics.opened', $submission))
        ->assertNoContent();

    expect($submission->fresh()->admin_opened_at)->not->toBeNull();
    $this->assertDatabaseCount('activity_logs', 2);

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']))
        ->assertSee('Admin sudah membuka kiriman')
        ->assertDontSee('Tarik Kembali');
});

it('lets an administrator request a revision and grants time for the operator to revise', function (): void {
    $context = createReviewContext();
    $submission = submitIndicatorPackage($context);

    $this->actingAs($context['admin'])
        ->get(route('admin.data-statistics.index'))
        ->assertSee(route('admin.data-statistics.review.show', $submission));

    $this->actingAs($context['admin'])
        ->get(route('admin.data-statistics.review.show', $submission))
        ->assertSee('name="revision_notes[data]"', false)
        ->assertSee('name="revision_notes[metadata]"', false)
        ->assertSee('name="revision_notes[visualization]"', false);

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $submission), [
            'decision' => 'revision',
            'revision_notes' => [
                'data' => 'Periksa kembali nilai Kota Palu.',
                'metadata' => 'Lengkapi satuan.',
                'visualization' => 'Gunakan grafik batang.',
            ],
            'revision_hours' => 48,
        ])
        ->assertRedirect(route('admin.data-statistics.index'))
        ->assertSessionHas('status', 'Permintaan revisi dikirim kepada Perangkat Daerah.');

    $submission->refresh();
    $task = $context['task']->fresh();

    expect($submission->status)->toBe('revision')
        ->and($submission->revision_count)->toBe(1)
        ->and($submission->revision_notes)->toBe([
            'data' => 'Periksa kembali nilai Kota Palu.',
            'metadata' => 'Lengkapi satuan.',
            'visualization' => 'Gunakan grafik batang.',
        ])
        ->and($submission->review_note)->toContain('Data/File: Periksa kembali nilai Kota Palu.')
        ->and($submission->review_note)->toContain('Metadata: Lengkapi satuan.')
        ->and($submission->review_note)->toContain('Visualisasi: Gunakan grafik batang.')
        ->and($task->status)->toBe('revision')
        ->and($task->extension_hours)->toBe(48)
        ->and($task->deadline_at->greaterThan(now()))->toBeTrue();
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $context['admin']->id,
        'activity' => 'Meminta Revisi Data Statistik',
    ]);
});

it('requires at least one section note when an administrator asks for a revision', function (): void {
    $context = createReviewContext();
    $submission = submitIndicatorPackage($context);

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $submission), [
            'decision' => 'revision',
        ])
        ->assertSessionHasErrors('revision_notes.data');

    expect($submission->fresh()->status)->toBe('pending');
});

it('does not accept visualization revision notes for attachment submissions', function (): void {
    $context = createReviewContext();
    $context['dataMaster']->update(['type' => 'attachment']);
    $submission = StatisticalSubmission::query()->create([
        'collection_task_id' => $context['task']->id,
        'submitted_by' => $context['operator']->id,
        'file_path' => 'statistical-submissions/data.pdf',
        'original_filename' => 'data.pdf',
        'metadata' => [],
        'submitted_at' => now(),
    ]);

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $submission), [
            'decision' => 'revision',
            'revision_notes' => [
                'data' => 'Perbaiki berkas.',
                'visualization' => 'Perbaiki grafik.',
            ],
        ])
        ->assertSessionHasErrors('revision_notes.visualization');

    expect($submission->fresh()->status)->toBe('pending');
});

it('shows the revision note to the operator and accepts the revised data', function (): void {
    $context = createReviewContext();
    $submission = submitIndicatorPackage($context);

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $submission), [
            'decision' => 'revision',
            'revision_notes' => [
                'data' => 'Periksa kembali nilai Kota Palu.',
                'metadata' => 'Lengkapi satuan.',
                'visualization' => 'Gunakan grafik batang.',
            ],
            'revision_hours' => 48,
        ]);

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.show', $context['task']))
        ->assertOk()
        ->assertSee('Data perlu direvisi')
        ->assertSee('Catatan File/Tabel Data')
        ->assertSee('Periksa kembali nilai Kota Palu.')
        ->assertSee('Catatan Metadata')
        ->assertSee('Lengkapi satuan.')
        ->assertSee('Catatan Visualisasi Grafik')
        ->assertSee('Gunakan grafik batang.');

    $this->actingAs($context['operator'])
        ->get(route('operator.data-statistics.index'))
        ->assertOk()
        ->assertSee('Perlu revisi')
        ->assertSee('aria-label="Edit/Isi Data"', false);

    $this->actingAs($context['operator'])
        ->get(route('operator.collection-tasks.index'))
        ->assertOk()
        ->assertSee('Perlu revisi');

    $this->actingAs($context['operator'])
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'chart_type' => 'bar',
            'mapping_confirmed' => '1',
            'values' => ['200'],
            'metadata' => [
                'definition' => 'Definisi indikator uji.',
                'producer' => 'Dinas Uji',
                'unit' => 'orang',
                'coverage' => 'Kota Palu',
                'frequency' => 'Tahunan',
                'data_year' => (string) now()->year,
                'source' => 'Dinas Uji',
            ],
        ])
        ->assertRedirect(route('operator.data-statistics.index'))
        ->assertSessionHas('status', 'Revisi data statistik berhasil dikirim dan menunggu tinjauan Admin.');

    $submission->refresh();

    expect(StatisticalSubmission::query()->count())->toBe(1)
        ->and($submission->status)->toBe('pending')
        ->and($submission->revision_count)->toBe(1)
        ->and($submission->revision_notes)->toBeNull()
        ->and($submission->review_note)->toBeNull()
        ->and($submission->table_data['values'][0]['value'])->toBe('200')
        ->and($context['task']->fresh()->status)->toBe('submitted');
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $context['operator']->id,
        'activity' => 'Mengirim Revisi Data',
    ]);
});

it('rejects a second submission when no revision was requested', function (): void {
    $context = createReviewContext();
    submitIndicatorPackage($context);

    $this->actingAs($context['operator'])
        ->post(route('operator.data-statistics.store', $context['task']), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'chart_type' => 'bar',
            'mapping_confirmed' => '1',
            'values' => ['200'],
        ])
        ->assertStatus(409);
});

it('lets an administrator give extra time for a late task so the operator can send the data', function (): void {
    $context = createReviewContext([
        'starts_on' => now()->subDays(10)->toDateString(),
        'ends_on' => now()->subDay()->toDateString(),
    ]);
    $task = $context['task'];

    $this->artisan('collection-tasks:report-expired')->assertExitCode(0);

    $task->refresh();

    expect($task->hasPassedDeadline())->toBeTrue()
        ->and($task->isLocked())->toBeTrue();

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.extension', $task), [
            'extension_hours' => 48,
            'extension_note' => 'Perpanjangan sementara.',
        ])
        ->assertRedirect(route('admin.collection-periods.index'))
        ->assertSessionHas('status', 'Tambahan waktu keterlambatan diberikan kepada Perangkat Daerah.');

    $task->refresh();

    expect($task->status)->toBe('assigned')
        ->and($task->extension_hours)->toBe(48)
        ->and($task->extension_note)->toBe('Perpanjangan sementara.')
        ->and($task->deadline_at->greaterThan(now()))->toBeTrue();
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $context['admin']->id,
        'activity' => 'Memberi Tambahan Waktu',
    ]);

    $this->actingAs($context['operator'])
        ->post(route('operator.data-statistics.store', $task), [
            ...requiredStatisticalSubmissionMetadata(),
            'input_mode' => 'grid',
            'chart_type' => 'bar',
            'mapping_confirmed' => '1',
            'values' => ['125'],
            'metadata' => [
                'definition' => 'Definisi indikator uji.',
                'producer' => 'Dinas Uji',
                'unit' => 'orang',
                'coverage' => 'Kota Palu',
                'frequency' => 'Tahunan',
                'data_year' => (string) now()->year,
                'source' => 'Dinas Uji',
            ],
        ])
        ->assertRedirect(route('operator.data-statistics.index'));

    expect($context['task']->fresh()->status)->toBe('submitted');
});

it('marks a package sent after the collection period as late', function (): void {
    $context = createReviewContext([
        'starts_on' => now()->subDays(10)->toDateString(),
        'ends_on' => now()->subDay()->toDateString(),
    ]);

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.extension', $context['task']), [
            'extension_hours' => 48,
        ]);

    submitIndicatorPackage($context);

    expect(StatisticalSubmission::query()->firstOrFail()->is_late)->toBeTrue();
});

it('shows late tasks, submitted results, and a reopen action on the data statistics page', function (): void {
    $submittedContext = createReviewContext();
    submitIndicatorPackage($submittedContext);

    $lateContext = createReviewContext([
        'starts_on' => now()->subDays(10)->toDateString(),
        'ends_on' => now()->subDay()->toDateString(),
    ]);

    $this->actingAs($submittedContext['admin'])
        ->get(route('admin.data-statistics.index'))
        ->assertOk()
        ->assertSee('DINAS UJI')
        ->assertSee('Lihat Data')
        ->assertSee(route('admin.data-statistics.review.show', StatisticalSubmission::query()->firstOrFail()))
        ->assertSee('Terlambat')
        ->assertSee('Tambah Waktu')
        ->assertSee('admin-statistics-icon-action is-extension', false)
        ->assertSee('name="extension_hours"', false)
        ->assertSee('name="return_to" value="data-statistics"', false)
        ->assertSee('Menunggu tinjauan');

    $this->actingAs($submittedContext['admin'])
        ->get(route('admin.data-statistics.review.show', StatisticalSubmission::query()->firstOrFail()))
        ->assertSee('125');

    $this->actingAs($submittedContext['admin'])
        ->get(route('admin.data-statistics.index', ['status' => 'locked']))
        ->assertOk()
        ->assertSee('Terlambat')
        ->assertSee('Tambah Waktu');

    $this->actingAs($submittedContext['admin'])
        ->get(route('admin.collection-periods.index'))
        ->assertOk()
        ->assertSee('Waktu Habis')
        ->assertDontSee('Tambahan Waktu')
        ->assertDontSee('extension_hours', false);

    $this->actingAs($submittedContext['admin'])
        ->post(route('admin.data-statistics.extension', $lateContext['task']), [
            'extension_hours' => 48,
            'return_to' => 'data-statistics',
        ])
        ->assertRedirect(route('admin.data-statistics.index'))
        ->assertSessionHas('status', 'Tambahan waktu keterlambatan diberikan kepada Perangkat Daerah.');

    expect($lateContext['task']->fresh()->deadline_at->greaterThan(now()))->toBeTrue();
});

it('forbids operators from reviewing a data statistics package', function (): void {
    $context = createReviewContext();
    $submission = submitIndicatorPackage($context);

    $this->actingAs($context['operator'])
        ->post(route('admin.data-statistics.review', $submission), [
            'decision' => 'approved',
        ])
        ->assertForbidden();

    $this->actingAs($context['operator'])
        ->post(route('admin.data-statistics.extension', $context['task']), [
            'extension_hours' => 24,
        ])
        ->assertForbidden();

    $this->get(route('admin.data-statistics.excel', $submission))
        ->assertForbidden();

    $this->get(route('admin.data-statistics.pdf', $submission))
        ->assertForbidden();

    $this->get(route('admin.data-statistics.review.show', $submission))
        ->assertForbidden();
});
