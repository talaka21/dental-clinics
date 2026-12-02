<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('tenant_code', 50)->unique();
            $table->string('name', 255);
            $table->string('legal_name', 255)->nullable();
            $table->string('email', 255)->nullable();
            $table->string('phone', 30)->nullable();
            $table->char('country_code', 2)->nullable();
            $table->string('timezone', 64)->default('UTC');
            $table->char('currency_code', 3)->nullable();
            $table->string('status', 20)->default('trial'); // trial, active, suspended, cancelled
            $table->string('stripe_customer_id', 255)->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant');
    }
};
