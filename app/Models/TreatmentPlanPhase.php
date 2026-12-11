<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TreatmentPlanPhase extends Model
{
    use HasUuids;

    protected $table = 'treatment_plan_phase';
    public const UPDATED_AT = null;

    protected $fillable = [
        'tenant_id',
        'treatment_plan_id',
        'phase_number',
        'title',
        'estimated_cost',
        'status',
    ];

    protected $casts = [
        'phase_number' => 'integer',
        'estimated_cost' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function treatmentPlan(): BelongsTo
    {
        return $this->belongsTo(TreatmentPlan::class, 'treatment_plan_id');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(TreatmentPlanStep::class, 'phase_id');
    }
}
