<?php

use App\Http\Controllers\Clinic\BranchController;
use App\Http\Controllers\Clinic\ProviderController;
use App\Http\Controllers\Clinic\ProviderScheduleController;
use App\Http\Controllers\Clinic\StaffController;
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

Route::middleware(['resolve.tenant', 'auth:sanctum', 'tenant.session'])->group(function () {
    // Branches
    Route::get('/clinic/branches', [BranchController::class, 'index']);

    // Staff
    Route::get('/clinic/staff', [StaffController::class, 'index']);
    Route::post('/clinic/staff', [StaffController::class, 'store']);
    Route::patch('/clinic/staff/{userId}/activate', [StaffController::class, 'activate']);
    Route::patch('/clinic/staff/{userId}/deactivate', [StaffController::class, 'deactivate']);

    // Providers
    Route::get('/clinic/providers', [ProviderController::class, 'index']);
    Route::post('/clinic/providers', [ProviderController::class, 'store']);
    Route::patch('/clinic/providers/{id}/activate', [ProviderController::class, 'activate']);
    Route::patch('/clinic/providers/{id}/deactivate', [ProviderController::class, 'deactivate']);

    // Provider Schedules
    Route::get('/clinic/provider-schedules', [ProviderScheduleController::class, 'index']);
    Route::post('/clinic/provider-schedules', [ProviderScheduleController::class, 'store']);
    Route::patch('/clinic/provider-schedules/{id}/deactivate', [ProviderScheduleController::class, 'deactivate']);
});
