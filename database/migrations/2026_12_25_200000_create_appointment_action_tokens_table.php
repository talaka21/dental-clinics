<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_action_tokens', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('appointment_id');
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->string('chosen_action', 20)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['appointment_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_action_tokens');
    }
};