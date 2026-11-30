<?php

namespace App\Jobs;

use App\Services\Warehouse\WarehouseLoader;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Throwable;

/**
 * Memuat ulang data warehouse setelah admin menyetujui, merevisi, atau mengubah publikasi data.
 * Kegagalan ETL tidak boleh menggagalkan alur review, jadi error hanya dilaporkan.
 */
class LoadWarehouse implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    /** @return list<object> */
    public function middleware(): array
    {
        return [(new WithoutOverlapping('warehouse-load'))->releaseAfter(15)->expireAfter(300)];
    }

    public function handle(WarehouseLoader $loader): void
    {
        try {
            $loader->run('persetujuan');
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
