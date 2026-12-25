<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Services\AccessService;
use App\Services\BillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InvoiceController extends Controller
{
    public function index(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        // يمكن عرض الفواتير لمن يملك صلاحية إنشاء أو إصدار الفواتير أو تسجيل الدفعات
        $canView = $access->can($user->id, $tenantId, 'invoice.create')
            || $access->can($user->id, $tenantId, 'invoice.issue')
            || $access->can($user->id, $tenantId, 'payment.record');
        abort_unless($canView, 403, 'Forbidden.');

        $allowedBranches = $access->allowedBranchIds($user->id, $tenantId);

        $query = DB::table('patient_invoice')
            ->join('patient', 'patient.id', '=', 'patient_invoice.patient_id')
            ->join('clinic_branch', 'clinic_branch.id', '=', 'patient_invoice.branch_id')
            ->where('patient_invoice.tenant_id', $tenantId)
            ->whereIn('patient_invoice.branch_id', $allowedBranches)
            ->orderByDesc('patient_invoice.created_at');

        if ($patientId = $request->query('patient_id')) {
            $query->where('patient_invoice.patient_id', $patientId);
        }
        if ($status = $request->query('status')) {
            $query->where('patient_invoice.status', $status);
        }

        $invoices = $query->get([
            'patient_invoice.*',
            'patient.patient_number',
            'patient.first_name as patient_first_name',
            'patient.last_name as patient_last_name',
            'clinic_branch.code as branch_code',
            'clinic_branch.name as branch_name',
        ]);

        return response()->json(['data' => $invoices]);
    }

    public function show(Request $request, string $id, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        $canView = $access->can($user->id, $tenantId, 'invoice.create')
            || $access->can($user->id, $tenantId, 'invoice.issue')
            || $access->can($user->id, $tenantId, 'payment.record');
        abort_unless($canView, 403, 'Forbidden.');

        $allowedBranches = $access->allowedBranchIds($user->id, $tenantId);

        $invoice = DB::table('patient_invoice')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->whereIn('branch_id', $allowedBranches)
            ->first();

        abort_unless($invoice, 404, 'Invoice not found.');

        $items = DB::table('invoice_item')
            ->where('tenant_id', $tenantId)
            ->where('invoice_id', $id)
            ->orderBy('created_at')
            ->get();

        $payments = DB::table('payment')
            ->where('tenant_id', $tenantId)
            ->where('invoice_id', $id)
            ->orderBy('paid_at')
            ->get();

        return response()->json([
            'data' => [
                'invoice' => $invoice,
                'items' => $items,
                'payments' => $payments,
            ],
        ]);
    }

    public function store(Request $request, AccessService $access, BillingService $billing): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'invoice.create'), 403, 'Forbidden.');

        $validated = $request->validate([
            'branch_id' => ['required', 'uuid'],
            'patient_id' => ['required', 'uuid'],
            'appointment_id' => ['nullable', 'uuid'],
            'insurance_note' => ['nullable', 'string', 'max:1000'],
            'due_date' => ['nullable', 'date'],
        ]);

        $allowedBranches = $access->allowedBranchIds($user->id, $tenantId);
        abort_unless(in_array($validated['branch_id'], $allowedBranches, true), 403, 'Branch access denied.');

        $id = $billing->createInvoice($tenantId, $validated, $user->id);

        return response()->json(['message' => 'Draft invoice created.', 'data' => ['id' => $id]], 201);
    }

    public function unbilledProcedures(Request $request, string $patientId, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'invoice.create'), 403, 'Forbidden.');

        // C-14 & US-SEC-21 Scenario 3: عرض الإجراءات المكتملة غير المفوترة بالحقوق المسموحة فقط
        $procedures = DB::table('performed_procedure')
            ->join('procedure_catalog', 'procedure_catalog.id', '=', 'performed_procedure.procedure_id')
            ->where('performed_procedure.tenant_id', $tenantId)
            ->where('performed_procedure.patient_id', $patientId)
            ->where('performed_procedure.status', 'completed')
            ->whereNotExists(function ($q) use ($tenantId) {
                $q->select(DB::raw(1))
                  ->from('invoice_item')
                  ->join('patient_invoice', 'patient_invoice.id', '=', 'invoice_item.invoice_id')
                  ->whereColumn('invoice_item.performed_procedure_id', 'performed_procedure.id')
                  ->where('invoice_item.tenant_id', $tenantId)
                  ->where('patient_invoice.status', '!=', 'cancelled');
            })
            ->get([
                'performed_procedure.id',
                'procedure_catalog.code',
                'procedure_catalog.name',
                'performed_procedure.fee_charged',
                'performed_procedure.completed_at',
                'performed_procedure.status',
            ]);

        return response()->json(['data' => $procedures]);
    }

    public function addItem(Request $request, string $id, AccessService $access, BillingService $billing): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'invoice.create'), 403, 'Forbidden.');

        $validated = $request->validate([
            'performed_procedure_id' => ['nullable', 'uuid'],
            'procedure_id' => ['nullable', 'uuid'],
            'description' => ['required_without:performed_procedure_id', 'nullable', 'string', 'max:500'],
            'quantity' => ['sometimes', 'numeric', 'min:0.001'],
            'unit_price' => ['required_without:performed_procedure_id', 'nullable', 'numeric', 'min:0'],
            'discount_amount' => ['sometimes', 'numeric', 'min:0'],
            'tax_amount' => ['sometimes', 'numeric', 'min:0'],
        ]);

        $itemId = $billing->addItem($tenantId, $id, $validated, $user->id);

        return response()->json(['message' => 'Invoice item added.', 'data' => ['id' => $itemId]], 201);
    }

    public function removeItem(Request $request, string $id, string $itemId, AccessService $access, BillingService $billing): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'invoice.create'), 403, 'Forbidden.');

        $billing->removeItem($tenantId, $id, $itemId, $user->id);

        return response()->json(['message' => 'Invoice item removed.']);
    }

    public function issue(Request $request, string $id, AccessService $access, BillingService $billing): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'invoice.issue'), 403, 'Forbidden.');

        $billing->issueInvoice($tenantId, $id, $user->id);

        return response()->json(['message' => 'Invoice issued successfully.']);
    }

    public function recordPayment(Request $request, string $id, AccessService $access, BillingService $billing): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        abort_unless($access->can($user->id, $tenantId, 'payment.record'), 403, 'Forbidden.');

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'string', 'max:30'], // cash, card, bank_transfer
            'reference_number' => ['nullable', 'string', 'max:100'],
            'paid_at' => ['nullable', 'date'],
        ]);

        $paymentId = $billing->recordPayment($tenantId, $id, $validated, $user->id);

        return response()->json(['message' => 'Payment recorded successfully.', 'data' => ['id' => $paymentId]], 201);
    }
        public function whatsappSummary(Request $request, string $id, AccessService $access, \App\Services\WhatsAppLinkService $whatsApp): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'invoice.view'), 403, 'Forbidden.');

        $data = $whatsApp->invoiceSummary($tenantId, $id, $user->id);

        return response()->json(['data' => $data]);
    }

}
