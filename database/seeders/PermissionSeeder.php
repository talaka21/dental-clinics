<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Tenant and access administration (Admin)
            ['tenant.settings.manage', 'Manage tenant settings (name, email, phone, timezone)'],
            ['tenant.domain.manage', 'Manage tenant domains'],
            ['branch.manage', 'Manage clinic branches'],
            ['user.manage', 'Manage tenant users'],
            ['role.manage', 'Manage roles and permissions'],
            ['responsibility.manage', 'Define responsibilities (user roles per branch)'],
            ['provider.manage', 'Manage providers'],
            ['provider.schedule.manage', 'Manage provider schedules'],

            // Patients
            ['patient.view', 'View patient profile and search patients'],
            ['patient.create', 'Register patient'],
            ['patient.update', 'Update patient information'],
            ['patient.archive', 'Archive patient'],
            ['patient.document.upload', 'Upload patient documents'],
            ['patient.document.view', 'View patient documents'],
            ['patient.consent.manage', 'Record and revoke patient consent'],

            // Clinical (Dentist)
            ['clinical.history.view', 'Review clinical history'],
            ['clinical.medical_history.manage', 'Record medical history'],
            ['clinical.allergy.manage', 'Record patient allergies'],
            ['clinical.note.manage', 'Record and amend clinical notes'],
            ['clinical.procedure.record', 'Record performed procedures'],
            ['clinical.chart.manage', 'Update dental chart'],
            ['clinical.xray.manage', 'Upload and review X-rays'],
            ['clinical.voice_note.manage', 'Record and review voice notes'],
            ['procedure.catalog.manage', 'Manage procedure catalog (clinical fields)'],
            ['procedure.fee.manage', 'Set procedure default fees'],
            ['procedure.material.manage', 'Manage procedure materials (BOM)'],

            // Treatment plans
            ['treatment_plan.manage', 'Create, edit, and update treatment plans'],
            ['treatment_plan.accept', 'Accept treatment plan with patient consent'],
            ['treatment_plan.view', 'View treatment plans'],

            // Appointments
            ['appointment.view', 'View appointment schedule and history'],
            ['appointment.create', 'Create appointment'],
            ['appointment.reschedule', 'Reschedule appointment'],
            ['appointment.cancel', 'Cancel appointment'],
            ['appointment.confirm', 'Confirm appointment'],
            ['appointment.check_in', 'Check in patient'],
            ['appointment.no_show', 'Mark patient as no-show'],
            ['appointment.start', 'Start own appointment'],
            ['appointment.complete', 'Complete own appointment'],
            ['appointment.status.override', 'Override Dentist status transitions'],
            ['appointment.availability.check', 'Check appointment availability'],

            // Billing (Secretary and Financial Manager)
            ['invoice.create', 'Create patient invoice and items'],
            ['invoice.issue', 'Issue draft invoice'],
            ['invoice.cancel', 'Cancel invoice'],
            ['invoice.credit_note.issue', 'Issue credit note'],
            ['payment.record', 'Record patient payment'],
            ['financial.history.view', 'View patient financial history'],

            // Expenses and financial reports
            ['expense.manage', 'Record clinic expenses'],
            ['expense.report.view', 'View expense reports'],
            ['financial.report.view', 'View financial reports'],

            // Inventory
            ['inventory.item.manage', 'Manage inventory items'],
            ['inventory.lot.manage', 'Manage inventory lots'],
            ['inventory.supplier.manage', 'Manage suppliers'],
            ['inventory.transaction.record', 'Record inventory transactions'],
            ['inventory.consumption.record', 'Record material consumption'],
            ['inventory.shipment.receive', 'Receive inventory shipment'],
            ['inventory.report.view', 'View inventory reports'],

            // Dental laboratory
            ['lab.manage', 'Manage dental labs'],
            ['lab.order.create', 'Create lab order'],
            ['lab.order.track', 'Track lab order'],
            ['lab.file.upload', 'Upload lab result'],
            ['lab.file.view', 'View lab files'],
            ['lab.issue.report', 'Report lab issue'],
            ['lab.issue.resolve', 'Resolve lab issue'],

            // Features and subscription (Admin and Financial Manager)
            ['feature.view', 'View Feature Bank, features, and usage'],
            ['feature.activate', 'Activate monthly messaging feature'],
            ['feature.deactivate', 'Deactivate monthly messaging feature'],
            ['subscription.view', 'View platform subscription status and history'],
            ['subscription.pay', 'Pay platform charges through Stripe'],

            // Reports, notifications, audit
            ['report.clinic.generate', 'Generate clinic operational reports'],
            ['notification.manage', 'Manage notifications visible to the user'],
            ['audit.view', 'View audit logs'],

            // Platform Owner
            ['platform.tenant.manage', 'Create, update, suspend, cancel, and archive tenants'],
            ['platform.feature_bank.manage', 'Manage the global Feature Bank'],
        ];

        foreach ($permissions as [$code, $description]) {
            $existing = DB::table('permission')->where('code', $code)->first();

            if ($existing) {
                DB::table('permission')
                    ->where('id', $existing->id)
                    ->update(['description' => $description]);
            } else {
                DB::table('permission')->insert([
                    'id' => (string) Str::uuid(),
                    'code' => $code,
                    'description' => $description,
                ]);
            }
        }
    }
}
