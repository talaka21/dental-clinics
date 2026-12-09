<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

class AppUser extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasUuids;

    protected $table = 'app_user';

    protected $casts = [
        'is_active' => 'boolean',
    ];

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
        if (! $this->is_active) {
            return false;
        }

        if ($panel->getId() === 'platform') {
            return DB::table('user_role')
                ->join('role', 'role.id', '=', 'user_role.role_id')
                ->whereNull('user_role.tenant_id')
                ->where('user_role.user_id', $this->id)
                ->where('role.name', 'Platform Owner')
                ->exists();
        }

        if ($panel->getId() === 'clinic') {
            $host = strtolower(
                request()->getHost() !== '127.0.0.1' && request()->getHost() !== 'localhost'
                    ? request()->getHost()
                    : (parse_url(request()->header('origin') ?? request()->header('referer') ?? '', PHP_URL_HOST) ?? request()->getHost())
            );

            $tenantId = app()->bound('currentTenant')
                ? app('currentTenant')->id
                : DB::table('tenant_domain')
                    ->join('tenant', 'tenant.id', '=', 'tenant_domain.tenant_id')
                    ->where('tenant_domain.hostname', $host)
                    ->where('tenant_domain.is_verified', true)
                    ->where('tenant_domain.is_active', true)
                    ->whereIn('tenant.status', ['trial', 'active'])
                    ->whereNull('tenant.deleted_at')
                    ->value('tenant.id');

            if (! $tenantId) {
                return false;
            }

            return DB::table('tenant_user')
                ->where('tenant_id', $tenantId)
                ->where('user_id', $this->id)
                ->where('status', 'active')
                ->exists();
        }

        return false;
    }
}
