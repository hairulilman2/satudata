<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Organization extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'alias',
        'description',
        'logo',
        'website',
        'organization_category',
        'organization_type',
        'head_name',
        'address',
        'organization_email',
        'phone',
    ];

    public function setNameAttribute($value): void
    {
        $this->attributes['name'] = $value !== null ? strtoupper(trim($value)) : null;
    }

    public function setAliasAttribute($value): void
    {
        $this->attributes['alias'] = $value !== null ? strtoupper(trim($value)) : null;
    }

    public function isDiskominfo(): bool
    {
        $alias = mb_strtolower(trim((string) $this->alias));
        $name = mb_strtolower(trim((string) $this->name));

        return in_array($alias, ['diskominfo', 'dinas kominfo'], true)
            || str_contains($name, 'diskominfo')
            || (str_contains($name, 'komunikasi') && str_contains($name, 'informatika'));
    }

    /**
     * Organization memiliki banyak Dataset
     */
    public function datasets()
    {
        return $this->hasMany(Dataset::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function profilePhotoPath(): ?string
    {
        return $this->users
            ->first(fn (User $user): bool => filled($user->profile_photo_path))
            ?->profile_photo_path;
    }

    public function collectionTasks(): HasMany
    {
        return $this->hasMany(CollectionTask::class);
    }

    public function assignedDataMasters(): BelongsToMany
    {
        return $this->belongsToMany(DataMaster::class, 'data_master_organization', 'organization_id', 'data_master_id');
    }
}
