<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class GeothermalProject extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'wkp_id', 'name', 'slug', 'type', 'status', 'capacity_mw', 'target_cod_year',
        'info_year', 'project_stage', 'location', 'start_date', 'end_date',
        'budget_usd', 'description', 'data_source_id', 'source_url', 'verification_status',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'capacity_mw' => 'decimal:2',
            'target_cod_year' => 'integer',
            'info_year' => 'integer',
            'budget_usd' => 'decimal:2',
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
}
