<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class AcademyModule extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'category',
        'summary',
        'content',
        'level',
        'estimated_minutes',
        'order_num',
        'wkp_id',
        'dataset_id',
        'research_publication_id',
        'published',
    ];

    protected function casts(): array
    {
        return [
            'published' => 'boolean',
            'estimated_minutes' => 'integer',
            'order_num' => 'integer',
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

    public function dataset(): BelongsTo
    {
        return $this->belongsTo(Dataset::class);
    }

    public function researchPublication(): BelongsTo
    {
        return $this->belongsTo(ResearchPublication::class);
    }
}

