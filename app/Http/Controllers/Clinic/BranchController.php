<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Clinic\StoreBranchRequest;
use App\Services\AccessService;
use App\Services\BranchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BranchController extends Controller
{
    public function index(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'branch.manage'), 403, 'Forbidden.');

        $branchIds = $access->allowedBranchIds($user->id, $tenantId);

        $branches = DB::table('clinic_branch')
            ->where('tenant_id', $tenantId)
            ->whereIn('id', $branchIds)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'phone', 'email', 'address', 'timezone', 'is_active']);

        return response()->json(['data' => $branches]);
    }

    public function store(StoreBranchRequest $request, AccessService $access, BranchService $branchService): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'branch.manage'), 403, 'Forbidden.');

        $validated = $request->validated();
        $validated['timezone'] = $validated['timezone'] ?? null;

        $branch = $branchService->create($tenantId, $validated, $user->id);

        return response()->json([
            'message' => 'Branch created successfully.',
            'data' => $branch,
        ], 201);
    }
}
