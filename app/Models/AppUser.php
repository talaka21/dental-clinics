<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\DB;

class AppUser extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasUuids;

    protected $table = 'app_user';

    protected $fillable = ['email', 'password_hash', 'first_name', 'last_name', 'is_active'];

    protected $hidden = ['password_hash'];

    public function getAuthPassword(): ?string
    {
        return $this->password_hash;
    }

    public function getFilamentName(): string
    {
        $name = trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? ''));

        return $name !== '' ? $name : (string) $this->email;
    }
public function getNameAttribute(): string
{
    return trim(($this->first_name ?? '') . ' ' . ($this->last_name ?? '')) ?: (string) $this->email;
}
    public function canAccessPanel(Panel $panel): bool
    {
        if ($panel->getId() !== 'platform') {
            return false;
        }

        return DB::table('user_role')
            ->join('role', 'role.id', '=', 'user_role.role_id')
            ->whereNull('user_role.tenant_id')
            ->where('user_role.user_id', $this->id)
            ->where('role.name', 'Platform Owner')
            ->exists();
    }
}
