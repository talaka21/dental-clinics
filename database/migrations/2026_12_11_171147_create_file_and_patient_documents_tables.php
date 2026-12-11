<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('file_object', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->string('storage_key', 500);
            $table->string('original_name', 255);
            $table->string('mime_type', 100);
            $table->unsignedBigInteger('size_bytes');
            $table->string('checksum', 128)->nullable();
            $table->uuid('uploaded_by');
            $table->dateTime('created_at');

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('uploaded_by')->references('id')->on('app_user');
        });

        Schema::create('patient_document', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('patient_id');
            $table->uuid('file_id');
            $table->string('document_type', 50);
            $table->uuid('uploaded_by');
            $table->dateTime('uploaded_at');

            $table->foreign('tenant_id')->references('id')->on('tenant')->cascadeOnDelete();
            $table->foreign('patient_id')->references('id')->on('patient')->cascadeOnDelete();
            $table->foreign('file_id')->references('id')->on('file_object')->cascadeOnDelete();
            $table->foreign('uploaded_by')->references('id')->on('app_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_document');
        Schema::dropIfExists('file_object');
    }
};
