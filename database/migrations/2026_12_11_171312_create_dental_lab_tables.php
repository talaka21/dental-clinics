<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dental_lab', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->string('name', 255);
            $table->string('contact_person', 255)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 255)->nullable();
            $table->text('address')->nullable();
            $table->integer('avg_turnaround_days')->nullable();
            $table->boolean('is_active')->default(true);

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
        });

        Schema::create('lab_order', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('lab_id');
            $table->uuid('patient_id');
            $table->uuid('provider_id')->nullable();
            $table->uuid('appointment_id')->nullable();
            $table->uuid('delivery_appointment_id')->nullable();
            $table->string('order_number', 50);
            $table->string('prosthetic_type', 100);
            $table->json('tooth_numbers')->nullable();
            $table->string('shade_code', 20)->nullable();
            $table->string('material', 100)->nullable();
            $table->string('status', 30)->default('draft'); // draft, sent, in_production, delivered, cancelled
            $table->date('expected_delivery_date')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->decimal('lab_cost', 12, 2)->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('created_at');

            $table->unique(['tenant_id', 'order_number']);
            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('lab_id')->references('id')->on('dental_lab');
            $table->foreign('patient_id')->references('id')->on('patient');
            $table->foreign('provider_id')->references('id')->on('provider')->nullOnDelete();
            $table->foreign('appointment_id')->references('id')->on('appointment')->nullOnDelete();
            $table->foreign('delivery_appointment_id')->references('id')->on('appointment')->nullOnDelete();
        });

        Schema::create('lab_order_file', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('lab_order_id');
            $table->uuid('file_id');
            $table->string('file_type', 30);
            $table->dateTime('created_at');

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('lab_order_id')->references('id')->on('lab_order')->cascadeOnDelete();
            $table->foreign('file_id')->references('id')->on('file_object');
        });

        Schema::create('lab_order_status_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('lab_order_id');
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->uuid('changed_by');
            $table->dateTime('changed_at');

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('lab_order_id')->references('id')->on('lab_order')->cascadeOnDelete();
            $table->foreign('changed_by')->references('id')->on('app_user');
        });

        Schema::create('lab_order_issue', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('lab_order_id');
            $table->string('issue_type', 50);
            $table->text('description');
            $table->text('resolution')->nullable();
            $table->uuid('reported_by');
            $table->uuid('resolved_by')->nullable();
            $table->dateTime('reported_at');
            $table->dateTime('resolved_at')->nullable();

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('lab_order_id')->references('id')->on('lab_order')->cascadeOnDelete();
            $table->foreign('reported_by')->references('id')->on('app_user');
            $table->foreign('resolved_by')->references('id')->on('app_user')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_order_issue');
        Schema::dropIfExists('lab_order_status_history');
        Schema::dropIfExists('lab_order_file');
        Schema::dropIfExists('lab_order');
        Schema::dropIfExists('dental_lab');
    }
};
