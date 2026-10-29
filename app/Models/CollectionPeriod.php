<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CollectionPeriod extends Model
{
    use HasFactory;

    protected $fillable = [
        'data_master_id',
        'name',
        'starts_on',
        'ends_on',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function dataMaster(): BelongsTo
    {
        return $this->belongsTo(DataMaster::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(CollectionTask::class);
    }
}
