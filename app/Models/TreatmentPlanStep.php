<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TreatmentPlanStep extends Model
{
    use HasUuids;

    protected $table = 'treatment_plan_step';
    public const UPDATED_AT = null;

    protected $fillable = [
        'tenant_id',
        'treatment_plan_id',
        'phase_id',
        'procedure_id',
        'appointment_id',
        'step_number',
        'procedure_name_snapshot',
        'tooth_number',
        'estimated_cost',
        'status',
    ];

    protected $casts = [
        'step_number' => 'integer',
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

    public function phase(): BelongsTo
    {
        return $this->belongsTo(TreatmentPlanPhase::class, 'phase_id');
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(ProcedureCatalog::class, 'procedure_id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }
}
