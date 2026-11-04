<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExpeditionStop extends Model
{
    use HasFactory;

    protected $fillable = [
        'expedition_id',
        'name',
        'order_num',
        'latitude',
        'longitude',
        'observation_date',
        'manifestation_type',
        'temperature_c',
        'ph',
        'observation_notes',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'temperature_c' => 'decimal:2',
            'ph' => 'decimal:2',
            'observation_date' => 'date',
            'order_num' => 'integer',
        ];
    }

    public function expedition(): BelongsTo
    {
        return $this->belongsTo(Expedition::class);
    }
}

