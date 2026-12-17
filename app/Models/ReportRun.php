<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportRun extends Model
{
    use HasUuids;

    protected $table = 'report_run';
    public $timestamps = false;

    protected $fillable = ['tenant_id', 'report_type', 'parameters', 'date_from', 'date_to', 'generated_by', 'generated_at', 'status', 'file_id'];
    protected $casts = ['parameters' => 'array', 'date_from' => 'date', 'date_to' => 'date', 'generated_at' => 'datetime'];

    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class, 'tenant_id'); }
    public function generator(): BelongsTo { return $this->belongsTo(AppUser::class, 'generated_by'); }
    public function file(): BelongsTo { return $this->belongsTo(FileObject::class, 'file_id'); }
}
