<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class GeothermalField extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'wkp_id', 'name', 'slug', 'code', 'latitude', 'longitude',
        'geometry', 'area_km2', 'field_type', 'status', 'description',
        'data_source_id',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'area_km2' => 'decimal:4',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function wkp(): BelongsTo
    {
        return $this->belongsTo(Wkp::class);
    }

    public function dataSource(): BelongsTo
    {
        return $this->belongsTo(DataSource::class);
    }

    public function wells(): HasMany
    {
        return $this->hasMany(GeothermalWell::class, 'field_id');
    }

    public function manifestations(): HasMany
    {
        return $this->hasMany(GeothermalManifestation::class, 'field_id');
    }

    public function infrastructure(): HasMany
    {
        return $this->hasMany(Infrastructure::class, 'field_id');
    }
}

