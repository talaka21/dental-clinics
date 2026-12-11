<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FileObject extends Model
{
    use HasUuids;

    protected $table = 'file_object';
    public const UPDATED_AT = null;

    protected $fillable = [
        'tenant_id',
        'storage_key',
        'original_name',
        'mime_type',
        'size_bytes',
        'checksum',
        'uploaded_by',
    ];

    protected $casts = [
        'size_bytes' => 'integer',
        'created_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(AppUser::class, 'uploaded_by');
    }
}
