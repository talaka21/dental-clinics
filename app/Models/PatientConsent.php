<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientConsent extends Model
{
    use HasUuids;

    protected $table = 'patient_consent';
    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'patient_id',
        'consent_type',
        'related_treatment_plan_id',
        'method',
        'document_id',
        'consented_at',
        'consented_by',
        'revoked_at',
    ];

    protected $casts = [
        'consented_at' => 'datetime',
        'revoked_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function treatmentPlan(): BelongsTo
    {
        return $this->belongsTo(TreatmentPlan::class, 'related_treatment_plan_id');
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(PatientDocument::class, 'document_id');
    }

    public function consentedByUser(): BelongsTo
    {
        return $this->belongsTo(AppUser::class, 'consented_by');
    }
}
