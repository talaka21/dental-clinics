<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('user_id')->nullable(); // US-ADM-08: provider may have no login account
            $table->string('provider_type', 30); // dentist, hygienist, ...
            $table->string('specialty', 100)->nullable();
            $table->string('license_number', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->useCurrent();

            $table->foreign('tenant_id')->references('id')->on('tenant');
            $table->foreign('user_id')->references('id')->on('app_user');
            $table->unique(['tenant_id', 'user_id']); // one provider per user per clinic (NULLs allowed)
            $table->index(['tenant_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider');
    }
};
