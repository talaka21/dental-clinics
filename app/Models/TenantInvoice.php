<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantInvoice extends Model
{
    use HasUuids;

    protected $table = 'tenant_invoice';
    public $timestamps = false;

    protected $fillable = ['tenant_id', 'subscription_id', 'invoice_number', 'period_start', 'period_end', 'amount', 'currency_code', 'status', 'due_date', 'issued_at', 'paid_at', 'provider_invoice_id'];
    protected $casts = ['amount' => 'decimal:2', 'period_start' => 'date', 'period_end' => 'date', 'due_date' => 'date', 'issued_at' => 'datetime', 'paid_at' => 'datetime'];

    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class, 'tenant_id'); }
    public function subscription(): BelongsTo { return $this->belongsTo(TenantSubscription::class, 'subscription_id'); }
}
