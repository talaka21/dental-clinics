<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_consent', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('patient_id');
            $table->string('consent_type', 50);
            $table->uuid('related_treatment_plan_id')->nullable();
            $table->string('method', 30); // written, electronic, verbal
            $table->uuid('document_id')->nullable();
            $table->dateTime('consented_at');
            $table->uuid('consented_by');
            $table->dateTime('revoked_at')->nullable();

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('patient_id')->references('id')->on('patient')->cascadeOnDelete();
            $table->foreign('related_treatment_plan_id')->references('id')->on('treatment_plan')->nullOnDelete();
            $table->foreign('document_id')->references('id')->on('patient_document')->nullOnDelete();
            $table->foreign('consented_by')->references('id')->on('app_user');
        });

        Schema::create('notification', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('recipient_user_id')->nullable();
            $table->uuid('patient_id')->nullable();
            $table->uuid('appointment_id')->nullable();
            $table->string('dedupe_key', 255)->nullable();
            $table->string('channel', 20); // in_app, sms, email, whatsapp
            $table->string('notification_type', 50);
            $table->string('subject', 255)->nullable();
            $table->text('body');
            $table->string('status', 20)->default('pending'); // pending, sent, failed
            $table->dateTime('scheduled_at')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('read_at')->nullable();
            $table->text('error_message')->nullable();
            $table->dateTime('created_at');
            $table->char('recipient_key', 36)->nullable();
            $table->integer('retry_count')->default(0);

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('recipient_user_id')->references('id')->on('app_user')->nullOnDelete();
            $table->foreign('patient_id')->references('id')->on('patient')->nullOnDelete();
            $table->foreign('appointment_id')->references('id')->on('appointment')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification');
        Schema::dropIfExists('patient_consent');
    }
};
