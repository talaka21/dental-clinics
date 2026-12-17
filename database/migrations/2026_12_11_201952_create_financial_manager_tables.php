<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_note', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('invoice_id');
            $table->string('credit_number', 50);
            $table->decimal('amount', 12, 2);
            $table->text('reason');
            $table->uuid('created_by');
            $table->dateTime('created_at');

            $table->unique(['tenant_id', 'credit_number']);
            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('invoice_id')->references('id')->on('patient_invoice')->cascadeOnDelete();
            $table->foreign('created_by')->references('id')->on('app_user');
        });

        Schema::create('clinic_expense', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('branch_id')->nullable();
            $table->uuid('supplier_id')->nullable();
            $table->string('category', 100);
            $table->string('description', 500);
            $table->decimal('amount', 12, 2);
            $table->char('currency_code', 3);
            $table->date('expense_date');
            $table->string('payment_method', 30);
            $table->uuid('receipt_file_id')->nullable();
            $table->uuid('created_by');
            $table->dateTime('created_at');

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('branch_id')->references('id')->on('clinic_branch')->nullOnDelete();
            $table->foreign('supplier_id')->references('id')->on('supplier')->nullOnDelete();
            $table->foreign('receipt_file_id')->references('id')->on('file_object')->nullOnDelete();
            $table->foreign('created_by')->references('id')->on('app_user');
        });

        Schema::create('report_run', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->string('report_type', 50);
            $table->json('parameters')->nullable();
            $table->date('date_from')->nullable();
            $table->date('date_to')->nullable();
            $table->uuid('generated_by');
            $table->dateTime('generated_at');
            $table->string('status', 20)->default('completed');
            $table->uuid('file_id')->nullable();

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('generated_by')->references('id')->on('app_user');
            $table->foreign('file_id')->references('id')->on('file_object')->nullOnDelete();
        });

        Schema::create('tenant_invoice', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('subscription_id');
            $table->string('invoice_number', 50);
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('amount', 12, 2);
            $table->char('currency_code', 3);
            $table->string('status', 20)->default('open');
            $table->date('due_date')->nullable();
            $table->dateTime('issued_at')->nullable();
            $table->dateTime('paid_at')->nullable();
            $table->string('provider_invoice_id', 255)->nullable();

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('subscription_id')->references('id')->on('tenant_subscription')->cascadeOnDelete();
        });

        Schema::create('tenant_payment_event', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('tenant_invoice_id')->nullable();
            $table->string('provider', 20)->default('stripe');
            $table->string('provider_event_id', 255)->unique();
            $table->string('provider_customer_id', 255)->nullable();
            $table->string('event_type', 60);
            $table->decimal('amount', 12, 2)->default(0);
            $table->char('currency_code', 3)->default('USD');
            $table->string('status', 20)->default('processed');
            $table->dateTime('received_at');
            $table->dateTime('processed_at')->nullable();
            $table->dateTime('created_at');

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('tenant_invoice_id')->references('id')->on('tenant_invoice')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_payment_event');
        Schema::dropIfExists('tenant_invoice');
        Schema::dropIfExists('report_run');
        Schema::dropIfExists('clinic_expense');
        Schema::dropIfExists('credit_note');
    }
};
