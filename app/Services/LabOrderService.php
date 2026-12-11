<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LabOrderService
{
    public function saveLab(string $tenantId, array $data, string $actorUserId, ?string $labId = null): string
    {
        return DB::transaction(function () use ($tenantId, $data, $actorUserId, $labId) {
            if ($labId) {
                $exists = DB::table('dental_lab')->where('id', $labId)->where('tenant_id', $tenantId)->exists();
                if (! $exists) {
                    throw ValidationException::withMessages(['lab' => 'Dental lab not found.']);
                }

                DB::table('dental_lab')->where('id', $labId)->update([
                    'name' => $data['name'],
                    'contact_person' => $data['contact_person'] ?? null,
                    'phone' => $data['phone'] ?? null,
                    'email' => $data['email'] ?? null,
                    'address' => $data['address'] ?? null,
                    'avg_turnaround_days' => $data['avg_turnaround_days'] ?? null,
                    'is_active' => $data['is_active'] ?? true,
                ]);

                $this->audit($tenantId, $actorUserId, 'dental_lab', $labId, 'update', $data);
                return $labId;
            }

            $id = (string) Str::uuid();
            DB::table('dental_lab')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'name' => $data['name'],
                'contact_person' => $data['contact_person'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'address' => $data['address'] ?? null,
                'avg_turnaround_days' => $data['avg_turnaround_days'] ?? null,
                'is_active' => $data['is_active'] ?? true,
            ]);

            $this->audit($tenantId, $actorUserId, 'dental_lab', $id, 'create', $data);
            return $id;
        });
    }

    public function createOrder(string $tenantId, array $data, string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $data, $actorUserId) {
            $labActive = DB::table('dental_lab')
                ->where('id', $data['lab_id'])
                ->where('tenant_id', $tenantId)
                ->where('is_active', true)
                ->exists();
            if (! $labActive) {
                throw ValidationException::withMessages(['lab_id' => 'Dental lab is inactive or not found.']);
            }

            $patientExists = DB::table('patient')
                ->where('id', $data['patient_id'])
                ->where('tenant_id', $tenantId)
                ->exists();
            if (! $patientExists) {
                throw ValidationException::withMessages(['patient_id' => 'Patient not found.']);
            }

            $orderNumber = $data['order_number'] ?? ('LAB-' . date('Y') . '-' . str_pad((string) (DB::table('lab_order')->where('tenant_id', $tenantId)->lockForUpdate()->count() + 1), 5, '0', STR_PAD_LEFT));

            if (DB::table('lab_order')->where('tenant_id', $tenantId)->where('order_number', $orderNumber)->exists()) {
                throw ValidationException::withMessages(['order_number' => 'Order number already exists in this clinic.']);
            }

            $id = (string) Str::uuid();
            $now = now();

            DB::table('lab_order')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'lab_id' => $data['lab_id'],
                'patient_id' => $data['patient_id'],
                'provider_id' => $data['provider_id'] ?? null,
                'appointment_id' => $data['appointment_id'] ?? null,
                'delivery_appointment_id' => $data['delivery_appointment_id'] ?? null,
                'order_number' => $orderNumber,
                'prosthetic_type' => $data['prosthetic_type'],
                'tooth_numbers' => isset($data['tooth_numbers']) ? json_encode($data['tooth_numbers']) : null,
                'shade_code' => $data['shade_code'] ?? null,
                'material' => $data['material'] ?? null,
                'status' => 'draft',
                'expected_delivery_date' => $data['expected_delivery_date'] ?? null,
                'sent_at' => null,
                'delivered_at' => null,
                'lab_cost' => $data['lab_cost'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_at' => $now,
            ]);

            DB::table('lab_order_status_history')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'lab_order_id' => $id,
                'from_status' => null,
                'to_status' => 'draft',
                'changed_by' => $actorUserId,
                'changed_at' => $now,
            ]);

            $this->audit($tenantId, $actorUserId, 'lab_order', $id, 'create', ['order_number' => $orderNumber]);

            return $id;
        });
    }

    public function updateTracking(string $tenantId, string $orderId, array $data, string $actorUserId): void
    {
        DB::transaction(function () use ($tenantId, $orderId, $data, $actorUserId) {
            $order = DB::table('lab_order')
                ->where('id', $orderId)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();

            if (! $order) {
                throw ValidationException::withMessages(['order' => 'Lab order not found.']);
            }

            $updates = [];
            $now = now();

            if (isset($data['status']) && $data['status'] !== $order->status) {
                $newStatus = $data['status'];
                $allowed = [
                    'draft'         => ['sent', 'cancelled'],
                    'sent'          => ['in_production', 'cancelled'],
                    'in_production' => ['delivered', 'cancelled'],
                    'delivered'     => [],
                    'cancelled'     => [],
                ];

                if (! in_array($newStatus, $allowed[$order->status] ?? [], true)) {
                    throw ValidationException::withMessages([
                        'status' => "Invalid lab order transition from '{$order->status}' to '{$newStatus}'.",
                    ]);
                }

                $updates['status'] = $newStatus;
                if ($newStatus === 'sent' && ! $order->sent_at) {
                    $updates['sent_at'] = $data['sent_at'] ?? $now;
                }
                if ($newStatus === 'delivered' && ! $order->delivered_at) {
                    $updates['delivered_at'] = $data['delivered_at'] ?? $now;
                }

                DB::table('lab_order_status_history')->insert([
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $tenantId,
                    'lab_order_id' => $orderId,
                    'from_status' => $order->status,
                    'to_status' => $newStatus,
                    'changed_by' => $actorUserId,
                    'changed_at' => $now,
                ]);
            }

            foreach (['expected_delivery_date', 'sent_at', 'delivered_at', 'notes'] as $field) {
                if (array_key_exists($field, $data)) {
                    $updates[$field] = $data[$field];
                }
            }

            if (! empty($updates)) {
                DB::table('lab_order')->where('id', $orderId)->update($updates);
                $this->audit($tenantId, $actorUserId, 'lab_order', $orderId, 'update', $updates);
            }
        });
    }

    public function resolveIssue(string $tenantId, string $orderId, string $issueId, string $resolution, string $actorUserId): void
    {
        DB::transaction(function () use ($tenantId, $orderId, $issueId, $resolution, $actorUserId) {
            $issue = DB::table('lab_order_issue')
                ->where('id', $issueId)
                ->where('lab_order_id', $orderId)
                ->where('tenant_id', $tenantId)
                ->lockForUpdate()
                ->first();

            if (! $issue || $issue->resolved_at !== null) {
                throw ValidationException::withMessages(['issue' => 'Lab issue not found or already resolved.']);
            }

            $now = now();
            DB::table('lab_order_issue')->where('id', $issueId)->update([
                'resolution' => $resolution,
                'resolved_by' => $actorUserId,
                'resolved_at' => $now,
            ]);

            $this->audit($tenantId, $actorUserId, 'lab_order_issue', $issueId, 'resolve', [
                'resolution' => $resolution,
                'resolved_at' => $now->toDateTimeString(),
            ]);
        });
    }
    public function uploadOrderFile(string $tenantId, string $orderId, \Illuminate\Http\UploadedFile $file, string $fileType, string $actorUserId): array
    {
        return DB::transaction(function () use ($tenantId, $orderId, $file, $fileType, $actorUserId) {
            $order = DB::table('lab_order')->where('id', $orderId)->where('tenant_id', $tenantId)->first();
            if (! $order) {
                throw ValidationException::withMessages(['order' => 'Lab order not found.']);
            }

            $sizeBytes = $file->getSize();
            $feature = DB::table('feature')->where('code', 'file_storage')->first();
            if ($feature) {
                $tf = DB::table('tenant_feature')->where('tenant_id', $tenantId)->where('feature_id', $feature->id)->lockForUpdate()->first();
                if ($tf && $tf->limit_value !== null) {
                    $usedBytes = (int) DB::table('file_object')->where('tenant_id', $tenantId)->sum('size_bytes');
                    if (($usedBytes + $sizeBytes) > ((float) $tf->limit_value * 1024 * 1024)) {
                        throw ValidationException::withMessages(['file' => 'Tenant file storage limit exceeded.']);
                    }
                }
            }

            $fileId = (string) Str::uuid();
            $orderFileId = (string) Str::uuid();
            $now = now();
            $storageKey = "tenants/{$tenantId}/lab_orders/{$orderId}/{$fileId}_" . $file->getClientOriginalName();
            \Illuminate\Support\Facades\Storage::disk('local')->put($storageKey, file_get_contents($file->getRealPath()));

            DB::table('file_object')->insert([
                'id' => $fileId,
                'tenant_id' => $tenantId,
                'storage_key' => $storageKey,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType(),
                'size_bytes' => $sizeBytes,
                'checksum' => hash_file('sha256', $file->getRealPath()),
                'uploaded_by' => $actorUserId,
                'created_at' => $now,
            ]);

            DB::table('lab_order_file')->insert([
                'id' => $orderFileId,
                'tenant_id' => $tenantId,
                'lab_order_id' => $orderId,
                'file_id' => $fileId,
                'file_type' => $fileType,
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

            $this->audit($tenantId, $actorUserId, 'lab_order_file', $orderFileId, 'upload', [
                'lab_order_id' => $orderId,
                'file_type' => $fileType,
                'file_id' => $fileId,
            ]);

            return ['lab_order_file_id' => $orderFileId, 'file_id' => $fileId];
        });
    }

    public function reportIssue(string $tenantId, string $orderId, string $issueType, string $description, string $actorUserId): string
    {
        return DB::transaction(function () use ($tenantId, $orderId, $issueType, $description, $actorUserId) {
            $order = DB::table('lab_order')->where('id', $orderId)->where('tenant_id', $tenantId)->first();
            if (! $order) {
                throw ValidationException::withMessages(['order' => 'Lab order not found.']);
            }

            $id = (string) Str::uuid();
            $now = now();

            // US-DEN-38: الإبلاغ عن المشكلة بدون تغيير حالة الطلب
            DB::table('lab_order_issue')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'lab_order_id' => $orderId,
                'issue_type' => $issueType,
                'description' => $description,
                'resolution' => null,
                'reported_by' => $actorUserId,
                'resolved_by' => null,
                'reported_at' => $now,
                'resolved_at' => null,
            ]);

            $this->audit($tenantId, $actorUserId, 'lab_order_issue', $id, 'report', [
                'lab_order_id' => $orderId,
                'issue_type' => $issueType,
            ]);

            return $id;
        });
    }


    private function audit(string $tenantId, ?string $userId, string $entityType, string $entityId, string $action, array $new): void
    {
        DB::table('audit_log')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'scope' => 'tenant',
            'user_id' => $userId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'new_values' => json_encode($new),
            'created_at' => now(),
        ]);
    }
}
