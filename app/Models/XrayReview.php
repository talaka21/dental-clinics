<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class XrayReview extends Model
{
    use HasUuids;

    protected $table = 'xray_review';
    public $timestamps = false;

    protected $fillable = [
        'tenant_id',
        'xray_image_id',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
    ];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function xrayImage(): BelongsTo
    {
        return $this->belongsTo(XrayImage::class, 'xray_image_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(AppUser::class, 'reviewed_by');
    }
}
