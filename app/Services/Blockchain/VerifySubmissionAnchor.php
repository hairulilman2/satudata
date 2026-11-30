<?php

namespace App\Services\Blockchain;

use App\Models\BlockchainAnchor;
use App\Models\StatisticalSubmission;
use Throwable;

class VerifySubmissionAnchor
{
    public function __construct(
        private readonly SubmissionHasher $hasher,
        private readonly BlockchainClient $client,
    ) {}

    /**
     * Hitung ulang hash data saat ini lalu bandingkan dengan catatan terakhir
     * berstatus "published" di blockchain (persetujuan data privat juga tercatat sebagai "published"). Bila $fileHash (SHA-256 CSV unduhan saat ini) diberikan
     * dan berkas itu pernah dicatat, hash berkas ikut dibandingkan.
     *
     * @return array<string, mixed>
     */
    public function handle(StatisticalSubmission $submission, ?string $fileHash = null, bool $anyContentAnchor = false): array
    {
        // $anyContentAnchor: pakai catatan terbaru berupa persetujuan ATAU publikasi (halaman admin & OPD).
        // Di chain keduanya bernama "published" (lihat BlockchainAnchor::onChainAction()).
        $anchor = $anyContentAnchor
            ? ($submission->contentAnchor ?? $submission->publishedAnchor)
            : $submission->publishedAnchor;

        if ($anchor === null || ! $anchor->isConfirmed()) {
            return [
                'verified' => false,
                'reason' => $anchor === null ? 'not_anchored' : 'pending',
                'checked_at' => now()->toIso8601String(),
            ];
        }

        $currentHash = $this->hasher->hash($submission);

        try {
            $records = $this->client->records($submission->id);
        } catch (Throwable $exception) {
            report($exception);

            return [
                'verified' => false,
                'reason' => 'chain_unavailable',
                'checked_at' => now()->toIso8601String(),
            ];
        }

        $onChain = collect($records)
            ->where('action', BlockchainAnchor::ACTION_PUBLISHED)
            ->last();

        $contentVerified = $onChain !== null && hash_equals((string) $onChain['dataHash'], $currentHash);
        $file = $this->verifyFile($submission, $records, $fileHash);

        return [
            'verified' => $contentVerified && ($file === null || $file['verified']),
            'reason' => $onChain === null ? 'not_on_chain' : null,
            'file' => $file,
            'current_hash' => $currentHash,
            'chain_hash' => $onChain['dataHash'] ?? null,
            'tx_hash' => $anchor->tx_hash,
            'block_number' => $anchor->block_number,
            'anchored_at' => $anchor->anchored_at?->toIso8601String(),
            'checked_at' => now()->toIso8601String(),
        ];
    }

    /**
     * @param  list<array{dataHash: string, action: string}>  $records
     * @return array<string, mixed>|null
     */
    private function verifyFile(StatisticalSubmission $submission, array $records, ?string $fileHash): ?array
    {
        $fileAnchor = $submission->fileAnchor;

        if ($fileHash === null || $fileAnchor === null || ! $fileAnchor->isConfirmed()) {
            return null;
        }

        $onChain = collect($records)
            ->where('action', BlockchainAnchor::ACTION_FILE_PUBLISHED)
            ->last();

        return [
            'verified' => $onChain !== null && hash_equals((string) $onChain['dataHash'], $fileHash),
            'current_sha256' => $fileHash,
            'chain_sha256' => $onChain['dataHash'] ?? null,
            'tx_hash' => $fileAnchor->tx_hash,
            'block_number' => $fileAnchor->block_number,
        ];
    }
}
