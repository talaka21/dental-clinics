<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('country', function (Blueprint $table) {
            $table->char('code', 2)->primary();
            $table->string('name', 100);
            $table->string('default_timezone', 64)->nullable();
            $table->char('currency_code', 3)->nullable();
            $table->boolean('is_active')->default(true);
        });

        Schema::create('governorate', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->char('country_code', 2);
            $table->string('name', 100);
            $table->string('name_ar', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $table->unique(['country_code', 'name']);
            $table->foreign('country_code')->references('code')->on('country');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('governorate');
        Schema::dropIfExists('country');
    }
};
