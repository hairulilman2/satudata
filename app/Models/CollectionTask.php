<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CollectionTask extends Model
{
    use HasFactory;

    public const STATUS_ASSIGNED = 'assigned';

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_REVISION = 'revision';

    public const STATUS_LOCKED = 'locked';

    protected $fillable = [
        'collection_period_id',
        'organization_id',
        'status',
        'issued_at',
        'deadline_at',
        'extension_hours',
        'extension_granted_at',
        'extension_note',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'deadline_at' => 'datetime',
            'extension_hours' => 'integer',
            'extension_granted_at' => 'datetime',
        ];
    }

    public function collectionPeriod(): BelongsTo
    {
        return $this->belongsTo(CollectionPeriod::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function submission(): HasOne
    {
        return $this->hasOne(StatisticalSubmission::class);
    }

    public function deadline(): CarbonImmutable
    {
        if ($this->deadline_at !== null) {
            return CarbonImmutable::instance($this->deadline_at);
        }

        return CarbonImmutable::parse($this->collectionPeriod->ends_on->toDateString())->endOfDay();
    }

    public function hasPassedDeadline(): bool
    {
        return now()->greaterThan($this->deadline());
    }

    public function isLocked(): bool
    {
        if ($this->status === self::STATUS_LOCKED) {
            return true;
        }

        return in_array($this->status, [self::STATUS_ASSIGNED, self::STATUS_REVISION], true)
            && $this->hasPassedDeadline();
    }

    public function needsRevision(): bool
    {
        return $this->status === self::STATUS_REVISION;
    }

    public function hasExtension(): bool
    {
        return $this->extension_hours !== null;
    }
}
