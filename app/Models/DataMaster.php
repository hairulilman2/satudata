<?php

namespace App\Models;

use App\Support\PortalAccess;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DataMaster extends Model
{
    use HasFactory;

    public const METADATA_KEYS = ['producer', 'unit'];

    public const SUBMISSION_REQUIRED_METADATA = ['definition', 'coverage', 'frequency', 'data_year', 'source'];

    protected $fillable = [
        'code',
        'name',
        'category_id',
        'organization_id',
        'type',
        'access_level',
        'required_metadata',
        'default_region',
        'column_format',
        'table_columns',
        'recommendation_request_id',
    ];

    protected function casts(): array
    {
        return [
            'required_metadata' => 'array',
            'table_columns' => 'array',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    public function recommendationRequest(): BelongsTo
    {
        return $this->belongsTo(RecommendationRequest::class);
    }

    public function assignedOrganizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'data_master_organization', 'data_master_id', 'organization_id');
    }

    public function collectionPeriods(): HasMany
    {
        return $this->hasMany(CollectionPeriod::class);
    }

    public function scopeVisibleTo(Builder $query, ?User $user): Builder
    {
        if (! PortalAccess::allowsUser($user)) {
            return $query->where('access_level', 'public');
        }

        if ($user->role === 'admin') {
            return $query->whereIn('access_level', ['public', 'shared', 'excluded']);
        }

        return $query->where(function (Builder $query) use ($user): void {
            $query->where('access_level', 'public')
                ->orWhere(function (Builder $query) use ($user): void {
                    $query->where('access_level', 'shared')
                        ->where(function (Builder $query) use ($user): void {
                            $query->whereDoesntHave('assignedOrganizations');

                            if ($user->role === 'operator' && $user->organization_id !== null) {
                                $query->orWhereHas('assignedOrganizations', fn (Builder $organizationQuery) => $organizationQuery
                                    ->whereKey($user->organization_id));
                            }
                        });
                });

            if ($user->role === 'operator' && $user->organization_id !== null) {
                $query->orWhere(fn (Builder $query) => $query
                    ->where('access_level', 'excluded')
                    ->where('organization_id', $user->organization_id));
            }
        });
    }
}
