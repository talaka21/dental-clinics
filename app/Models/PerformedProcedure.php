<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerformedProcedure extends Model
{
    use HasUuids;

    protected $table = 'performed_procedure';
    public const UPDATED_AT = null;

    protected $fillable = [
        'tenant_id',
        'patient_id',
        'provider_id',
        'appointment_id',
        'treatment_plan_step_id',
        'procedure_id',
        'clinical_note_id',
        'tooth_number',
        'surfaces',
        'fee_charged',
        'status',
        'completed_at',
        'fee_override_reason',
    ];

    protected $casts = [
        'fee_charged' => 'decimal:2',
        'completed_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class, 'provider_id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }

    public function step(): BelongsTo
    {
        return $this->belongsTo(TreatmentPlanStep::class, 'treatment_plan_step_id');
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(ProcedureCatalog::class, 'procedure_id');
    }

    public function clinicalNote(): BelongsTo
    {
        return $this->belongsTo(ClinicalNote::class, 'clinical_note_id');
    }
}
