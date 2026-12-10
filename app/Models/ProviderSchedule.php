<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ProviderSchedule extends Model
{
    use HasUuids;

    protected $table = 'provider_schedule';

    public $timestamps = false;

    protected $fillable = [
        'tenant_id', 'branch_id', 'provider_id', 'weekday', 'start_time',
        'end_time', 'slot_minutes', 'valid_from', 'valid_to', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'valid_from' => 'date',
        'valid_to' => 'date',
    ];
}
