<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feature', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 100)->unique();
            $table->string('name', 255);
            $table->string('pricing_type', 20)->nullable();
            $table->string('limit_unit', 20); // count / storage
            $table->boolean('is_active')->default(true);
        });

        Schema::create('plan', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 50)->unique();
            $table->string('name', 255);
            $table->boolean('is_active')->default(true);
        });

        Schema::create('plan_feature', function (Blueprint $table) {
            $table->uuid('plan_id');
            $table->uuid('feature_id');
            $table->decimal('limit_value', 12, 2)->nullable(); // NULL = unlimited

            $table->primary(['plan_id', 'feature_id']);
            $table->foreign('plan_id')->references('id')->on('plan');
            $table->foreign('feature_id')->references('id')->on('feature');
        });

        Schema::create('tenant_subscription', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('plan_id');
            $table->string('status', 20)->default('trialing'); // trialing, active, past_due, cancelled
            $table->date('period_start');
            $table->date('period_end');
            $table->timestamp('created_at')->nullable();
            // = tenant_id للاشتراك الحالي فقط، وإلا NULL (يضمن اشتراك حالي واحد لكل tenant)
            $table->char('current_tenant_key', 36)->nullable()->unique();

            $table->foreign('tenant_id')->references('id')->on('tenant');
            $table->foreign('plan_id')->references('id')->on('plan');
            $table->index(['tenant_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_subscription');
        Schema::dropIfExists('plan_feature');
        Schema::dropIfExists('plan');
        Schema::dropIfExists('feature');
    }
};
