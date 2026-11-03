<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Developer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'type',
        'description',
        'website',
        'logo_path',
        'parent_company',
        'established_year',
    ];

    /**
     * Get WKPs associated with this developer.
     */
    public function wkps(): HasMany
    {
        return $this->hasMany(Wkp::class);
    }

    /**
     * Get power plants operated by this developer.
     */
    public function powerPlants(): HasMany
    {
        return $this->hasMany(PowerPlant::class);
    }
}

