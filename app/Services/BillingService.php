<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillingService
{
    public function createInvoice(string $tenantId, array $data, string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $data, $actorUserId) {
            $tenant = DB::table('tenant')->where('id', $tenantId)->first();

            $patientExists = DB::table('patient')
                ->where('id', $data['patient_id'])
                ->where('tenant_id', $tenantId)
                ->exists();
            if (! $patientExists) {
                throw ValidationException::withMessages(['patient_id' => 'Patient not found.']);
            }

            $branchExists = DB::table('clinic_branch')
                ->where('id', $data['branch_id'])
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->exists();
            if (! $branchExists) {
                throw ValidationException::withMessages(['branch_id' => 'Branch is inactive or not found.']);
            }

            if (! empty($data['appointment_id'])) {
                $apptExists = DB::table('appointment')
                    ->where('id', $data['appointment_id'])
                    ->where('tenant_id', $tenantId)
                    ->where('patient_id', $data['patient_id'])
                    ->exists();
                if (! $apptExists) {
                    throw ValidationException::withMessages(['appointment_id' => 'Invalid appointment for this patient.']);
                }
            }

            $count = DB::table('patient_invoice')->where('tenant_id', $tenantId)->lockForUpdate()->count();
            $invoiceNumber = 'INV-' . date('Y') . '-' . str_pad((string) ($count + 1), 5, '0', STR_PAD_LEFT);

            $id = (string) Str::uuid();
            $now = now();

            DB::table('patient_invoice')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'branch_id' => $data['branch_id'],
                'patient_id' => $data['patient_id'],
                'appointment_id' => $data['appointment_id'] ?? null,
                'invoice_number' => $invoiceNumber,
                'status' => 'draft',
                'currency_code' => $tenant->currency_code ?? 'USD',
                'subtotal' => 0,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'total_amount' => 0,
                'amount_paid' => 0,
                'insurance_note' => $data['insurance_note'] ?? null,
                'due_date' => $data['due_date'] ?? null,
                'issued_at' => null,
                'created_by' => $actorUserId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->audit($tenantId, $data['branch_id'], $actorUserId, 'patient_invoice', $id, 'create', [
                'invoice_number' => $invoiceNumber,
                'patient_id' => $data['patient_id'],
                'status' => 'draft',
            ]);

            return $id;
        });
    }

    public function addItem(string $tenantId, string $invoiceId, array $data, string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $invoiceId, $data, $actorUserId) {
            $invoice = DB::table('patient_invoice')
                ->where('id', $invoiceId)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();

            if (! $invoice) {
                throw ValidationException::withMessages(['invoice' => 'Invoice not found.']);
            }

            if ($invoice->status !== 'draft') {
                throw ValidationException::withMessages(['status' => 'Items can only be added or modified while invoice is in draft status.']);
            }

            $description = $data['description'] ?? null;
            $quantity = (float) ($data['quantity'] ?? 1);
            $unitPrice = isset($data['unit_price']) ? (float) $data['unit_price'] : null;
            $procedureId = $data['procedure_id'] ?? null;
            $performedProcedureId = $data['performed_procedure_id'] ?? null;

            // إذا رُبط بإجراء منفّذ مكتمل (US-SEC-21 Scenario 3 & 4)
            if ($performedProcedureId) {
                $perf = DB::table('performed_procedure')
                    ->join('procedure_catalog', 'procedure_catalog.id', '=', 'performed_procedure.procedure_id')
                    ->where('performed_procedure.id', $performedProcedureId)
                    ->where('performed_procedure.tenant_id', $tenantId)
                    ->where('performed_procedure.patient_id', $invoice->patient_id)
                    ->where('performed_procedure.status', 'completed')
                    ->first([
                        'performed_procedure.id',
                        'performed_procedure.procedure_id',
                        'performed_procedure.fee_charged',
                        'procedure_catalog.name as procedure_name',
                    ]);

                if (! $perf) {
                    throw ValidationException::withMessages(['performed_procedure_id' => 'Completed performed procedure not found for this patient.']);
                }

                // التحقق من قاعدة: إجراء واحد = بند فاتورة واحد غير ملغى (US-SEC-21 Scenario 4)
                $alreadyBilled = DB::table('invoice_item')
                    ->join('patient_invoice', 'patient_invoice.id', '=', 'invoice_item.invoice_id')
                    ->where('invoice_item.tenant_id', $tenantId)
                    ->where('invoice_item.performed_procedure_id', $performedProcedureId)
                    ->where('patient_invoice.status', '!=', 'cancelled')
                    ->exists();

                if ($alreadyBilled) {
                    throw ValidationException::withMessages(['performed_procedure_id' => 'This performed procedure is already linked to another active invoice item.']);
                }

                $procedureId = $perf->procedure_id;
                $description = $description ?: $perf->procedure_name;
                $quantity = 1;
                $unitPrice = $unitPrice ?? (float) $perf->fee_charged;
            }

            if (empty($description) || $unitPrice === null) {
                throw ValidationException::withMessages(['description' => 'Description and unit_price are required.']);
            }

            $itemId = (string) Str::uuid();
            $discount = (float) ($data['discount_amount'] ?? 0);
            $tax = (float) ($data['tax_amount'] ?? 0);

            DB::table('invoice_item')->insert([
                'id' => $itemId,
                'tenant_id' => $tenantId,
                'invoice_id' => $invoiceId,
                'performed_procedure_id' => $performedProcedureId,
                'procedure_id' => $procedureId,
                'description' => $description,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'discount_amount' => $discount,
                'tax_amount' => $tax,
                'created_at' => now(),
            ]);

            $this->recalculateInvoiceTotals($tenantId, $invoiceId);

            $this->audit($tenantId, $invoice->branch_id, $actorUserId, 'invoice_item', $itemId, 'create', [
                'invoice_id' => $invoiceId,
                'description' => $description,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
            ]);

            return $itemId;
        });
    }

    public function removeItem(string $tenantId, string $invoiceId, string $itemId, string $actorUserId): void
    {
        DB::transaction(function () use ($tenantId, $invoiceId, $itemId, $actorUserId) {
            $invoice = DB::table('patient_invoice')
                ->where('id', $invoiceId)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();

            if (! $invoice || $invoice->status !== 'draft') {
                throw ValidationException::withMessages(['status' => 'Items can only be removed while invoice is in draft status.']);
            }

            $deleted = DB::table('invoice_item')
                ->where('id', $itemId)
                ->where('invoice_id', $invoiceId)
                ->where('tenant_id', $tenantId)
                ->delete();

            if (! $deleted) {
                throw ValidationException::withMessages(['item' => 'Invoice item not found.']);
            }

            $this->recalculateInvoiceTotals($tenantId, $invoiceId);

            $this->audit($tenantId, $invoice->branch_id, $actorUserId, 'invoice_item', $itemId, 'delete', [
                'invoice_id' => $invoiceId,
            ]);
        });
    }

    public function issueInvoice(string $tenantId, string $invoiceId, string $actorUserId): void
    {
        DB::transaction(function () use ($tenantId, $invoiceId, $actorUserId) {
            $invoice = DB::table('patient_invoice')
                ->where('id', $invoiceId)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();

            if (! $invoice || $invoice->status !== 'draft') {
                throw ValidationException::withMessages(['status' => 'Only draft invoices can be issued.']);
            }

            $hasItems = DB::table('invoice_item')->where('invoice_id', $invoiceId)->exists();
            if (! $hasItems || (float) $invoice->total_amount <= 0) {
                throw ValidationException::withMessages(['items' => 'Cannot issue an empty or zero-total invoice.']);
            }

            $now = now();
            DB::table('patient_invoice')->where('id', $invoiceId)->update([
                'status' => 'issued',
                'issued_at' => $now,
                'updated_at' => $now,
            ]);
            $this->audit($tenantId, $invoice->branch_id, $actorUserId, 'patient_invoice', $invoiceId, 'issue', [
                'status' => 'issued',
                'total_amount' => $invoice->total_amount,
            ]);
        });
    }
    public function recordPayment(string $tenantId, string $invoiceId, array $data, string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $invoiceId, $data, $actorUserId) {
            $invoice = DB::table('patient_invoice')
                ->where('id', $invoiceId)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();
            if (! $invoice) {
                throw ValidationException::withMessages(['invoice' => 'Invoice not found.']);
            }
            if (! in_array($invoice->status, ['issued', 'partially_paid'], true)) {
                throw ValidationException::withMessages([
                    'status' => "Payments can only be recorded on 'issued' or 'partially_paid' invoices.",
                ]);
            }
            $amount = round((float) $data['amount'], 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Payment amount must be greater than zero.']);
            }
            $newAmountPaid = round((float) $invoice->amount_paid + $amount, 2);
            $totalAmount = round((float) $invoice->total_amount, 2);
            if ($newAmountPaid > $totalAmount) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment exceeds remaining invoice balance.',
                ]);
            }
            $newStatus = ($newAmountPaid >= $totalAmount) ? 'paid' : 'partially_paid';
            $paymentId = (string) Str::uuid();
            $now = now();
            DB::table('payment')->insert([
                'id' => $paymentId,
                'tenant_id' => $tenantId,
                'invoice_id' => $invoiceId,
                'patient_id' => $invoice->patient_id,
                'amount' => $amount,
                'currency_code' => $invoice->currency_code,
                'payment_method' => $data['payment_method'],
                'reference_number' => $data['reference_number'] ?? null,
                'paid_at' => $data['paid_at'] ?? $now,
                'received_by' => $actorUserId,
                'created_at' => $now,
            ]);
            DB::table('patient_invoice')->where('id', $invoiceId)->update([
                'amount_paid' => $newAmountPaid,
                'status' => $newStatus,
                'updated_at' => $now,
            ]);
            $this->audit($tenantId, $invoice->branch_id, $actorUserId, 'payment', $paymentId, 'create', [
                'invoice_id' => $invoiceId,
                'amount' => $amount,
                'new_amount_paid' => $newAmountPaid,
                'invoice_status' => $newStatus,
            ]);
            return $paymentId;
        });
    }
    public function cancelInvoice(string $tenantId, string $invoiceId, string $actorUserId): void
    {
        DB::transaction(function () use ($tenantId, $invoiceId, $actorUserId) {
            $invoice = DB::table('patient_invoice')
                ->where('id', $invoiceId)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();

            if (! $invoice) {
                throw ValidationException::withMessages(['invoice' => 'Invoice not found.']);
            }

            // US-FIN-02 Scenario 3: يُسمح بالإلغاء فقط في draft أو issued عندما amount_paid = 0
            if (! in_array($invoice->status, ['draft', 'issued'], true) || (float) $invoice->amount_paid > 0) {
                throw ValidationException::withMessages([
                    'status' => 'Only unpaid draft or issued invoices can be cancelled. Use a credit note for paid invoices.',
                ]);
            }

            $oldStatus = $invoice->status;
            DB::table('patient_invoice')->where('id', $invoiceId)->update([
                'status' => 'cancelled',
                'updated_at' => now(),
            ]);

            $this->audit($tenantId, $invoice->branch_id, $actorUserId, 'patient_invoice', $invoiceId, 'cancel', [
                'from_status' => $oldStatus,
                'status' => 'cancelled',
            ]);
        });
    }

    public function issueCreditNote(string $tenantId, string $invoiceId, float $amount, string $reason, string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $invoiceId, $amount, $reason, $actorUserId) {
            $invoice = DB::table('patient_invoice')
                ->where('id', $invoiceId)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();

            if (! $invoice) {
                throw ValidationException::withMessages(['invoice' => 'Invoice not found.']);
            }

            // US-FIN-29 Scenario 1: للفواتير issued / partially_paid / paid ذات مدفوعات فقط
            if (! in_array($invoice->status, ['issued', 'partially_paid', 'paid'], true) || (float) $invoice->amount_paid <= 0) {
                throw ValidationException::withMessages([
                    'status' => 'Credit notes can only be issued for invoices that have recorded payments.',
                ]);
            }

            $amount = round($amount, 2);
            if ($amount <= 0) {
                throw ValidationException::withMessages(['amount' => 'Credit note amount must be greater than zero.']);
            }

            $existingCredits = (float) DB::table('credit_note')
                ->where('tenant_id', $tenantId)
                ->where('invoice_id', $invoiceId)
                ->sum('amount');

            if (round($existingCredits + $amount, 2) > round((float) $invoice->amount_paid, 2)) {
                throw ValidationException::withMessages([
                    'amount' => 'Cumulative credit notes cannot exceed invoice amount_paid.',
                ]);
            }

            $count = DB::table('credit_note')->where('tenant_id', $tenantId)->lockForUpdate()->count();
            $creditNumber = 'CN-' . date('Y') . '-' . str_pad((string) ($count + 1), 5, '0', STR_PAD_LEFT);

            $id = (string) Str::uuid();
            DB::table('credit_note')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'invoice_id' => $invoiceId,
                'credit_number' => $creditNumber,
                'amount' => $amount,
                'reason' => $reason,
                'created_by' => $actorUserId,
                'created_at' => now(),
            ]);

            $this->audit($tenantId, $invoice->branch_id, $actorUserId, 'credit_note', $id, 'create', [
                'invoice_id' => $invoiceId,
                'credit_number' => $creditNumber,
                'amount' => $amount,
                'reason' => $reason,
            ]);

            return $id;
        });
    }

    public function recordExpense(string $tenantId, array $data, ?\Illuminate\Http\UploadedFile $receiptFile, string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $data, $receiptFile, $actorUserId) {
            $tenant = DB::table('tenant')->where('id', $tenantId)->first();
            $receiptFileId = null;

            if ($receiptFile) {
                $sizeBytes = $receiptFile->getSize();
                $feature = DB::table('feature')->where('code', 'file_storage')->first();
                if ($feature) {
                    $tf = DB::table('tenant_feature')->where('tenant_id', $tenantId)->where('feature_id', $feature->id)->lockForUpdate()->first();
                    if ($tf && $tf->limit_value !== null) {
                        $usedBytes = (int) DB::table('file_object')->where('tenant_id', $tenantId)->sum('size_bytes');
                        if (($usedBytes + $sizeBytes) > ((float) $tf->limit_value * 1024 * 1024)) {
                            throw ValidationException::withMessages(['receipt_file' => 'Tenant file storage limit exceeded.']);
                        }
                    }
                }

                $receiptFileId = (string) Str::uuid();
                $now = now();
                $storageKey = "tenants/{$tenantId}/expenses/{$receiptFileId}_" . $receiptFile->getClientOriginalName();
                \Illuminate\Support\Facades\Storage::disk('local')->put($storageKey, file_get_contents($receiptFile->getRealPath()));

                DB::table('file_object')->insert([
                    'id' => $receiptFileId,
                    'tenant_id' => $tenantId,
                    'storage_key' => $storageKey,
                    'original_name' => $receiptFile->getClientOriginalName(),
                    'mime_type' => $receiptFile->getClientMimeType(),
                    'size_bytes' => $sizeBytes,
                    'checksum' => hash_file('sha256', $receiptFile->getRealPath()),
                    'uploaded_by' => $actorUserId,
                    'created_at' => $now,
                ]);

                if ($feature) {
                    DB::table('usage_record')->insert([
                        'id' => (string) Str::uuid(),
                        'tenant_id' => $tenantId,
                        'feature_id' => $feature->id,
                        'period_start' => $now->copy()->startOfMonth()->toDateString(),
                        'period_end' => $now->copy()->endOfMonth()->toDateString(),
                        'quantity' => round($sizeBytes / (1024 * 1024), 4),
                        'created_at' => $now,
                    ]);
                }
            }

            $id = (string) Str::uuid();
            DB::table('clinic_expense')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'branch_id' => $data['branch_id'] ?? null,
                'supplier_id' => $data['supplier_id'] ?? null,
                'category' => $data['category'],
                'description' => $data['description'],
                'amount' => round((float) $data['amount'], 2),
                'currency_code' => $tenant->currency_code ?? 'USD',
                'expense_date' => $data['expense_date'],
                'payment_method' => $data['payment_method'],
                'receipt_file_id' => $receiptFileId,
                'created_by' => $actorUserId,
                'created_at' => now(),
            ]);

            $this->audit($tenantId, $data['branch_id'] ?? null, $actorUserId, 'clinic_expense', $id, 'create', [
                'category' => $data['category'],
                'amount' => $data['amount'],
                'expense_date' => $data['expense_date'],
            ]);

            return $id;
        });
    }

    private function recalculateInvoiceTotals(string $tenantId, string $invoiceId): void
    {
        $items = DB::table('invoice_item')
            ->where('tenant_id', $tenantId)
            ->where('invoice_id', $invoiceId)
            ->get();
        $subtotal = 0;
        $discountTotal = 0;
        $taxTotal = 0;
        foreach ($items as $item) {
            $lineSubtotal = (float) $item->quantity * (float) $item->unit_price;
            $subtotal += $lineSubtotal;
            $discountTotal += (float) $item->discount_amount;
            $taxTotal += (float) $item->tax_amount;
        }
        $total = max(0, round($subtotal - $discountTotal + $taxTotal, 2));
        DB::table('patient_invoice')->where('id', $invoiceId)->update([
            'subtotal' => round($subtotal, 2),
            'discount_amount' => round($discountTotal, 2),
            'tax_amount' => round($taxTotal, 2),
            'total_amount' => $total,
            'updated_at' => now(),
        ]);
    }
    private function audit(string $tenantId, ?string $branchId, ?string $userId, string $entityType, string $entityId, string $action, array $new): void
    {
        DB::table('audit_log')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'scope' => 'tenant',
            'branch_id' => $branchId,
            'user_id' => $userId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'new_values' => json_encode($new),
            'created_at' => now(),
        ]);
    }
}
