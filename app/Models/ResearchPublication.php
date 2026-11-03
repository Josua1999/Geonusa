<?php

namespace App\Models;

use App\Enums\AccessLevel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ResearchPublication extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title', 'slug', 'type', 'abstract', 'authors', 'journal',
        'publisher', 'doi', 'publication_date', 'keywords', 'wkp_id',
        'file_path', 'external_url', 'access_level', 'citation_count',
        'data_source_id',
    ];

    protected function casts(): array
    {
        return [
            'access_level' => AccessLevel::class,
            'authors' => 'array',
            'keywords' => 'array',
            'publication_date' => 'date',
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

