<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('app_user', function (Blueprint $table) {
            $table->text('otp_secret')->nullable()->after('otp_enabled');        // مشفّر
            $table->unsignedBigInteger('otp_last_counter')->nullable()->after('otp_secret');
            $table->json('otp_recovery_codes')->nullable()->after('otp_last_counter'); // hashed
        });
    }

    public function down(): void
    {
        Schema::table('app_user', function (Blueprint $table) {
            $table->dropColumn(['otp_secret', 'otp_last_counter', 'otp_recovery_codes']);
        });
    }
};
