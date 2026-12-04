<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\TenantProvisioningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TenantController extends Controller
{
    public function store(Request $request, TenantProvisioningService $service): JsonResponse
    {
        $data = $request->validate([
            'tenant_code' => ['required', 'string', 'max:50', 'alpha_dash'],
            'name' => ['required', 'string', 'max:255'],
            'legal_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'country_code' => ['required', 'alpha', 'size:2'],
            'timezone' => ['required', 'timezone'],
            'currency_code' => ['required', 'alpha', 'size:3'],
            'plan_id' => ['required', 'uuid', 'exists:plan,id'],
            'stripe_customer_id' => ['nullable', 'string', 'max:255'],
            'admin' => ['required', 'array'],
            'admin.email' => ['required', 'email', 'max:255'],
            'admin.password' => ['required', 'string', 'min:10'],
            'admin.first_name' => ['required', 'string', 'max:100'],
            'admin.last_name' => ['required', 'string', 'max:100'],
        ]);

        try {
            $tenantId = $service->create($data, $data['plan_id']);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        DB::table('audit_log')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'scope' => 'platform',
            'user_id' => $request->user()->id,
            'entity_type' => 'tenant',
            'entity_id' => $tenantId,
            'action' => 'create',
            'created_at' => now(),
        ]);

        return response()->json(['id' => $tenantId, 'status' => 'trial'], 201);
    }
}
