<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditNote extends Model
{
    use HasUuids;

    protected $table = 'credit_note';
    public const UPDATED_AT = null;

    protected $fillable = ['tenant_id', 'invoice_id', 'credit_number', 'amount', 'reason', 'created_by'];
    protected $casts = ['amount' => 'decimal:2', 'created_at' => 'datetime'];

    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class, 'tenant_id'); }
    public function invoice(): BelongsTo { return $this->belongsTo(PatientInvoice::class, 'invoice_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(AppUser::class, 'created_by'); }
}
