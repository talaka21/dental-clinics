<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Services\AccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminExtendedController extends Controller
{
    public function me(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        $role = DB::table('user_role')
            ->join('role', 'role.id', '=', 'user_role.role_id')
            ->where('user_role.tenant_id', $tenantId)
            ->where('user_role.user_id', $user->id)
            ->first(['role.id', 'role.name']);

        $permissions = $role
            ? DB::table('role_permission')
            ->join('permission', 'permission.id', '=', 'role_permission.permission_id')
            ->where('role_permission.role_id', $role->id)
            ->pluck('permission.code')
            ->all()
            : [];

        $allowedBranchIds = $access->allowedBranchIds($user->id, $tenantId);
        $branches = DB::table('clinic_branch')
            ->where('tenant_id', $tenantId)
            ->whereIn('id', $allowedBranchIds)
            ->get(['id', 'code', 'name', 'is_active']);

        $providerId = DB::table('provider')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $user->id)
            ->where('is_active', true)
            ->value('id');

        return response()->json([
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'email' => $user->email,
                    'first_name' => $user->first_name,
                    'last_name' => $user->last_name,
                ],
                'provider_id' => $providerId,
                'role' => $role,
                'permissions' => $permissions,
                'branches' => $branches,
            ],
        ]);
    }

    public function unarchivePatient(Request $request, string $id, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'patient.archive'), 403, 'Forbidden.');

        $patient = DB::table('patient')->where('id', $id)->where('tenant_id', $tenantId)->first();
        abort_unless($patient, 404, 'Patient not found.');

        DB::table('patient')->where('id', $id)->update(['status' => 'active', 'updated_at' => now()]);
        $this->audit($tenantId, $user->id, 'patient', $id, 'unarchive', ['status' => 'active']);

        return response()->json(['message' => 'Patient restored to active status.']);
    }

    public function updateBranch(Request $request, string $id, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'branch.manage'), 403, 'Forbidden.');

        $branch = DB::table('clinic_branch')->where('id', $id)->where('tenant_id', $tenantId)->first();
        abort_unless($branch, 404, 'Branch not found.');

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'timezone' => ['sometimes', 'string', 'max:64'],
        ]);

        DB::table('clinic_branch')->where('id', $id)->update(array_merge($validated, ['updated_at' => now()]));
        $this->audit($tenantId, $user->id, 'clinic_branch', $id, 'update', $validated);

        return response()->json(['message' => 'Branch updated successfully.']);
    }

    public function deactivateBranch(Request $request, string $id, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'branch.manage'), 403, 'Forbidden.');

        $branch = DB::table('clinic_branch')->where('id', $id)->where('tenant_id', $tenantId)->first();
        abort_unless($branch, 404, 'Branch not found.');

        DB::table('clinic_branch')->where('id', $id)->update(['is_active' => false, 'updated_at' => now()]);
        $this->audit($tenantId, $user->id, 'clinic_branch', $id, 'deactivate', ['is_active' => false]);

        return response()->json(['message' => 'Branch deactivated successfully.']);
    }

    public function listPermissions(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'role.manage'), 403, 'Forbidden.');

        $perms = DB::table('permission')
            ->where('code', 'not like', 'platform.%')
            ->orderBy('code')
            ->get(['id', 'code', 'description']);
        return response()->json(['data' => $perms]);
    }

    public function storeRole(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'role.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'permission_ids' => ['required', 'array', 'min:1'],
            'permission_ids.*' => ['uuid'],
        ]);
        if (DB::table('role')->where('tenant_id', $tenantId)->where('name', $validated['name'])->exists()) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => ['name' => ['This role name already exists in this clinic.']],
            ], 422);
        }

        $roleId = (string) Str::uuid();
        DB::transaction(function () use ($tenantId, $user, $validated, $roleId) {
            DB::table('role')->insert([
                'id' => $roleId,
                'tenant_id' => $tenantId,
                'role_scope' => 'tenant',
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'is_system_role' => false,
                'created_at' => now(),
            ]);

            foreach ($validated['permission_ids'] as $permId) {
                DB::table('role_permission')->insert([
                    'role_id' => $roleId,
                    'permission_id' => $permId,
                ]);
            }

            $this->audit($tenantId, $user->id, 'role', $roleId, 'create', ['name' => $validated['name']]);
        });

        return response()->json(['message' => 'Custom role created.', 'data' => ['id' => $roleId]], 201);
    }

    public function getSettings(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'tenant.settings.manage'), 403, 'Forbidden.');

        $tenant = DB::table('tenant')->where('id', $tenantId)->first();
        $domains = DB::table('tenant_domain')->where('tenant_id', $tenantId)->get();

        return response()->json(['data' => ['tenant' => $tenant, 'domains' => $domains]]);
    }

    public function updateSettings(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'tenant.settings.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
            'timezone' => ['sometimes', 'string', 'max:64'],
            'currency_code' => ['sometimes', 'string', 'size:3'],
        ]);

        DB::table('tenant')->where('id', $tenantId)->update(array_merge($validated, ['updated_at' => now()]));
        $this->audit($tenantId, $user->id, 'tenant', $tenantId, 'update', $validated);

        return response()->json(['message' => 'Clinic settings updated.']);
    }

    public function toggleFeature(Request $request, string $featureId, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'feature.activate'), 403, 'Forbidden.');

        $validated = $request->validate(['enabled' => ['required', 'boolean']]);

        $tf = DB::table('tenant_feature')->where('tenant_id', $tenantId)->where('feature_id', $featureId)->first();
        abort_unless($tf, 404, 'Feature not assigned to this clinic.');

        DB::table('tenant_feature')->where('id', $tf->id)->update(['enabled' => $validated['enabled']]);
        $this->audit($tenantId, $user->id, 'tenant_feature', $tf->id, 'toggle', ['enabled' => $validated['enabled']]);

        return response()->json(['message' => 'Feature status updated.']);
    }

    public function auditLogs(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'audit.view'), 403, 'Forbidden.');

        $logs = DB::table('audit_log')
            ->leftJoin('app_user', 'app_user.id', '=', 'audit_log.user_id')
            ->where('audit_log.tenant_id', $tenantId)
            ->orderByDesc('audit_log.created_at')
            ->limit(100)
            ->get([
                'audit_log.id',
                'audit_log.entity_type',
                'audit_log.entity_id',
                'audit_log.action',
                'audit_log.old_values',
                'audit_log.new_values',
                'audit_log.created_at',
                'app_user.first_name as user_first_name',
                'app_user.last_name as user_last_name',
            ]);

        return response()->json(['data' => $logs]);
    }

    private function audit(string $tenantId, string $userId, string $entityType, string $entityId, string $action, array $new): void
    {
        DB::table('audit_log')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'scope' => 'tenant',
            'user_id' => $userId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'new_values' => json_encode($new),
            'created_at' => now(),
        ]);
    }
}
