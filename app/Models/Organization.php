<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Organization extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'type',
        'description',
        'website',
        'logo_path',
        'contact_email',
        'contact_phone',
        'address',
    ];

    /**
     * Get users belonging to this organization.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}

