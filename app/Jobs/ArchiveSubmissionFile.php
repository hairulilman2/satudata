<?php

namespace App\Jobs;

use App\Models\BlockchainAnchor;
use App\Services\Blockchain\BlockchainClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ArchiveSubmissionFile implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** Tiap potongan menunggu satu blok (~12 detik di Sepolia). */
    public int $timeout = 900;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(public int $anchorId) {}

    public function handle(BlockchainClient $client): void
    {
        $anchor = BlockchainAnchor::query()
            ->with('submission.collectionTask.collectionPeriod')
            ->find($this->anchorId);

        if ($anchor === null || $anchor->isArchived()) {
            return;
        }

        $disk = Storage::disk('local');

        if (! $disk->exists($anchor->archivePayloadPath())) {
            throw new RuntimeException('Payload arsip tidak ditemukan.');
        }

        $compressed = $disk->get($anchor->archivePayloadPath());
        $content = gzdecode($compressed);

        if ($content === false || ! hash_equals($anchor->data_hash, hash('sha256', $content))) {
            throw new RuntimeException('Payload arsip tidak cocok dengan hash yang tercatat.');
        }

        $chunks = str_split($compressed, max(1, (int) config('blockchain.archive_chunk_bytes')));
        $datasetId = $anchor->submission->collectionTask->collectionPeriod->data_master_id;
        $blocks = [];

        foreach ($chunks as $index => $chunk) {
            $blocks[] = $client->archive(
                $anchor->statistical_submission_id,
                $datasetId,
                $anchor->data_hash,
                $index,
                count($chunks),
                $chunk,
            )['block_number'];
        }

        $anchor->update([
            'archive_status' => BlockchainAnchor::STATUS_CONFIRMED,
            'archive_parts' => count($chunks),
            'archive_from_block' => min($blocks),
            'archive_to_block' => max($blocks),
            'archive_error' => null,
        ]);

        $disk->delete($anchor->archivePayloadPath());
    }

    public function failed(Throwable $exception): void
    {
        BlockchainAnchor::query()->whereKey($this->anchorId)->update([
            'archive_status' => BlockchainAnchor::STATUS_FAILED,
            'archive_error' => mb_substr($exception->getMessage(), 0, 1000),
        ]);
    }
}
