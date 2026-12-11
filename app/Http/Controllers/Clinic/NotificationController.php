<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Services\AccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class NotificationController extends Controller
{
    public function index(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'notification.manage'), 403, 'Forbidden.');

        // US-SEC-31 & US-DEN-40: السكرتيرة والأدمن فقط يرون إشعارات المرضى، أما الطبيب فيرى إشعاراته الخاصة فقط
        $canSeePatientNotifs = $access->can($user->id, $tenantId, 'patient.create');

        $query = DB::table('notification')
            ->where('tenant_id', $tenantId)
            ->where(function ($q) use ($user, $canSeePatientNotifs) {
                $q->where('recipient_user_id', $user->id);
                if ($canSeePatientNotifs) {
                    $q->orWhereNotNull('patient_id');
                }
            })
            ->orderByDesc('created_at');

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        if ($type = $request->query('notification_type')) {
            $query->where('notification_type', $type);
        }

        return response()->json(['data' => $query->get()]);
    }

    public function markAsRead(Request $request, string $id, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'notification.manage'), 403, 'Forbidden.');

        $canSeePatientNotifs = $access->can($user->id, $tenantId, 'patient.create');

        $notification = DB::table('notification')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->where(function ($q) use ($user, $canSeePatientNotifs) {
                $q->where('recipient_user_id', $user->id);
                if ($canSeePatientNotifs) {
                    $q->orWhereNotNull('patient_id');
                }
            })
            ->first();

        abort_unless($notification, 404, 'Notification not found.');

        if (! $notification->read_at) {
            $now = now();
            DB::table('notification')->where('id', $id)->update(['read_at' => $now]);

            DB::table('audit_log')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'scope' => 'tenant',
                'user_id' => $user->id,
                'entity_type' => 'notification',
                'entity_id' => $id,
                'action' => 'read',
                'new_values' => json_encode(['read_at' => $now->toDateTimeString()]),
                'created_at' => $now,
            ]);
        }

        return response()->json(['message' => 'Notification marked as read.']);
    }
}
