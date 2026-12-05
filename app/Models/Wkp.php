<?php

namespace App\Models;

use App\Enums\DevelopmentStatus;
use App\Enums\VerificationStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * WKP — Wilayah Kerja Panas Bumi (Geothermal Working Area).
 *
 * This is the primary entity in the GEONUSA platform.
 * Each WKP represents a designated geothermal concession area in Indonesia.
 */
class Wkp extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'wkp';

    protected $fillable = [
        'name',
        'slug',
        'code',
        'province',
        'regency',
        'island',
        'latitude',
        'longitude',
        'geometry',
        'area_km2',
        'development_status',
        'project_phase',
        'developer_id',
        'operator_id',
        'elevation_m',
        'reservoir_type',
        'estimated_potential_mwe',
        'proven_potential_mwe',
        'description',
        'data_source_id',
        'source_url',
        'source_date',
        'verification_status',
        'verified_by',
        'verified_at',
        'published',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'development_status' => DevelopmentStatus::class,
            'verification_status' => VerificationStatus::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'area_km2' => 'decimal:4',
            'estimated_potential_mwe' => 'decimal:2',
            'proven_potential_mwe' => 'decimal:2',
            'source_date' => 'date',
            'verified_at' => 'datetime',
            'published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    // ─── Relationships ──────────────────────────────────────

    public function developer(): BelongsTo
    {
        return $this->belongsTo(Developer::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }

    public function dataSource(): BelongsTo
    {
        return $this->belongsTo(DataSource::class);
    }

    public function verifiedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function fields(): HasMany
    {
        return $this->hasMany(GeothermalField::class, 'wkp_id');
    }

    public function wells(): HasMany
    {
        return $this->hasMany(GeothermalWell::class, 'wkp_id');
    }

    public function powerPlants(): HasMany
    {
        return $this->hasMany(PowerPlant::class, 'wkp_id');
    }

    public function manifestations(): HasMany
    {
        return $this->hasMany(GeothermalManifestation::class, 'wkp_id');
    }

    public function infrastructure(): HasMany
    {
        return $this->hasMany(Infrastructure::class, 'wkp_id');
    }

    public function infrastructures(): HasMany
    {
        return $this->hasMany(Infrastructure::class, 'wkp_id');
    }

    public function projects(): HasMany
    {
        return $this->hasMany(GeothermalProject::class, 'wkp_id');
    }

    public function research(): HasMany
    {
        return $this->hasMany(ResearchPublication::class, 'wkp_id');
    }

    public function researchPublications(): HasMany
    {
        return $this->hasMany(ResearchPublication::class, 'wkp_id');
    }

    public function datasets(): HasMany
    {
        return $this->hasMany(Dataset::class, 'wkp_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'wkp_id');
    }

    public function csrPrograms(): HasMany
    {
        return $this->hasMany(CsrProgram::class, 'wkp_id');
    }

    public function communityProfile(): HasOne
    {
        return $this->hasOne(CommunityProfile::class, 'wkp_id');
    }

    public function environmentalRecords(): HasMany
    {
        return $this->hasMany(EnvironmentalRecord::class, 'wkp_id');
    }

    public function learningModules(): HasMany
    {
        return $this->hasMany(WkpLearningModule::class, 'wkp_id')->orderBy('level');
    }

    // ─── Scopes ─────────────────────────────────────────────

    /**
     * Scope to only published WKPs.
     */
    public function scopePublished($query)
    {
        return $query->where('published', true);
    }

    /**
     * Scope to filter by province.
     */
    public function scopeInProvince($query, string $province)
    {
        return $query->where('province', $province);
    }

    /**
     * Scope to filter by development status.
     */
    public function scopeWithStatus($query, DevelopmentStatus $status)
    {
        return $query->where('development_status', $status);
    }

    /**
     * Scope to filter by island.
     */
    public function scopeOnIsland($query, string $island)
    {
        return $query->where('island', $island);
    }

    // ─── Helpers ────────────────────────────────────────────

    /**
     * Get the route key name for URL slugs.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Get decoded GeoJSON geometry.
     */
    public function getDecodedGeometry(): ?array
    {
        if (! $this->geometry) {
            return null;
        }

        $decoded = json_decode($this->geometry, true);

        return is_array($decoded) ? $decoded : null;
    }

    /**
     * Check if the WKP has valid geometry data.
     */
    public function hasGeometry(): bool
    {
        return $this->geometry !== null && $this->getDecodedGeometry() !== null;
    }

    /**
     * Get data completeness as a percentage.
     */
    public function getDataCompleteness(): int
    {
        $fields = [
            'name', 'province', 'latitude', 'longitude', 'geometry',
            'development_status', 'developer_id', 'description',
            'estimated_potential_mwe', 'data_source_id',
        ];

        $filled = collect($fields)->filter(fn ($field) => ! empty($this->$field))->count();

        return (int) round(($filled / count($fields)) * 100);
    }
}
