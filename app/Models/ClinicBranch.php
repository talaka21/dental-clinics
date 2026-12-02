<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicBranch extends Model
{
    use HasUuids;

    protected $table = 'clinic_branch';

    protected $fillable = [
        'tenant_id', 'code', 'name', 'phone', 'email',
        'address', 'timezone', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }
}
