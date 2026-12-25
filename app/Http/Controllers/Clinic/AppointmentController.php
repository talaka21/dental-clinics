<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Clinic\StoreAppointmentRequest;
use App\Http\Requests\Clinic\TransitionAppointmentRequest;
use App\Services\AccessService;
use App\Services\AppointmentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AppointmentController extends Controller
{
    public function index(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'appointment.view'), 403, 'Forbidden.');

        $allowedBranches = $access->allowedBranchIds($user->id, $tenantId);

        $query = DB::table('appointment')
            ->join('patient', 'patient.id', '=', 'appointment.patient_id')
            ->join('provider', 'provider.id', '=', 'appointment.provider_id')
            ->leftJoin('app_user', 'app_user.id', '=', 'provider.user_id')
            ->join('clinic_branch', 'clinic_branch.id', '=', 'appointment.branch_id')
            ->where('appointment.tenant_id', $tenantId)
            ->whereIn('appointment.branch_id', $allowedBranches)
            ->orderBy('appointment.starts_at');

        if ($branchId = $request->query('branch_id')) {
            $query->where('appointment.branch_id', $branchId);
        }
        if ($providerId = $request->query('provider_id')) {
            $query->where('appointment.provider_id', $providerId);
        }
        if ($patientId = $request->query('patient_id')) {
            $query->where('appointment.patient_id', $patientId);
        }
        if ($status = $request->query('status')) {
            $query->where('appointment.status', $status);
        }
        if ($date = $request->query('date')) {
            $query->whereDate('appointment.starts_at', $date);
        }

        $appointments = $query->get([
            'appointment.id',
            'appointment.branch_id',
            'clinic_branch.code as branch_code',
            'clinic_branch.name as branch_name',
            'appointment.patient_id',
            'patient.patient_number',
            'patient.first_name as patient_first_name',
            'patient.last_name as patient_last_name',
            'patient.phone as patient_phone',
            'appointment.provider_id',
            'app_user.first_name as provider_first_name',
            'app_user.last_name as provider_last_name',
            'appointment.appointment_type',
            'appointment.starts_at',
            'appointment.ends_at',
            'appointment.status',
            'appointment.cancellation_reason',
            'appointment.notes',
            'appointment.created_at',
        ]);

        return response()->json(['data' => $appointments]);
    }

    public function checkAvailability(Request $request, AccessService $access, AppointmentService $appointmentService): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'appointment.availability.check'), 403, 'Forbidden.');

        $validated = $request->validate([
            'branch_id' => ['required', 'uuid'],
            'provider_id' => ['required', 'uuid'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);

        $allowedBranches = $access->allowedBranchIds($user->id, $tenantId);
        abort_unless(in_array($validated['branch_id'], $allowedBranches, true), 403, 'Branch access denied.');

        $result = $appointmentService->checkAvailability(
            $tenantId,
            $validated['branch_id'],
            $validated['provider_id'],
            $validated['starts_at'],
            $validated['ends_at']
        );

        return response()->json(['data' => $result]);
    }

    public function store(StoreAppointmentRequest $request, AccessService $access, AppointmentService $appointmentService): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'appointment.create'), 403, 'Forbidden.');

        $validated = $request->validated();
        $allowedBranches = $access->allowedBranchIds($user->id, $tenantId);
        abort_unless(in_array($validated['branch_id'], $allowedBranches, true), 403, 'Branch access denied.');

        $id = $appointmentService->create($tenantId, $validated, $user->id);

        return response()->json([
            'message' => 'Appointment booked successfully.',
            'data' => ['id' => $id],
        ], 201);
    }
    public function transition(TransitionAppointmentRequest $request, string $id, AccessService $access, AppointmentService $appointmentService): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        $validated = $request->validated();
        $newStatus = $validated['status'];

        // ربط كل حالة بالصلاحية الخاصة بها من PermissionSeeder
        $permissionMap = [
            'confirmed'   => 'appointment.confirm',
            'checked_in'  => 'appointment.check_in',
            'in_progress' => 'appointment.start',
            'completed'   => 'appointment.complete',
            'cancelled'   => 'appointment.cancel',
            'no_show'     => 'appointment.no_show',
        ];

        abort_unless($access->can($user->id, $tenantId, $permissionMap[$newStatus]), 403, 'Forbidden.');

        $canOverride = $access->can($user->id, $tenantId, 'appointment.status.override');

        // US-DEN-13: إذا لم يكن المستخدم إدارياً (لا يملك appointment.create أو override)، يجب أن يكون الموعد خاصاً به كطبيب
        if (! $access->can($user->id, $tenantId, 'appointment.create') && ! $canOverride) {
            $providerId = DB::table('provider')
                ->where('tenant_id', $tenantId)
                ->where('user_id', $user->id)
                ->where('is_active', true)
                ->value('id');

            $isOwnAppt = $providerId && DB::table('appointment')
                ->where('id', $id)
                ->where('tenant_id', $tenantId)
                ->where('provider_id', $providerId)
                ->exists();

            abort_unless($isOwnAppt, 403, 'Dentists can only update status of their own appointments.');
        }

        $appointmentService->transitionStatus(
            $tenantId,
            $id,
            $newStatus,
            $user->id,
            $validated['cancellation_reason'] ?? null,
            $canOverride
        );

        return response()->json(['message' => "Appointment status updated to {$newStatus}."]);
    }


    public function history(Request $request, string $id, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'appointment.view'), 403, 'Forbidden.');

        $history = DB::table('appointment_status_history')
            ->leftJoin('app_user', 'app_user.id', '=', 'appointment_status_history.changed_by')
            ->where('appointment_status_history.tenant_id', $tenantId)
            ->where('appointment_status_history.appointment_id', $id)
            ->orderBy('appointment_status_history.changed_at')
            ->get([
                'appointment_status_history.id',
                'appointment_status_history.from_status',
                'appointment_status_history.to_status',
                'appointment_status_history.changed_at',
                'app_user.first_name as changed_by_first_name',
                'app_user.last_name as changed_by_last_name',
            ]);

        return response()->json(['data' => $history]);
    }
        public function reschedule(Request $request, string $id, AccessService $access, AppointmentService $appointmentService): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'appointment.reschedule'), 403, 'Forbidden.');

        $validated = $request->validate([
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ]);

        $appointmentService->reschedule($tenantId, $id, $validated['starts_at'], $validated['ends_at'], $user->id);

        return response()->json(['message' => 'Appointment rescheduled successfully.']);
    }
        public function whatsappReminder(Request $request, string $id, AccessService $access, \App\Services\WhatsAppLinkService $whatsApp): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'appointment.view'), 403, 'Forbidden.');

        $data = $whatsApp->appointmentReminder($tenantId, $id, $user->id);

        return response()->json(['data' => $data]);
    }


}
