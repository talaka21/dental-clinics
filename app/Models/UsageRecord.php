<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UsageRecord extends Model
{
    use HasUuids;

    protected $table = 'usage_record';
    public const UPDATED_AT = null;

    protected $fillable = [
        'tenant_id', 'feature_id', 'period_start', 'period_end', 'quantity',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end'   => 'date',
        'quantity'     => 'decimal:2',
    ];
}
