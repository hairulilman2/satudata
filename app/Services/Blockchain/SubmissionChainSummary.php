<?php

namespace App\Services\Blockchain;

use App\Models\StatisticalSubmission;

class SubmissionChainSummary
{
    /**
     * Ringkasan pencatatan blockchain untuk halaman "Lihat Data" admin dan OPD.
     * Null bila blockchain nonaktif atau data belum disetujui (belum ada yang dicatat).
     *
     * @return array<string, mixed>|null
     */
    public function for(StatisticalSubmission $submission): ?array
    {
        if (! config('blockchain.enabled') || ! $submission->isApproved()) {
            return null;
        }

        $submission->loadMissing('contentAnchor', 'fileAnchor', 'collectionTask.collectionPeriod');

        $anchor = $submission->contentAnchor;
        $fileAnchor = $submission->fileAnchor;
        $explorerUrl = config('blockchain.explorer_tx_url');
        $explorerLink = fn (?string $hash): ?string => $explorerUrl !== null && $hash !== null
            ? str_replace('{hash}', $hash, $explorerUrl)
            : null;

        return [
            'status' => $anchor?->status ?? 'none',
            'network' => config('blockchain.network'),
            'data_hash' => $anchor?->data_hash,
            'tx_hash' => $anchor?->tx_hash,
            'block_number' => $anchor?->block_number,
            'anchored_at' => $anchor?->anchored_at?->toIso8601String(),
            'explorer_url' => $explorerLink($anchor?->tx_hash),
            'file' => $fileAnchor === null ? null : [
                'status' => $fileAnchor->status,
                'filename' => 'dataset-'.$submission->collectionTask->collectionPeriod->data_master_id.'.csv',
                'sha256' => $fileAnchor->data_hash,
                'tx_hash' => $fileAnchor->tx_hash,
                'block_number' => $fileAnchor->block_number,
                'explorer_url' => $explorerLink($fileAnchor->tx_hash),
                'archive' => [
                    'status' => $fileAnchor->archive_status,
                    'parts' => $fileAnchor->archive_parts,
                    'bytes' => $fileAnchor->archive_bytes,
                ],
            ],
        ];
    }
}
