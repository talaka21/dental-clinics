<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_invoice', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('branch_id');
            $table->uuid('patient_id');
            $table->uuid('appointment_id')->nullable();
            $table->string('invoice_number', 50);
            $table->string('status', 20)->default('draft'); // draft, issued, partially_paid, paid, cancelled
            $table->char('currency_code', 3);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('amount_paid', 12, 2)->default(0);
            $table->text('insurance_note')->nullable();
            $table->date('due_date')->nullable();
            $table->dateTime('issued_at')->nullable();
            $table->uuid('created_by');
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->unique(['tenant_id', 'invoice_number']);
            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('branch_id')->references('id')->on('clinic_branch');
            $table->foreign('patient_id')->references('id')->on('patient');
            $table->foreign('appointment_id')->references('id')->on('appointment')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('app_user');
        });

        Schema::create('invoice_item', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('invoice_id');
            $table->uuid('performed_procedure_id')->nullable();
            $table->uuid('procedure_id')->nullable();
            $table->string('description', 500);
            $table->decimal('quantity', 12, 3)->default(1);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->dateTime('created_at');

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('invoice_id')->references('id')->on('patient_invoice')->cascadeOnDelete();
            $table->foreign('performed_procedure_id')->references('id')->on('performed_procedure')->nullOnDelete();
            $table->foreign('procedure_id')->references('id')->on('procedure_catalog')->nullOnDelete();
        });

        Schema::create('payment', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('invoice_id');
            $table->uuid('patient_id');
            $table->decimal('amount', 12, 2);
            $table->char('currency_code', 3);
            $table->string('payment_method', 30);
            $table->string('reference_number', 100)->nullable();
            $table->dateTime('paid_at');
            $table->uuid('received_by');
            $table->dateTime('created_at');

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('invoice_id')->references('id')->on('patient_invoice')->cascadeOnDelete();
            $table->foreign('patient_id')->references('id')->on('patient');
            $table->foreign('received_by')->references('id')->on('app_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment');
        Schema::dropIfExists('invoice_item');
        Schema::dropIfExists('patient_invoice');
    }
};
