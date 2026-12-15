<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunityProfile extends Model
{
    use HasFactory;

    protected $table = 'community_profiles';

    protected $fillable = [
        'wkp_id',
        'nearby_villages',
        'administrative_context',
        'population_context',
        'population_stats',
        'local_economic_activities',
        'land_use_context',
        'stakeholder_relationships',
        'social_dynamics_and_issues',
        'community_engagement_mechanisms',
        'grievance_channel',
        'public_consultation_notes',
        'production_bonus_notes',
        'source',
        'verification_status',
        'source_url',
    ];

    protected function casts(): array
    {
        return [
            'nearby_villages' => 'array',
            'population_stats' => 'array',
        ];
    }

    public function wkp(): BelongsTo
    {
        return $this->belongsTo(Wkp::class);
    }
}
