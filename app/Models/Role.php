<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class Role extends Model
{
    use HasUuids;

    protected $table = 'role';
    public const UPDATED_AT = null;

    // tenant_key عمود محسوب، ما نضيفه بالـ fillable
    protected $fillable = [
        'tenant_id', 'name', 'description', 'is_system_role', 'role_scope',
    ];

    protected $casts = ['is_system_role' => 'boolean'];

    public function permissions()
    {
        return $this->belongsToMany(Permission::class, 'role_permission', 'role_id', 'permission_id');
    }
}
