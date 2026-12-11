<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Clinic\StoreStaffRequest;
use App\Http\Resources\Clinic\StaffResource;
use App\Services\AccessService;
use App\Services\StaffService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class StaffController extends Controller
{
    public function index(Request $request, AccessService $access): AnonymousResourceCollection
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'user.manage'), 403, 'Forbidden.');

        $staff = DB::table('tenant_user')
            ->join('app_user', 'app_user.id', '=', 'tenant_user.user_id')
            ->leftJoin('user_role', function ($join) use ($tenantId) {
                $join->on('user_role.user_id', '=', 'tenant_user.user_id')
                     ->where('user_role.tenant_id', '=', $tenantId);
            })
            ->leftJoin('role', 'role.id', '=', 'user_role.role_id')
            ->where('tenant_user.tenant_id', $tenantId)
            ->orderBy('app_user.first_name')
            ->get([
                'tenant_user.user_id',
                'tenant_user.status',
                'tenant_user.joined_at',
                'app_user.email',
                'app_user.first_name',
                'app_user.last_name',
                'role.id as role_id',
                'role.name as role_name',
            ]);

        // إرفاق الفروع المخصصة لكل موظف في هذه العيادة
        $userBranches = DB::table('user_branch')
            ->join('clinic_branch', 'clinic_branch.id', '=', 'user_branch.branch_id')
            ->where('user_branch.tenant_id', $tenantId)
            ->get([
                'user_branch.user_id',
                'clinic_branch.id',
                'clinic_branch.code',
                'clinic_branch.name',
            ])
            ->groupBy('user_id');

        $staff->transform(function ($member) use ($userBranches) {
            $member->branches = ($userBranches->get($member->user_id) ?? collect())
                ->map(fn ($b) => [
                    'id' => $b->id,
                    'code' => $b->code,
                    'name' => $b->name,
                ])
                ->values()
                ->all();

            return $member;
        });

        return StaffResource::collection($staff);
    }

    public function store(StoreStaffRequest $request, AccessService $access, StaffService $staffService): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'user.manage'), 403, 'Forbidden.');

        $validated = $request->validated();

        $newUserId = $staffService->create(
            $tenantId,
            [
                'email' => $validated['email'],
                'password' => $validated['password'],
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
            ],
            $validated['role_id'],
            $validated['branch_ids'],
            $user->id
        );

        return response()->json([
            'message' => 'Staff member created successfully.',
            'data' => [
                'user_id' => $newUserId,
            ],
        ], 201);
    }

    public function activate(Request $request, string $memberUserId, AccessService $access, StaffService $staffService): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'user.manage'), 403, 'Forbidden.');

        $exists = DB::table('tenant_user')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $memberUserId)
            ->exists();

        abort_unless($exists, 404, 'Staff member not found.');

        $staffService->activate($tenantId, $memberUserId, $user->id);

        return response()->json(['message' => 'Staff member activated.']);
    }

    public function deactivate(Request $request, string $memberUserId, AccessService $access, StaffService $staffService): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'user.manage'), 403, 'Forbidden.');

        if ($user->id === $memberUserId) {
            return response()->json([
                'message' => 'You cannot deactivate your own account.',
            ], 422);
        }

        $exists = DB::table('tenant_user')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $memberUserId)
            ->exists();

        abort_unless($exists, 404, 'Staff member not found.');

        $staffService->deactivate($tenantId, $memberUserId, $user->id);

        return response()->json(['message' => 'Staff member deactivated.']);
    }

    public function roles(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'user.manage'), 403, 'Forbidden.');

        $roles = DB::table('role')
            ->where('role_scope', 'tenant')
            ->where(fn ($q) => $q->whereNull('tenant_id')->orWhere('tenant_id', $tenantId))
            ->orderBy('name')
            ->get(['id', 'name', 'description', 'is_system_role']);

        return response()->json(['data' => $roles]);
    }
}
