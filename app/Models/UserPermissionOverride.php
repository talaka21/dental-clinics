<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class UserPermissionOverride extends Model
{
    use HasUuids;

    protected $table = 'user_permission_override';
    public $timestamps = false;

    protected $fillable = [
        'tenant_id', 'user_id', 'permission_id', 'effect',
        'assigned_by', 'assigned_at',
    ];

    protected $casts = ['assigned_at' => 'datetime'];

    public function permission() { return $this->belongsTo(Permission::class, 'permission_id'); }
}
