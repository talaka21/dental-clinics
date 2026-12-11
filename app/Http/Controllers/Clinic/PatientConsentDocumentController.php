<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Services\AccessService;
use App\Services\PatientDocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PatientConsentDocumentController extends Controller
{
    public function listConsents(Request $request, string $patientId, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'patient.view'), 403, 'Forbidden.');

        $consents = DB::table('patient_consent')
            ->leftJoin('app_user', 'app_user.id', '=', 'patient_consent.consented_by')
            ->where('patient_consent.tenant_id', $tenantId)
            ->where('patient_consent.patient_id', $patientId)
            ->orderByDesc('patient_consent.consented_at')
            ->get([
                'patient_consent.*',
                'app_user.first_name as consented_by_first_name',
                'app_user.last_name as consented_by_last_name',
            ]);

        return response()->json(['data' => $consents]);
    }

    public function storeConsent(Request $request, string $patientId, AccessService $access, PatientDocumentService $service): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'patient.consent.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'consent_type' => ['required', 'string', 'max:50'],
            'method' => ['required', 'string', 'in:written,electronic,verbal'],
            'related_treatment_plan_id' => ['nullable', 'uuid'],
            'document_id' => ['nullable', 'uuid'],
        ]);

        $id = $service->recordConsent($tenantId, $patientId, $validated, $user->id);

        return response()->json(['message' => 'Consent recorded.', 'data' => ['id' => $id]], 201);
    }

    public function revokeConsent(Request $request, string $patientId, string $consentId, AccessService $access, PatientDocumentService $service): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'patient.consent.manage'), 403, 'Forbidden.');

        $service->revokeConsent($tenantId, $patientId, $consentId, $user->id);

        return response()->json(['message' => 'Consent revoked.']);
    }

    public function listDocuments(Request $request, string $patientId, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'patient.document.view'), 403, 'Forbidden.');

        $docs = DB::table('patient_document')
            ->join('file_object', 'file_object.id', '=', 'patient_document.file_id')
            ->leftJoin('app_user', 'app_user.id', '=', 'patient_document.uploaded_by')
            ->where('patient_document.tenant_id', $tenantId)
            ->where('patient_document.patient_id', $patientId)
            ->orderByDesc('patient_document.uploaded_at')
            ->get([
                'patient_document.id',
                'patient_document.document_type',
                'patient_document.uploaded_at',
                'file_object.id as file_id',
                'file_object.original_name',
                'file_object.mime_type',
                'file_object.size_bytes',
                'app_user.first_name as uploaded_by_first_name',
                'app_user.last_name as uploaded_by_last_name',
            ]);

        return response()->json(['data' => $docs]);
    }

    public function uploadDocument(Request $request, string $patientId, AccessService $access, PatientDocumentService $service): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'patient.document.upload'), 403, 'Forbidden.');

        $request->validate([
            'document_type' => ['required', 'string', 'max:50'],
            'file' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,webp,doc,docx', 'max:10240'], // 10MB max
        ]);

        $res = $service->uploadDocument($tenantId, $patientId, $request->file('file'), $request->input('document_type'), $user->id);

        return response()->json(['message' => 'Document uploaded successfully.', 'data' => $res], 201);
    }

    public function downloadDocument(Request $request, string $patientId, string $documentId, AccessService $access): StreamedResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'patient.document.view'), 403, 'Forbidden.');

        $doc = DB::table('patient_document')
            ->join('file_object', 'file_object.id', '=', 'patient_document.file_id')
            ->where('patient_document.id', $documentId)
            ->where('patient_document.tenant_id', $tenantId)
            ->where('patient_document.patient_id', $patientId)
            ->first(['file_object.storage_key', 'file_object.original_name', 'patient_document.id']);

        abort_unless($doc && Storage::disk('local')->exists($doc->storage_key), 404, 'File not found.');

        // تسجيل الوصول للملف في audit_log (US-SEC-08 Scenario 2)
        DB::table('audit_log')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'scope' => 'tenant',
            'user_id' => $user->id,
            'entity_type' => 'patient_document',
            'entity_id' => $doc->id,
            'action' => 'download',
            'new_values' => json_encode(['original_name' => $doc->original_name]),
            'created_at' => now(),
        ]);

        return Storage::disk('local')->download($doc->storage_key, $doc->original_name);
    }
}
