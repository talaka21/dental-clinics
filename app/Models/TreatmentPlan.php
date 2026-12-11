<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TreatmentPlan extends Model
{
    use HasUuids;

    protected $table = 'treatment_plan';

    protected $fillable = [
        'tenant_id',
        'patient_id',
        'primary_provider_id',
        'title',
        'description',
        'status',
        'estimated_total',
        'planned_start_date',
        'planned_end_date',
        'accepted_at',
        'accepted_by',
    ];

    protected $casts = [
        'estimated_total' => 'decimal:2',
        'planned_start_date' => 'date',
        'planned_end_date' => 'date',
        'accepted_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function primaryProvider(): BelongsTo
    {
        return $this->belongsTo(Provider::class, 'primary_provider_id');
    }

    public function acceptedByUser(): BelongsTo
    {
        return $this->belongsTo(AppUser::class, 'accepted_by');
    }

    public function phases(): HasMany
    {
        return $this->hasMany(TreatmentPlanPhase::class, 'treatment_plan_id');
    }

    public function steps(): HasMany
    {
        return $this->hasMany(TreatmentPlanStep::class, 'treatment_plan_id');
    }
}
