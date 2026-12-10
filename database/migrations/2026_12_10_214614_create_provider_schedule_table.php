<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provider_schedule', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('branch_id');
            $table->uuid('provider_id');
            $table->unsignedTinyInteger('weekday'); // 0 = Sunday ... 6 = Saturday
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('slot_minutes');
            $table->date('valid_from');
            $table->date('valid_to')->nullable(); // null = open-ended
            $table->boolean('is_active')->default(true);

            $table->foreign('tenant_id')->references('id')->on('tenant');
            $table->foreign('branch_id')->references('id')->on('clinic_branch');
            $table->foreign('provider_id')->references('id')->on('provider');
            $table->index(['provider_id', 'branch_id', 'weekday']);
            $table->index(['tenant_id', 'is_active']);
        });

        // Optional (MySQL 8.0.16+): enforce basic time rules at DB level too
        DB::statement('ALTER TABLE provider_schedule ADD CONSTRAINT chk_schedule_time CHECK (end_time > start_time AND slot_minutes > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_schedule');
    }
};
