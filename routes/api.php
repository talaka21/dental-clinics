<?php

use App\Http\Controllers\Clinic\AppointmentController;
use App\Http\Controllers\Clinic\BranchController;
use App\Http\Controllers\Clinic\ClinicalCareController;
use App\Http\Controllers\Clinic\ClinicalPatientController;
use App\Http\Controllers\Clinic\DashboardController;
use App\Http\Controllers\Clinic\FinanceController;
use App\Http\Controllers\Clinic\InventoryController;
use App\Http\Controllers\Clinic\InvoiceController;
use App\Http\Controllers\Clinic\LabController;
use App\Http\Controllers\Clinic\NotificationController;
use App\Http\Controllers\Clinic\PatientConsentDocumentController;
use App\Http\Controllers\Clinic\PatientController;
use App\Http\Controllers\Clinic\ProviderController;
use App\Http\Controllers\Clinic\ProviderScheduleController;
use App\Http\Controllers\Clinic\StaffController;
use App\Http\Controllers\Clinic\TreatmentPlanController;
use App\Http\Controllers\Clinic\AdminExtendedController;
use App\Http\Controllers\Platform\AuthController as PlatformAuthController;
use App\Http\Controllers\Platform\TenantController;
use App\Http\Controllers\Tenant\AuthController as TenantAuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Platform\PlatformUserController;

Route::prefix('platform')->group(function () {
    Route::post('login', [PlatformAuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'platform.session'])->group(function () {
        Route::post('logout', [PlatformAuthController::class, 'logout']);
        Route::post('tenants', [TenantController::class, 'store']);
        Route::post('tenants/{tenantId}/users/{userId}/reset-otp', [PlatformUserController::class, 'resetOtp']);
    });
});

Route::prefix('tenant')->middleware('resolve.tenant')->group(function () {
    Route::post('login', [TenantAuthController::class, 'login']);
    Route::post('password/forgot', [TenantAuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
    Route::post('password/reset', [TenantAuthController::class, 'resetPassword'])->middleware('throttle:5,1');
    Route::post('verify-otp', [TenantAuthController::class, 'verifyOtp'])->middleware('throttle:5,1');
    Route::middleware(['auth:sanctum', 'tenant.session'])->group(function () {
        Route::post('logout', [TenantAuthController::class, 'logout']);
        Route::post('change-password', [TenantAuthController::class, 'changePassword']);
        Route::post('otp/setup', [TenantAuthController::class, 'otpSetup']);
        Route::post('otp/confirm', [TenantAuthController::class, 'otpConfirm']);
    });
});

Route::middleware(['resolve.tenant', 'auth:sanctum', 'tenant.session'])->group(function () {
    // Dashboard Stats
    Route::get('/clinic/dashboard/stats', [DashboardController::class, 'stats']);

    // Branches
    Route::get('/clinic/branches', [BranchController::class, 'index']);
    Route::post('/clinic/branches', [BranchController::class, 'store']);

    // Staff & Roles
    Route::get('/clinic/roles', [StaffController::class, 'roles']);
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

    // Patient Consents & Documents
    Route::get('/clinic/patients/{patientId}/consents', [PatientConsentDocumentController::class, 'listConsents']);
    Route::post('/clinic/patients/{patientId}/consents', [PatientConsentDocumentController::class, 'storeConsent']);
    Route::patch('/clinic/patients/{patientId}/consents/{consentId}/revoke', [PatientConsentDocumentController::class, 'revokeConsent']);

    Route::get('/clinic/patients/{patientId}/documents', [PatientConsentDocumentController::class, 'listDocuments']);
    Route::post('/clinic/patients/{patientId}/documents', [PatientConsentDocumentController::class, 'uploadDocument']);
    Route::get('/clinic/patients/{patientId}/documents/{documentId}/download', [PatientConsentDocumentController::class, 'downloadDocument']);

    // Appointments
    Route::get('/clinic/appointments', [AppointmentController::class, 'index']);
    Route::get('/clinic/appointments/availability', [AppointmentController::class, 'checkAvailability']);
    Route::post('/clinic/appointments', [AppointmentController::class, 'store']);
    Route::patch('/clinic/appointments/{id}/status', [AppointmentController::class, 'transition']);
    Route::get('/clinic/appointments/{id}/whatsapp-reminder', [AppointmentController::class, 'whatsappReminder']);

    Route::get('/clinic/appointments/{id}/history', [AppointmentController::class, 'history']);
    Route::patch('/clinic/appointments/{id}/reschedule', [AppointmentController::class, 'reschedule']);

    // Invoices & Payments
    Route::get('/clinic/invoices', [InvoiceController::class, 'index']);
    Route::post('/clinic/invoices', [InvoiceController::class, 'store']);
    Route::get('/clinic/invoices/{id}', [InvoiceController::class, 'show']);
    Route::get('/clinic/patients/{patientId}/unbilled-procedures', [InvoiceController::class, 'unbilledProcedures']);
    Route::get('/clinic/invoices/{id}/whatsapp-summary', [InvoiceController::class, 'whatsappSummary']);

    Route::post('/clinic/invoices/{id}/items', [InvoiceController::class, 'addItem']);
    Route::delete('/clinic/invoices/{id}/items/{itemId}', [InvoiceController::class, 'removeItem']);
    Route::patch('/clinic/invoices/{id}/issue', [InvoiceController::class, 'issue']);
    Route::post('/clinic/invoices/{id}/payments', [InvoiceController::class, 'recordPayment']);

    // Financial Manager: Cancel, Credit Notes, Financial History & Expenses
    Route::patch('/clinic/invoices/{id}/cancel', [FinanceController::class, 'cancelInvoice']);
    Route::post('/clinic/invoices/{id}/credit-notes', [FinanceController::class, 'issueCreditNote']);
    Route::get('/clinic/patients/{patientId}/financial-history', [FinanceController::class, 'patientFinancialHistory']);
    Route::post('/clinic/expenses', [FinanceController::class, 'storeExpense']);

    // Inventory
    Route::get('/clinic/inventory/items', [InventoryController::class, 'items']);
    Route::post('/clinic/inventory/transactions', [InventoryController::class, 'recordTransaction']);
    Route::post('/clinic/inventory/consumptions', [InventoryController::class, 'recordConsumption']);
    Route::post('/clinic/inventory/shipments', [InventoryController::class, 'receiveShipment']);

    // Suppliers & Admin Inventory Management
    Route::get('/clinic/suppliers', [FinanceController::class, 'listSuppliers']);
    Route::post('/clinic/suppliers', [FinanceController::class, 'storeSupplier']);
    Route::patch('/clinic/suppliers/{id}', [FinanceController::class, 'updateSupplier']);
    Route::post('/clinic/inventory/items', [FinanceController::class, 'storeInventoryItem']);
    Route::patch('/clinic/inventory/items/{id}', [FinanceController::class, 'updateInventoryItem']);
    Route::patch('/clinic/inventory/lots/{id}', [FinanceController::class, 'updateInventoryLot']);
    Route::post('/clinic/inventory/admin-transactions', [FinanceController::class, 'recordAdminStockTransaction']);

    // Dental Labs & Lab Orders
    Route::get('/clinic/labs', [LabController::class, 'listLabs']);
    Route::post('/clinic/labs', [LabController::class, 'storeLab']);
    Route::put('/clinic/labs/{id}', [LabController::class, 'updateLab']);
    Route::get('/clinic/lab-orders', [LabController::class, 'listOrders']);
    Route::post('/clinic/lab-orders', [LabController::class, 'storeOrder']);
    Route::patch('/clinic/lab-orders/{id}', [LabController::class, 'updateOrder']);
    Route::patch('/clinic/lab-orders/{orderId}/issues/{issueId}/resolve', [LabController::class, 'resolveIssue']);
    Route::get('/clinic/lab-orders/{orderId}/files', [LabController::class, 'listOrderFiles']);
    Route::post('/clinic/lab-orders/{orderId}/files', [LabController::class, 'uploadOrderFile']);
    Route::post('/clinic/lab-orders/{orderId}/issues', [LabController::class, 'reportIssue']);

    // Notifications
    Route::get('/clinic/notifications', [NotificationController::class, 'index']);
    Route::patch('/clinic/notifications/{id}/read', [NotificationController::class, 'markAsRead']);

    // Clinical Patient Records (Dentist)
    Route::post('/clinic/patients/{patientId}/medical-history', [ClinicalPatientController::class, 'storeMedicalHistory']);
    Route::patch('/clinic/patients/{patientId}/medical-history/{historyId}', [ClinicalPatientController::class, 'updateMedicalHistory']);
    Route::post('/clinic/patients/{patientId}/allergies', [ClinicalPatientController::class, 'storeAllergy']);
    Route::patch('/clinic/patients/{patientId}/allergies/{allergyId}/resolve', [ClinicalPatientController::class, 'resolveAllergy']);
    Route::post('/clinic/patients/{patientId}/dental-chart', [ClinicalPatientController::class, 'storeDentalChart']);
    Route::get('/clinic/patients/{patientId}/clinical-history', [ClinicalPatientController::class, 'clinicalHistory']);

    // Procedure Catalog & Materials
    Route::get('/clinic/procedures', [TreatmentPlanController::class, 'listProcedures']);
    Route::post('/clinic/procedures', [TreatmentPlanController::class, 'storeProcedure']);
    Route::patch('/clinic/procedures/{id}', [TreatmentPlanController::class, 'updateProcedure']);
    Route::post('/clinic/procedures/{procedureId}/materials', [TreatmentPlanController::class, 'upsertProcedureMaterial']);

    // Treatment Plans
    Route::post('/clinic/treatment-plans', [TreatmentPlanController::class, 'storePlan']);
    Route::get('/clinic/treatment-plans/{id}', [TreatmentPlanController::class, 'showPlan']);
    Route::post('/clinic/treatment-plans/{planId}/phases', [TreatmentPlanController::class, 'addPhase']);
    Route::post('/clinic/treatment-plans/{planId}/steps', [TreatmentPlanController::class, 'addStep']);
    Route::patch('/clinic/treatment-plans/{planId}/status', [TreatmentPlanController::class, 'updatePlanStatus']);
    Route::post('/clinic/treatment-plans/{planId}/accept', [TreatmentPlanController::class, 'acceptPlan']);

    // Clinical Notes, Performed Procedures, X-Rays & Voice Notes
    Route::post('/clinic/clinical-notes', [ClinicalCareController::class, 'storeNote']);
    Route::patch('/clinic/clinical-notes/{id}', [ClinicalCareController::class, 'updateNote']);
    Route::post('/clinic/clinical-notes/{id}/sign', [ClinicalCareController::class, 'signNote']);
    Route::post('/clinic/clinical-notes/{id}/amend', [ClinicalCareController::class, 'amendNote']);
    Route::get('/clinic/clinical-notes/{id}/versions', [ClinicalCareController::class, 'noteVersions']);
    Route::post('/clinic/performed-procedures', [ClinicalCareController::class, 'storePerformedProcedure']);
    Route::post('/clinic/xrays', [ClinicalCareController::class, 'uploadXray']);
    Route::post('/clinic/xrays/{id}/reviews', [ClinicalCareController::class, 'reviewXray']);
    Route::post('/clinic/voice-notes', [ClinicalCareController::class, 'uploadVoiceNote']);
    Route::post('/clinic/voice-notes/{id}/confirm', [ClinicalCareController::class, 'confirmVoiceNote']);

    // Feature Bank, Subscription & Stripe Checkout
    Route::get('/clinic/features', [FinanceController::class, 'features']);
    Route::get('/clinic/subscription', [FinanceController::class, 'subscription']);
    Route::post('/clinic/subscription/pay', [FinanceController::class, 'paySubscription']);

    // Financial & Operational Reports
    Route::post('/clinic/reports/run', [FinanceController::class, 'runReport']);
    Route::get('/clinic/reports/history', [FinanceController::class, 'reportHistory']);

    // Current User Context & Extended Admin APIs
    Route::get('/clinic/me', [AdminExtendedController::class, 'me']);
    Route::patch('/clinic/patients/{id}/unarchive', [AdminExtendedController::class, 'unarchivePatient']);
    Route::patch('/clinic/branches/{id}', [AdminExtendedController::class, 'updateBranch']);
    Route::patch('/clinic/branches/{id}/deactivate', [AdminExtendedController::class, 'deactivateBranch']);
    Route::get('/clinic/permissions', [AdminExtendedController::class, 'listPermissions']);
    Route::post('/clinic/roles', [AdminExtendedController::class, 'storeRole']);
    Route::get('/clinic/settings', [AdminExtendedController::class, 'getSettings']);
    Route::patch('/clinic/settings', [AdminExtendedController::class, 'updateSettings']);
    Route::patch('/clinic/features/{featureId}/toggle', [AdminExtendedController::class, 'toggleFeature']);
    Route::get('/clinic/audit-logs', [AdminExtendedController::class, 'auditLogs']);

    Route::post('/clinic/voice-notes/transcribe', [ClinicalCareController::class, 'transcribeVoiceNote']);
});
Route::post('/webhooks/stripe', [FinanceController::class, 'stripeWebhook']);
