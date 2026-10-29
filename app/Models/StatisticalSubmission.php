<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatisticalSubmission extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REVISION = 'revision';

    public const STATUS_LABELS = [
        self::STATUS_PENDING => 'Menunggu tinjauan',
        self::STATUS_APPROVED => 'Selesai',
        self::STATUS_REVISION => 'Perlu revisi',
    ];

    protected $fillable = [
        'collection_task_id',
        'submitted_by',
        'status',
        'revision_count',
        'review_note',
        'revision_notes',
        'reviewed_by',
        'reviewed_at',
        'published_at',
        'is_late',
        'table_data',
        'metadata',
        'file_path',
        'original_filename',
        'submitted_at',
        'admin_opened_at',
    ];

    protected function casts(): array
    {
        return [
            'table_data' => 'array',
            'metadata' => 'array',
            'revision_notes' => 'array',
            'revision_count' => 'integer',
            'is_late' => 'boolean',
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
            'submitted_at' => 'datetime',
            'admin_opened_at' => 'datetime',
        ];
    }

    public function collectionTask(): BelongsTo
    {
        return $this->belongsTo(CollectionTask::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function isPendingReview(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function needsRevision(): bool
    {
        return $this->status === self::STATUS_REVISION;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }
}
