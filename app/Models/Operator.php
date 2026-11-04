<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Operator extends Model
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
    ];

    /**
     * Get WKPs operated by this operator.
     */
    public function wkps(): HasMany
    {
        return $this->hasMany(Wkp::class);
    }

    public function wkpsOperated(): HasMany
    {
        return $this->hasMany(Wkp::class);
    }

    /**
     * Get power plants operated by this operator.
     */
    public function powerPlants(): HasMany
    {
        return $this->hasMany(PowerPlant::class);
    }
}

