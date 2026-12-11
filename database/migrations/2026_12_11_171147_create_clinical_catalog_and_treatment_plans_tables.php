<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('procedure_catalog', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->string('code', 50);
            $table->string('name', 255);
            $table->string('category', 100)->nullable();
            $table->text('description')->nullable();
            $table->decimal('default_fee', 12, 2)->default(0);
            $table->integer('default_duration_minutes')->default(30);
            $table->boolean('requires_lab')->default(false);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at');

            $table->unique(['tenant_id', 'code']);
            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
        });

        Schema::create('treatment_plan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('patient_id');
            $table->uuid('primary_provider_id');
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->string('status', 20)->default('draft');
            $table->decimal('estimated_total', 12, 2)->default(0);
            $table->date('planned_start_date')->nullable();
            $table->date('planned_end_date')->nullable();
            $table->dateTime('accepted_at')->nullable();
            $table->uuid('accepted_by')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('patient_id')->references('id')->on('patient')->cascadeOnDelete();
            $table->foreign('primary_provider_id')->references('id')->on('provider');
            $table->foreign('accepted_by')->references('id')->on('app_user')->nullOnDelete();
        });

        Schema::create('treatment_plan_phase', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('treatment_plan_id');
            $table->integer('phase_number');
            $table->string('title', 255);
            $table->decimal('estimated_cost', 12, 2)->default(0);
            $table->string('status', 20)->default('pending');
            $table->dateTime('created_at');

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('treatment_plan_id')->references('id')->on('treatment_plan')->cascadeOnDelete();
        });

        Schema::create('treatment_plan_step', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('treatment_plan_id');
            $table->uuid('phase_id');
            $table->uuid('procedure_id');
            $table->uuid('appointment_id')->nullable();
            $table->integer('step_number');
            $table->string('procedure_name_snapshot', 255);
            $table->string('tooth_number', 10)->nullable();
            $table->decimal('estimated_cost', 12, 2)->default(0);
            $table->string('status', 20)->default('pending');
            $table->dateTime('created_at');

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('treatment_plan_id')->references('id')->on('treatment_plan')->cascadeOnDelete();
            $table->foreign('phase_id')->references('id')->on('treatment_plan_phase')->cascadeOnDelete();
            $table->foreign('procedure_id')->references('id')->on('procedure_catalog');
            $table->foreign('appointment_id')->references('id')->on('appointment')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('treatment_plan_step');
        Schema::dropIfExists('treatment_plan_phase');
        Schema::dropIfExists('treatment_plan');
        Schema::dropIfExists('procedure_catalog');
    }
};
