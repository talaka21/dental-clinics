<?php

use App\Http\Controllers\Clinic\AppointmentController;
use App\Http\Controllers\Clinic\BranchController;
use App\Http\Controllers\Clinic\DashboardController;
use App\Http\Controllers\Clinic\PatientController;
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
    // Dashboard Stats
    Route::get('/clinic/dashboard/stats', [DashboardController::class, 'stats']);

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

    // Patients
    Route::get('/clinic/patients', [PatientController::class, 'index']);
    Route::post('/clinic/patients', [PatientController::class, 'store']);
    Route::get('/clinic/patients/{id}', [PatientController::class, 'show']);
    Route::patch('/clinic/patients/{id}', [PatientController::class, 'update']);
    Route::patch('/clinic/patients/{id}/archive', [PatientController::class, 'archive']);

    // Appointments
    Route::get('/clinic/appointments', [AppointmentController::class, 'index']);
    Route::get('/clinic/appointments/availability', [AppointmentController::class, 'checkAvailability']);
    Route::post('/clinic/appointments', [AppointmentController::class, 'store']);
    Route::patch('/clinic/appointments/{id}/status', [AppointmentController::class, 'transition']);
    Route::get('/clinic/appointments/{id}/history', [AppointmentController::class, 'history']);

    // Branches
    Route::get('/clinic/branches', [BranchController::class, 'index']);
    Route::post('/clinic/branches', [BranchController::class, 'store']);

    // Staff & Roles
    Route::get('/clinic/roles', [StaffController::class, 'roles']);
});
