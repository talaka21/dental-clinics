<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DentalChartEntry extends Model
{
    use HasUuids;

    protected $table = 'dental_chart_entry';
    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'patient_id',
        'tooth_number',
        'surface',
        'condition_code',
        'diagnosis',
        'status',
        'observed_at',
        'recorded_by',
    ];

    protected $casts = [
        'observed_at' => 'datetime',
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
