<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LabOrder extends Model
{
    use HasUuids;

    protected $table = 'lab_order';
    public const UPDATED_AT = null;

    protected $fillable = [
        'tenant_id',
        'lab_id',
        'patient_id',
        'provider_id',
        'appointment_id',
        'delivery_appointment_id',
        'order_number',
        'prosthetic_type',
        'tooth_numbers',
        'shade_code',
        'material',
        'status',
        'expected_delivery_date',
        'sent_at',
        'delivered_at',
        'lab_cost',
        'notes',
    ];

    protected $casts = [
        'tooth_numbers' => 'array',
        'expected_delivery_date' => 'date',
        'sent_at' => 'datetime',
        'delivered_at' => 'datetime',
        'lab_cost' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function lab(): BelongsTo
    {
        return $this->belongsTo(DentalLab::class, 'lab_id');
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

    public function deliveryAppointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'delivery_appointment_id');
    }

    public function files(): HasMany
    {
        return $this->hasMany(LabOrderFile::class, 'lab_order_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(LabOrderStatusHistory::class, 'lab_order_id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(LabOrderIssue::class, 'lab_order_id');
    }
}
