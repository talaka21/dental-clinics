<?php

use App\Http\Controllers\Platform\AuthController as PlatformAuthController;
use App\Http\Controllers\Platform\TenantController;
use App\Http\Controllers\Tenant\AuthController as TenantAuthController;
use Illuminate\Support\Facades\Route;

Route::prefix('platform')->group(function () {
    Route::post('login', [PlatformAuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'platform.session'])->group(function () {
        Route::post('logout', [PlatformAuthController::class, 'logout']);
        Route::post('tenants', [TenantController::class, 'store']);
    });
});

Route::prefix('tenant')->middleware('resolve.tenant')->group(function () {
    Route::post('login', [TenantAuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'tenant.session'])->group(function () {
        Route::post('logout', [TenantAuthController::class, 'logout']);
    });
});
use App\Http\Controllers\Clinic\BranchController;

Route::prefix('clinic')
    ->middleware(['resolve.tenant', 'auth:sanctum', 'tenant.session'])
    ->group(function () {
        Route::get('branches', [BranchController::class, 'index']);
    });
