<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class TenantFeature extends Model
{
    use HasUuids;

    protected $table = 'tenant_feature';
    public $timestamps = false;

    protected $fillable = [
        'tenant_id', 'feature_id', 'enabled', 'limit_value',
        'valid_until', 'source',
    ];

    protected $casts = [
        'enabled'     => 'boolean',
        'limit_value' => 'decimal:2',
        'valid_until' => 'datetime',
    ];

    public function feature() { return $this->belongsTo(Feature::class, 'feature_id'); }
    public function tenant()  { return $this->belongsTo(Tenant::class, 'tenant_id'); }
}
