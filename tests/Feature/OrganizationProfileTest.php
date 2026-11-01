<?php

use App\Models\CollectionPeriod;
use App\Models\CollectionTask;
use App\Models\DataMaster;
use App\Models\Organization;
use App\Models\StatisticalSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('shows selected OPD details on the organizations landing page', function (): void {
    $organization = Organization::query()->create([
        'code' => 'OPD-001',
        'name' => 'Badan Data Daerah',
        'description' => 'Menghasilkan data statistik daerah.',
        'organization_category' => 'Pemerintahan',
        'head_name' => 'Dr. Ahmad',
        'address' => 'Jl. Statistik No. 1, Palu',
        'website' => 'https://data.example.test',
        'organization_email' => 'data@example.test',
        'phone' => '+62 812 3456 7890',
    ]);

    $makeDataMaster = function (string $name, string $accessLevel) use ($organization): DataMaster {
        return DataMaster::query()->create([
            'name' => $name,
            'organization_id' => $organization->getKey(),
            'type' => 'indicator_table',
            'access_level' => $accessLevel,
            'required_metadata' => [],
        ]);
    };

    $addSubmission = function (DataMaster $dataMaster, string $date, string $status): void {
        $period = CollectionPeriod::query()->create([
            'data_master_id' => $dataMaster->getKey(),
            'name' => 'Periode '.$date,
            'starts_on' => substr($date, 0, 10),
            'ends_on' => substr($date, 0, 10),
            'status' => 'closed',
        ]);
        $task = CollectionTask::query()->create([
            'collection_period_id' => $period->getKey(),
            'organization_id' => $dataMaster->organization_id,
            'status' => 'submitted',
            'issued_at' => $date,
        ]);

        StatisticalSubmission::query()->create([
            'collection_task_id' => $task->getKey(),
            'status' => $status,
            'table_data' => ['values' => [['region' => 'Palu', 'value' => 10]]],
            'submitted_at' => $date,
            'reviewed_at' => $status === StatisticalSubmission::STATUS_APPROVED ? $date : null,
            'published_at' => $status === StatisticalSubmission::STATUS_APPROVED ? $date : null,
        ]);
    };

    $publicData = $makeDataMaster('Data Penduduk 2025', 'public');
    $addSubmission($publicData, '2024-05-15 09:00:00', StatisticalSubmission::STATUS_APPROVED);
    $addSubmission($publicData, '2025-06-20 09:00:00', StatisticalSubmission::STATUS_APPROVED);

    $pendingData = $makeDataMaster('Data Belum Disetujui', 'public');
    $addSubmission($pendingData, '2025-07-01 09:00:00', StatisticalSubmission::STATUS_PENDING);

    $sharedData = $makeDataMaster('Data Internal', 'shared');
    $addSubmission($sharedData, '2025-08-01 09:00:00', StatisticalSubmission::STATUS_APPROVED);

    $this->get(route('organisasi', ['organization' => $organization->getKey()]))
        ->assertOk()
        ->assertSee('BADAN DATA DAERAH')
        ->assertSee('Pemerintahan')
        ->assertSee('Kepala Dinas')
        ->assertSee('Dr. Ahmad')
        ->assertSee('Jl. Statistik No. 1, Palu')
        ->assertSee('https://data.example.test')
        ->assertSee('data@example.test')
        ->assertSee('+62 812 3456 7890')
        ->assertSee('Data Penduduk 2025')
        ->assertSee('15-mei-2024')
        ->assertSee('20 Juni 2025')
        ->assertSee('Dataset Berdasarkan Tahun Rilis')
        ->assertSee('Awal rilis')
        ->assertSee('Dataset publik')
        ->assertSee('Daftar Organisasi Perangkat Daerah')
        ->assertSee('1 Dataset')
        ->assertSee('data-organization-view="grid"', false)
        ->assertSee('data-organization-view="list"', false)
        ->assertSee('id="organization-search"', false)
        ->assertSee('placeholder="Cari berdasarkan nama OPD"', false)
        ->assertSee('id="organization-category-filter"', false)
        ->assertSee('id="organization-type-filter"', false)
        ->assertSee('Urutkan organisasi', false)
        ->assertSee('Dataset terbanyak')
        ->assertSeeInOrder([
            'id="selected-opd-title"',
            'id="organization-type-filter"',
            'data-organization-view="grid"',
            'id="organization-sort"',
            'id="organization-grid"',
        ], false)
        ->assertSee('grid-template-areas:"filters filters" "toolbar toolbar" "organizations detail"', false)
        ->assertSee(route('organisasi', ['organization' => $organization->getKey()]), false)
        ->assertDontSee('Data Belum Disetujui')
        ->assertDontSee('Data Internal')
        ->assertViewHas('organizationSummary', fn (array $summary): bool => $summary['totalDatasetCount'] === 1
            && $summary['publishedDatasetCount'] === 1);

    $this->get(route('dataset', ['organization' => $organization->getKey()]))
        ->assertOk()
        ->assertSee('Dataset BADAN DATA DAERAH')
        ->assertSee('Data Penduduk 2025')
        ->assertDontSee('Data Belum Disetujui')
        ->assertDontSee('Data Internal');
});

it('shows only organizations with a completed profile in the compact grid', function (): void {
    Organization::query()->create([
        'code' => 'OPD-006',
        'name' => 'Dinas Profil Belum Diisi',
    ]);
    Organization::query()->create([
        'code' => 'OPD-007',
        'name' => 'Dinas Profil Lengkap',
        'description' => 'Deskripsi profil organisasi.',
    ]);

    $this->get(route('organisasi'))
        ->assertOk()
        ->assertSee('DINAS PROFIL LENGKAP')
        ->assertDontSee('DINAS PROFIL BELUM DIISI')
        ->assertSee('dari <span id="organization-total-count">1</span> organisasi', false)
        ->assertSee('0 Dataset');
});

it('provides category and organization type filters for the OPD list', function (): void {
    Organization::query()->create([
        'name' => 'Dinas Kesehatan',
        'description' => 'Profil Dinas Kesehatan.',
        'organization_category' => 'Kesehatan',
        'organization_type' => 'Dinas',
    ]);

    $this->get(route('organisasi'))
        ->assertOk()
        ->assertSee('<option value="Kesehatan">Kesehatan</option>', false)
        ->assertSee('<option value="Dinas">Dinas</option>', false)
        ->assertSee('data-organization-category="Kesehatan"', false)
        ->assertSee('data-organization-type="Dinas"', false)
        ->assertSee('applyOrganizationFilters', false);
});

it('hides the website row when the OPD has no website', function (): void {
    $organization = Organization::query()->create([
        'code' => 'OPD-003',
        'name' => 'Dinas Tanpa Website',
        'description' => 'Deskripsi singkat.',
    ]);

    $this->get(route('organisasi', ['organization' => $organization->getKey()]))
        ->assertOk()
        ->assertDontSee('<dt>Website</dt>', false);
});

it('shows the operator profile photo on the OPD list and detail', function (): void {
    $organization = Organization::query()->create([
        'code' => 'OPD-004',
        'name' => 'Dinas Berfoto',
        'description' => 'Deskripsi singkat.',
    ]);
    User::factory()->create([
        'organization_id' => $organization->getKey(),
        'role' => 'operator',
        'profile_photo_path' => 'profile-photos/opd.png',
    ]);

    $photoUrl = Storage::disk('public')->url('profile-photos/opd.png');

    $this->get(route('organisasi', ['organization' => $organization->getKey()]))
        ->assertOk()
        ->assertSee('class="is-photo"', false)
        ->assertSee($photoUrl, false)
        ->assertDontSee('class="is-fallback"', false);
});

it('falls back to the Sulteng logo when the OPD has no profile photo', function (): void {
    $organization = Organization::query()->create([
        'code' => 'OPD-005',
        'name' => 'Dinas Tanpa Foto',
        'description' => 'Deskripsi singkat.',
    ]);

    $this->get(route('organisasi', ['organization' => $organization->getKey()]))
        ->assertOk()
        ->assertSee('class="is-fallback"', false)
        ->assertSee(asset('image/logo-sulteng.png'), false)
        ->assertDontSee('class="is-photo"', false);
});

it('does not link to unsafe OPD website protocols', function (): void {
    $organization = Organization::query()->create([
        'code' => 'OPD-002',
        'name' => 'Dinas Contoh',
        'website' => 'javascript:alert(1)',
    ]);

    $this->get(route('organisasi', ['organization' => $organization->getKey()]))
        ->assertOk()
        ->assertSee('javascript:alert(1)')
        ->assertDontSee('href="javascript:alert(1)"', false);
});
