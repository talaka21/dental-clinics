<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Patient extends Model
{
    use HasUuids;

    protected $table = 'patient';

    protected $fillable = [
        'tenant_id', 'patient_number', 'first_name', 'last_name', 'date_of_birth',
        'gender', 'phone', 'national_id', 'emergency_contact_name',
        'emergency_contact_phone', 'email', 'address', 'status',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
    ];
}
