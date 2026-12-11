<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Http\Requests\Clinic\StoreProviderRequest;
use App\Services\AccessService;
use App\Services\ProviderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProviderController extends Controller
{
    public function index(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'provider.manage'), 403, 'Forbidden.');

        $providers = DB::table('provider')
            ->leftJoin('app_user', 'app_user.id', '=', 'provider.user_id')
            ->where('provider.tenant_id', $tenantId)
            ->orderBy('provider.created_at', 'desc')
            ->get([
                'provider.id',
                'provider.user_id',
                'app_user.first_name',
                'app_user.last_name',
                'app_user.email',
                'provider.provider_type',
                'provider.specialty',
                'provider.license_number',
                'provider.is_active',
                'provider.created_at',
            ]);

        return response()->json(['data' => $providers]);
    }

    public function store(StoreProviderRequest $request, AccessService $access, ProviderService $providerService): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'provider.manage'), 403, 'Forbidden.');

        $id = $providerService->create($tenantId, $request->validated(), $user->id);

        return response()->json([
            'message' => 'Provider created successfully.',
            'data' => ['id' => $id],
        ], 201);
    }

    public function activate(Request $request, string $id, AccessService $access, ProviderService $providerService): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'provider.manage'), 403, 'Forbidden.');

        $providerService->activate($tenantId, $id, $user->id);

        return response()->json(['message' => 'Provider activated.']);
    }

    public function deactivate(Request $request, string $id, AccessService $access, ProviderService $providerService): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'provider.manage'), 403, 'Forbidden.');

        $providerService->deactivate($tenantId, $id, $user->id);

        return response()->json(['message' => 'Provider deactivated.']);
    }
}
