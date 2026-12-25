<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\PlatformUserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PlatformUserController extends Controller
{
    public function resetOtp(Request $request, PlatformUserService $service, string $tenantId, string $userId): JsonResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        $service->resetTotp($tenantId, $userId, $data['reason'], $request->user()->id);

        return response()->json(['message' => 'TOTP reset. User must set it up again after sign-in.']);
    }
}
