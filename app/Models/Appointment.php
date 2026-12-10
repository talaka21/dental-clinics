<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    use HasUuids;

    protected $table = 'appointment';

    protected $fillable = [
        'tenant_id', 'branch_id', 'patient_id', 'provider_id', 'appointment_type',
        'starts_at', 'ends_at', 'status', 'cancellation_reason', 'notes', 'created_by',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];
}
