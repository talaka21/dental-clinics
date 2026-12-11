<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Clinic\StoreProviderScheduleRequest;
use App\Services\AccessService;
use App\Services\ProviderScheduleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProviderScheduleController extends Controller
{
    public function index(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'provider.schedule.manage'), 403, 'Forbidden.');

        $allowedBranches = $access->allowedBranchIds($user->id, $tenantId);

        $query = DB::table('provider_schedule')
            ->join('provider', 'provider.id', '=', 'provider_schedule.provider_id')
            ->leftJoin('app_user', 'app_user.id', '=', 'provider.user_id')
            ->join('clinic_branch', 'clinic_branch.id', '=', 'provider_schedule.branch_id')
            ->where('provider_schedule.tenant_id', $tenantId)
            ->whereIn('provider_schedule.branch_id', $allowedBranches)
            ->orderBy('provider_schedule.weekday')
            ->orderBy('provider_schedule.start_time');

        if ($request->filled('provider_id')) {
            $query->where('provider_schedule.provider_id', $request->query('provider_id'));
        }

        if ($request->filled('branch_id')) {
            $query->where('provider_schedule.branch_id', $request->query('branch_id'));
        }

        $schedules = $query->get([
            'provider_schedule.id',
            'provider_schedule.provider_id',
            'app_user.first_name as provider_first_name',
            'app_user.last_name as provider_last_name',
            'provider.provider_type',
            'provider_schedule.branch_id',
            'clinic_branch.code as branch_code',
            'clinic_branch.name as branch_name',
            'provider_schedule.weekday',
            'provider_schedule.start_time',
            'provider_schedule.end_time',
            'provider_schedule.slot_minutes',
            'provider_schedule.valid_from',
            'provider_schedule.valid_to',
            'provider_schedule.is_active',
        ]);

        return response()->json(['data' => $schedules]);
    }

    public function store(StoreProviderScheduleRequest $request, AccessService $access, ProviderScheduleService $scheduleService): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'provider.schedule.manage'), 403, 'Forbidden.');

        $validated = $request->validated();
        $allowedBranches = $access->allowedBranchIds($user->id, $tenantId);

        abort_unless(in_array($validated['branch_id'], $allowedBranches, true), 403, 'Branch access denied.');

        $id = $scheduleService->create($tenantId, $validated, $user->id);

        return response()->json([
            'message' => 'Provider schedule created successfully.',
            'data' => ['id' => $id],
        ], 201);
    }

    public function deactivate(Request $request, string $id, AccessService $access, ProviderScheduleService $scheduleService): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'provider.schedule.manage'), 403, 'Forbidden.');

        $scheduleService->deactivate($tenantId, $id, $user->id);

        return response()->json(['message' => 'Provider schedule deactivated.']);
    }
}
