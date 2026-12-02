<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_domain', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('hostname', 255)->unique();
            $table->string('domain_type', 20)->default('custom'); // subdomain / custom
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_verified')->default(false);
            $table->boolean('is_active')->default(false);
            $table->string('verification_token', 255)->nullable();
            $table->string('ssl_status', 20)->nullable();
            $table->char('primary_tenant_key', 36)->nullable()->unique();
            $table->timestamps();

            $table->foreign('tenant_id')->references('id')->on('tenant');
            $table->index('tenant_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_domain');
    }
};
