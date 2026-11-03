<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PowerPlant extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'wkp_id', 'name', 'slug', 'code', 'latitude', 'longitude',
        'geometry', 'installed_capacity_mw', 'type', 'status',
        'commercial_operation_date', 'developer_id', 'operator_id',
        'description', 'data_source_id',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'installed_capacity_mw' => 'decimal:2',
            'commercial_operation_date' => 'date',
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

    public function developer(): BelongsTo
    {
        return $this->belongsTo(Developer::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function units(): HasMany
    {
        return $this->hasMany(PowerPlantUnit::class);
    }

    public function dataSource(): BelongsTo
    {
        return $this->belongsTo(DataSource::class);
    }
}

