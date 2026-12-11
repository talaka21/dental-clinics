<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoiceNote extends Model
{
    use HasUuids;

    protected $table = 'voice_note';
    public const UPDATED_AT = null;

    protected $fillable = [
        'tenant_id',
        'patient_id',
        'appointment_id',
        'provider_id',
        'clinical_note_id',
        'audio_file_id',
        'transcript',
        'parsed_result',
        'status',
        'confirmed_by',
        'confirmed_at',
    ];

    protected $casts = [
        'parsed_result' => 'array',
        'confirmed_at' => 'datetime',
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

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class, 'provider_id');
    }

    public function clinicalNote(): BelongsTo
    {
        return $this->belongsTo(ClinicalNote::class, 'clinical_note_id');
    }

    public function audioFile(): BelongsTo
    {
        return $this->belongsTo(FileObject::class, 'audio_file_id');
    }

    public function confirmedByUser(): BelongsTo
    {
        return $this->belongsTo(AppUser::class, 'confirmed_by');
    }
}
