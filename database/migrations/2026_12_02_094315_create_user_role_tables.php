<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_role', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->nullable(); // NULL للـ Platform Owner
            $table->uuid('user_id');
            $table->uuid('role_id');
            $table->uuid('branch_id')->nullable(); // اختياري حسب US-ADM-04
            $table->uuid('assigned_by')->nullable();
            $table->timestamp('assigned_at')->nullable();
            // مفاتيح تعامل NULL كقيمة لمنع التكرار
            $table->char('tenant_key', 36)->storedAs("IFNULL(tenant_id, '00000000-0000-0000-0000-000000000000')");
            $table->char('branch_key', 36)->storedAs("IFNULL(branch_id, '00000000-0000-0000-0000-000000000000')");

            $table->foreign('tenant_id')->references('id')->on('tenant');
            $table->foreign('user_id')->references('id')->on('app_user');
            $table->foreign('role_id')->references('id')->on('role');
            $table->foreign('branch_id')->references('id')->on('clinic_branch');
            $table->foreign('assigned_by')->references('id')->on('app_user');

            $table->unique(['tenant_key', 'user_id', 'role_id', 'branch_key']);
        });

        Schema::create('user_permission_override', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('user_id');
            $table->uuid('permission_id');
            $table->string('effect', 10); // allow / deny
            $table->uuid('assigned_by')->nullable();
            $table->timestamp('assigned_at')->nullable();

            $table->foreign('tenant_id')->references('id')->on('tenant');
            $table->foreign('user_id')->references('id')->on('app_user');
            $table->foreign('permission_id')->references('id')->on('permission');
            $table->foreign('assigned_by')->references('id')->on('app_user');
            $table->unique(['tenant_id', 'user_id', 'permission_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_permission_override');
        Schema::dropIfExists('user_role');
    }
};
