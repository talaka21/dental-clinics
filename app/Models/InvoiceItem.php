<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceItem extends Model
{
    use HasUuids;

    protected $table = 'invoice_item';
    public const UPDATED_AT = null;

    protected $fillable = [
        'tenant_id',
        'invoice_id',
        'performed_procedure_id',
        'procedure_id',
        'description',
        'quantity',
        'unit_price',
        'discount_amount',
        'tax_amount',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'unit_price' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'created_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(PatientInvoice::class, 'invoice_id');
    }

    public function performedProcedure(): BelongsTo
    {
        return $this->belongsTo(PerformedProcedure::class, 'performed_procedure_id');
    }

    public function procedure(): BelongsTo
    {
        return $this->belongsTo(ProcedureCatalog::class, 'procedure_id');
    }
}
