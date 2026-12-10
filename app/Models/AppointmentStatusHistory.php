<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class AppointmentStatusHistory extends Model
{
    use HasUuids;

    protected $table = 'appointment_status_history';

    public $timestamps = false;

    protected $fillable = [
        'tenant_id', 'appointment_id', 'from_status', 'to_status', 'changed_by', 'changed_at',
    ];

    protected $casts = [
        'changed_at' => 'datetime',
    ];
}
