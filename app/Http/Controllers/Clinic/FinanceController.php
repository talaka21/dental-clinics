<?php

namespace App\Http\Controllers\Clinic;

use App\Http\Controllers\Controller;
use App\Services\AccessService;
use App\Services\BillingService;
use App\Services\FinancialManagementService;
use App\Services\StripeBillingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FinanceController extends Controller
{
    public function cancelInvoice(Request $request, string $id, AccessService $access, BillingService $billing): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'invoice.cancel'), 403, 'Forbidden.');

        $billing->cancelInvoice($tenantId, $id, $user->id);

        return response()->json(['message' => 'Invoice cancelled successfully.']);
    }

    public function issueCreditNote(Request $request, string $id, AccessService $access, BillingService $billing): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'invoice.credit_note.issue'), 403, 'Forbidden.');

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $cnId = $billing->issueCreditNote($tenantId, $id, (float) $validated['amount'], $validated['reason'], $user->id);

        return response()->json(['message' => 'Credit note issued successfully.', 'data' => ['id' => $cnId]], 201);
    }

    public function patientFinancialHistory(Request $request, string $patientId, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'financial.history.view'), 403, 'Forbidden.');

        $invoices = DB::table('patient_invoice')
            ->where('tenant_id', $tenantId)
            ->where('patient_id', $patientId)
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($inv) {
                $inv->balance = round((float) $inv->total_amount - (float) $inv->amount_paid, 2);
                return $inv;
            });

        $payments = DB::table('payment')
            ->where('tenant_id', $tenantId)
            ->where('patient_id', $patientId)
            ->orderByDesc('paid_at')
            ->get();

        $creditNotes = DB::table('credit_note')
            ->join('patient_invoice', 'patient_invoice.id', '=', 'credit_note.invoice_id')
            ->where('credit_note.tenant_id', $tenantId)
            ->where('patient_invoice.patient_id', $patientId)
            ->orderByDesc('credit_note.created_at')
            ->get(['credit_note.id', 'credit_note.invoice_id', 'credit_note.credit_number', 'credit_note.amount', 'credit_note.reason', 'credit_note.created_at']);

        return response()->json([
            'data' => [
                'invoices' => $invoices,
                'payments' => $payments,
                'credit_notes' => $creditNotes,
            ],
        ]);
    }

    public function storeExpense(Request $request, AccessService $access, BillingService $billing): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'expense.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'branch_id' => ['nullable', 'uuid'],
            'supplier_id' => ['nullable', 'uuid'],
            'category' => ['required', 'string', 'max:100'],
            'description' => ['required', 'string', 'max:500'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'expense_date' => ['required', 'date'],
            'payment_method' => ['required', 'string', 'max:30'],
            'receipt_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
        ]);

        if (! empty($validated['branch_id'])) {
            $allowedBranches = $access->allowedBranchIds($user->id, $tenantId);
            abort_unless(in_array($validated['branch_id'], $allowedBranches, true), 403, 'Branch access denied.');
        }

        $id = $billing->recordExpense($tenantId, $validated, $request->file('receipt_file'), $user->id);

        return response()->json(['message' => 'Clinic expense recorded.', 'data' => ['id' => $id]], 201);
    }

    public function listSuppliers(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'inventory.supplier.manage'), 403, 'Forbidden.');

        return response()->json(['data' => DB::table('supplier')->where('tenant_id', $tenantId)->orderBy('name')->get()]);
    }

    public function storeSupplier(Request $request, AccessService $access, FinancialManagementService $fin): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'inventory.supplier.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $id = $fin->saveSupplier($tenantId, $validated, $user->id);

        return response()->json(['message' => 'Supplier created.', 'data' => ['id' => $id]], 201);
    }

    public function updateSupplier(Request $request, string $id, AccessService $access, FinancialManagementService $fin): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'inventory.supplier.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $fin->saveSupplier($tenantId, $validated, $user->id, $id);

        return response()->json(['message' => 'Supplier updated.']);
    }

    public function storeInventoryItem(Request $request, AccessService $access, FinancialManagementService $fin): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'inventory.item.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'unit' => ['required', 'string', 'max:30'],
            'tracking_type' => ['sometimes', 'string', 'in:standard,lot'],
            'unit_cost' => ['sometimes', 'numeric', 'min:0'],
            'reorder_point' => ['sometimes', 'numeric', 'min:0'],
            'reorder_quantity' => ['sometimes', 'numeric', 'min:0'],
            'expiry_alert_days' => ['nullable', 'integer', 'min:1'],
            'preferred_supplier_id' => ['nullable', 'uuid'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $id = $fin->saveInventoryItem($tenantId, $validated, $user->id);

        return response()->json(['message' => 'Inventory item created.', 'data' => ['id' => $id]], 201);
    }

    public function updateInventoryItem(Request $request, string $id, AccessService $access, FinancialManagementService $fin): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'inventory.item.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'unit' => ['sometimes', 'string', 'max:30'],
            'unit_cost' => ['sometimes', 'numeric', 'min:0'],
            'reorder_point' => ['sometimes', 'numeric', 'min:0'],
            'reorder_quantity' => ['sometimes', 'numeric', 'min:0'],
            'expiry_alert_days' => ['nullable', 'integer', 'min:1'],
            'preferred_supplier_id' => ['nullable', 'uuid'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $fin->saveInventoryItem($tenantId, $validated, $user->id, $id);

        return response()->json(['message' => 'Inventory item updated.']);
    }

    public function updateInventoryLot(Request $request, string $id, AccessService $access, FinancialManagementService $fin): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'inventory.lot.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'status' => ['sometimes', 'string', 'in:available,quarantined,expired,depleted'],
            'expiry_date' => ['nullable', 'date'],
        ]);

        $fin->updateLotStatus($tenantId, $id, $validated, $user->id);

        return response()->json(['message' => 'Inventory lot updated.']);
    }

    public function recordAdminStockTransaction(Request $request, AccessService $access, FinancialManagementService $fin): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'inventory.item.manage'), 403, 'Forbidden.');

        $validated = $request->validate([
            'branch_id' => ['required', 'uuid'],
            'item_id' => ['required', 'uuid'],
            'lot_id' => ['nullable', 'uuid'],
            'type' => ['required', 'string', 'in:purchase,consumption,return,adjustment,transfer,expiry'],
            'direction' => ['nullable', 'string', 'in:in,out'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $id = $fin->recordAdminInventoryTransaction($tenantId, $validated, $user->id);

        return response()->json(['message' => 'Stock movement recorded.', 'data' => ['id' => $id]], 201);
    }

    public function features(Request $request, AccessService $access, FinancialManagementService $fin): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'feature.view'), 403, 'Forbidden.');

        return response()->json(['data' => $fin->getFeaturesAndUsage($tenantId)]);
    }

    public function subscription(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'subscription.view'), 403, 'Forbidden.');

        $current = DB::table('tenant_subscription')
            ->join('plan', 'plan.id', '=', 'tenant_subscription.plan_id')
            ->where('tenant_subscription.tenant_id', $tenantId)
            ->orderByDesc('tenant_subscription.created_at')
            ->first(['tenant_subscription.id', 'tenant_subscription.plan_id', 'plan.name as plan_name', 'tenant_subscription.status', 'tenant_subscription.period_start', 'tenant_subscription.period_end']);

        $history = DB::table('tenant_subscription')
            ->join('plan', 'plan.id', '=', 'tenant_subscription.plan_id')
            ->where('tenant_subscription.tenant_id', $tenantId)
            ->orderByDesc('tenant_subscription.created_at')
            ->get(['tenant_subscription.id', 'tenant_subscription.plan_id', 'plan.name as plan_name', 'tenant_subscription.status', 'tenant_subscription.period_start', 'tenant_subscription.period_end', 'tenant_subscription.created_at']);

        return response()->json(['data' => ['current' => $current, 'history' => $history]]);
    }

    public function paySubscription(Request $request, AccessService $access, StripeBillingService $stripeBilling): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'subscription.pay'), 403, 'Forbidden.');

        $validated = $request->validate([
            'plan_code' => ['nullable', 'string', 'max:50'],
        ]);

        $checkout = $stripeBilling->createCheckoutSession($tenantId, $user->id, $validated['plan_code'] ?? null);

        return response()->json(['message' => 'Stripe checkout session created.', 'data' => $checkout]);
    }

    public function stripeWebhook(Request $request, StripeBillingService $stripeBilling): JsonResponse
    {
        $result = $stripeBilling->handleWebhook(
            $request->getContent(),
            $request->header('Stripe-Signature')
        );

        return response()->json($result);
    }

    public function runReport(Request $request, AccessService $access, FinancialManagementService $fin): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');

        $validated = $request->validate([
            'report_type' => ['required', 'string', 'in:financial_summary,expense_report,inventory_report,operational_summary'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'branch_id' => ['nullable', 'uuid'],
            'category' => ['nullable', 'string'],
        ]);

        $permMap = [
            'financial_summary' => 'financial.report.view',
            'expense_report' => 'expense.report.view',
            'inventory_report' => 'inventory.report.view',
            'operational_summary' => 'report.clinic.generate',
        ];
        abort_unless($access->can($user->id, $tenantId, $permMap[$validated['report_type']]), 403, 'Forbidden.');

        $allowedBranches = $access->allowedBranchIds($user->id, $tenantId);
        $report = $fin->generateReport($tenantId, $validated['report_type'], $validated, $allowedBranches, $user->id);

        return response()->json(['data' => $report]);
    }

    public function reportHistory(Request $request, AccessService $access): JsonResponse
    {
        $user = $request->user();
        $tenantId = $request->attributes->get('tenant_id');
        abort_unless($access->can($user->id, $tenantId, 'report.clinic.generate'), 403, 'Forbidden.');

        $runs = DB::table('report_run')->where('tenant_id', $tenantId)->orderByDesc('generated_at')->limit(50)->get();

        return response()->json(['data' => $runs]);
    }
}
