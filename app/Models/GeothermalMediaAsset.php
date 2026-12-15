<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeothermalMediaAsset extends Model
{
    use HasFactory;

    public const TYPE_WKP = 'wkp';

    public const TYPE_POWER_PLANT = 'power_plant';

    protected $fillable = [
        'slug',
        'entity_type',
        'entity_id',
        'image_url',
        'storage_path',
        'caption',
        'source',
        'plant_name',
        'capacity_mw',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'capacity_mw' => 'decimal:2',
        ];
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
