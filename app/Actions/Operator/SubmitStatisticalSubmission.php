<?php

namespace App\Actions\Operator;

use App\Models\CollectionTask;
use App\Models\StatisticalSubmission;
use App\Models\User;
use App\Support\ActivityLogger;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class SubmitStatisticalSubmission
{
    public function handle(
        CollectionTask $task,
        User $user,
        array $validated,
        ?UploadedFile $upload,
        ?array $tableData,
        bool $isRevision,
    ): void {
        $filePath = null;
        if ($upload !== null) {
            $filePath = $upload->store('statistical-submissions', 'local');

            if ($filePath === false) {
                throw new RuntimeException('Berkas unggahan gagal disimpan.');
            }
        }

        $previousFilePath = null;

        try {
            DB::transaction(function () use ($task, $user, $validated, $filePath, $upload, $tableData, $isRevision, &$previousFilePath): void {
                $originalFilename = $this->sanitizeFilename($upload?->getClientOriginalName());
                $isLate = now()->greaterThan(
                    CarbonImmutable::parse($task->collectionPeriod->ends_on->toDateString())->endOfDay(),
                );

                $submissionAttributes = [
                    'table_data' => $tableData,
                    'metadata' => $validated['metadata'] ?? [],
                    'file_path' => $filePath,
                    'original_filename' => $originalFilename,
                    'submitted_at' => now(),
                    'status' => StatisticalSubmission::STATUS_PENDING,
                    'is_late' => $isLate,
                    'review_note' => null,
                    'revision_notes' => null,
                    'reviewed_by' => null,
                    'reviewed_at' => null,
                ];

                $existingSubmission = StatisticalSubmission::query()
                    ->where('collection_task_id', $task->id)
                    ->lockForUpdate()
                    ->first();

                if ($existingSubmission !== null) {
                    $previousFilePath = $existingSubmission->file_path;
                    $existingSubmission->update($submissionAttributes);
                } else {
                    StatisticalSubmission::query()->create(array_merge($submissionAttributes, [
                        'collection_task_id' => $task->id,
                        'submitted_by' => $user->id,
                        'revision_count' => 0,
                    ]));
                }

                $task->update(['status' => CollectionTask::STATUS_SUBMITTED]);

                $dataMaster = $task->collectionPeriod->dataMaster;
                $details = "{$dataMaster->name} untuk {$task->collectionPeriod->name} dikirim oleh {$task->organization->name}";
                if ($originalFilename !== null) {
                    $details .= " dengan berkas {$originalFilename}";
                }
                ActivityLogger::record(
                    $user,
                    $isRevision ? 'Mengirim Revisi Data' : 'Mengirim Data',
                    $details.'.',
                    $task->organization_id,
                );
            });
        } catch (Throwable $exception) {
            if ($filePath !== null && ! Storage::disk('local')->delete($filePath)) {
                report(new RuntimeException('Berkas sementara gagal dibersihkan setelah pengiriman data gagal.'));
            }

            throw $exception;
        }

        if ($previousFilePath !== null && $previousFilePath !== $filePath) {
            Storage::disk('local')->delete($previousFilePath);
        }
    }

    private function sanitizeFilename(?string $filename): ?string
    {
        if ($filename === null) {
            return null;
        }

        $filename = basename(str_replace('\\', '/', $filename));
        $filename = preg_replace('/[\x00-\x1F\x7F]/', '', $filename);

        return mb_substr($filename, 0, 255);
    }
}
