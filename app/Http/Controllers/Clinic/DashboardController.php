<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Services\AccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function stats(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        // أي عضو نشط في العيادة يمكنه رؤية إحصائيات لوحته حسب فروعه المسموحة
        $isActiveMember = DB::table('tenant_user')
            ->where('tenant_id', $tenantId)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->exists();

        abort_unless($isActiveMember, 403, 'Forbidden.');

        $allowedBranches = $access->allowedBranchIds($user->id, $tenantId);
        $today = now()->toDateString();

        $activePatients = DB::table('patient')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->count();

        $activeProviders = DB::table('provider')
            ->where('tenant_id', $tenantId)
            ->where('is_active', true)
            ->count();

        $activeStaff = DB::table('tenant_user')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->count();

        $todayAppointmentsQuery = DB::table('appointment')
            ->where('tenant_id', $tenantId)
            ->whereIn('branch_id', $allowedBranches)
            ->whereDate('starts_at', $today);

        $todayTotal = (clone $todayAppointmentsQuery)->count();
        $todayByStatus = (clone $todayAppointmentsQuery)
            ->select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status');

        $upcomingAppointments = DB::table('appointment')
            ->where('tenant_id', $tenantId)
            ->whereIn('branch_id', $allowedBranches)
            ->where('starts_at', '>=', now())
            ->whereIn('status', ['scheduled', 'confirmed'])
            ->count();

        return response()->json([
            'data' => [
                'date' => $today,
                'active_patients' => $activePatients,
                'active_providers' => $activeProviders,
                'active_staff' => $activeStaff,
                'branches_count' => count($allowedBranches),
                'appointments' => [
                    'today_total' => $todayTotal,
                    'today_by_status' => $todayByStatus,
                    'upcoming_count' => $upcomingAppointments,
                ],
            ],
        ]);
    }
}
