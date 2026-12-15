<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WkpTimelineEvent extends Model
{
    use HasFactory;

    protected $table = 'wkp_timeline_events';

    protected $fillable = [
        'wkp_id',
        'event_year',
        'event_date',
        'date_display',
        'title',
        'description',
        'phase',
        'event_status',
        'capacity_mw',
        'photo_url',
        'source_name',
        'source_url',
        'document_slug',
        'verification_status',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'event_year' => 'integer',
            'event_date' => 'date',
            'capacity_mw' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function wkp(): BelongsTo
    {
        return $this->belongsTo(Wkp::class);
    }
}
