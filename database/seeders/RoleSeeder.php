<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            'Platform Owner' => [
                'scope' => 'platform',
                'description' => 'Platform administration: tenants and Feature Bank',
                'permissions' => [
                    'platform.tenant.manage',
                    'platform.feature_bank.manage',
                ],
            ],

            'Admin' => [
                'scope' => 'tenant',
                'description' => 'Tenant and clinic administration (US-ADM)',
                'permissions' => [
                    'tenant.settings.manage',
                    'tenant.domain.manage',
                    'branch.manage',
                    'user.manage',
                    'role.manage',
                    'responsibility.manage',
                    'provider.manage',
                    'provider.schedule.manage',
                    'patient.view',
                    'patient.create',
                    'patient.update',
                    'patient.archive',
                    'patient.document.upload',
                    'patient.document.view',
                    'appointment.view',
                    'appointment.create',
                    'appointment.reschedule',
                    'appointment.cancel',
                    'appointment.confirm',
                    'appointment.check_in',
                    'appointment.no_show',
                    'appointment.status.override',
                    'appointment.availability.check',
                    'procedure.fee.manage',
                    'procedure.material.manage',
                    'inventory.item.manage',
                    'inventory.report.view',
                    'feature.view',
                    'feature.activate',
                    'feature.deactivate',
                    'report.clinic.generate',
                    'notification.manage',
                    'audit.view',
                ],
            ],

            'Secretary' => [
                'scope' => 'tenant',
                'description' => 'Front desk: patients, appointments, invoices, basic inventory and labs (US-SEC)',
                'permissions' => [
                    'patient.view',
                    'patient.create',
                    'patient.update',
                    'patient.document.upload',
                    'patient.document.view',
                    'patient.consent.manage',
                    'appointment.view',
                    'appointment.create',
                    'appointment.reschedule',
                    'appointment.cancel',
                    'appointment.confirm',
                    'appointment.check_in',
                    'appointment.no_show',
                    'appointment.availability.check',
                    'provider.schedule.manage',
                    'invoice.create',
                    'invoice.issue',
                    'payment.record',
                    'inventory.transaction.record',
                    'inventory.consumption.record',
                    'inventory.shipment.receive',
                    'lab.manage',
                    'lab.order.create',
                    'lab.order.track',
                    'lab.issue.resolve',
                    'notification.manage',
                ],
            ],

            'Dentist' => [
                'scope' => 'tenant',
                'description' => 'Clinical work on own appointments and records (US-DEN)',
                'permissions' => [
                    'patient.view',
                    'patient.document.upload',
                    'patient.document.view',
                    'patient.consent.manage',
                    'clinical.history.view',
                    'clinical.medical_history.manage',
                    'clinical.allergy.manage',
                    'clinical.note.manage',
                    'clinical.procedure.record',
                    'clinical.chart.manage',
                    'clinical.xray.manage',
                    'clinical.voice_note.manage',
                    'procedure.catalog.manage',
                    'procedure.material.manage',
                    'treatment_plan.manage',
                    'treatment_plan.accept',
                    'treatment_plan.view',
                    'appointment.view',
                    'appointment.confirm',
                    'appointment.start',
                    'appointment.complete',
                    'lab.order.create',
                    'lab.order.track',
                    'lab.file.upload',
                    'lab.file.view',
                    'lab.issue.report',
                    'lab.issue.resolve',
                    'notification.manage',
                ],
            ],

            'Financial Manager' => [
                'scope' => 'tenant',
                'description' => 'Billing, expenses, inventory, labs tracking, subscription and financial reports (US-FIN)',
                'permissions' => [
                    'invoice.create',
                    'invoice.issue',
                    'invoice.cancel',
                    'patient.view',
                    'invoice.credit_note.issue',
                    'payment.record',
                    'financial.history.view',
                    'expense.manage',
                    'expense.report.view',
                    'financial.report.view',
                    'inventory.item.manage',
                    'inventory.lot.manage',
                    'inventory.supplier.manage',
                    'inventory.transaction.record',
                    'inventory.shipment.receive',
                    'inventory.report.view',
                    'lab.manage',
                    'lab.order.track',
                    'lab.file.upload',
                    'lab.file.view',
                    'feature.view',
                    'subscription.view',
                    'subscription.pay',
                    'report.clinic.generate',
                    'notification.manage',
                ],
            ],
        ];

        foreach ($roles as $name => $role) {
            $roleId = $this->upsertRole($name, $role['scope'], $role['description']);

            foreach ($this->permissionIds($role['permissions'], $name) as $permissionId) {
                DB::table('role_permission')->insertOrIgnore([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                ]);
            }
        }
    }

    private function upsertRole(string $name, string $scope, string $description): string
    {
        $existing = DB::table('role')
            ->whereNull('tenant_id')
            ->where('name', $name)
            ->first();

        if ($existing) {
            DB::table('role')
                ->where('id', $existing->id)
                ->update([
                    'description' => $description,
                    'role_scope' => $scope,
                    'is_system_role' => true,
                ]);

            return $existing->id;
        }

        $id = (string) Str::uuid();

        DB::table('role')->insert([
            'id' => $id,
            'tenant_id' => null,
            'name' => $name,
            'description' => $description,
            'is_system_role' => true,
            'role_scope' => $scope,
            'created_at' => now(),
        ]);

        return $id;
    }

    private function permissionIds(array $codes, string $roleName): array
    {
        $found = DB::table('permission')
            ->whereIn('code', $codes)
            ->pluck('id', 'code')
            ->all();

        $missing = array_values(array_diff($codes, array_keys($found)));

        if (! empty($missing)) {
            throw new \RuntimeException(
                "Role '{$roleName}' references unknown permission codes: " . implode(', ', $missing)
            );
        }

        return array_values($found);
    }
}
