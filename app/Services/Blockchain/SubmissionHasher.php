<?php

namespace App\Services\Blockchain;

use App\Models\StatisticalSubmission;
use Illuminate\Support\Facades\Storage;

class SubmissionHasher
{
    /**
     * Hash SHA-256 (hex, 64 karakter) dari isi data yang disetujui admin.
     * Hanya field yang menentukan isi data yang ikut di-hash; updated_at dan
     * published_at sengaja tidak dihitung supaya publikasi ulang tidak mengubah hash.
     */
    public function hash(StatisticalSubmission $submission): string
    {
        return hash('sha256', $this->canonicalJson($submission));
    }

    public function canonicalJson(StatisticalSubmission $submission): string
    {
        $submission->loadMissing('collectionTask.collectionPeriod');

        $payload = [
            'submission_id' => $submission->id,
            'collection_task_id' => $submission->collection_task_id,
            'data_master_id' => $submission->collectionTask->collectionPeriod->data_master_id,
            'revision_count' => $submission->revision_count,
            'submitted_at' => $submission->submitted_at?->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
            'reviewed_by' => $submission->reviewed_by,
            'reviewed_at' => $submission->reviewed_at?->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
            'metadata' => $submission->metadata ?? [],
            'table_data' => $submission->table_data,
            'file_sha256' => $this->fileHash($submission->file_path),
        ];

        return json_encode(
            $this->sortKeys($payload),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );
    }

    private function fileHash(?string $path): ?string
    {
        if ($path === null || ! Storage::disk('local')->exists($path)) {
            return null;
        }

        $hash = hash_file('sha256', Storage::disk('local')->path($path));

        return $hash === false ? null : $hash;
    }

    private function sortKeys(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        $value = array_map(fn (mixed $item): mixed => $this->sortKeys($item), $value);

        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }
}
