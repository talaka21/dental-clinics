<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConsumableUsage extends Model
{
    use HasUuids;

    protected $table = 'consumable_usage';
    public const UPDATED_AT = null;

    protected $fillable = [
        'tenant_id',
        'patient_id',
        'appointment_id',
        'performed_procedure_id',
        'item_id',
        'lot_id',
        'inventory_transaction_id',
        'quantity',
        'unit_cost_snapshot',
        'source',
        'recorded_by',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'unit_cost_snapshot' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }

    public function performedProcedure(): BelongsTo
    {
        return $this->belongsTo(PerformedProcedure::class, 'performed_procedure_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'item_id');
    }

    public function lot(): BelongsTo
    {
        return $this->belongsTo(InventoryLot::class, 'lot_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(InventoryTransaction::class, 'inventory_transaction_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(AppUser::class, 'recorded_by');
    }
}
