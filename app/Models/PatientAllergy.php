<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PatientAllergy extends Model
{
    use HasUuids;

    protected $table = 'patient_allergy';
    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'patient_id',
        'allergen',
        'reaction',
        'severity',
        'recorded_by',
        'recorded_at',
        'resolved_at',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
        'resolved_at' => 'datetime',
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
