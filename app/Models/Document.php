<?php

namespace App\Models;

use App\Enums\AccessLevel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Document extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name', 'slug', 'type', 'description', 'wkp_id', 'file_path',
        'file_size_bytes', 'mime_type', 'access_level', 'data_source_id',
    ];

    protected function casts(): array
    {
        return [
            'access_level' => AccessLevel::class,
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

