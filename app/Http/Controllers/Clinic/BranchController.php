<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Services\AccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BranchController extends Controller
{
    public function index(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        // Reading the branch list requires the branch.manage permission
        // (Admins have it; Secretary/Dentist do not, so this list stays admin-only for now)
        abort_unless($access->can($user->id, $tenantId, 'branch.manage'), 403, 'Forbidden.');

        $branchIds = $access->allowedBranchIds($user->id, $tenantId);

        $branches = DB::table('clinic_branch')
            ->where('tenant_id', $tenantId)
            ->whereIn('id', $branchIds)
            ->orderBy('code')
            ->get(['id', 'code', 'name', 'phone', 'email', 'address', 'timezone', 'is_active']);

        return response()->json(['data' => $branches]);
    }
}
