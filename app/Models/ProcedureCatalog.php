<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProcedureCatalog extends Model
{
    use HasUuids;

    protected $table = 'procedure_catalog';
    public const UPDATED_AT = null;

    protected $fillable = [
        'tenant_id',
        'code',
        'name',
        'category',
        'description',
        'default_fee',
        'default_duration_minutes',
        'requires_lab',
        'is_active',
    ];

    protected $casts = [
        'default_fee' => 'decimal:2',
        'default_duration_minutes' => 'integer',
        'requires_lab' => 'boolean',
        'is_active' => 'boolean',
        'created_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function bomItems(): HasMany
    {
        return $this->hasMany(ProcedureBom::class, 'procedure_id');
    }
}
