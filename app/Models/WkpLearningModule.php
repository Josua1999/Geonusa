<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WkpLearningModule extends Model
{
    use HasFactory;

    protected $table = 'wkp_learning_modules';

    protected $fillable = [
        'wkp_id',
        'level',
        'title',
        'topic',
        'simple_explanation',
        'deep_explanation',
        'territory_context',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
        ];
    }

    public function wkp(): BelongsTo
    {
        return $this->belongsTo(Wkp::class);
    }
}
