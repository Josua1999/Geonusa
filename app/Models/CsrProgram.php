<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CsrProgram extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'csr_programs';

    protected $fillable = [
        'wkp_id',
        'developer_id',
        'operator_id',
        'program_name',
        'category',
        'location_village',
        'location_regency',
        'location_province',
        'implementation_year',
        'target_beneficiaries',
        'reported_budget_idr',
        'description',
        'documented_outputs',
        'evaluated_outcomes',
        'evidence_type',
        'verification_status',
        'source',
        'source_url',
    ];

    protected function casts(): array
    {
        return [
            'implementation_year' => 'integer',
            'reported_budget_idr' => 'decimal:2',
        ];
    }

    public function wkp(): BelongsTo
    {
        return $this->belongsTo(Wkp::class);
    }

    public function developer(): BelongsTo
    {
        return $this->belongsTo(Developer::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(Operator::class);
    }
}
