<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->string('name', 255);
            $table->string('contact_name', 255)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 255)->nullable();
            $table->text('address')->nullable();
            $table->boolean('is_active')->default(true);

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
        });

        Schema::create('inventory_item', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->string('sku', 50);
            $table->string('name', 255);
            $table->string('category', 100)->nullable();
            $table->string('unit', 30);
            $table->string('tracking_type', 20)->default('standard'); // standard, lot
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->decimal('reorder_point', 12, 3)->default(0);
            $table->decimal('reorder_quantity', 12, 3)->default(0);
            $table->decimal('current_stock', 12, 3)->default(0);
            $table->integer('expiry_alert_days')->nullable();
            $table->uuid('preferred_supplier_id')->nullable();
            $table->boolean('is_active')->default(true);

            $table->unique(['tenant_id', 'sku']);
            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('preferred_supplier_id')->references('id')->on('supplier')->nullOnDelete();
        });

        Schema::create('procedure_bom', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('procedure_id');
            $table->uuid('inventory_item_id');
            $table->decimal('standard_quantity', 12, 3);
            $table->string('unit', 30);
            $table->boolean('is_optional')->default(false);

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('procedure_id')->references('id')->on('procedure_catalog')->cascadeOnDelete();
            $table->foreign('inventory_item_id')->references('id')->on('inventory_item')->cascadeOnDelete();
        });

        Schema::create('inventory_lot', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('item_id');
            $table->uuid('branch_id');
            $table->uuid('supplier_id')->nullable();
            $table->string('lot_number', 100);
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_cost', 12, 2);
            $table->date('expiry_date')->nullable();
            $table->date('received_at');
            $table->string('status', 20)->default('active');

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('item_id')->references('id')->on('inventory_item')->cascadeOnDelete();
            $table->foreign('branch_id')->references('id')->on('clinic_branch');
            $table->foreign('supplier_id')->references('id')->on('supplier')->nullOnDelete();
        });

        Schema::create('inventory_transaction', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('branch_id');
            $table->uuid('item_id');
            $table->uuid('lot_id')->nullable();
            $table->string('type', 30); // purchase, consumption, return, adjustment, transfer, expiry
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_cost', 12, 2)->default(0);
            $table->string('reference_type', 50)->nullable();
            $table->uuid('reference_id')->nullable();
            $table->uuid('performed_by');
            $table->dateTime('created_at');
            $table->string('direction', 3); // in, out
            $table->string('reason', 255)->nullable();

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('branch_id')->references('id')->on('clinic_branch');
            $table->foreign('item_id')->references('id')->on('inventory_item');
            $table->foreign('lot_id')->references('id')->on('inventory_lot')->nullOnDelete();
            $table->foreign('performed_by')->references('id')->on('app_user');
        });

        Schema::create('consumable_usage', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('patient_id')->nullable();
            $table->uuid('appointment_id')->nullable();
            $table->uuid('performed_procedure_id')->nullable();
            $table->uuid('item_id');
            $table->uuid('lot_id')->nullable();
            $table->uuid('inventory_transaction_id');
            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_cost_snapshot', 12, 2);
            $table->string('source', 30)->default('manual');
            $table->uuid('recorded_by');
            $table->dateTime('created_at');

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('patient_id')->references('id')->on('patient')->nullOnDelete();
            $table->foreign('appointment_id')->references('id')->on('appointment')->nullOnDelete();
            $table->foreign('performed_procedure_id')->references('id')->on('performed_procedure')->nullOnDelete();
            $table->foreign('item_id')->references('id')->on('inventory_item');
            $table->foreign('lot_id')->references('id')->on('inventory_lot')->nullOnDelete();
            $table->foreign('inventory_transaction_id')->references('id')->on('inventory_transaction')->cascadeOnDelete();
            $table->foreign('recorded_by')->references('id')->on('app_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('consumable_usage');
        Schema::dropIfExists('inventory_transaction');
        Schema::dropIfExists('inventory_lot');
        Schema::dropIfExists('procedure_bom');
        Schema::dropIfExists('inventory_item');
        Schema::dropIfExists('supplier');
    }
};
