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

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Get users belonging to this organization.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Get researcher profiles affiliated with this organization.
     */
    public function researchers(): HasMany
    {
        return $this->hasMany(ResearcherProfile::class);
    }

    /**
     * Get WKPs where this organization is the developer.
     */
    public function wkpsDeveloped(): HasMany
    {
        return $this->hasMany(Wkp::class, 'developer_id');
    }

    /**
     * Get WKPs where this organization is the operator.
     */
    public function wkpsOperated(): HasMany
    {
        return $this->hasMany(Wkp::class, 'operator_id');
    }
}

