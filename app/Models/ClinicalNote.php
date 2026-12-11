<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClinicalNote extends Model
{
    use HasUuids;

    protected $table = 'clinical_note';

    protected $fillable = [
        'tenant_id',
        'patient_id',
        'appointment_id',
        'provider_id',
        'note_type',
        'subjective',
        'objective',
        'assessment',
        'plan',
        'status',
        'signed_by',
        'signed_at',
    ];

    protected $casts = [
        'signed_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class, 'provider_id');
    }

    public function signer(): BelongsTo
    {
        return $this->belongsTo(AppUser::class, 'signed_by');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(ClinicalNoteVersion::class, 'clinical_note_id');
    }
}
