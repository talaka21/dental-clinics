<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicExpense extends Model
{
    use HasUuids;

    protected $table = 'clinic_expense';
    public const UPDATED_AT = null;

    protected $fillable = ['tenant_id', 'branch_id', 'supplier_id', 'category', 'description', 'amount', 'currency_code', 'expense_date', 'payment_method', 'receipt_file_id', 'created_by'];
    protected $casts = ['amount' => 'decimal:2', 'expense_date' => 'date', 'created_at' => 'datetime'];

    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class, 'tenant_id'); }
    public function branch(): BelongsTo { return $this->belongsTo(ClinicBranch::class, 'branch_id'); }
    public function supplier(): BelongsTo { return $this->belongsTo(Supplier::class, 'supplier_id'); }
    public function receiptFile(): BelongsTo { return $this->belongsTo(FileObject::class, 'receipt_file_id'); }
    public function creator(): BelongsTo { return $this->belongsTo(AppUser::class, 'created_by'); }
}
