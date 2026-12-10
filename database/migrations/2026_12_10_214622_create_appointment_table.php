<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('branch_id');
            $table->uuid('patient_id');
            $table->uuid('provider_id');
            $table->string('appointment_type', 50)->nullable();
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('status', 20)->default('scheduled');
            // scheduled, confirmed, checked_in, in_progress, completed, cancelled, no_show
            $table->string('cancellation_reason', 255)->nullable();
            $table->text('notes')->nullable();
            $table->uuid('created_by');
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenant');
            $table->foreign('branch_id')->references('id')->on('clinic_branch');
            $table->foreign('patient_id')->references('id')->on('patient');
            $table->foreign('provider_id')->references('id')->on('provider');
            $table->foreign('created_by')->references('id')->on('app_user');

            $table->index(['provider_id', 'starts_at', 'ends_at']); // overlap checks (UC21)
            $table->index(['tenant_id', 'branch_id', 'starts_at']); // schedule views
            $table->index(['patient_id']);
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment');
    }
};
