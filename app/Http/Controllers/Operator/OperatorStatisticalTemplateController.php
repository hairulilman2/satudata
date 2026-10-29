<?php

namespace App\Http\Controllers\Operator;

use App\Support\SultengRegions;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OperatorStatisticalTemplateController extends OperatorDataStatisticsTaskController
{
    public function show(Request $request, int $task): StreamedResponse
    {
        $collectionTask = $this->taskForOperator($request, $task);
        $dataMaster = $collectionTask->collectionPeriod->dataMaster;
        abort_unless($dataMaster->type === 'indicator_table', 404);

        $format = strtolower((string) $request->query('format', 'csv'));
        $isExcel = in_array($format, ['excel', 'xlsx', 'xls'], true);

        $regions = $this->regionsFor($collectionTask);
        $currentYear = $collectionTask->collectionPeriod->starts_on->format('Y');

        if ($dataMaster->recommendation_request_id !== null && ! empty($dataMaster->table_columns)) {
            $columns = $dataMaster->table_columns;
            $regionColumnIndex = collect($columns)->search(
                fn (string $column): bool => in_array(mb_strtolower(trim($column)), ['daerah', 'wilayah'], true),
            );
            $templateRegions = $regionColumnIndex !== false && $dataMaster->default_region === 'Sulawesi Tengah'
                ? SultengRegions::NAMES
                : [''];

            $filename = $isExcel ? 'template-data-statistik-rekomendasi.xlsx' : 'template-data-statistik-rekomendasi.csv';
            $contentType = $isExcel ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'text/csv; charset=UTF-8';

            return response()->streamDownload(function () use ($columns, $regionColumnIndex, $templateRegions): void {
                $output = fopen('php://output', 'wb');
                if ($output === false) {
                    throw new RuntimeException('Template data statistik gagal dibuat.');
                }
                fwrite($output, "\xEF\xBB\xBF");
                fputcsv($output, $columns, ';');
                foreach ($templateRegions as $region) {
                    $row = array_fill(0, count($columns), '');
                    if ($regionColumnIndex !== false) {
                        $row[$regionColumnIndex] = $region;
                    }
                    fputcsv($output, $row, ';');
                }
                fclose($output);
            }, $filename, ['Content-Type' => $contentType]);
        }

        $filename = $isExcel ? 'template-data-statistik.xlsx' : 'template-data-statistik.csv';
        $contentType = $isExcel ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'text/csv; charset=UTF-8';

        return response()->streamDownload(function () use ($regions, $currentYear): void {
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                throw new RuntimeException('Template data statistik gagal dibuat.');
            }
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Wilayah', 'Kode Kemendagri', $currentYear], ';');
            foreach ($regions as $region) {
                fputcsv($output, [$region, SultengRegions::KEMENDAGRI_CODES[$region], ''], ';');
            }
            fclose($output);
        }, $filename, ['Content-Type' => $contentType]);
    }
}
