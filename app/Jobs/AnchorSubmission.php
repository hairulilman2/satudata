<?php

namespace App\Jobs;

use App\Models\BlockchainAnchor;
use App\Services\Blockchain\BlockchainClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class AnchorSubmission implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /** Konfirmasi blok di jaringan publik (Sepolia) bisa memakan waktu lebih dari 60 detik bawaan worker. */
    public int $timeout = 150;

    /** @var list<int> */
    public array $backoff = [10, 30, 60, 120];

    public function __construct(public int $anchorId) {}

    public function handle(BlockchainClient $client): void
    {
        $anchor = BlockchainAnchor::query()
            ->with('submission.collectionTask.collectionPeriod')
            ->find($this->anchorId);

        if ($anchor === null || $anchor->isConfirmed()) {
            return;
        }

        $result = $client->anchor(
            $anchor->statistical_submission_id,
            $anchor->submission->collectionTask->collectionPeriod->data_master_id,
            $anchor->data_hash,
            $anchor->onChainAction(),
        );

        $anchor->update([
            'status' => BlockchainAnchor::STATUS_CONFIRMED,
            'tx_hash' => $result['tx_hash'],
            'block_number' => $result['block_number'],
            'error' => null,
            'anchored_at' => now(),
        ]);

        if ($anchor->action === BlockchainAnchor::ACTION_FILE_PUBLISHED && $anchor->archive_status === BlockchainAnchor::STATUS_PENDING) {
            ArchiveSubmissionFile::dispatch($anchor->id);
        }
    }

    public function failed(Throwable $exception): void
    {
        BlockchainAnchor::query()->whereKey($this->anchorId)->update([
            'status' => BlockchainAnchor::STATUS_FAILED,
            'error' => mb_substr($exception->getMessage(), 0, 1000),
        ]);
    }
}
