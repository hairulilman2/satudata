<?php

namespace App\Console\Commands;

use App\Services\Warehouse\WarehouseLoader;
use Illuminate\Console\Command;
use Throwable;

class LoadWarehouse extends Command
{
    protected $signature = 'dw:load
        {--fresh : Kosongkan tabel fakta dan baris tertolak lebih dulu, lalu muat ulang}
        {--trigger=manual : Label pemicu yang dicatat di dw_etl_runs}';

    protected $description = 'ETL data warehouse: muat dimensi dan fakta (nilai indikator & pengumpulan data) dari database operasional';

    public function handle(WarehouseLoader $loader): int
    {
        try {
            $result = $loader->run((string) $this->option('trigger'), (bool) $this->option('fresh'));
        } catch (Throwable $exception) {
            $this->components->error('ETL gagal: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->components->info("ETL #{$result['run_id']} selesai.");
        $this->table(['Submission diproses', 'Baris fakta dimuat', 'Baris ditolak'], [[
            $result['extracted'], $result['loaded'], $result['rejected'],
        ]]);

        if ($result['rejected'] > 0) {
            $this->components->warn('Lihat tabel dw_rejected_rows (kolom etl_run_id = '.$result['run_id'].') untuk alasan penolakan.');
        }

        return self::SUCCESS;
    }
}
