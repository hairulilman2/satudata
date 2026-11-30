<?php

use App\Jobs\AnchorSubmission;
use App\Models\BlockchainAnchor;
use App\Models\CollectionPeriod;
use App\Models\CollectionTask;
use App\Models\DataMaster;
use App\Models\Organization;
use App\Models\StatisticalSubmission;
use App\Models\User;
use App\Services\Blockchain\ArchivedFileRecovery;
use App\Services\Blockchain\BlockchainClient;
use App\Services\Blockchain\SubmissionHasher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function createAnchorContext(string $accessLevel = 'public'): array
{
    $organization = Organization::query()->create([
        'code' => fake()->unique()->numerify('###'),
        'name' => 'Dinas Uji',
    ]);
    $admin = User::factory()->create([
        'email' => 'admin-chain@sulteng.go.id',
        'role' => 'admin',
    ]);
    $dataMaster = DataMaster::query()->create([
        'name' => 'Indikator Chain',
        'organization_id' => $organization->id,
        'type' => 'indicator_table',
        'access_level' => $accessLevel,
        'required_metadata' => [],
        'default_region' => 'Kota Palu',
        'column_format' => 'year',
    ]);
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
        'status' => 'submitted',
        'issued_at' => now(),
    ]);
    $submission = StatisticalSubmission::query()->create([
        'collection_task_id' => $task->id,
        'status' => StatisticalSubmission::STATUS_PENDING,
        'submitted_at' => now(),
        'metadata' => ['unit' => 'orang', 'definition' => 'Uji'],
        'table_data' => ['columns' => ['Wilayah', 'Jumlah'], 'rows' => [['Kota Palu', 125]]],
    ]);

    return compact('admin', 'dataMaster', 'submission');
}

function fakeChain(): void
{
    Http::fake([
        'chain.test/anchor' => Http::response(['txHash' => '0xabc123', 'blockNumber' => 42]),
        'chain.test/archive' => Http::response(['txHash' => '0xarch', 'blockNumber' => 60]),
    ]);
}

beforeEach(function (): void {
    Storage::fake('local');
    config([
        'blockchain.enabled' => true,
        'blockchain.service_url' => 'http://chain.test',
        'blockchain.service_token' => 'secret',
    ]);
});

it('produces the same hash regardless of key order and changes when the data changes', function (): void {
    $context = createAnchorContext();
    $submission = $context['submission'];
    $hasher = app(SubmissionHasher::class);

    $original = $hasher->hash($submission->fresh());
    $reordered = $submission->fresh();
    $reordered->metadata = ['definition' => 'Uji', 'unit' => 'orang'];

    expect($original)->toMatch('/^[0-9a-f]{64}$/')
        ->and($hasher->hash($reordered))->toBe($original);

    $changed = $submission->fresh();
    $changed->table_data = ['columns' => ['Wilayah', 'Jumlah'], 'rows' => [['Kota Palu', 126]]];

    expect($hasher->hash($changed))->not->toBe($original);
});

it('anchors the data hash and the csv hash to the blockchain when an admin approves and publishes', function (): void {
    fakeChain();
    $context = createAnchorContext();

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $context['submission']), [
            'decision' => 'approved',
            'publication_choice' => 'public',
        ])
        ->assertRedirect(route('admin.data-statistics.index'));

    $submission = $context['submission']->fresh();
    $anchors = BlockchainAnchor::query()->orderBy('id')->get();
    $published = $anchors->firstWhere('action', BlockchainAnchor::ACTION_PUBLISHED);
    $file = $anchors->firstWhere('action', BlockchainAnchor::ACTION_FILE_PUBLISHED);

    expect($submission->published_at)->not->toBeNull()
        ->and($anchors->pluck('action')->all())->toBe([BlockchainAnchor::ACTION_PUBLISHED, BlockchainAnchor::ACTION_FILE_PUBLISHED])
        ->and($anchors->pluck('status')->unique()->all())->toBe([BlockchainAnchor::STATUS_CONFIRMED])
        ->and($published->tx_hash)->toBe('0xabc123')
        ->and($published->block_number)->toBe(42)
        ->and($published->data_hash)->toBe(app(SubmissionHasher::class)->hash($submission));

    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/anchor')
        && $request->hasHeader('Authorization', 'Bearer secret')
        && $request['submissionId'] === $submission->id
        && $request['dataHash'] === $published->data_hash
        && $request['action'] === 'published');
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/anchor')
        && $request['dataHash'] === $file->data_hash
        && $request['action'] === 'file_published');
});

it('records the sha256 of the exact csv that the public downloads', function (): void {
    fakeChain();
    $context = createAnchorContext();

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $context['submission']), ['decision' => 'approved', 'publication_choice' => 'public']);

    $fileAnchor = BlockchainAnchor::query()->where('action', BlockchainAnchor::ACTION_FILE_PUBLISHED)->sole();
    $body = $this->get(route('api.datasets.download', $context['dataMaster']->id))
        ->assertOk()
        ->streamedContent();

    expect(hash('sha256', $body))->toBe($fileAnchor->data_hash)
        ->and($body)->toStartWith("\xEF\xBB\xBF")
        ->and($body)->toContain('"Kota Palu";125');
});

it('shows the blockchain badge with the csv hash in the dataset detail page and verifies authenticity', function (): void {
    fakeChain();
    $context = createAnchorContext();

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $context['submission']), ['decision' => 'approved', 'publication_choice' => 'public']);

    $published = BlockchainAnchor::query()->where('action', BlockchainAnchor::ACTION_PUBLISHED)->sole();
    $file = BlockchainAnchor::query()->where('action', BlockchainAnchor::ACTION_FILE_PUBLISHED)->sole();

    $this->get(route('dataset.show', $context['dataMaster']->id))
        ->assertOk()
        ->assertSee('Verifikasi ulang')
        ->assertSee('Memeriksa keaslian data')
        ->assertDontSee($published->data_hash)
        ->assertDontSee($file->data_hash);

    Http::fake(['chain.test/records/*' => Http::response(['records' => [
        ['dataHash' => $published->data_hash, 'action' => 'published', 'timestamp' => 1, 'publisher' => '0x0'],
        ['dataHash' => $file->data_hash, 'action' => 'file_published', 'timestamp' => 1, 'publisher' => '0x0'],
    ]])]);

    $this->getJson(route('api.datasets.verify', $context['dataMaster']))
        ->assertOk()
        ->assertJsonPath('data.verified', true)
        ->assertJsonPath('data.file.verified', true);

    $context['submission']->fresh()->update(['table_data' => ['columns' => ['Wilayah', 'Jumlah'], 'rows' => [['Kota Palu', 999]]]]);

    $this->getJson(route('api.datasets.verify', $context['dataMaster']))
        ->assertOk()
        ->assertJsonPath('data.verified', false)
        ->assertJsonPath('data.file.verified', false);
});

it('detects a csv that differs from the hash recorded on the blockchain', function (): void {
    fakeChain();
    $context = createAnchorContext();

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $context['submission']), ['decision' => 'approved', 'publication_choice' => 'public']);

    $published = BlockchainAnchor::query()->where('action', BlockchainAnchor::ACTION_PUBLISHED)->sole();

    Http::fake(['chain.test/records/*' => Http::response(['records' => [
        ['dataHash' => $published->data_hash, 'action' => 'published', 'timestamp' => 1, 'publisher' => '0x0'],
        ['dataHash' => str_repeat('0', 64), 'action' => 'file_published', 'timestamp' => 1, 'publisher' => '0x0'],
    ]])]);

    $this->getJson(route('api.datasets.verify', $context['dataMaster']))
        ->assertOk()
        ->assertJsonPath('data.verified', false)
        ->assertJsonPath('data.file.verified', false);
});

it('records an unpublished event when an admin cancels publication', function (): void {
    fakeChain();
    $context = createAnchorContext();

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $context['submission']), ['decision' => 'approved', 'publication_choice' => 'public']);
    $this->post(route('admin.data-statistics.publication', $context['submission']), ['action' => 'unpublish'])
        ->assertRedirect(route('admin.data-statistics.index'));

    expect(BlockchainAnchor::query()->orderBy('id')->pluck('action')->all())
        ->toBe([
            BlockchainAnchor::ACTION_PUBLISHED,
            BlockchainAnchor::ACTION_FILE_PUBLISHED,
            BlockchainAnchor::ACTION_UNPUBLISHED,
        ]);
});

it('does not record data that is not public', function (): void {
    Http::fake();
    $context = createAnchorContext('shared');

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $context['submission']), ['decision' => 'approved', 'publication_choice' => 'public'])
        ->assertRedirect(route('admin.data-statistics.index'));

    Http::assertNothingSent();
    expect(BlockchainAnchor::query()->count())->toBe(0);
});

it('does not touch the blockchain when the feature is disabled', function (): void {
    config(['blockchain.enabled' => false]);
    Http::fake();
    $context = createAnchorContext();

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $context['submission']), ['decision' => 'approved', 'publication_choice' => 'public'])
        ->assertRedirect(route('admin.data-statistics.index'));

    Http::assertNothingSent();
    expect(BlockchainAnchor::query()->count())->toBe(0);
});

it('keeps publication working and marks the anchor failed when the blockchain service is down', function (): void {
    Queue::fake();
    Http::fake(['chain.test/anchor' => Http::response(['error' => 'down'], 502)]);
    $context = createAnchorContext();

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $context['submission']), ['decision' => 'approved', 'publication_choice' => 'public'])
        ->assertRedirect(route('admin.data-statistics.index'));

    Queue::assertPushed(AnchorSubmission::class, 2);

    $anchor = BlockchainAnchor::query()->where('action', BlockchainAnchor::ACTION_PUBLISHED)->sole();
    $job = new AnchorSubmission($anchor->id);

    expect(fn () => $job->handle(app(BlockchainClient::class)))->toThrow(RequestException::class);

    $job->failed(new RuntimeException('down'));

    expect($context['submission']->fresh()->published_at)->not->toBeNull()
        ->and($anchor->fresh()->status)->toBe(BlockchainAnchor::STATUS_FAILED);
});

it('archives the csv on the blockchain in gzip chunks and recovers it with a verified hash', function (): void {
    config(['blockchain.archive_chunk_bytes' => 40]);
    Http::fake(['chain.test/anchor' => Http::response(['txHash' => '0xabc123', 'blockNumber' => 42])]);
    Http::fake(['chain.test/archive' => Http::sequence()
        ->push(['txHash' => '0xa1', 'blockNumber' => 50])
        ->push(['txHash' => '0xa2', 'blockNumber' => 51])
        ->push(['txHash' => '0xa3', 'blockNumber' => 52])
        ->push(['txHash' => '0xa4', 'blockNumber' => 53])
        ->push(['txHash' => '0xa5', 'blockNumber' => 54])]);
    $context = createAnchorContext();

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $context['submission']), ['decision' => 'approved', 'publication_choice' => 'public']);

    $fileAnchor = BlockchainAnchor::query()->where('action', BlockchainAnchor::ACTION_FILE_PUBLISHED)->sole();
    $chunks = collect(Http::recorded(fn ($request) => str_ends_with($request->url(), '/archive')))
        ->map(fn (array $pair) => $pair[0]->data());

    expect($fileAnchor->archive_status)->toBe(BlockchainAnchor::STATUS_CONFIRMED)
        ->and($fileAnchor->archive_parts)->toBe($chunks->count())
        ->and($chunks->count())->toBeGreaterThan(1)
        ->and($fileAnchor->archive_from_block)->toBe(50)
        ->and($fileAnchor->archive_to_block)->toBe(49 + $chunks->count())
        ->and($chunks->pluck('fileHash')->unique()->all())->toBe([$fileAnchor->data_hash])
        ->and(Storage::disk('local')->exists($fileAnchor->archivePayloadPath()))->toBeFalse();

    Http::fake(['chain.test/archive/*' => Http::response(['parts' => $chunks
        ->map(fn (array $chunk) => ['part' => $chunk['part'], 'parts' => $chunk['parts'], 'data' => $chunk['data']])
        ->reverse()->values()->all()])]);

    $csv = $this->get(route('api.datasets.download', $context['dataMaster']->id))->streamedContent();

    expect(app(ArchivedFileRecovery::class)->recover($fileAnchor))->toBe($csv);

    $output = storage_path('framework/testing/recovered-dataset.csv');
    $this->artisan('blockchain:recover', ['dataMaster' => $context['dataMaster']->id, '--output' => $output])
        ->expectsOutputToContain('SAMA')
        ->assertSuccessful();

    expect(file_get_contents($output))->toBe($csv);
    @unlink($output);
});

it('refuses to rebuild an archive that is incomplete or does not match the recorded hash', function (): void {
    config(['blockchain.archive_chunk_bytes' => 40]);
    Http::fake([
        'chain.test/anchor' => Http::response(['txHash' => '0xabc123', 'blockNumber' => 42]),
        'chain.test/archive' => Http::response(['txHash' => '0xa1', 'blockNumber' => 50]),
    ]);
    $context = createAnchorContext();

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $context['submission']), ['decision' => 'approved', 'publication_choice' => 'public']);

    $fileAnchor = BlockchainAnchor::query()->where('action', BlockchainAnchor::ACTION_FILE_PUBLISHED)->sole();
    $chunks = collect(Http::recorded(fn ($request) => str_ends_with($request->url(), '/archive')))
        ->map(fn (array $pair) => $pair[0]->data());

    Http::fake(['chain.test/archive/*' => Http::response(['parts' => $chunks->take(1)->values()->all()])]);
    expect(fn () => app(ArchivedFileRecovery::class)->recover($fileAnchor))->toThrow(RuntimeException::class, 'tidak lengkap');

    $tampered = $chunks->map(fn (array $chunk) => [...$chunk, 'data' => base64_encode(str_repeat('x', 30))])->all();
    Http::fake(['chain.test/archive/*' => Http::response(['parts' => $tampered])]);
    expect(fn () => app(ArchivedFileRecovery::class)->recover($fileAnchor))->toThrow(RuntimeException::class);
});

it('only records the hash when the archive is too large or disabled', function (): void {
    fakeChain();

    config(['blockchain.archive_max_bytes' => 1]);
    $context = createAnchorContext();
    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $context['submission']), ['decision' => 'approved', 'publication_choice' => 'public']);

    $fileAnchor = BlockchainAnchor::query()->where('action', BlockchainAnchor::ACTION_FILE_PUBLISHED)->sole();
    expect($fileAnchor->archive_status)->toBe('skipped');
    Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/archive'));

    BlockchainAnchor::query()->delete();
    config(['blockchain.archive_enabled' => false, 'blockchain.archive_max_bytes' => 262144]);
    $this->post(route('admin.data-statistics.publication', $context['submission']), ['action' => 'unpublish']);
    $this->post(route('admin.data-statistics.publication', $context['submission']), ['action' => 'publish']);

    expect(BlockchainAnchor::query()->where('action', BlockchainAnchor::ACTION_FILE_PUBLISHED)->latest('id')->first()->archive_status)->toBeNull();
    Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/archive'));
});

it('anchors only the content hash of non-public data when an admin approves it', function (): void {
    fakeChain();
    $context = createAnchorContext('shared');

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $context['submission']), [
            'decision' => 'approved',
            'publication_choice' => 'private',
        ])
        ->assertRedirect(route('admin.data-statistics.index'));

    $anchor = BlockchainAnchor::query()->sole();

    expect($anchor->action)->toBe(BlockchainAnchor::ACTION_APPROVED)
        ->and($anchor->status)->toBe(BlockchainAnchor::STATUS_CONFIRMED)
        ->and($anchor->data_hash)->toBe(app(SubmissionHasher::class)->hash($context['submission']->fresh()));

    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/anchor')
        && $request['action'] === 'published'
        && $request['dataHash'] === $anchor->data_hash);
    Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/archive'));
});

it('shows the blockchain status and verifies authenticity on the admin data page', function (): void {
    fakeChain();
    $context = createAnchorContext('shared');

    $this->actingAs($context['admin'])
        ->post(route('admin.data-statistics.review', $context['submission']), [
            'decision' => 'approved',
            'publication_choice' => 'private',
        ]);

    $anchor = BlockchainAnchor::query()->sole();

    $this->actingAs($context['admin'])
        ->get(route('admin.data-statistics.review.show', $context['submission']))
        ->assertOk()
        ->assertSee('Verifikasi ulang')
        ->assertSee('Memeriksa keaslian data')
        ->assertDontSee($anchor->data_hash);

    Http::fake(['chain.test/records/*' => Http::response(['records' => [
        ['dataHash' => $anchor->data_hash, 'action' => 'published', 'timestamp' => 1, 'publisher' => '0x0'],
    ]])]);

    $this->actingAs($context['admin'])
        ->getJson(route('admin.data-statistics.verify', $context['submission']))
        ->assertOk()
        ->assertJsonPath('data.verified', true);

    $context['submission']->fresh()->update(['table_data' => ['columns' => ['Wilayah', 'Jumlah'], 'rows' => [['Kota Palu', 999]]]]);

    $this->actingAs($context['admin'])
        ->getJson(route('admin.data-statistics.verify', $context['submission']))
        ->assertOk()
        ->assertJsonPath('data.verified', false);
});
