<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProcedureBom extends Model
{
    use HasUuids;

    protected $table = 'procedure_bom';
    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'procedure_id',
        'inventory_item_id',
        'standard_quantity',
        'unit',
        'is_optional',
    ];

    protected $casts = [
        'standard_quantity' => 'decimal:3',
        'is_optional' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(ProcedureCatalog::class, 'procedure_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }
}
