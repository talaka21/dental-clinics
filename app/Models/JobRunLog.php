<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class JobRunLog extends Model
{
    use HasUuids;

    protected $table = 'job_run_log';
    public const UPDATED_AT = null;

    protected $fillable = [
        'tenant_id', 'job_name', 'run_at', 'status',
        'processed_count', 'error_message',
    ];

    protected $casts = ['run_at' => 'datetime'];
}
