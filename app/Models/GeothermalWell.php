<?php

namespace App\Models;

use App\Enums\WellType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class GeothermalWell extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'wkp_id', 'field_id', 'name', 'code', 'well_type',
        'latitude', 'longitude', 'geometry', 'depth_m', 'status',
        'spud_date', 'drilled_year', 'completion_date', 'temperature_c', 'pressure_bar',
        'flow_rate_tph', 'description', 'data_source_id', 'verification_status', 'source_note',
    ];

    protected function casts(): array
    {
        return [
            'well_type' => WellType::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'depth_m' => 'decimal:2',
            'drilled_year' => 'integer',
            'temperature_c' => 'decimal:2',
            'pressure_bar' => 'decimal:2',
            'flow_rate_tph' => 'decimal:2',
            'spud_date' => 'date',
            'completion_date' => 'date',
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
