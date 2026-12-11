<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LabOrderIssue extends Model
{
    use HasUuids;

    protected $table = 'lab_order_issue';
    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'lab_order_id',
        'issue_type',
        'description',
        'resolution',
        'reported_by',
        'resolved_by',
        'reported_at',
        'resolved_at',
    ];

    protected $casts = [
        'reported_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function labOrder(): BelongsTo
    {
        return $this->belongsTo(LabOrder::class, 'lab_order_id');
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(AppUser::class, 'reported_by');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(AppUser::class, 'resolved_by');
    }
}
