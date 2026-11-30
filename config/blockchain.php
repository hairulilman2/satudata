<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Pencatatan Blockchain (hash anchoring)
    |--------------------------------------------------------------------------
    |
    | Saat admin menyetujui data statistik (tombol "Lanjut"), hash SHA-256 dari data tersebut
    | dicatat ke smart contract DatasetRegistry lewat service Node di folder
    | blockchain/. SEMUA data yang disetujui dicatat, apa pun hak aksesnya; yang masuk ke chain
    | hanya hash. Arsip isi data (CSV) hanya untuk data publik yang dipublikasikan.
    |
    | Environment: BLOCKCHAIN_ENABLED, BLOCKCHAIN_SERVICE_URL, BLOCKCHAIN_SERVICE_TOKEN,
    | BLOCKCHAIN_NETWORK, BLOCKCHAIN_EXPLORER_TX_URL (contoh: https://host/tx/{hash}).
    |
    */

    'enabled' => (bool) env('BLOCKCHAIN_ENABLED', false),

    'service_url' => rtrim((string) env('BLOCKCHAIN_SERVICE_URL', 'http://127.0.0.1:4010'), '/'),

    'service_token' => env('BLOCKCHAIN_SERVICE_TOKEN'),

    'network' => env('BLOCKCHAIN_NETWORK', 'Satu Data Sulteng PoA'),

    /*
    | Arsip isi data: selain hash, berkas CSV (gzip) dikirim ke blockchain per potongan agar versi asli
    | dapat dipulihkan. Data di chain publik bersifat PERMANEN dan terbuka; hanya dataset berakses
    | "public" yang diarsipkan isinya. Berkas yang lebih besar dari archive_max_bytes hanya dicatat hash-nya.
    */
    'archive_enabled' => (bool) env('BLOCKCHAIN_ARCHIVE_ENABLED', true),

    'archive_max_bytes' => (int) env('BLOCKCHAIN_ARCHIVE_MAX_BYTES', 262144),

    'archive_chunk_bytes' => (int) env('BLOCKCHAIN_ARCHIVE_CHUNK_BYTES', 32768),

    'explorer_tx_url' => env('BLOCKCHAIN_EXPLORER_TX_URL'),

];
