<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_allergy', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('patient_id');
            $table->string('allergen', 255);
            $table->string('reaction', 255)->nullable();
            $table->string('severity', 20)->nullable();
            $table->uuid('recorded_by');
            $table->dateTime('recorded_at');
            $table->dateTime('resolved_at')->nullable();

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('patient_id')->references('id')->on('patient')->cascadeOnDelete();
            $table->foreign('recorded_by')->references('id')->on('app_user');
        });

        Schema::create('patient_medical_history', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('patient_id');
            $table->string('condition_name', 255);
            $table->text('details')->nullable();
            $table->string('status', 20)->default('active');
            $table->date('diagnosed_at')->nullable();
            $table->uuid('recorded_by');

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('patient_id')->references('id')->on('patient')->cascadeOnDelete();
            $table->foreign('recorded_by')->references('id')->on('app_user');
        });

        Schema::create('clinical_note', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('patient_id');
            $table->uuid('appointment_id');
            $table->uuid('provider_id');
            $table->string('note_type', 30)->default('soap');
            $table->text('subjective')->nullable();
            $table->text('objective')->nullable();
            $table->text('assessment')->nullable();
            $table->text('plan')->nullable();
            $table->string('status', 20)->default('draft');
            $table->uuid('signed_by')->nullable();
            $table->dateTime('signed_at')->nullable();
            $table->dateTime('created_at');
            $table->dateTime('updated_at');

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('patient_id')->references('id')->on('patient')->cascadeOnDelete();
            $table->foreign('appointment_id')->references('id')->on('appointment')->cascadeOnDelete();
            $table->foreign('provider_id')->references('id')->on('provider');
            $table->foreign('signed_by')->references('id')->on('app_user')->nullOnDelete();
        });

        Schema::create('clinical_note_version', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('clinical_note_id');
            $table->integer('version_number');
            $table->text('subjective')->nullable();
            $table->text('objective')->nullable();
            $table->text('assessment')->nullable();
            $table->text('plan')->nullable();
            $table->uuid('amended_by');
            $table->dateTime('amended_at');

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('clinical_note_id')->references('id')->on('clinical_note')->cascadeOnDelete();
            $table->foreign('amended_by')->references('id')->on('app_user');
        });

        Schema::create('voice_note', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('patient_id');
            $table->uuid('appointment_id');
            $table->uuid('provider_id');
            $table->uuid('clinical_note_id')->nullable();
            $table->uuid('audio_file_id');
            $table->text('transcript')->nullable();
            $table->json('parsed_result')->nullable();
            $table->string('status', 20)->default('pending');
            $table->uuid('confirmed_by')->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('created_at');

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('patient_id')->references('id')->on('patient')->cascadeOnDelete();
            $table->foreign('appointment_id')->references('id')->on('appointment')->cascadeOnDelete();
            $table->foreign('provider_id')->references('id')->on('provider');
            $table->foreign('clinical_note_id')->references('id')->on('clinical_note')->nullOnDelete();
            $table->foreign('audio_file_id')->references('id')->on('file_object');
            $table->foreign('confirmed_by')->references('id')->on('app_user')->nullOnDelete();
        });

        Schema::create('xray_image', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('patient_id');
            $table->uuid('appointment_id');
            $table->uuid('provider_id');
            $table->uuid('clinical_note_id')->nullable();
            $table->uuid('file_id');
            $table->string('xray_type', 30);
            $table->dateTime('captured_at');
            $table->string('analysis_status', 30)->default('not_requested');
            $table->json('analysis_result')->nullable();
            $table->uuid('reviewed_by')->nullable();
            $table->dateTime('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->dateTime('created_at');

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('patient_id')->references('id')->on('patient')->cascadeOnDelete();
            $table->foreign('appointment_id')->references('id')->on('appointment')->cascadeOnDelete();
            $table->foreign('provider_id')->references('id')->on('provider');
            $table->foreign('clinical_note_id')->references('id')->on('clinical_note')->nullOnDelete();
            $table->foreign('file_id')->references('id')->on('file_object');
            $table->foreign('reviewed_by')->references('id')->on('app_user')->nullOnDelete();
        });

        Schema::create('dental_chart_entry', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('patient_id');
            $table->string('tooth_number', 10);
            $table->string('surface', 20)->nullable();
            $table->string('condition_code', 50);
            $table->string('diagnosis', 255)->nullable();
            $table->string('status', 20)->default('active');
            $table->dateTime('observed_at');
            $table->uuid('recorded_by');

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('patient_id')->references('id')->on('patient')->cascadeOnDelete();
            $table->foreign('recorded_by')->references('id')->on('app_user');
        });

        Schema::create('performed_procedure', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('patient_id');
            $table->uuid('provider_id');
            $table->uuid('appointment_id');
            $table->uuid('treatment_plan_step_id')->nullable();
            $table->uuid('procedure_id');
            $table->uuid('clinical_note_id')->nullable();
            $table->string('tooth_number', 10)->nullable();
            $table->string('surfaces', 50)->nullable();
            $table->decimal('fee_charged', 12, 2);
            $table->string('status', 20)->default('in_progress');
            $table->dateTime('completed_at')->nullable();
            $table->dateTime('created_at');
            $table->string('fee_override_reason', 255)->nullable();

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('patient_id')->references('id')->on('patient')->cascadeOnDelete();
            $table->foreign('provider_id')->references('id')->on('provider');
            $table->foreign('appointment_id')->references('id')->on('appointment')->cascadeOnDelete();
            $table->foreign('treatment_plan_step_id')->references('id')->on('treatment_plan_step')->nullOnDelete();
            $table->foreign('procedure_id')->references('id')->on('procedure_catalog');
            $table->foreign('clinical_note_id')->references('id')->on('clinical_note')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performed_procedure');
        Schema::dropIfExists('dental_chart_entry');
        Schema::dropIfExists('xray_image');
        Schema::dropIfExists('voice_note');
        Schema::dropIfExists('clinical_note_version');
        Schema::dropIfExists('clinical_note');
        Schema::dropIfExists('patient_medical_history');
        Schema::dropIfExists('patient_allergy');
    }
};
