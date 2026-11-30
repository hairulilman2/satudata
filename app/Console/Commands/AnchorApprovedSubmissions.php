<?php

namespace App\Console\Commands;

use App\Actions\Blockchain\QueueSubmissionAnchor;
use App\Models\BlockchainAnchor;
use App\Models\StatisticalSubmission;
use Illuminate\Console\Command;

class AnchorApprovedSubmissions extends Command
{
    protected $signature = 'blockchain:anchor-approved {--retry-failed : Catat ulang data yang pencatatan terakhirnya gagal}';

    protected $description = 'Catat ke blockchain semua data yang sudah disetujui tetapi belum tercatat (data lama sebelum fitur ini aktif)';

    public function handle(QueueSubmissionAnchor $anchorQueue): int
    {
        if (! config('blockchain.enabled')) {
            $this->components->error('BLOCKCHAIN_ENABLED belum diaktifkan.');

            return self::FAILURE;
        }

        $retryFailed = (bool) $this->option('retry-failed');
        $queued = 0;

        StatisticalSubmission::query()
            ->where('status', StatisticalSubmission::STATUS_APPROVED)
            ->with('contentAnchor')
            ->orderBy('id')
            ->each(function (StatisticalSubmission $submission) use ($anchorQueue, $retryFailed, &$queued): void {
                $anchor = $submission->contentAnchor;
                $needsAnchor = $anchor === null
                    || ($retryFailed && $anchor->status === BlockchainAnchor::STATUS_FAILED);

                if (! $needsAnchor) {
                    return;
                }

                $anchorQueue->handleApproval($submission, $submission->published_at !== null);
                $queued++;
            });

        $this->components->info("{$queued} data dimasukkan ke antrean pencatatan blockchain. Pastikan queue worker berjalan.");

        return self::SUCCESS;
    }
}
