<?php

use App\Models\Category;
use App\Models\DataMaster;
use App\Models\Organization;
use App\Models\RecommendationRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function createRecommendationOperator(string $name, string $code): array
{
    $organization = Organization::query()->create([
        'code' => $code,
        'name' => $name,
    ]);
    $operator = User::factory()->create([
        'role' => 'operator',
        'organization_id' => $organization->id,
    ]);

    return compact('organization', 'operator');
}

it('preserves spaces and wraps long table names in the administrator recommendation list', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $context = createRecommendationOperator('Dinas Pendidikan', '101');
    RecommendationRequest::query()->create([
        'organization_id' => $context['organization']->id,
        'requested_by' => $context['operator']->id,
        'table_name' => 'Jumlah Siswa Negeri dan Swasta di Sulawesi Tengah',
        'requested_schedule' => 'Tahunan',
        'justification' => 'Untuk pengujian tampilan.',
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.recommendations.index'))
        ->assertOk()
        ->assertSee('JUMLAH SISWA NEGERI DAN SWASTA DI SULAWESI TENGAH')
        ->assertSee('max-width:180px', false)
        ->assertSee('white-space:normal', false)
        ->assertSee('overflow-wrap:anywhere', false)
        ->assertDontSee('JUMLAHSISWANEGERIDANSWASTADISULAWESITENGAH');
});

it('lets an operator submit a recommendation and only shows requests for their OPD', function (): void {
    $ownContext = createRecommendationOperator('Dinas Pendidikan', '101');
    $otherContext = createRecommendationOperator('Dinas Kesehatan', '102');
    $category = Category::query()->create(['name' => 'Pendidikan']);
    $otherRequest = RecommendationRequest::query()->create([
        'organization_id' => $otherContext['organization']->id,
        'requested_by' => $otherContext['operator']->id,
        'table_name' => 'Data Rahasia OPD Lain',
        'requested_schedule' => 'Tahunan',
        'justification' => 'Permintaan dari OPD yang berbeda.',
        'status' => 'pending',
    ]);

    $this->actingAs($ownContext['operator'])
        ->post(route('operator.recommendations.store'), [
            'table_name' => 'Jumlah Sekolah Baru',
            'category_id' => $category->id,
            'region' => 'Kota Palu',
            'requested_columns' => 'Daerah, Jumlah Sekolah, Jenjang',
            'justification' => 'Diperlukan untuk pemantauan layanan pendidikan daerah.',
        ])
        ->assertRedirect(route('operator.recommendations.index'))
        ->assertSessionHas('status', 'Permintaan rekomendasi berhasil dikirim kepada Admin.');

    $recommendation = RecommendationRequest::query()
        ->where('organization_id', $ownContext['organization']->id)
        ->firstOrFail();

    $this->assertDatabaseHas('recommendation_requests', [
        'id' => $recommendation->id,
        'organization_id' => $ownContext['organization']->id,
        'requested_by' => $ownContext['operator']->id,
        'table_name' => 'Jumlah Sekolah Baru',
        'category_id' => $category->id,
        'region' => 'Kota Palu',
        'requested_columns' => 'Daerah, Jumlah Sekolah, Jenjang',
        'requested_schedule' => null,
        'justification' => 'Diperlukan untuk pemantauan layanan pendidikan daerah.',
        'status' => 'pending',
    ]);
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $ownContext['operator']->id,
        'organization_id' => $ownContext['organization']->id,
        'activity' => 'Mengajukan Rekomendasi',
    ]);

    $this->get(route('operator.recommendations.index'))
        ->assertOk()
        ->assertSee('Jumlah Sekolah Baru')
        ->assertSee('Pendidikan')
        ->assertSee('Wilayah: Kota Palu')
        ->assertSee('Daerah, Jumlah Sekolah, Jenjang')
        ->assertSee('Alasan pengajuan')
        ->assertSee('Diperlukan untuk pemantauan layanan pendidikan daerah.')
        ->assertSee('REC-'.str_pad((string) $recommendation->id, 4, '0', STR_PAD_LEFT))
        ->assertDontSee('name="table_code"', false)
        ->assertDontSee('Data Rahasia OPD Lain');

    expect($otherRequest->status)->toBe('pending');
});

it('lets an administrator review a recommendation once and records the decision', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $context = createRecommendationOperator('Dinas Pertanian', '103');
    $category = Category::query()->create(['name' => 'Pertanian']);
    $recommendation = RecommendationRequest::query()->create([
        'organization_id' => $context['organization']->id,
        'requested_by' => $context['operator']->id,
        'table_name' => 'Produksi Pangan',
        'category_id' => $category->id,
        'region' => 'Kabupaten Banggai',
        'requested_columns' => 'Daerah, Komoditas, Produksi',
        'requested_schedule' => 'Triwulanan',
        'justification' => 'Data dibutuhkan untuk perencanaan produksi pangan.',
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.pages.show', 'rekomendasi'))
        ->assertRedirect(route('admin.recommendations.index'));

    $this->get(route('admin.recommendations.index'))
        ->assertOk()
        ->assertSee('Manajemen Rekomendasi')
        ->assertSee('Produksi Pangan')
        ->assertSee('Kategori Resmi')
        ->assertSee('Nama Tabel')
        ->assertSee('Pertanian')
        ->assertSee('Alasan:')
        ->assertDontSee('Jadwal Pengisian')
        ->assertDontSee('Kode Tabel Resmi')
        ->assertDontSee('Tgl Mulai')
        ->assertDontSee('Tgl Selesai')
        ->assertDontSee('Metadata Wajib untuk OPD')
        ->assertSee('data-open-approval="approval-modal-'.$recommendation->id.'"', false)
        ->assertSee('Admin cukup mengisi kode Data Induk.')
        ->assertSee('Kode Data Induk')
        ->assertSee('name="table_code"', false)
        ->assertSee('Ringkasan Permintaan OPD')
        ->assertSee('Kabupaten Banggai')
        ->assertSee('Daerah, Komoditas, Produksi')
        ->assertDontSee('Jadwal yang Diminta')
        ->assertSee('Data dibutuhkan untuk perencanaan produksi pangan.')
        ->assertSee('name="decision" value="approved"', false)
        ->assertSee('Setujui Permohonan')
        ->assertSee('Setuju')
        ->assertSee('Koreksi')
        ->assertSee('Tolak');

    $this->post(route('admin.recommendations.review', $recommendation), [
        'decision' => 'approved',
        'table_code' => '3.01.02',
    ])
        ->assertRedirect(route('admin.recommendations.index'))
        ->assertSessionHas('status', 'Rekomendasi disetujui dan ditambahkan ke Daftar Data Induk.');

    $this->assertDatabaseHas('recommendation_requests', [
        'id' => $recommendation->id,
        'status' => 'approved',
        'review_note' => null,
        'reviewed_by' => $admin->id,
    ]);
    $this->assertDatabaseHas('activity_logs', [
        'actor_id' => $admin->id,
        'organization_id' => $context['organization']->id,
        'activity' => 'Menyetujui Rekomendasi',
    ]);
    $dataMaster = DataMaster::query()->where('recommendation_request_id', $recommendation->id)->firstOrFail();
    $this->assertDatabaseHas('data_masters', [
        'id' => $dataMaster->id,
        'code' => '3.01.02',
        'name' => 'Produksi Pangan',
        'recommendation_request_id' => $recommendation->id,
        'category_id' => $recommendation->category_id,
        'organization_id' => $context['organization']->id,
        'access_level' => 'excluded',
        'type' => 'indicator_table',
        'default_region' => 'Kabupaten Banggai',
        'column_format' => 'quarter',
    ]);
    expect($dataMaster->required_metadata)->toBe([]);
    expect($dataMaster->recommendationRequest->is($recommendation))->toBeTrue();
    expect($dataMaster->table_columns)->toBe(['Daerah', 'Komoditas', 'Produksi']);
    $this->assertDatabaseHas('data_master_organization', [
        'data_master_id' => $dataMaster->id,
        'organization_id' => $context['organization']->id,
    ]);
    $this->assertDatabaseMissing('collection_periods', [
        'data_master_id' => $dataMaster->id,
    ]);
    $this->assertDatabaseMissing('collection_tasks', [
        'organization_id' => $context['organization']->id,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.data-masters.index'))
        ->assertOk()
        ->assertSee('Produksi Pangan')
        ->assertSee('Rekomendasi OPD');

    $this->actingAs($context['operator'])
        ->get(route('operator.recommendations.index'))
        ->assertOk()
        ->assertSee('Disetujui');

    $this->actingAs($admin)
        ->post(route('admin.recommendations.review', $recommendation), [
            'decision' => 'rejected',
        ])->assertStatus(409);

    $rejectedRecommendation = RecommendationRequest::query()->create([
        'organization_id' => $context['organization']->id,
        'requested_by' => $context['operator']->id,
        'table_name' => 'Data Panen',
        'requested_schedule' => 'Semesteran',
        'justification' => 'Dibutuhkan untuk melihat perkembangan hasil panen.',
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->post(route('admin.recommendations.review', $rejectedRecommendation), [
            'decision' => 'rejected',
            'review_note' => 'Mohon lengkapi definisi dan cakupan tabel.',
        ])
        ->assertRedirect(route('admin.recommendations.index'))
        ->assertSessionHas('status', 'Rekomendasi ditolak.');

    $this->assertDatabaseHas('recommendation_requests', [
        'id' => $rejectedRecommendation->id,
        'status' => 'rejected',
        'review_note' => 'Mohon lengkapi definisi dan cakupan tabel.',
    ]);
    $this->assertDatabaseMissing('data_masters', [
        'name' => 'Data Panen',
        'organization_id' => $context['organization']->id,
    ]);
});

it('requires a unique code from the administrator before approving a recommendation', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $context = createRecommendationOperator('Dinas Perhubungan', '106');
    $recommendation = RecommendationRequest::query()->create([
        'organization_id' => $context['organization']->id,
        'requested_by' => $context['operator']->id,
        'table_name' => 'Data Transportasi',
        'requested_schedule' => 'Tahunan',
        'justification' => 'Data diperlukan untuk analisis transportasi daerah.',
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.recommendations.index'))
        ->post(route('admin.recommendations.review', $recommendation), [
            'decision' => 'approved',
        ])
        ->assertRedirect(route('admin.recommendations.index'))
        ->assertSessionHasErrors('table_code');

    $this->assertDatabaseHas('recommendation_requests', [
        'id' => $recommendation->id,
        'status' => 'pending',
        'reviewed_by' => null,
    ]);
    $this->assertDatabaseMissing('data_masters', [
        'recommendation_request_id' => $recommendation->id,
    ]);

    DataMaster::query()->create([
        'code' => '3.01.02',
        'name' => 'Tabel yang Sudah Ada',
        'organization_id' => $context['organization']->id,
        'type' => 'indicator_table',
        'access_level' => 'excluded',
        'required_metadata' => [],
    ]);

    $this->post(route('admin.recommendations.review', $recommendation), [
        'decision' => 'approved',
        'table_code' => '3.01.02',
    ])
        ->assertRedirect(route('admin.recommendations.index'))
        ->assertSessionHasErrors('table_code');

    $this->assertDatabaseHas('recommendation_requests', [
        'id' => $recommendation->id,
        'status' => 'pending',
        'reviewed_by' => null,
    ]);
    $this->assertDatabaseMissing('data_masters', [
        'recommendation_request_id' => $recommendation->id,
    ]);
});

it('rejects invalid recommendation data and prevents operators from reviewing requests', function (): void {
    $context = createRecommendationOperator('Dinas Sosial', '104');
    $recommendation = RecommendationRequest::query()->create([
        'organization_id' => $context['organization']->id,
        'requested_by' => $context['operator']->id,
        'table_name' => 'Data Bantuan',
        'requested_schedule' => 'Tahunan',
        'justification' => 'Data untuk evaluasi bantuan sosial.',
        'status' => 'pending',
    ]);

    $this->actingAs($context['operator'])
        ->from(route('operator.recommendations.index'))
        ->post(route('operator.recommendations.store'), [
            'table_name' => '',
            'category_id' => '',
            'requested_columns' => '',
            'justification' => 'singkat',
        ])
        ->assertRedirect(route('operator.recommendations.index'))
        ->assertSessionHasErrors(['table_name', 'category_id', 'requested_columns', 'justification']);

    expect(RecommendationRequest::query()->count())->toBe(1);

    $this->post(route('admin.recommendations.review', $recommendation), [
        'decision' => 'approved',
    ])->assertForbidden();

    $this->assertDatabaseHas('recommendation_requests', [
        'id' => $recommendation->id,
        'status' => 'pending',
        'reviewed_by' => null,
    ]);
});

it('rejects invalid administrator review decisions', function (): void {
    $admin = User::factory()->create([
        'email' => 'admin@example.test',
        'role' => 'admin',
    ]);
    $context = createRecommendationOperator('Dinas Pariwisata', '105');
    $recommendation = RecommendationRequest::query()->create([
        'organization_id' => $context['organization']->id,
        'requested_by' => $context['operator']->id,
        'table_name' => 'Kunjungan Wisata',
        'requested_schedule' => 'Bulanan',
        'justification' => 'Perlu pemantauan kunjungan wisata bulanan.',
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.recommendations.index'))
        ->post(route('admin.recommendations.review', $recommendation), [
            'decision' => 'published',
        ])
        ->assertRedirect(route('admin.recommendations.index'))
        ->assertSessionHasErrors('decision');

    $this->assertDatabaseHas('recommendation_requests', [
        'id' => $recommendation->id,
        'status' => 'pending',
        'reviewed_by' => null,
    ]);
});

it('accepts an OPD recommendation table without a region column', function (): void {
    $context = createRecommendationOperator('Dinas Lingkungan Hidup', '107');
    $category = Category::query()->create(['name' => 'Lingkungan']);

    $this->actingAs($context['operator'])
        ->post(route('operator.recommendations.store'), [
            'table_name' => 'Luas Ruang Terbuka Hijau',
            'category_id' => $category->id,
            'region' => 'Sulawesi Tengah',
            'requested_columns' => 'Jumlah, Luas',
            'justification' => 'Data diperlukan untuk memantau ruang terbuka hijau.',
        ])
        ->assertRedirect(route('operator.recommendations.index'))
        ->assertSessionHas('status', 'Permintaan rekomendasi berhasil dikirim kepada Admin.');

    $recommendation = RecommendationRequest::query()->firstOrFail();
    expect($recommendation->requested_columns)->toBe('Jumlah, Luas');
});
