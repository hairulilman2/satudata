<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CollectionTask;
use App\Models\StatisticalSubmission;
use App\Actions\Blockchain\QueueSubmissionAnchor;
use App\Jobs\LoadWarehouse;
use App\Models\BlockchainAnchor;
use App\Services\Blockchain\SubmissionChainSummary;
use App\Services\Blockchain\VerifySubmissionAnchor;
use App\Support\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminStatisticalSubmissionController extends Controller
{
    private const DEFAULT_REVISION_HOURS = 72;

    public function showReview(Request $request, StatisticalSubmission $submission, SubmissionChainSummary $chainSummary): View
    {
        $submission->loadMissing([
            'collectionTask.collectionPeriod.dataMaster',
            'collectionTask.organization',
            'submitter',
        ]);
        $this->recordAdminOpened($submission, $request);

        $task = $submission->collectionTask;
        $dataMaster = $task->collectionPeriod->dataMaster;

        return view('admin.data-statistik-review', [
            'title' => 'Tinjau Data Statistik',
            'activePage' => 'data-statistik',
            'submission' => $submission,
            'task' => $task,
            'dataMaster' => $dataMaster,
            'isIndicatorTable' => $dataMaster->type === 'indicator_table',
            'visualizationSeries' => $this->buildVisualizationSeries($submission->table_data ?? []),
            'defaultRevisionHours' => self::DEFAULT_REVISION_HOURS,
            'chain' => $chainSummary->for($submission),
        ]);
    }

    /** Hitung ulang hash data saat ini lalu bandingkan dengan yang tercatat di blockchain. */
    public function verifyBlockchain(StatisticalSubmission $submission, VerifySubmissionAnchor $verifier): JsonResponse
    {
        abort_unless(config('blockchain.enabled') && $submission->isApproved(), 404);

        $submission->loadMissing('collectionTask.collectionPeriod');

        return response()->json(['data' => $verifier->handle($submission, null, true)]);
    }

    public function download(Request $request, StatisticalSubmission $submission): StreamedResponse
    {
        abort_if($submission->file_path === null || ! Storage::disk('local')->exists($submission->file_path), 404);
        $this->recordAdminOpened($submission, $request);

        return Storage::disk('local')->download(
            $submission->file_path,
            $submission->original_filename ?: 'berkas-data-statistik',
        );
    }

    public function exportExcel(Request $request, StatisticalSubmission $submission): StreamedResponse
    {
        $this->recordAdminOpened($submission, $request);
        $submission->loadMissing('collectionTask.collectionPeriod.dataMaster', 'collectionTask.organization');

        if (
            $submission->file_path !== null
            && in_array(strtolower(pathinfo($submission->original_filename ?? '', PATHINFO_EXTENSION)), ['csv', 'xls', 'xlsx'], true)
            && Storage::disk('local')->exists($submission->file_path)
        ) {
            return Storage::disk('local')->download(
                $submission->file_path,
                $submission->original_filename ?: 'data-statistik.xlsx',
            );
        }

        [$headers, $rows] = $this->exportRows($submission);
        $filename = $this->exportFilename($submission, 'csv');

        return response()->streamDownload(function () use ($headers, $rows): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new \RuntimeException('Tidak dapat membuat berkas Excel.');
            }

            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $headers, ';', '"', '');

            foreach ($rows as $row) {
                fputcsv($output, array_map($this->spreadsheetSafeValue(...), $row), ';', '"', '');
            }

            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(Request $request, StatisticalSubmission $submission): View|StreamedResponse
    {
        $this->recordAdminOpened($submission, $request);
        $submission->loadMissing([
            'collectionTask.collectionPeriod.dataMaster',
            'collectionTask.organization',
            'submitter',
        ]);

        if (
            $submission->file_path !== null
            && strtolower(pathinfo($submission->original_filename ?? '', PATHINFO_EXTENSION)) === 'pdf'
            && Storage::disk('local')->exists($submission->file_path)
        ) {
            return Storage::disk('local')->download(
                $submission->file_path,
                $submission->original_filename ?: 'data-statistik.pdf',
            );
        }

        [$headers, $rows] = $this->exportRows($submission);
        $task = $submission->collectionTask;

        return view('admin.data-statistics.print-submission', [
            'title' => $task->collectionPeriod->dataMaster->name,
            'code' => $task->collectionPeriod->dataMaster->code,
            'organization' => $task->organization->name,
            'period' => $task->collectionPeriod->name,
            'submittedAt' => $submission->submitted_at?->translatedFormat('d M Y, H:i') ?? '—',
            'submitter' => $submission->submitter?->name ?? 'Akun tidak tersedia',
            'filename' => $submission->original_filename,
            'metadata' => $submission->metadata ?? [],
            'headers' => $headers,
            'rows' => $rows,
        ]);
    }

    public function markOpened(Request $request, StatisticalSubmission $submission): Response
    {
        $this->recordAdminOpened($submission, $request);

        return response()->noContent();
    }

    public function review(Request $request, StatisticalSubmission $submission, QueueSubmissionAnchor $anchorQueue): RedirectResponse
    {
        $decision = $request->validate([
            'decision' => ['required', Rule::in([StatisticalSubmission::STATUS_APPROVED, StatisticalSubmission::STATUS_REVISION])],
        ]);
        $submission->loadMissing('collectionTask.collectionPeriod.dataMaster');
        $dataMaster = $submission->collectionTask->collectionPeriod->dataMaster;
        $isIndicatorTable = $dataMaster->type === 'indicator_table';
        $accessLevel = $dataMaster->access_level;
        $requiresMetadataConfirmation = $decision['decision'] === StatisticalSubmission::STATUS_APPROVED
            && trim((string) ($submission->metadata['proposal'] ?? '')) !== '';

        $validated = $request->validate([
            'revision_notes' => ['nullable', 'array:data,metadata,visualization'],
            'revision_notes.data' => ['nullable', 'string', 'max:2000'],
            'revision_notes.metadata' => ['nullable', 'string', 'max:2000'],
            'revision_notes.visualization' => [$isIndicatorTable ? 'nullable' : 'prohibited', 'string', 'max:2000'],
            'review_note' => ['nullable', 'string', 'max:2000'],
            'revision_hours' => ['nullable', 'integer', 'between:1,720'],
            'metadata_confirmed' => [$requiresMetadataConfirmation ? 'accepted' : 'nullable'],
            'publication_choice' => [
                Rule::requiredIf($decision['decision'] === StatisticalSubmission::STATUS_APPROVED),
                'nullable',
                Rule::in(['public', 'private']),
            ],
        ]);
        $publishAfterApproval = ($validated['publication_choice'] ?? null) === 'public';
        $revisionNotes = collect($validated['revision_notes'] ?? [])
            ->map(fn (?string $note): ?string => $note === null ? null : trim($note))
            ->filter(fn (?string $note): bool => $note !== null && $note !== '')
            ->all();

        if (($legacyNote = trim($validated['review_note'] ?? '')) !== '' && $revisionNotes === []) {
            $revisionNotes['data'] = $legacyNote;
        }

        if ($decision['decision'] === StatisticalSubmission::STATUS_REVISION && $revisionNotes === []) {
            throw ValidationException::withMessages([
                'revision_notes.data' => 'Isi minimal satu catatan koreksi pada bagian yang perlu direvisi.',
            ]);
        }

        $reviewNote = collect([
            'Data/File' => $revisionNotes['data'] ?? null,
            'Metadata' => $revisionNotes['metadata'] ?? null,
            'Visualisasi' => $revisionNotes['visualization'] ?? null,
        ])->filter(fn (?string $note): bool => $note !== null && $note !== '')
            ->map(fn (string $note, string $section): string => "{$section}: {$note}")
            ->implode("\n");

        DB::transaction(function () use ($request, $submission, $decision, $validated, $revisionNotes, $reviewNote, $accessLevel, $publishAfterApproval, $anchorQueue): void {
            $lockedSubmission = StatisticalSubmission::query()
                ->lockForUpdate()
                ->findOrFail($submission->id);

            abort_unless(
                in_array($lockedSubmission->status, [StatisticalSubmission::STATUS_PENDING, StatisticalSubmission::STATUS_REVISION], true),
                409,
                'Kiriman ini sudah ditinjau.',
            );

            $task = CollectionTask::query()
                ->with('collectionPeriod')
                ->lockForUpdate()
                ->findOrFail($lockedSubmission->collection_task_id);

            if ($decision['decision'] === StatisticalSubmission::STATUS_APPROVED) {
                abort_if(
                    $lockedSubmission->status === StatisticalSubmission::STATUS_REVISION,
                    409,
                    'Kiriman masih menunggu revisi dari Perangkat Daerah.',
                );

                $lockedSubmission->update([
                    'status' => StatisticalSubmission::STATUS_APPROVED,
                    'review_note' => $validated['review_note'] ?? null,
                    'revision_notes' => null,
                    'reviewed_by' => $request->user()->id,
                    'reviewed_at' => now(),
                    'published_at' => $publishAfterApproval ? now() : null,
                ]);

                $anchorQueue->handleApproval($lockedSubmission, $lockedSubmission->published_at !== null);

                ActivityLogger::record(
                    $request->user(),
                    'Menyetujui Data Statistik',
                    "Kiriman {$task->collectionPeriod->dataMaster->name} untuk {$task->collectionPeriod->name} disetujui.",
                    $task->organization_id,
                );

                if ($accessLevel !== 'public' && $publishAfterApproval) {
                    ActivityLogger::record(
                        $request->user(),
                        'Mempublikasikan Data Statistik',
                        "Kiriman {$task->collectionPeriod->dataMaster->name} untuk {$task->collectionPeriod->name} dipublikasikan sesuai hak akses.",
                        $task->organization_id,
                    );
                }

                return;
            }

            $revisionHours = (int) ($validated['revision_hours'] ?? self::DEFAULT_REVISION_HOURS);
            $grantedUntil = now()->addHours($revisionHours);

            $lockedSubmission->update([
                'status' => StatisticalSubmission::STATUS_REVISION,
                'revision_count' => $lockedSubmission->revision_count + 1,
                'review_note' => $reviewNote,
                'revision_notes' => $revisionNotes,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
            ]);

            $task->update([
                'status' => CollectionTask::STATUS_REVISION,
                'deadline_at' => $grantedUntil,
                'extension_hours' => $revisionHours,
                'extension_granted_at' => now(),
                'extension_note' => $reviewNote,
            ]);

            ActivityLogger::record(
                $request->user(),
                'Meminta Revisi Data Statistik',
                "Kiriman {$task->collectionPeriod->dataMaster->name} untuk {$task->collectionPeriod->name} diminta direvisi sampai {$grantedUntil->translatedFormat('d M Y, H:i')}: {$reviewNote}",
                $task->organization_id,
            );
        });

        LoadWarehouse::dispatch();

        $message = $decision['decision'] === StatisticalSubmission::STATUS_APPROVED
            ? ($publishAfterApproval
                ? ($accessLevel === 'public'
                    ? 'Data statistik selesai diperiksa dan dipublikasikan.'
                    : 'Data statistik disetujui dan dipublikasikan sesuai hak akses.')
                : 'Data statistik selesai diperiksa dan disetujui. Data belum dipublikasikan.')
            : 'Permintaan revisi dikirim kepada Perangkat Daerah.';

        return to_route('admin.data-statistics.index')->with('status', $message);
    }

    public function publication(Request $request, StatisticalSubmission $submission, QueueSubmissionAnchor $anchorQueue): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['publish', 'unpublish'])],
        ]);
        $shouldPublish = $validated['action'] === 'publish';

        DB::transaction(function () use ($request, $submission, $shouldPublish, $anchorQueue): void {
            $lockedSubmission = StatisticalSubmission::query()
                ->lockForUpdate()
                ->findOrFail($submission->id);

            abort_unless(
                $lockedSubmission->isApproved(),
                409,
                'Publikasi hanya dapat diubah pada data yang sudah disetujui.',
            );

            $lockedSubmission->update([
                'published_at' => $shouldPublish ? ($lockedSubmission->published_at ?? now()) : null,
            ]);

            $anchorQueue->handle(
                $lockedSubmission,
                $shouldPublish ? BlockchainAnchor::ACTION_PUBLISHED : BlockchainAnchor::ACTION_UNPUBLISHED,
            );

            $task = CollectionTask::query()
                ->with('collectionPeriod.dataMaster')
                ->findOrFail($lockedSubmission->collection_task_id);

            ActivityLogger::record(
                $request->user(),
                $shouldPublish ? 'Mempublikasikan Data Statistik' : 'Membatalkan Publikasi Data Statistik',
                "Publikasi {$task->collectionPeriod->dataMaster->name} untuk {$task->collectionPeriod->name} ".
                    ($shouldPublish ? 'diaktifkan.' : 'dinonaktifkan.'),
                $task->organization_id,
            );
        });

        LoadWarehouse::dispatch();

        return to_route('admin.data-statistics.index')->with(
            'status',
            $shouldPublish ? 'Data statistik berhasil dipublikasikan.' : 'Publikasi data statistik berhasil dibatalkan.',
        );
    }

    private function recordAdminOpened(StatisticalSubmission $submission, Request $request): void
    {
        DB::transaction(function () use ($request, $submission): void {
            $lockedSubmission = StatisticalSubmission::query()
                ->lockForUpdate()
                ->findOrFail($submission->id);

            if (! $lockedSubmission->isPendingReview() || $lockedSubmission->admin_opened_at !== null) {
                return;
            }

            $lockedSubmission->update(['admin_opened_at' => now()]);
            $task = CollectionTask::query()
                ->with('collectionPeriod.dataMaster')
                ->findOrFail($lockedSubmission->collection_task_id);

            ActivityLogger::record(
                $request->user(),
                'Membuka Kiriman Data Statistik',
                "Kiriman {$task->collectionPeriod->dataMaster->name} untuk {$task->collectionPeriod->name} dibuka.",
                $task->organization_id,
            );
        });
    }

    /**
     * @return array<int, array{label: string, chartType: string, points: array<int, array{label: string, displayValue: string, value: float, barHeight: float, isNegative: bool}>}>
     */
    private function buildVisualizationSeries(array $tableData): array
    {
        $visualization = is_array($tableData['visualization'] ?? null) ? $tableData['visualization'] : [];
        $chartType = $visualization['chart_type'] ?? $tableData['chart_type'] ?? 'bar';
        if (! in_array($chartType, ['line', 'bar', 'donut'], true)) {
            $chartType = 'bar';
        }

        if (is_array($tableData['values'] ?? null)) {
            $points = [];
            foreach ($tableData['values'] as $row) {
                if (! is_array($row) || ($value = $this->chartNumber($row['value'] ?? null)) === null) {
                    continue;
                }

                $points[] = [
                    'label' => $row['region'] ?? '—',
                    'displayValue' => (string) $row['value'],
                    'value' => $value,
                ];
            }

            return $this->normalizeVisualizationSeries([[
                'label' => 'Nilai per wilayah',
                'chartType' => $chartType,
                'points' => $points,
            ]]);
        }

        $columns = $tableData['columns'] ?? [];
        $rows = $tableData['rows'] ?? [];
        if (! is_array($columns) || ! is_array($rows) || $columns === [] || $rows === []) {
            return [];
        }

        $selectedValueColumn = filter_var($visualization['value_column'] ?? null, FILTER_VALIDATE_INT);
        $selectedLabelColumn = $visualization['label_column'] ?? null;
        $regionColumnIndex = null;
        $automaticLabelColumnIndex = null;
        foreach ($columns as $columnIndex => $column) {
            $columnName = mb_strtolower(trim((string) $column));
            if (in_array($columnName, ['wilayah', 'daerah'], true)) {
                $regionColumnIndex ??= $columnIndex;
            }

            if ($columnIndex === $selectedValueColumn || $columnIndex === $regionColumnIndex
                || preg_match('/^(no\.?|nomor|id|kode|code|tahun|year)$/u', $columnName) === 1) {
                continue;
            }

            foreach ($rows as $row) {
                $rawValue = is_array($row) ? ($row[$columnIndex] ?? null) : null;
                if ($rawValue !== null && is_scalar($rawValue) && trim((string) $rawValue) !== ''
                    && $this->chartNumber($rawValue) === null) {
                    $automaticLabelColumnIndex ??= $columnIndex;
                    break;
                }
            }
        }

        $candidateIndexes = $selectedValueColumn !== false && $selectedValueColumn !== null
            && array_key_exists($selectedValueColumn, $columns)
            ? [$selectedValueColumn]
            : array_keys($columns);
        foreach ($candidateIndexes as $columnIndex) {
            $columnName = mb_strtolower(trim((string) ($columns[$columnIndex] ?? '')));
            if ($selectedValueColumn === false || $selectedValueColumn === null) {
                if (in_array($columnIndex, [$regionColumnIndex], true)
                    || preg_match('/^(no\.?|nomor|id|kode|code|tahun|year)$/u', $columnName) === 1) {
                    continue;
                }
            }

            $values = [];
            $isNumericColumn = true;
            foreach ($rows as $rowIndex => $row) {
                $rawValue = is_array($row) ? ($row[$columnIndex] ?? null) : null;
                if ($rawValue === null || (is_scalar($rawValue) && trim((string) $rawValue) === '')) {
                    continue;
                }

                $numericValue = is_scalar($rawValue) ? $this->chartNumber($rawValue) : null;
                if ($numericValue === null) {
                    if ($selectedValueColumn === false || $selectedValueColumn === null) {
                        $isNumericColumn = false;
                        break;
                    }

                    continue;
                }

                $values[$rowIndex] = [
                    'displayValue' => (string) $rawValue,
                    'value' => $numericValue,
                ];
            }

            if (! $isNumericColumn || $values === []) {
                continue;
            }

            $points = [];
            foreach ($values as $rowIndex => $value) {
                $row = $rows[$rowIndex] ?? [];
                $label = null;
                if ($selectedLabelColumn === 'region') {
                    $label = $tableData['region_mapping'][$rowIndex]
                        ?? ($regionColumnIndex !== null && is_array($row) ? ($row[$regionColumnIndex] ?? null) : null);
                } elseif (is_numeric($selectedLabelColumn)) {
                    $labelIndex = (int) $selectedLabelColumn;
                    $label = is_array($row) ? ($row[$labelIndex] ?? null) : null;
                } else {
                    $label = $tableData['region_mapping'][$rowIndex]
                        ?? ($regionColumnIndex !== null && is_array($row) ? ($row[$regionColumnIndex] ?? null) : null)
                        ?? ($automaticLabelColumnIndex !== null && is_array($row) ? ($row[$automaticLabelColumnIndex] ?? null) : null);
                }

                $points[] = [
                    'label' => is_scalar($label) && trim((string) $label) !== ''
                        ? (string) $label
                        : 'Baris '.($rowIndex + 1),
                    'displayValue' => $value['displayValue'],
                    'value' => $value['value'],
                ];
            }

            return $this->normalizeVisualizationSeries([[
                'label' => (string) $columns[$columnIndex],
                'chartType' => $chartType,
                'points' => $points,
            ]]);
        }

        return [];
    }

    private function normalizeVisualizationSeries(array $series): array
    {
        foreach ($series as &$item) {
            $maximum = max(array_map(
                static fn (array $point): float => abs($point['value']),
                $item['points'],
            ) ?: [0]);

            foreach ($item['points'] as &$point) {
                $point['barHeight'] = $maximum > 0
                    ? max(4, round(abs($point['value']) / $maximum * 100, 1))
                    : 0;
                $point['isNegative'] = $point['value'] < 0;
            }
            unset($point);
        }
        unset($item);

        return $series;
    }

    private function chartNumber(mixed $value): ?float
    {
        if (! is_scalar($value)) {
            return null;
        }

        $raw = preg_replace('/\s+/', '', trim((string) $value));
        if ($raw === '') {
            return null;
        }

        $comma = strrpos($raw, ',');
        $period = strrpos($raw, '.');
        if ($comma !== false && $period !== false) {
            $normalized = $comma > $period
                ? str_replace(',', '.', str_replace('.', '', $raw))
                : str_replace(',', '', $raw);
        } elseif ($comma !== false) {
            $normalized = str_replace(',', '.', $raw);
        } elseif (preg_match('/^-?\d{1,3}(?:\.\d{3})+$/u', $raw) === 1) {
            $normalized = str_replace('.', '', $raw);
        } else {
            $normalized = $raw;
        }

        return is_numeric($normalized) ? (float) $normalized : null;
    }

    private function exportRows(StatisticalSubmission $submission): array
    {
        $tableData = $submission->table_data ?? [];

        if (! empty($tableData['columns']) && is_array($tableData['rows'] ?? null)) {
            $headers = array_map(strval(...), $tableData['columns']);
            $rows = [];

            foreach ($tableData['rows'] as $index => $row) {
                $values = is_array($row) ? array_map($this->exportValue(...), array_values($row)) : [];
                if (isset($tableData['region_mapping'])) {
                    $values = [
                        (string) ($index + 1),
                        $this->exportValue($tableData['region_mapping'][$index] ?? '—'),
                        ...$values,
                    ];
                }
                $rows[] = $values;
            }

            if (isset($tableData['region_mapping'])) {
                array_unshift($headers, 'No', 'Wilayah');
            }

            return [$headers, $rows];
        }

        if (isset($tableData['values']) && is_array($tableData['values'])) {
            return [
                ['Wilayah', 'Nilai'],
                array_map(
                    fn (array $row): array => [
                        $this->exportValue($row['region'] ?? '—'),
                        $this->exportValue($row['value'] ?? '—'),
                    ],
                    array_filter($tableData['values'], 'is_array'),
                ),
            ];
        }

        $task = $submission->collectionTask;
        $rows = [
            ['Nama Data', $task->collectionPeriod->dataMaster->name],
            ['Kode Data', $task->collectionPeriod->dataMaster->code ?? '—'],
            ['Perangkat Daerah', $task->organization->name],
            ['Periode', $task->collectionPeriod->name],
            ['Berkas Kiriman', $submission->original_filename ?? '—'],
        ];

        foreach ($submission->metadata ?? [] as $key => $value) {
            if (is_scalar($value)) {
                $rows[] = [(string) $key, $this->exportValue($value)];
            }
        }

        return [['Informasi', 'Nilai'], $rows];
    }

    private function exportFilename(StatisticalSubmission $submission, string $extension): string
    {
        $submission->loadMissing('collectionTask.collectionPeriod.dataMaster');
        $name = $submission->collectionTask->collectionPeriod->dataMaster->name;

        return Str::slug($name).'-'.now()->format('Ymd').'.'.$extension;
    }

    private function exportValue(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '—';
    }

    private function spreadsheetSafeValue(string $value): string
    {
        return preg_match('/^[\s\x00-\x1F]*[=+\-@]/u', $value) === 1
            ? "'".$value
            : $value;
    }
}
