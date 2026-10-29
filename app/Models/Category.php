<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
    ];

    // Optionally: relationship to datasets if needed in future
    public function datasets()
    {
        return $this->hasMany(Dataset::class, 'category', 'name');
    }
}
