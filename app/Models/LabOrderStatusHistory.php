<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabOrderStatusHistory extends Model
{
    use HasUuids;

    protected $table = 'lab_order_status_history';
    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'lab_order_id',
        'from_status',
        'to_status',
        'changed_by',
        'changed_at',
    ];

    protected $casts = [
        'changed_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function labOrder(): BelongsTo
    {
        return $this->belongsTo(LabOrder::class, 'lab_order_id');
    }

    public function changedByUser(): BelongsTo
    {
        return $this->belongsTo(AppUser::class, 'changed_by');
    }
}
