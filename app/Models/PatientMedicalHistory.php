<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientMedicalHistory extends Model
{
    use HasUuids;

    protected $table = 'patient_medical_history';
    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'patient_id',
        'condition_name',
        'details',
        'status',
        'diagnosed_at',
        'recorded_by',
    ];

    protected $casts = [
        'diagnosed_at' => 'date',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function recordedByUser(): BelongsTo
    {
        return $this->belongsTo(AppUser::class, 'recorded_by');
    }
}
