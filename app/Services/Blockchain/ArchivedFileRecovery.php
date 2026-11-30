<?php

namespace App\Services\Blockchain;

use App\Models\BlockchainAnchor;
use RuntimeException;

class ArchivedFileRecovery
{
    public function __construct(private readonly BlockchainClient $client) {}

    /**
     * Rakit ulang berkas CSV dari potongan arsip di blockchain dan pastikan hash-nya sama
     * dengan hash yang tercatat. Tidak mengubah data apa pun di server.
     */
    public function recover(BlockchainAnchor $anchor): string
    {
        if ($anchor->action !== BlockchainAnchor::ACTION_FILE_PUBLISHED || ! $anchor->isArchived()) {
            throw new RuntimeException('Arsip data untuk catatan ini belum tersedia di blockchain.');
        }

        $parts = collect($this->client->archiveParts(
            $anchor->statistical_submission_id,
            $anchor->data_hash,
            (int) $anchor->archive_from_block,
            (int) $anchor->archive_to_block,
        ))->keyBy('part');

        $expected = (int) $anchor->archive_parts;

        if ($parts->count() !== $expected || collect(range(0, $expected - 1))->contains(fn (int $i): bool => ! $parts->has($i))) {
            throw new RuntimeException("Potongan arsip tidak lengkap ({$parts->count()} dari {$expected}).");
        }

        $compressed = '';

        foreach (range(0, $expected - 1) as $index) {
            $chunk = base64_decode((string) $parts[$index]['data'], true);

            if ($chunk === false) {
                throw new RuntimeException("Potongan arsip ke-{$index} rusak.");
            }

            $compressed .= $chunk;
        }

        $content = gzdecode($compressed);

        if ($content === false || ! hash_equals($anchor->data_hash, hash('sha256', $content))) {
            throw new RuntimeException('Hasil rakitan tidak cocok dengan hash yang tercatat di blockchain.');
        }

        return $content;
    }
}
