<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_feature', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('feature_id');
            $table->boolean('enabled')->default(false);
            $table->decimal('limit_value', 12, 2)->nullable(); // NULL = unlimited
            $table->dateTime('valid_until')->nullable();       // للـ monthly فقط
            $table->string('source', 20)->default('plan');     // plan / override

            $table->foreign('tenant_id')->references('id')->on('tenant');
            $table->foreign('feature_id')->references('id')->on('feature');
            $table->unique(['tenant_id', 'feature_id']);
        });

        Schema::create('usage_record', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('feature_id');
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('quantity', 12, 2)->default(0);
            $table->timestamp('created_at')->nullable();

            $table->foreign('tenant_id')->references('id')->on('tenant');
            $table->foreign('feature_id')->references('id')->on('feature');
            $table->unique(['tenant_id', 'feature_id', 'period_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usage_record');
        Schema::dropIfExists('tenant_feature');
    }
};