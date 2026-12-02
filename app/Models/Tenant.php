<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Tenant extends Model
{
    use HasUuids, SoftDeletes;

    protected $table = 'tenant';

    protected $fillable = [
        'tenant_code', 'name', 'legal_name', 'email', 'phone',
        'country_code', 'timezone', 'currency_code', 'status',
        'stripe_customer_id',
    ];

    public function domains(): HasMany
    {
        return $this->hasMany(TenantDomain::class, 'tenant_id');
    }

    public function branches(): HasMany
    {
        return $this->hasMany(ClinicBranch::class, 'tenant_id');
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(TenantSubscription::class, 'tenant_id');
    }

    public function features(): HasMany
    {
        return $this->hasMany(TenantFeature::class, 'tenant_id');
    }
}
