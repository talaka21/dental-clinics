<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class TenantSubscription extends Model
{
    use HasUuids;

    protected $table = 'tenant_subscription';
    public const UPDATED_AT = null;

    protected $fillable = [
        'tenant_id', 'plan_id', 'status', 'period_start',
        'period_end', 'current_tenant_key',
    ];

    protected $casts = [
        'period_start' => 'date',
        'period_end'   => 'date',
    ];

    public function tenant() { return $this->belongsTo(Tenant::class, 'tenant_id'); }
    public function plan()   { return $this->belongsTo(Plan::class, 'plan_id'); }
}
