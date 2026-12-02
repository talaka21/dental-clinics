<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('role', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->nullable(); // NULL = system/platform role
            $table->string('name', 100);
            $table->string('description', 255)->nullable();
            $table->boolean('is_system_role')->default(false);
            $table->string('role_scope', 20)->default('tenant'); // tenant / platform
            $table->timestamp('created_at')->nullable();
            // IFNULL(tenant_id, '0000...') لمنع تكرار الاسم، يشتغل مع NULL
            $table->char('tenant_key', 36)->storedAs("IFNULL(tenant_id, '00000000-0000-0000-0000-000000000000')");

            $table->foreign('tenant_id')->references('id')->on('tenant');
            $table->unique(['tenant_key', 'name']);
        });

        Schema::create('permission', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 100)->unique();
            $table->string('description', 255)->nullable();
        });

        Schema::create('role_permission', function (Blueprint $table) {
            $table->uuid('role_id');
            $table->uuid('permission_id');

            $table->primary(['role_id', 'permission_id']);
            $table->foreign('role_id')->references('id')->on('role')->cascadeOnDelete();
            $table->foreign('permission_id')->references('id')->on('permission')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permission');
        Schema::dropIfExists('permission');
        Schema::dropIfExists('role');
    }
};
