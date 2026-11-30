<?php

namespace App\Actions\Blockchain;

use App\Jobs\AnchorSubmission;
use App\Models\BlockchainAnchor;
use App\Models\StatisticalSubmission;
use App\Services\Blockchain\SubmissionHasher;
use App\Services\DatasetCatalog;
use App\Services\DatasetCsv;
use Illuminate\Support\Facades\Storage;

class QueueSubmissionAnchor
{
    public function __construct(
        private readonly SubmissionHasher $hasher,
        private readonly DatasetCatalog $catalog,
        private readonly DatasetCsv $csv,
    ) {}

    /**
     * Dipanggil saat admin menyetujui data (tombol "Lanjut"). Semua data yang disetujui dicatat ke blockchain.
     * - Data publik yang langsung dipublikasikan: alur publikasi (hash data + hash & arsip CSV).
     * - Selain itu (privat/bagi pakai/dikecualikan atau belum dipublikasikan): hanya hash isi data, tanpa arsip isi,
     *   sehingga data tertutup tidak terbuka di chain publik.
     */
    public function handleApproval(StatisticalSubmission $submission, bool $published): ?BlockchainAnchor
    {
        if (! config('blockchain.enabled')) {
            return null;
        }

        $submission->loadMissing('collectionTask.collectionPeriod.dataMaster');

        if ($published && $submission->collectionTask->collectionPeriod->dataMaster->access_level === 'public') {
            return $this->handle($submission, BlockchainAnchor::ACTION_PUBLISHED);
        }

        return $this->queue($submission, BlockchainAnchor::ACTION_APPROVED, $this->hasher->hash($submission));
    }

    /**
     * Catat hash isi data (published/unpublished) dan, bila dataset masih terbit, hash berkas CSV unduhan.
     * Hanya data berakses "public" yang dicatat, karena chain publik terbuka untuk siapa pun.
     * Dipanggil di dalam transaksi database; pengiriman ke chain berjalan lewat queue setelah commit.
     */
    public function handle(StatisticalSubmission $submission, string $action): ?BlockchainAnchor
    {
        if (! config('blockchain.enabled')) {
            return null;
        }

        $submission->loadMissing('collectionTask.collectionPeriod.dataMaster');
        $dataMaster = $submission->collectionTask->collectionPeriod->dataMaster;

        if ($dataMaster->access_level !== 'public') {
            return null;
        }

        $anchor = $this->queue($submission, $action, $this->hasher->hash($submission));
        $this->queueDatasetFile($dataMaster->id);

        return $anchor;
    }

    /**
     * CSV yang diunduh publik berasal dari data terbit terbaru, jadi setiap publikasi atau pembatalan
     * dapat mengubahnya. Hash CSV terbaru dicatat pada submission terbaru dataset tersebut.
     */
    private function queueDatasetFile(int $dataMasterId): void
    {
        $indicator = $this->catalog->indicators(null, $dataMasterId)->first();

        if ($indicator === null) {
            return;
        }

        $latest = StatisticalSubmission::query()
            ->with('fileAnchor')
            ->find($indicator['blockchain']['submission_id']);
        $content = $this->csv->render($indicator);
        $hash = hash('sha256', $content);
        $existing = $latest?->fileAnchor;

        if ($latest === null
            || ($existing !== null && $existing->data_hash === $hash && $existing->status !== BlockchainAnchor::STATUS_FAILED)) {
            return;
        }

        $this->queue($latest, BlockchainAnchor::ACTION_FILE_PUBLISHED, $hash, $content);
    }

    private function queue(StatisticalSubmission $submission, string $action, string $hash, ?string $archiveContent = null): BlockchainAnchor
    {
        $anchor = BlockchainAnchor::query()->create([
            'statistical_submission_id' => $submission->id,
            'action' => $action,
            'data_hash' => $hash,
            'status' => BlockchainAnchor::STATUS_PENDING,
        ]);

        if ($archiveContent !== null) {
            $this->prepareArchive($anchor, $archiveContent);
        }

        AnchorSubmission::dispatch($anchor->id)->afterCommit();

        return $anchor;
    }

    /**
     * Simpan isi CSV (gzip) sementara agar yang diarsipkan persis sama dengan yang di-hash,
     * walaupun data berubah sebelum job dijalankan.
     */
    private function prepareArchive(BlockchainAnchor $anchor, string $content): void
    {
        if (! config('blockchain.archive_enabled')) {
            return;
        }

        $compressed = gzencode($content, 9);

        if ($compressed === false || strlen($compressed) > (int) config('blockchain.archive_max_bytes')) {
            $anchor->update([
                'archive_status' => 'skipped',
                'archive_error' => 'Berkas terlalu besar untuk diarsipkan; hanya hash yang dicatat.',
            ]);

            return;
        }

        Storage::disk('local')->put($anchor->archivePayloadPath(), $compressed);

        $anchor->update([
            'archive_status' => BlockchainAnchor::STATUS_PENDING,
            'archive_bytes' => strlen($compressed),
            'archive_parts' => max(1, (int) ceil(strlen($compressed) / max(1, (int) config('blockchain.archive_chunk_bytes')))),
        ]);
    }
}
