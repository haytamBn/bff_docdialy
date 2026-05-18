<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTypeToPatientDocuments extends Migration
{
    public function up(): void
    {
        Schema::table('patient_documents', function (Blueprint $table) {
            $table->enum('type', ['avatar', 'document', 'medical_document', 'other'])->default('document')->index();
            $table->unsignedBigInteger('medical_document_category_id')->nullable();
            $table->string('mime_type')->nullable();
            $table->boolean('is_temp')->default(false);
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('patient_documents', function (Blueprint $table) {
            $table->dropColumn(['type', 'medical_document_category_id', 'mime_type', 'is_temp']);
            $table->dropSoftDeletes();
        });
    }
}
