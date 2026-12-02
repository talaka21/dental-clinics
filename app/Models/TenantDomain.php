<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantDomain extends Model
{
    use HasUuids;

    protected $table = 'tenant_domain';

    protected $fillable = [
        'tenant_id', 'hostname', 'domain_type', 'is_primary',
        'is_verified', 'is_active', 'verification_token',
        'ssl_status', 'primary_tenant_key',
    ];

    protected $casts = [
        'is_primary'  => 'boolean',
        'is_verified' => 'boolean',
        'is_active'   => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
