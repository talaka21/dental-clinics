<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_branch', function (Blueprint $table) {
            $table->uuid('user_id');
            $table->uuid('branch_id');
            $table->uuid('tenant_id');

            $table->primary(['user_id', 'branch_id']);

            $table->foreign('user_id')->references('id')->on('app_user');
            $table->foreign('branch_id')->references('id')->on('clinic_branch');
            $table->foreign('tenant_id')->references('id')->on('tenant');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_branch');
    }
};
