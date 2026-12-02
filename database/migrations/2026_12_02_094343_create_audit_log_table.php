<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_log', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->nullable(); // NULL لأفعال المنصة العامة
            $table->string('scope', 20);           // platform / tenant / system
            $table->uuid('branch_id')->nullable();
            $table->uuid('user_id')->nullable();   // NULL لـ scope = system
            $table->string('entity_type', 100);
            $table->uuid('entity_id')->nullable();
            $table->string('action', 30);
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->foreign('tenant_id')->references('id')->on('tenant');
            $table->foreign('branch_id')->references('id')->on('clinic_branch');
            $table->foreign('user_id')->references('id')->on('app_user');
            $table->index(['tenant_id', 'scope', 'created_at']);
            $table->index(['entity_type', 'entity_id']);
        });

        Schema::create('job_run_log', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('job_name', 50);
            $table->dateTime('run_at');
            $table->string('status', 20); // succeeded / partial / failed
            $table->unsignedInteger('processed_count')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->foreign('tenant_id')->references('id')->on('tenant');
            $table->index(['tenant_id', 'job_name', 'run_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_run_log');
        Schema::dropIfExists('audit_log');
    }
};
