<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicalNoteVersion extends Model
{
    use HasUuids;

    protected $table = 'clinical_note_version';
    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'clinical_note_id',
        'version_number',
        'subjective',
        'objective',
        'assessment',
        'plan',
        'amended_by',
        'amended_at',
    ];

    protected $casts = [
        'version_number' => 'integer',
        'amended_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function clinicalNote(): BelongsTo
    {
        return $this->belongsTo(ClinicalNote::class, 'clinical_note_id');
    }

    public function amendedByUser(): BelongsTo
    {
        return $this->belongsTo(AppUser::class, 'amended_by');
    }
}
