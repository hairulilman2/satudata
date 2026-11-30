<?php

namespace App\Console\Commands;

use App\Models\BlockchainAnchor;
use App\Services\Blockchain\ArchivedFileRecovery;
use App\Services\DatasetCatalog;
use App\Services\DatasetCsv;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Throwable;

class RecoverArchivedDataset extends Command
{
    protected $signature = 'blockchain:recover {dataMaster : ID dataset (data induk)} {--output= : Lokasi berkas CSV hasil pemulihan}';

    protected $description = 'Ambil salinan CSV dataset yang diarsipkan di blockchain, verifikasi hash-nya, dan bandingkan dengan data di server';

    public function handle(ArchivedFileRecovery $recovery, DatasetCatalog $catalog, DatasetCsv $csv): int
    {
        $dataMasterId = (int) $this->argument('dataMaster');

        $anchor = BlockchainAnchor::query()
            ->where('action', BlockchainAnchor::ACTION_FILE_PUBLISHED)
            ->where('archive_status', BlockchainAnchor::STATUS_CONFIRMED)
            ->whereHas('submission.collectionTask.collectionPeriod', fn ($query) => $query->where('data_master_id', $dataMasterId))
            ->latest('id')
            ->first();

        if ($anchor === null) {
            $this->components->error('Belum ada arsip data di blockchain untuk dataset ini.');

            return self::FAILURE;
        }

        try {
            $content = $recovery->recover($anchor);
        } catch (Throwable $exception) {
            $this->components->error($exception->getMessage());

            return self::FAILURE;
        }

        $output = $this->option('output') ?: storage_path('app/recovered/dataset-'.$dataMasterId.'.csv');
        File::ensureDirectoryExists(dirname($output));
        File::put($output, $content);

        $indicator = $catalog->indicators(null, $dataMasterId)->first();
        $current = $indicator === null ? null : $csv->hash($indicator);

        $this->components->info('Salinan dari blockchain disimpan di: '.$output);
        $this->line('SHA-256 salinan   : '.$anchor->data_hash.' (cocok dengan hash yang tercatat)');
        $this->line('Tx terakhir arsip : blok '.$anchor->archive_from_block.' - '.$anchor->archive_to_block);

        if ($current === null) {
            $this->components->warn('Dataset tidak sedang terbit di server, jadi tidak ada data untuk dibandingkan.');
        } elseif (hash_equals($anchor->data_hash, $current)) {
            $this->components->info('Data di server SAMA dengan salinan di blockchain.');
        } else {
            $this->components->warn('Data di server BERBEDA dari salinan di blockchain (bisa karena dataset diperbarui sesudahnya atau diubah tanpa izin).');
        }

        return self::SUCCESS;
    }
}
