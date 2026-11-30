<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BlockchainAnchor extends Model
{
    /** Persetujuan admin (tombol "Lanjut"): hash isi data semua jenis hak akses dicatat, termasuk data privat. */
    public const ACTION_APPROVED = 'approved';

    public const ACTION_PUBLISHED = 'published';

    public const ACTION_UNPUBLISHED = 'unpublished';

    /** SHA-256 berkas CSV unduhan dataset. */
    public const ACTION_FILE_PUBLISHED = 'file_published';

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'statistical_submission_id',
        'action',
        'data_hash',
        'status',
        'tx_hash',
        'block_number',
        'error',
        'anchored_at',
        'archive_status',
        'archive_parts',
        'archive_bytes',
        'archive_from_block',
        'archive_to_block',
        'archive_error',
    ];

    protected function casts(): array
    {
        return [
            'block_number' => 'integer',
            'archive_parts' => 'integer',
            'archive_bytes' => 'integer',
            'archive_from_block' => 'integer',
            'archive_to_block' => 'integer',
            'anchored_at' => 'datetime',
        ];
    }

    public function submission(): BelongsTo
    {
        return $this->belongsTo(StatisticalSubmission::class, 'statistical_submission_id');
    }

    /** Lokasi sementara payload gzip sebelum terkirim ke blockchain. */
    public function archivePayloadPath(): string
    {
        return 'blockchain/archive/'.$this->id.'.csv.gz';
    }

    /**
     * Nama aksi di smart contract. Kontrak yang sudah dideploy hanya mengenal published/unpublished/file_published,
     * jadi persetujuan dicatat dengan aksi on-chain "published" (yang dicatat hanya hash, bukan isi data);
     * pembedanya tetap tersimpan di kolom action database.
     */
    public function onChainAction(): string
    {
        return $this->action === self::ACTION_APPROVED ? self::ACTION_PUBLISHED : $this->action;
    }

    public function isArchived(): bool
    {
        return $this->archive_status === self::STATUS_CONFIRMED;
    }

    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }
}
