<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnvironmentalRecord extends Model
{
    use HasFactory;

    protected $table = 'environmental_records';

    protected $fillable = [
        'wkp_id',
        'environmental_baseline',
        'water_management',
        'biodiversity_conservation',
        'land_use_and_zoning',
        'monitoring_findings',
        'mitigation_programs',
        'monitoring_year',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'monitoring_year' => 'integer',
        ];
    }

    public function wkp(): BelongsTo
    {
        return $this->belongsTo(Wkp::class);
    }
}
