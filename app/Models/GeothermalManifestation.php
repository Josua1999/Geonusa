<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class GeothermalManifestation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'wkp_id', 'field_id', 'name', 'type', 'latitude', 'longitude',
        'geometry', 'temperature_c', 'ph', 'flow_rate_lps',
        'description', 'data_source_id',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'temperature_c' => 'decimal:2',
            'ph' => 'decimal:2',
            'flow_rate_lps' => 'decimal:2',
        ];
    }

    public function wkp(): BelongsTo
    {
        return $this->belongsTo(Wkp::class);
    }

    public function field(): BelongsTo
    {
        return $this->belongsTo(GeothermalField::class, 'field_id');
    }

    public function dataSource(): BelongsTo
    {
        return $this->belongsTo(DataSource::class);
    }
}

