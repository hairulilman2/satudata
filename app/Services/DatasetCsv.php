<?php

namespace App\Services;

class DatasetCsv
{
    /**
     * Isi berkas CSV unduhan (UTF-8 dengan BOM, pemisah ";"). Dipakai oleh endpoint unduh
     * dan oleh pencatatan blockchain, sehingga hash yang tercatat sama dengan berkas yang diunduh.
     *
     * @param  array<string, mixed>  $indicator  hasil DatasetCatalog::indicators()
     */
    public function render(array $indicator): string
    {
        $output = fopen('php://temp', 'r+b');

        if ($output === false) {
            abort(500, 'Berkas CSV gagal dibuat.');
        }

        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, array_map(
            fn (string $column): ?string => $this->csvText($column),
            $indicator['table_columns'],
        ), ';');

        foreach ($indicator['table_rows'] as $row) {
            fputcsv($output, array_map(
                fn (mixed $value): ?string => $this->csvText(
                    is_scalar($value) ? (string) $value : '—',
                ),
                $row,
            ), ';');
        }

        rewind($output);
        $csv = (string) stream_get_contents($output);
        fclose($output);

        return $csv;
    }

    /**
     * @param  array<string, mixed>  $indicator
     */
    public function hash(array $indicator): string
    {
        return hash('sha256', $this->render($indicator));
    }

    private function csvText(?string $value): ?string
    {
        return $value !== null && preg_match('/^[\s]*[=+\-@]/u', $value)
            ? "'".$value
            : $value;
    }
}
