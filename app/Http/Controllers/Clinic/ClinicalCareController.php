<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Clinic\StoreClinicalNoteRequest;
use App\Http\Requests\Clinic\StorePerformedProcedureRequest;
use App\Http\Requests\Clinic\UploadVoiceNoteRequest;
use App\Http\Requests\Clinic\UploadXrayRequest;
use App\Services\AccessService;
use App\Services\ClinicalCareService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ClinicalCareController extends Controller
{
    // --- Clinical Notes ---
    public function storeNote(StoreClinicalNoteRequest $request, AccessService $access, ClinicalCareService $care): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'clinical.note.manage'), 403, 'Forbidden.');

        $id = $care->createClinicalNote($tenantId, $request->validated(), $user->id);

        return response()->json(['message' => 'Draft clinical note created.', 'data' => ['id' => $id]], 201);
    }

    public function updateNote(Request $request, string $id, AccessService $access, ClinicalCareService $care): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'clinical.note.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'note_type' => ['sometimes', 'string', 'in:soap,progress,consultation,emergency'],
            'subjective' => ['nullable', 'string'],
            'objective' => ['nullable', 'string'],
            'assessment' => ['nullable', 'string'],
            'plan' => ['nullable', 'string'],
        ]);

        $care->updateDraftNote($tenantId, $id, $validated, $user->id);

        return response()->json(['message' => 'Draft clinical note updated.']);
    }

    public function signNote(Request $request, string $id, AccessService $access, ClinicalCareService $care): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'clinical.note.manage'), 403, 'Forbidden.');

        $care->signClinicalNote($tenantId, $id, $user->id);

        return response()->json(['message' => 'Clinical note signed.']);
    }

    public function amendNote(Request $request, string $id, AccessService $access, ClinicalCareService $care): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'clinical.note.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'subjective' => ['nullable', 'string'],
            'objective' => ['nullable', 'string'],
            'assessment' => ['nullable', 'string'],
            'plan' => ['nullable', 'string'],
        ]);

        $care->amendClinicalNote($tenantId, $id, $validated, $user->id);

        return response()->json(['message' => 'Clinical note amended and previous version preserved.']);
    }

    public function noteVersions(Request $request, string $id, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'clinical.note.manage'), 403, 'Forbidden.');

        $versions = DB::table('clinical_note_version')
            ->where('tenant_id', $tenantId)
            ->where('clinical_note_id', $id)
            ->orderBy('version_number')
            ->get();

        return response()->json(['data' => $versions]);
    }

    // --- Performed Procedures ---
    public function storePerformedProcedure(StorePerformedProcedureRequest $request, AccessService $access, ClinicalCareService $care): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'clinical.procedure.record'), 403, 'Forbidden.');

        $id = $care->recordPerformedProcedure($tenantId, $request->validated(), $user->id);

        return response()->json(['message' => 'Performed procedure recorded.', 'data' => ['id' => $id]], 201);
    }

    // --- X-Rays ---
    public function uploadXray(UploadXrayRequest $request, AccessService $access, ClinicalCareService $care): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'clinical.xray.manage'), 403, 'Forbidden.');

        $res = $care->uploadXray($tenantId, $request->validated(), $request->file('file'), $user->id);

        return response()->json(['message' => 'X-ray uploaded successfully.', 'data' => $res], 201);
    }

    public function reviewXray(Request $request, string $id, AccessService $access, ClinicalCareService $care): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'clinical.xray.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'review_notes' => ['required', 'string'],
        ]);

        $reviewId = $care->reviewXray($tenantId, $id, $validated['review_notes'], $user->id);

        return response()->json(['message' => 'X-ray review recorded.', 'data' => ['id' => $reviewId]], 201);
    }

    // --- Voice Notes ---
    public function uploadVoiceNote(UploadVoiceNoteRequest $request, AccessService $access, ClinicalCareService $care): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'clinical.voice_note.manage'), 403, 'Forbidden.');

        $res = $care->uploadVoiceNote($tenantId, $request->validated(), $request->file('file'), $user->id);

        return response()->json(['message' => 'Voice note recorded.', 'data' => $res], 201);
    }

    public function confirmVoiceNote(Request $request, string $id, AccessService $access, ClinicalCareService $care): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'clinical.voice_note.manage'), 403, 'Forbidden.');

        $care->confirmVoiceNote($tenantId, $id, $user->id);

        return response()->json(['message' => 'Voice note confirmed.']);
    }
}
