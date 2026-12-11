<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class AccessService
{
    /**
     * Returns true if the user is an active member of the tenant
     * and has the given permission through one of their roles,
     * unless a user-level override denies it.
     */
    public function can(string $userId, string $tenantId, string $permissionCode): bool
    {
        // 1. Must be an active member of this clinic
        $isActive = DB::table('tenant_user')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->exists();

        if (! $isActive) {
            return false;
        }

        // 2. User-level override wins (allow or deny)
        $override = DB::table('user_permission_override')
            ->join('permission', 'permission.id', '=', 'user_permission_override.permission_id')
            ->where('user_permission_override.tenant_id', $tenantId)
            ->where('user_permission_override.user_id', $userId)
            ->where('permission.code', $permissionCode)
            ->value('user_permission_override.effect');

        if ($override !== null) {
            return $override === 'allow';
        }

        // 3. Role-based permission (system roles have tenant_id NULL, custom roles belong to the tenant)
        return DB::table('user_role')
            ->join('role', 'role.id', '=', 'user_role.role_id')
            ->join('role_permission', 'role_permission.role_id', '=', 'role.id')
            ->join('permission', 'permission.id', '=', 'role_permission.permission_id')
            ->where('user_role.tenant_id', $tenantId)
            ->where('user_role.user_id', $userId)
            ->where('permission.code', $permissionCode)
            ->exists();
    }

    /**
     * Branch IDs the user may access in this clinic.
     * Admins see all active branches of the clinic (US-ADM-*); others see only their user_branch rows.
     */
    public function allowedBranchIds(string $userId, string $tenantId): array
    {
        $isAdmin = DB::table('user_role')
            ->join('role', 'role.id', '=', 'user_role.role_id')
            ->where('user_role.tenant_id', $tenantId)
            ->where('user_role.user_id', $userId)
            ->where('role.name', 'Admin')
            ->exists();

        $query = DB::table('clinic_branch')->where('tenant_id', $tenantId);

        if (! $isAdmin) {
            $query->whereIn('id', DB::table('user_branch')
                ->where('tenant_id', $tenantId)
                ->where('user_id', $userId)
                ->select('branch_id'));
        }

        return $query->pluck('id')->all();
    }
}
