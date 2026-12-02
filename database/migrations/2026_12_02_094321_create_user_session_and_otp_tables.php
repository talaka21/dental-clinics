<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_session', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->uuid('tenant_id')->nullable();   // NULL لجلسة platform
            $table->uuid('branch_id')->nullable();   // اختياري
            $table->string('session_scope', 20);     // platform / tenant
            $table->string('refresh_token_hash', 255);
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->foreign('user_id')->references('id')->on('app_user');
            $table->foreign('tenant_id')->references('id')->on('tenant');
            $table->foreign('branch_id')->references('id')->on('clinic_branch');

            $table->index(['user_id', 'revoked_at']);
            $table->index(['tenant_id', 'revoked_at']); // لإلغاء جلسات tenant كامل عند suspend
        });

        Schema::create('user_otp', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->string('purpose', 30);           // login, ...
            $table->string('code_hash', 255);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->unsignedInteger('attempt_count')->default(0);

            $table->foreign('user_id')->references('id')->on('app_user');
            $table->index(['user_id', 'purpose']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_otp');
        Schema::dropIfExists('user_session');
    }
};
