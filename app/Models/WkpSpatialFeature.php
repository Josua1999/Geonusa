<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WkpSpatialFeature extends Model
{
    use HasFactory;

    protected $table = 'wkp_spatial_features';

    protected $fillable = [
        'wkp_id',
        'layer_key',
        'name',
        'feature_type',
        'geometry',
        'properties',
        'source_name',
        'verification_status',
    ];

    protected function casts(): array
    {
        return [
            'properties' => 'array',
        ];
    }

    public function wkp(): BelongsTo
    {
        return $this->belongsTo(Wkp::class);
    }
}
