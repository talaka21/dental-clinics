<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class XrayImage extends Model
{
    use HasUuids;

    protected $table = 'xray_image';
    public const UPDATED_AT = null;

    protected $fillable = [
        'tenant_id',
        'patient_id',
        'appointment_id',
        'provider_id',
        'clinical_note_id',
        'file_id',
        'xray_type',
        'captured_at',
        'analysis_status',
        'analysis_result',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
    ];

    protected $casts = [
        'captured_at' => 'datetime',
        'analysis_result' => 'array',
        'reviewed_at' => 'datetime',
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

    public function file(): BelongsTo
    {
        return $this->belongsTo(FileObject::class, 'file_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(AppUser::class, 'reviewed_by');
    }
}
