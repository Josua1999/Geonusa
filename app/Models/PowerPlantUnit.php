<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PowerPlantUnit extends Model
{
    use HasFactory;

    protected $fillable = [
        'power_plant_id', 'name', 'unit_number', 'capacity_mw',
        'type', 'status', 'commercial_operation_date',
    ];

    protected function casts(): array
    {
        return [
            'capacity_mw' => 'decimal:2',
            'commercial_operation_date' => 'date',
        ];
    }

    public function powerPlant(): BelongsTo
    {
        return $this->belongsTo(PowerPlant::class);
    }
}

