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
        'amdal_document',
        'proper_rating',
        'environmental_baseline',
        'water_management',
        'air_quality_monitoring',
        'noise_monitoring',
        'waste_management',
        'geothermal_fluid_management',
        'biodiversity_conservation',
        'land_rehabilitation',
        'land_use_and_zoning',
        'monitoring_findings',
        'mitigation_programs',
        'public_monitoring_access',
        'public_grievance_followup',
        'monitoring_year',
        'source',
        'verification_status',
        'source_url',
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
