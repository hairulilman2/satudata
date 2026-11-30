<?php

namespace App\Services\Warehouse;

use App\Support\SultengRegions;

/**
 * Tahap "Transform" ETL: meratakan JSON table_data satu submission menjadi baris
 * (wilayah, periode, tahun, nilai) dan memisahkan baris yang tidak valid.
 *
 * Format yang dikenali:
 *  - grid  : {"columns": [...], "rows": [[...]]}  (kolom Wilayah/Daerah, atau region_mapping)
 *  - nilai : {"values": [{"region": "...", "value": ...}]}  (satu nilai per wilayah)
 */
final class IndicatorTableFlattener
{
    /**
     * @param  array<string, mixed>  $tableData
     * @return array{rows: list<array{wilayah: string, periode: string, tahun: int, nilai: float}>, rejects: list<array{alasan: string, data: array<string, mixed>}>}
     */
    public function flatten(array $tableData, string $fallbackPeriod, int $fallbackYear): array
    {
        if (isset($tableData['columns'], $tableData['rows']) && is_array($tableData['columns']) && is_array($tableData['rows'])) {
            return $this->fromGrid($tableData, $fallbackYear);
        }

        if (isset($tableData['values']) && is_array($tableData['values'])) {
            return $this->fromValues($tableData, $fallbackPeriod, $fallbackYear);
        }

        return [
            'rows' => [],
            'rejects' => [['alasan' => 'Format table_data tidak dikenali.', 'data' => ['keys' => array_keys($tableData)]]],
        ];
    }

    /**
     * Kosong => null, angka => float, bukan angka => false.
     * Mengenal format Indonesia (1.234,5) dan Inggris (1,234.5).
     */
    public static function toNumber(mixed $value): float|null|false
    {
        if ($value === null) {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        $text = trim(str_replace(["\u{00A0}", ' '], '', (string) $value));
        $text = rtrim($text, '%');

        if ($text === '') {
            return null;
        }

        if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $text) === 1) {
            return (float) str_replace(',', '.', str_replace('.', '', $text));
        }

        if (preg_match('/^-?\d+,\d+$/', $text) === 1) {
            return (float) str_replace(',', '.', $text);
        }

        if (preg_match('/^-?\d{1,3}(,\d{3})+(\.\d+)?$/', $text) === 1) {
            return (float) str_replace(',', '', $text);
        }

        return is_numeric($text) ? (float) $text : false;
    }

    public static function extractYear(mixed $value): ?int
    {
        if (preg_match('/(?<!\d)((?:19|20)\d{2})(?!\d)/', (string) $value, $matches) === 1) {
            return (int) $matches[1];
        }

        return null;
    }

    public static function resolveRegion(mixed $raw): ?string
    {
        $name = trim((string) $raw);

        if ($name === '') {
            return null;
        }

        if (in_array(mb_strtolower($name), ['sulawesi tengah', 'provinsi sulawesi tengah'], true)) {
            return SultengRegions::PROVINCE_NAME;
        }

        return SultengRegions::canonicalize($name);
    }

    /**
     * @param  array<string, mixed>  $tableData
     */
    private function fromGrid(array $tableData, int $fallbackYear): array
    {
        $columns = array_map(fn (mixed $column): string => trim((string) $column), array_values($tableData['columns']));
        $lower = array_map(fn (string $column): string => mb_strtolower($column), $columns);

        $regionIndex = $this->firstIndex($lower, ['wilayah', 'daerah']);
        $yearIndex = $this->firstIndex($lower, ['tahun', 'year']);

        $measureIndexes = [];
        foreach ($lower as $index => $name) {
            if ($index === $regionIndex || $index === $yearIndex) {
                continue;
            }

            if (preg_match('/^(no\.?|nomor|id|kode|code)$/u', $name) === 1) {
                continue;
            }

            $measureIndexes[] = $index;
        }

        $rows = [];
        $rejects = [];
        $seen = [];

        foreach ($tableData['rows'] as $rowIndex => $row) {
            $row = is_array($row) ? array_values($row) : [];
            $regionRaw = $regionIndex !== null
                ? ($row[$regionIndex] ?? null)
                : ($tableData['region_mapping'][$rowIndex] ?? null);
            $wilayah = self::resolveRegion($regionRaw);

            $rowYearRaw = $yearIndex !== null ? ($row[$yearIndex] ?? null) : null;
            $rowYear = $rowYearRaw !== null ? self::extractYear($rowYearRaw) : null;

            foreach ($measureIndexes as $index) {
                $number = self::toNumber($row[$index] ?? null);

                if ($number === null) {
                    continue;
                }

                $label = $columns[$index] !== '' ? $columns[$index] : 'Nilai';
                $context = ['baris' => $rowIndex + 1, 'wilayah' => $regionRaw, 'kolom' => $label, 'nilai' => $row[$index] ?? null];

                if ($wilayah === null) {
                    $rejects[] = [
                        'alasan' => trim((string) $regionRaw) === ''
                            ? 'Wilayah kosong.'
                            : 'Wilayah tidak dikenal: '.trim((string) $regionRaw),
                        'data' => $context,
                    ];

                    continue;
                }

                if ($number === false) {
                    $rejects[] = ['alasan' => "Nilai bukan angka (kolom {$label}).", 'data' => $context];

                    continue;
                }

                $periode = $rowYear !== null ? "{$rowYear} - {$label}" : $label;
                $tahun = $rowYear ?? self::extractYear($label) ?? $fallbackYear;
                $key = $wilayah.'|'.$periode;

                if (isset($seen[$key])) {
                    $rejects[] = ['alasan' => "Duplikat wilayah/periode: {$wilayah} ({$periode}).", 'data' => $context];

                    continue;
                }

                $seen[$key] = true;
                $rows[] = ['wilayah' => $wilayah, 'periode' => $periode, 'tahun' => $tahun, 'nilai' => $number];
            }

            // Baris tak berwilayah yang seluruh selnya kosong bukan error, cukup dilewati.
        }

        return ['rows' => $rows, 'rejects' => $rejects];
    }

    /**
     * @param  array<string, mixed>  $tableData
     */
    private function fromValues(array $tableData, string $fallbackPeriod, int $fallbackYear): array
    {
        $periode = trim((string) ($tableData['period'] ?? '')) !== '' ? trim((string) $tableData['period']) : $fallbackPeriod;
        $tahun = self::extractYear($periode) ?? $fallbackYear;

        $rows = [];
        $rejects = [];
        $seen = [];

        foreach ($tableData['values'] as $index => $item) {
            $regionRaw = is_array($item) ? ($item['region'] ?? null) : null;
            $number = self::toNumber(is_array($item) ? ($item['value'] ?? null) : null);

            if ($number === null) {
                continue;
            }

            $context = ['baris' => $index + 1, 'wilayah' => $regionRaw, 'nilai' => $item['value'] ?? null];
            $wilayah = self::resolveRegion($regionRaw);

            if ($wilayah === null) {
                $rejects[] = ['alasan' => 'Wilayah tidak dikenal: '.trim((string) $regionRaw), 'data' => $context];

                continue;
            }

            if ($number === false) {
                $rejects[] = ['alasan' => 'Nilai bukan angka.', 'data' => $context];

                continue;
            }

            if (isset($seen[$wilayah])) {
                $rejects[] = ['alasan' => "Duplikat wilayah: {$wilayah}.", 'data' => $context];

                continue;
            }

            $seen[$wilayah] = true;
            $rows[] = ['wilayah' => $wilayah, 'periode' => $periode, 'tahun' => $tahun, 'nilai' => $number];
        }

        return ['rows' => $rows, 'rejects' => $rejects];
    }

    /**
     * @param  list<string>  $haystack
     * @param  list<string>  $names
     */
    private function firstIndex(array $haystack, array $names): ?int
    {
        foreach ($haystack as $index => $value) {
            if (in_array($value, $names, true)) {
                return $index;
            }
        }

        return null;
    }
}
