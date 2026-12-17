<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantPaymentEvent extends Model
{
    use HasUuids;

    protected $table = 'tenant_payment_event';
    public const UPDATED_AT = null;

    protected $fillable = ['tenant_id', 'tenant_invoice_id', 'provider', 'provider_event_id', 'provider_customer_id', 'event_type', 'amount', 'currency_code', 'status', 'received_at', 'processed_at'];
    protected $casts = ['amount' => 'decimal:2', 'received_at' => 'datetime', 'processed_at' => 'datetime', 'created_at' => 'datetime'];

    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class, 'tenant_id'); }
    public function tenantInvoice(): BelongsTo { return $this->belongsTo(TenantInvoice::class, 'tenant_invoice_id'); }
}
