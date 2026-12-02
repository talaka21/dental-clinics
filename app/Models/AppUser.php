<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class AppUser extends Authenticatable
{
    use HasApiTokens, HasUuids, SoftDeletes;

    protected $table = 'app_user';

    protected $fillable = [
        'email', 'phone', 'password_hash', 'first_name', 'last_name',
        'is_active', 'email_verified_at', 'last_login_at',
    ];

    protected $hidden = ['password_hash'];

    protected $casts = [
        'is_active'         => 'boolean',
        'email_verified_at' => 'datetime',
        'last_login_at'     => 'datetime',
    ];

    // Laravel يتوقع عمود "password"، وعندنا password_hash
    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function tenantMemberships()
    {
        return $this->hasMany(TenantUser::class, 'user_id');
    }

    public function roles()
    {
        return $this->hasMany(UserRole::class, 'user_id');
    }
}
