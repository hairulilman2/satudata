<?php

namespace App\Services;

use App\Models\StatisticalSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class DatasetCatalog
{
    public function indicators(
        ?User $user,
        ?int $dataMasterId = null,
        ?int $organizationId = null,
        bool $includePublishedRestrictedAccess = false,
    ): Collection
    {
        /** @var \Illuminate\Database\Eloquent\Collection<int, StatisticalSubmission> $submissions */
        $submissions = StatisticalSubmission::query()
            ->where('status', StatisticalSubmission::STATUS_APPROVED)
            ->whereNotNull('published_at')
            ->whereNotNull('table_data')
            ->whereHas('collectionTask.collectionPeriod.dataMaster', fn (Builder $query) => $query
                ->when(! $includePublishedRestrictedAccess, fn (Builder $query) => $query->visibleTo($user))
                ->where('type', 'indicator_table')
                ->when($dataMasterId !== null, fn (Builder $query) => $query->whereKey($dataMasterId))
                ->when($organizationId !== null, fn (Builder $query) => $query
                    ->where('organization_id', $organizationId)
                    ->when(! $includePublishedRestrictedAccess, fn (Builder $query) => $query->where('access_level', 'public'))))
            ->with([
                'publishedAnchor',
                'fileAnchor',
                'collectionTask.collectionPeriod.dataMaster.category',
                'collectionTask.collectionPeriod.dataMaster.organization',
                'collectionTask.collectionPeriod.dataMaster.organization.users' => fn (HasMany $query) => $query
                    ->whereNotNull('profile_photo_path')
                    ->where('profile_photo_path', '!=', '')
                    ->select(['id', 'organization_id', 'profile_photo_path'])
                    ->orderBy('id'),
            ])
            ->orderByDesc('submitted_at')
            ->get();

        return $submissions
            ->groupBy(fn (StatisticalSubmission $submission): int => $submission
                ->collectionTask->collectionPeriod->data_master_id)
            ->map(fn (Collection $indicatorSubmissions): array => $this->mapIndicator($indicatorSubmissions))
            ->values();
    }

    /**
     * Ringkasan pencatatan blockchain untuk data yang tampil di landing page.
     *
     * @return array<string, mixed>|null
     */
    private function blockchainSummary(StatisticalSubmission $submission): ?array
    {
        if (! config('blockchain.enabled')) {
            return null;
        }

        $anchor = $submission->publishedAnchor;
        $fileAnchor = $submission->fileAnchor;
        $explorerUrl = config('blockchain.explorer_tx_url');
        $explorerLink = fn (?string $hash): ?string => $explorerUrl !== null && $hash !== null
            ? str_replace('{hash}', $hash, $explorerUrl)
            : null;

        return [
            'submission_id' => $submission->id,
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

    private function mapIndicator(Collection $submissions): array
    {
        $orderedSubmissions = $submissions->sortByDesc(
            fn (StatisticalSubmission $submission): string => implode('|', [
                $submission->collectionTask->collectionPeriod->starts_on->format('Y-m-d'),
                $submission->submitted_at->format('Y-m-d H:i:s'),
            ]),
        );
        $latestSubmission = $orderedSubmissions->first();
        $dataMaster = $latestSubmission->collectionTask->collectionPeriod->dataMaster;
        $historyByYear = [];
        $observations = [];

        foreach ($orderedSubmissions as $submission) {
            $year = (int) $submission->collectionTask->collectionPeriod->starts_on->format('Y');

            foreach ($submission->table_data['values'] ?? [] as $row) {
                $region = $row['region'] ?? null;
                $value = $row['value'] ?? null;

                if ($region === null || ! is_numeric($value)) {
                    continue;
                }

                $numericValue = (float) $value;
                if (! isset($historyByYear[$year][$region])) {
                    $historyByYear[$year][$region] = $numericValue;
                }

                $observations[] = [
                    'year' => $year,
                    'period' => $submission->table_data['period']
                        ?? $submission->collectionTask->collectionPeriod->name,
                    'region' => $region,
                    'value' => $numericValue,
                ];
            }
        }

        $history = collect($historyByYear)
            ->map(fn (array $values, int|string $year): array => [
                'year' => (int) $year,
                'total' => array_sum($values),
            ])
            ->sortBy('year')
            ->values()
            ->all();

        $tableData = $latestSubmission->table_data ?? [];
        $sourceColumns = $tableData['columns'] ?? ['Wilayah', 'Nilai'];
        $sourceRows = $tableData['rows'] ?? collect($tableData['values'] ?? [])
            ->map(fn (array $row): array => [$row['region'] ?? null, $row['value'] ?? null])
            ->all();
        $regionMapping = $tableData['region_mapping'] ?? [];
        $chartPoints = $this->chartPoints($tableData, $sourceColumns, $sourceRows, $regionMapping);

        $regions = collect($latestSubmission->table_data['values'] ?? [])
            ->filter(fn (array $row): bool => isset($row['region']) && is_numeric($row['value'] ?? null))
            ->map(fn (array $row): array => [
                'name' => $row['region'],
                'value' => (float) $row['value'],
            ])
            ->values()
            ->all();
        $mapRegions = $dataMaster->default_region !== null
            && $dataMaster->default_region !== 'Sulawesi Tengah'
            ? [$dataMaster->default_region]
            : collect($regions)->pluck('name')->all();
        if (isset($tableData['rows'])) {
            $regionColumnIndex = collect($sourceColumns)->search(
                fn (string $column): bool => in_array(mb_strtolower(trim($column)), ['wilayah', 'daerah'], true),
            );
            $mappedRegions = $tableData['region_mapping'] ?? [];
            $tableMapRegions = collect($tableData['rows'])
                ->map(fn (array $row, int $index): mixed => $mappedRegions[$index]
                    ?? ($regionColumnIndex !== false ? ($row[$regionColumnIndex] ?? null) : null))
                ->filter(fn (mixed $region): bool => is_string($region) && trim($region) !== '')
                ->unique()
                ->values()
                ->all();
            if ($tableMapRegions !== []) {
                $mapRegions = $tableMapRegions;
            }
        }
        $tableColumns = $sourceColumns;
        $tableRows = $sourceRows;
        if (isset($tableData['region_mapping'])) {
            array_unshift($tableColumns, 'Wilayah');
            $tableRows = array_map(
                fn (array $row, int $index): array => [$regionMapping[$index] ?? null, ...$row],
                $tableRows,
                array_keys($tableRows),
            );
        }

        $visualization = $tableData['visualization'] ?? [];
        if (isset($tableData['region_mapping'])) {
            foreach (['label_column', 'value_column'] as $columnKey) {
                if (isset($visualization[$columnKey]) && is_numeric($visualization[$columnKey])) {
                    $visualization[$columnKey] = (int) $visualization[$columnKey] + 1;
                }
            }
        }
        $chartType = $visualization['chart_type'] ?? $tableData['chart_type'] ?? 'line';
        if (! in_array($chartType, ['line', 'bar', 'donut'], true)) {
            $chartType = 'line';
        }
        $dictionary = collect($tableColumns)
            ->map(function (string $column, int $columnIndex) use ($tableRows): array {
                $values = collect($tableRows)
                    ->map(fn (array $row): mixed => $row[$columnIndex] ?? null)
                    ->filter(fn (mixed $value): bool => $value !== null && trim((string) $value) !== '');
                $isNumeric = $values->isNotEmpty()
                    && $values->every(fn (mixed $value): bool => $this->chartNumber($value) !== null);

                return [
                    'column' => $column,
                    'type' => $isNumeric ? 'numeric' : 'text',
                ];
            })
            ->all();

        return [
            'id' => $dataMaster->id,
            'name' => $dataMaster->name,
            'code' => $dataMaster->code,
            'access_level' => $dataMaster->access_level,
            'category' => $dataMaster->category?->name,
            'organization' => $dataMaster->organization->name,
            'organization_logo' => $dataMaster->organization->profilePhotoPath(),
            'description' => $latestSubmission->metadata['definition'] ?? null,
            'year' => $latestSubmission->metadata['data_year']
                ?? $latestSubmission->collectionTask->collectionPeriod->starts_on->format('Y'),
            'coverage' => $latestSubmission->metadata['coverage'] ?? $dataMaster->default_region,
            'frequency' => $latestSubmission->metadata['frequency']
                ?? [
                    'year' => 'Tahunan',
                    'month' => 'Bulanan',
                    'quarter' => 'Triwulanan',
                    'semester' => 'Semesteran',
                ][$dataMaster->column_format] ?? null,
            'source' => $latestSubmission->metadata['source'] ?? $dataMaster->organization->name,
            'published_at' => $latestSubmission->published_at->toIso8601String(),
            'blockchain' => $this->blockchainSummary($latestSubmission),
            'created_at' => $dataMaster->created_at,
            'updated_at' => $latestSubmission->published_at,
            'author' => $latestSubmission->metadata['producer'] ?? $dataMaster->organization->name,
            'period' => $latestSubmission->table_data['period']
                ?? $latestSubmission->collectionTask->collectionPeriod->name,
            'chart_type' => $chartType,
            'visualization' => $visualization,
            'unit' => $latestSubmission->metadata['unit'] ?? null,
            'metadata' => $latestSubmission->metadata ?? [],
            'table_columns' => $tableColumns,
            'table_rows' => $tableRows,
            'dictionary' => $dictionary,
            'chart_points' => $chartPoints,
            'history' => $history,
            'regions' => $regions,
            'map_regions' => $mapRegions,
            'observations' => $observations,
        ];
    }

    private function chartPoints(array $tableData, array $columns, array $rows, array $regionMapping): array
    {
        $visualization = $tableData['visualization'] ?? [];
        $valueColumn = filter_var($visualization['value_column'] ?? null, FILTER_VALIDATE_INT);
        if ($valueColumn === false || $valueColumn === null || ! array_key_exists($valueColumn, $columns)) {
            $valueColumn = null;
            foreach ($columns as $columnIndex => $column) {
                if (in_array(mb_strtolower(trim((string) $column)), ['wilayah', 'daerah', 'tahun', 'kode', 'id', 'no'], true)) {
                    continue;
                }

                if (collect($rows)->contains(fn (array $row): bool => $this->chartNumber($row[$columnIndex] ?? null) !== null)) {
                    $valueColumn = $columnIndex;
                    break;
                }
            }
        }

        if ($valueColumn === null) {
            return [];
        }

        $labelColumn = $visualization['label_column'] ?? 'region';
        $regionColumn = collect($columns)->search(
            fn (string $column): bool => in_array(mb_strtolower(trim($column)), ['wilayah', 'daerah'], true),
        );

        $points = [];
        foreach ($rows as $rowIndex => $row) {
            $number = $this->chartNumber($row[$valueColumn] ?? null);
            if ($number === null) {
                continue;
            }

            if ($labelColumn === 'region') {
                $label = $regionMapping[$rowIndex]
                    ?? ($regionColumn !== false ? ($row[$regionColumn] ?? null) : null);
            } elseif (is_numeric($labelColumn)) {
                $label = $row[(int) $labelColumn] ?? null;
            } else {
                $label = $row[0] ?? null;
            }

            $points[] = [
                'label' => is_scalar($label) && trim((string) $label) !== ''
                    ? (string) $label
                    : 'Baris '.($rowIndex + 1),
                'value' => $number,
            ];
        }

        return $points;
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
}
