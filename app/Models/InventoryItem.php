<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class InventoryItem extends Model
{
    use HasUuids;

    protected $table = 'inventory_item';
    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'sku',
        'name',
        'category',
        'unit',
        'tracking_type',
        'unit_cost',
        'reorder_point',
        'reorder_quantity',
        'current_stock',
        'expiry_alert_days',
        'preferred_supplier_id',
        'is_active',
    ];

    protected $casts = [
        'unit_cost' => 'decimal:2',
        'reorder_point' => 'decimal:3',
        'reorder_quantity' => 'decimal:3',
        'current_stock' => 'decimal:3',
        'expiry_alert_days' => 'integer',
        'is_active' => 'boolean',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function preferredSupplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class, 'preferred_supplier_id');
    }

    public function lots(): HasMany
    {
        return $this->hasMany(InventoryLot::class, 'item_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(InventoryTransaction::class, 'item_id');
    }
}
