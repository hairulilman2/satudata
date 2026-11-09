<?php

namespace App\Services\Operator;

use App\Models\CollectionTask;
use App\Models\DataMaster;
use App\Support\SultengRegions;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StatisticalSubmissionInput
{
    private const METADATA_LABELS = [
        'definition' => 'Deskripsi',
        'unit' => 'Satuan',
        'producer' => 'Produsen Data',
        'coverage' => 'Cakupan Wilayah',
        'frequency' => 'Frekuensi Pembaruan',
        'data_year' => 'Tahun Data',
        'source' => 'Sumber Data',
    ];

    public function validationRules(
        array $requiredMetadata,
        bool $isIndicatorTable,
        array $regions,
        array $tableColumns = [],
        bool $editableRecommendationRows = false,
        bool $recommendationUsesSultengRegions = false,
        bool $allowTableFileUpload = false,
        bool $sultengRegionListOnly = false,
    ): array {
        $requiredMetadata = array_values(array_unique([
            ...DataMaster::SUBMISSION_REQUIRED_METADATA,
            ...$requiredMetadata,
        ]));
        $requiredMetadata = array_values(array_diff($requiredMetadata, ['unit']));
        $rules = [
            'metadata' => ['nullable', 'array'],
            'metadata.proposal' => ['nullable', 'string', 'max:1000'],
        ];

        foreach (self::METADATA_LABELS as $key => $label) {
            $requireMetadata = in_array($key, $requiredMetadata, true);
            $rules["metadata.{$key}"] = [
                $requireMetadata ? 'required' : 'nullable',
                'string',
                'max:1000',
            ];
        }
        $rules['metadata.coverage'][] = Rule::in(SultengRegions::metadataCoverageOptions());
        $rules['metadata.frequency'][] = Rule::in(['Tahunan', 'Semesteran', 'Triwulanan']);
        $rules['metadata.data_year'] = ['required', 'integer', 'between:1900,2100'];

        if ($requiredMetadata === []) {
            $rules['metadata'] = ['nullable', 'array'];
        } else {
            $rules['metadata'] = ['required', 'array'];
        }

        if ($isIndicatorTable) {
            if ($tableColumns !== []) {
                $rules['input_mode'] = ['required', Rule::in(['grid'])];
                if ($sultengRegionListOnly) {
                    $rules['custom_values'] = ['required', 'array', 'size:'.count($regions)];
                    foreach (array_keys($regions) as $rowIndex) {
                        $rules["custom_values.{$rowIndex}"] = ['required', 'array', 'size:'.count($tableColumns)];
                    }
                    $rules['custom_values.*.*'] = ['nullable', 'string', 'max:1000'];
                    $rules['table_file'] = ['prohibited'];

                    return $rules;
                }
                if ($editableRecommendationRows) {
                    $columnIndexes = array_map('strval', array_keys($tableColumns));
                    $regionColumnIndex = collect($tableColumns)->search(
                        fn (string $column): bool => in_array(mb_strtolower(trim($column)), ['daerah', 'wilayah'], true),
                    );
                    $chartValueIndexes = array_values(array_filter(
                        $columnIndexes,
                        fn (string $index): bool => (int) $index !== $regionColumnIndex,
                    ));
                    $rules['visualization'] = ['required', 'array:chart_type,label_column,value_column'];
                    $rules['visualization.chart_type'] = ['required', Rule::in(['line', 'bar', 'donut'])];
                    $rules['visualization.label_column'] = ['required', 'string', Rule::in(['region', ...$columnIndexes])];
                    $rules['visualization.value_column'] = ['required', 'string', Rule::in($chartValueIndexes)];
                    $rules['custom_values'] = ['required', 'array', 'min:1', 'max:100'];
                    if ($recommendationUsesSultengRegions) {
                        $rules['custom_values'] = ['required', 'array', 'size:'.count($regions)];
                        foreach (array_keys($regions) as $rowIndex) {
                            $rules["custom_values.{$rowIndex}"] = ['required', 'array', 'size:'.count($tableColumns)];
                        }
                    } else {
                        $rules['custom_values.*'] = ['required', 'array', 'size:'.count($tableColumns)];
                    }
                    $regionColumnIndex = collect($tableColumns)->search(
                        fn (string $column): bool => in_array(mb_strtolower(trim($column)), ['daerah', 'wilayah'], true),
                    );
                    if ($regionColumnIndex === false) {
                        $rules['region_mapping'] = ['nullable', 'array'];
                        $rules['region_mapping.*'] = ['nullable', 'string', Rule::in($regions)];
                    }
                    $rules['table_file'] = $allowTableFileUpload
                        ? [
                            'nullable',
                            'file',
                            'mimes:csv,txt,xlsx',
                            'extensions:csv,xlsx',
                            'max:10240',
                        ]
                        : ['prohibited'];
                } else {
                    $columnIndexes = range(0, count($tableColumns) - 1);
                    $columnKeys = implode(',', $columnIndexes);
                    $rules['custom_values'] = ['required', 'array', 'size:'.count($regions)];
                    foreach (array_keys($regions) as $rowIndex) {
                        $rules["custom_values.{$rowIndex}"] = ['required', "array:{$columnKeys}", 'size:'.count($tableColumns)];
                    }
                }
                $rules['custom_values.*.*'] = ['nullable', 'string', 'max:1000'];
            } else {
                $rules['input_mode'] = ['required', Rule::in(['grid', 'template'])];
                $rules['chart_type'] = ['required', Rule::in(['line', 'bar', 'donut'])];
                $rules['mapping_confirmed'] = ['required', 'accepted'];
                $rules['values'] = ['required_if:input_mode,grid', 'array'];
                $rules['values.*'] = ['nullable', 'numeric'];
                $rules['import_rows'] = ['required_if:input_mode,template', 'array', 'min:1', 'max:100'];
                $rules['import_rows.*'] = ['required', 'array:region,code,value'];
                $rules['import_rows.*.region'] = ['nullable', 'string', 'max:255'];
                $rules['import_rows.*.code'] = ['present', 'nullable', 'string', 'max:32'];
                $rules['import_rows.*.value'] = ['present', 'nullable', 'numeric'];
                $rules['region_mapping'] = ['required_if:input_mode,template', 'array'];
                $rules['region_mapping.*'] = ['nullable', 'string', Rule::in($regions)];
                $rules['template_file'] = [
                    'required_if:input_mode,template',
                    'file',
                    'mimes:csv,txt,xlsx',
                    'extensions:csv,xlsx',
                    'max:10240',
                ];
            }
        } else {
            $rules['file'] = [
                'required',
                'file',
                'mimes:csv,txt,xlsx,xls,pdf',
                'extensions:csv,xlsx,xls,pdf',
                'max:10240',
            ];
        }

        return $rules;
    }

    public function build(
        CollectionTask $task,
        array $validated,
        array $regions,
        array $tableColumns = [],
        bool $editableRecommendationRows = false,
        bool $recommendationUsesSultengRegions = false,
        bool $sultengRegionListOnly = false,
    ): array {
        $dataMaster = $task->collectionPeriod->dataMaster;

        if ($tableColumns !== []) {
            $rows = [];
            $hasEnteredData = false;

            if ($sultengRegionListOnly) {
                return [
                    'input_mode' => 'grid',
                    'period' => $task->collectionPeriod->name,
                    'columns' => $tableColumns,
                    'rows' => array_map(
                        static fn (string $region): array => [$region],
                        $regions,
                    ),
                ];
            }

            if ($recommendationUsesSultengRegions) {
                $regionColumnIndex = collect($tableColumns)->search(
                    fn (string $column): bool => in_array(mb_strtolower(trim($column)), ['daerah', 'wilayah'], true),
                );

                foreach ($regions as $rowIndex => $region) {
                    $submittedRow = $validated['custom_values'][$rowIndex];
                    $row = [];

                    foreach ($tableColumns as $columnIndex => $column) {
                        if ($columnIndex === $regionColumnIndex) {
                            $row[] = $region;

                            continue;
                        }

                        $value = trim((string) ($submittedRow[$columnIndex] ?? ''));
                        $row[] = $value === '' ? null : $value;
                        $hasEnteredData = $hasEnteredData || $value !== '';
                    }

                    $rows[] = $row;
                }

                if (! $hasEnteredData) {
                    throw ValidationException::withMessages([
                        'custom_values' => 'Isi minimal satu data pada tabel sebelum mengirim.',
                    ]);
                }

                $tableData = [
                    'input_mode' => 'grid',
                    'period' => $task->collectionPeriod->name,
                    'columns' => $tableColumns,
                    'rows' => $rows,
                ];
                $tableData['visualization'] = $this->visualizationSettings($validated, $tableColumns, $rows);

                return $tableData;
            }

            if ($editableRecommendationRows) {
                $regionColumnIndex = collect($tableColumns)->search(
                    fn (string $column): bool => in_array(mb_strtolower(trim($column)), ['daerah', 'wilayah'], true),
                );
                $mappedRegions = [];

                foreach ($validated['custom_values'] as $rowIndex => $submittedRow) {
                    $row = array_map(
                        static fn (mixed $value): ?string => trim((string) $value) === '' ? null : trim((string) $value),
                        array_values($submittedRow),
                    );

                    if (collect($row)->contains(fn (?string $value): bool => $value !== null)) {
                        if ($regionColumnIndex === false) {
                            $region = $validated['region_mapping'][$rowIndex] ?? null;

                            if (! in_array($region, $regions, true)) {
                                throw ValidationException::withMessages([
                                    'region_mapping' => 'Petakan setiap baris data ke wilayah yang tersedia sebelum mengirim.',
                                ]);
                            }

                            $mappedRegions[] = $region;
                        }

                        $hasEnteredData = true;
                        $rows[] = $row;
                    }
                }

                if (! $hasEnteredData) {
                    throw ValidationException::withMessages([
                        'custom_values' => 'Isi minimal satu data pada tabel sebelum mengirim.',
                    ]);
                }

                $tableData = [
                    'input_mode' => 'grid',
                    'period' => $task->collectionPeriod->name,
                    'columns' => $tableColumns,
                    'rows' => $rows,
                ];
                if ($regionColumnIndex === false) {
                    $tableData['region_mapping'] = $mappedRegions;
                }
                $tableData['visualization'] = $this->visualizationSettings($validated, $tableColumns, $rows);

                return $tableData;
            }

            foreach ($regions as $rowIndex => $region) {
                $submittedRow = $validated['custom_values'][$rowIndex];
                $row = [];

                foreach ($tableColumns as $columnIndex => $column) {
                    if (in_array(mb_strtolower($column), ['daerah', 'wilayah'], true)) {
                        $row[] = $region;

                        continue;
                    }

                    $value = trim($submittedRow[$columnIndex] ?? '');
                    $row[] = $value === '' ? null : $value;
                    $hasEnteredData = $hasEnteredData || $value !== '';
                }

                $rows[] = $row;
            }

            if (! $hasEnteredData) {
                throw ValidationException::withMessages([
                    'custom_values' => 'Isi minimal satu data pada tabel sebelum mengirim.',
                ]);
            }

            return [
                'input_mode' => 'grid',
                'period' => $task->collectionPeriod->name,
                'columns' => $tableColumns,
                'rows' => $rows,
            ];
        }

        if ($validated['input_mode'] === 'template') {
            return $this->fromImportedRows(
                $validated['import_rows'],
                $validated['region_mapping'],
                $regions,
                $task->collectionPeriod->name,
                $dataMaster->column_format,
                $validated['chart_type'],
            );
        }

        $submittedValues = $validated['values'] ?? [];
        $allowedIndexes = array_map('strval', array_keys($regions));
        if (array_diff(array_map('strval', array_keys($submittedValues)), $allowedIndexes) !== []) {
            throw ValidationException::withMessages(['values' => 'Baris nilai tidak sesuai dengan wilayah yang tersedia.']);
        }

        $values = [];
        foreach ($regions as $index => $region) {
            $value = $submittedValues[$index] ?? null;
            $values[] = ['region' => $region, 'value' => $value];
        }

        if (! collect($values)->contains(fn (array $row): bool => $row['value'] !== null && $row['value'] !== '')) {
            throw ValidationException::withMessages(['values' => 'Isi minimal satu nilai indikator sebelum mengirim data.']);
        }

        return [
            'input_mode' => 'grid',
            'chart_type' => $validated['chart_type'],
            'period' => $task->collectionPeriod->name,
            'dimension' => $dataMaster->column_format,
            'values' => $values,
        ];
    }

    private function fromImportedRows(
        array $importRows,
        array $regionMapping,
        array $regions,
        string $period,
        ?string $dimension,
        string $chartType,
    ): array {
        $mappedValues = [];

        foreach ($importRows as $index => $row) {
            $region = $regionMapping[$index] ?? null;

            if ($region === null || $region === '') {
                continue;
            }

            $sourceName = $this->normalizeRegionName($row['region'] ?? '');
            $targetName = $this->normalizeRegionName($region);
            $sourceCode = preg_replace('/\s+/', '', $row['code'] ?? '');
            $codeRegion = $sourceCode === ''
                ? null
                : array_search($sourceCode, SultengRegions::KEMENDAGRI_CODES, true);
            $invalidCode = $sourceCode !== '' && $codeRegion === false;
            $nameSimilarity = $sourceName === '' || $targetName === ''
                ? 0
                : 1 - levenshtein($sourceName, $targetName) / max(strlen($sourceName), strlen($targetName));

            if ($invalidCode
                || ($codeRegion !== null && $codeRegion !== $region)
                || ($nameSimilarity < 0.55 && $codeRegion !== $region)) {
                throw ValidationException::withMessages([
                    'region_mapping' => 'Nama atau kode wilayah pada baris '.($index + 1).' tidak cukup cocok. Perbaiki data sumber sebelum mengirim.',
                ]);
            }

            if (array_key_exists($region, $mappedValues)) {
                throw ValidationException::withMessages([
                    'region_mapping' => "Wilayah {$region} dipetakan lebih dari satu kali.",
                ]);
            }

            $mappedValues[$region] = $row['value'] === '' ? null : $row['value'];
        }

        if (array_diff($regions, array_keys($mappedValues)) !== []) {
            throw ValidationException::withMessages([
                'region_mapping' => 'Petakan setiap wilayah tugas tepat satu kali sebelum melanjutkan.',
            ]);
        }

        $values = [];
        foreach ($regions as $region) {
            $values[] = ['region' => $region, 'value' => $mappedValues[$region]];
        }

        if (! collect($values)->contains(fn (array $row): bool => $row['value'] !== null && $row['value'] !== '')) {
            throw ValidationException::withMessages([
                'import_rows' => 'Isi minimal satu angka pada file Excel sebelum mengirim data.',
            ]);
        }

        return [
            'input_mode' => 'template',
            'chart_type' => $chartType,
            'period' => $period,
            'dimension' => $dimension,
            'values' => $values,
        ];
    }

    private function visualizationSettings(array $validated, array $tableColumns, array $rows): array
    {
        $visualization = $validated['visualization'];
        $valueColumn = (int) $visualization['value_column'];
        $labelColumn = (string) $visualization['label_column'];

        if ($labelColumn !== 'region' && $labelColumn === (string) $valueColumn) {
            throw ValidationException::withMessages([
                'visualization.label_column' => 'Kolom label grafik harus berbeda dari kolom angka.',
            ]);
        }

        $hasNumericValues = collect($rows)->contains(function (array $row) use ($valueColumn): bool {
            return $this->parseChartNumber($row[$valueColumn] ?? null) !== null;
        });

        if (! $hasNumericValues) {
            throw ValidationException::withMessages([
                'visualization.value_column' => 'Kolom angka yang dipilih belum memiliki nilai numerik untuk grafik.',
            ]);
        }

        return [
            'chart_type' => $visualization['chart_type'],
            'label_column' => $labelColumn,
            'value_column' => $valueColumn,
        ];
    }

    private function parseChartNumber(mixed $value): ?float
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
        } elseif (preg_match('/^-?\d{1,3}(?:\.\d{3})+$/', $raw) === 1) {
            $normalized = str_replace('.', '', $raw);
        } else {
            $normalized = $raw;
        }

        return is_numeric($normalized) ? (float) $normalized : null;
    }

    private function normalizeRegionName(string $name): string
    {
        $name = Str::ascii(mb_strtolower(trim($name)));
        $name = preg_replace('/^(kabupaten|kab\.?|kota)\s*/u', '', $name);

        return preg_replace('/[^a-z0-9]/', '', $name);
    }
}
