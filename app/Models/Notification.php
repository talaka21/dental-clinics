<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    use HasUuids;

    protected $table = 'notification';
    public const UPDATED_AT = null;

    protected $fillable = [
        'tenant_id',
        'recipient_user_id',
        'patient_id',
        'appointment_id',
        'dedupe_key',
        'channel',
        'notification_type',
        'subject',
        'body',
        'status',
        'scheduled_at',
        'sent_at',
        'read_at',
        'error_message',
        'recipient_key',
        'retry_count',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'sent_at' => 'datetime',
        'read_at' => 'datetime',
        'retry_count' => 'integer',
        'created_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function recipientUser(): BelongsTo
    {
        return $this->belongsTo(AppUser::class, 'recipient_user_id');
    }

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class, 'patient_id');
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class, 'appointment_id');
    }
}
