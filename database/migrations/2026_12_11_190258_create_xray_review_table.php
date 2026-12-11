<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('xray_review', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('xray_image_id');
            $table->uuid('reviewed_by');
            $table->dateTime('reviewed_at');
            $table->text('review_notes');

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('xray_image_id')->references('id')->on('xray_image')->cascadeOnDelete();
            $table->foreign('reviewed_by')->references('id')->on('app_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('xray_review');
    }
};
