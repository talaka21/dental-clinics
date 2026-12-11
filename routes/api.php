<?php

use App\Http\Controllers\Clinic\AppointmentController;
use App\Http\Controllers\Clinic\BranchController;
use App\Http\Controllers\Clinic\DashboardController;
use App\Http\Controllers\Clinic\InventoryController;
use App\Http\Controllers\Clinic\PatientController;
use App\Http\Controllers\Clinic\ProviderController;
use App\Http\Controllers\Clinic\ProviderScheduleController;
use App\Http\Controllers\Clinic\StaffController;
use App\Http\Controllers\Platform\AuthController as PlatformAuthController;
use App\Http\Controllers\Platform\TenantController;
use App\Http\Controllers\Tenant\AuthController as TenantAuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Clinic\PatientConsentDocumentController;
use App\Http\Controllers\Clinic\InvoiceController;
use App\Http\Controllers\Clinic\LabController;
use App\Http\Controllers\Clinic\NotificationController;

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
    Route::patch('/clinic/appointments/{id}/reschedule', [AppointmentController::class, 'reschedule']);


    // Branches
    Route::get('/clinic/branches', [BranchController::class, 'index']);
    Route::post('/clinic/branches', [BranchController::class, 'store']);

    // Staff & Roles
    Route::get('/clinic/roles', [StaffController::class, 'roles']);



    // Patient Consents & Documents
    Route::get('/clinic/patients/{patientId}/consents', [PatientConsentDocumentController::class, 'listConsents']);
    Route::post('/clinic/patients/{patientId}/consents', [PatientConsentDocumentController::class, 'storeConsent']);
    Route::patch('/clinic/patients/{patientId}/consents/{consentId}/revoke', [PatientConsentDocumentController::class, 'revokeConsent']);

    Route::get('/clinic/patients/{patientId}/documents', [PatientConsentDocumentController::class, 'listDocuments']);
    Route::post('/clinic/patients/{patientId}/documents', [PatientConsentDocumentController::class, 'uploadDocument']);
    Route::get('/clinic/patients/{patientId}/documents/{documentId}/download', [PatientConsentDocumentController::class, 'downloadDocument']);

    // Invoices & Payments
    Route::get('/clinic/invoices', [InvoiceController::class, 'index']);
    Route::post('/clinic/invoices', [InvoiceController::class, 'store']);
    Route::get('/clinic/invoices/{id}', [InvoiceController::class, 'show']);
    Route::get('/clinic/patients/{patientId}/unbilled-procedures', [InvoiceController::class, 'unbilledProcedures']);
    Route::post('/clinic/invoices/{id}/items', [InvoiceController::class, 'addItem']);
    Route::delete('/clinic/invoices/{id}/items/{itemId}', [InvoiceController::class, 'removeItem']);
    Route::patch('/clinic/invoices/{id}/issue', [InvoiceController::class, 'issue']);
    Route::post('/clinic/invoices/{id}/payments', [InvoiceController::class, 'recordPayment']);

    // Inventory
    Route::get('/clinic/inventory/items', [InventoryController::class, 'items']);
    Route::post('/clinic/inventory/transactions', [InventoryController::class, 'recordTransaction']);
    Route::post('/clinic/inventory/consumptions', [InventoryController::class, 'recordConsumption']);
    Route::post('/clinic/inventory/shipments', [InventoryController::class, 'receiveShipment']);

    // Dental Labs & Lab Orders
    Route::get('/clinic/labs', [LabController::class, 'listLabs']);
    Route::post('/clinic/labs', [LabController::class, 'storeLab']);
    Route::put('/clinic/labs/{id}', [LabController::class, 'updateLab']);
    Route::get('/clinic/lab-orders', [LabController::class, 'listOrders']);
    Route::post('/clinic/lab-orders', [LabController::class, 'storeOrder']);
    Route::patch('/clinic/lab-orders/{id}', [LabController::class, 'updateOrder']);
    Route::patch('/clinic/lab-orders/{orderId}/issues/{issueId}/resolve', [LabController::class, 'resolveIssue']);

    // Notifications
    Route::get('/clinic/notifications', [NotificationController::class, 'index']);
    Route::patch('/clinic/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
});
