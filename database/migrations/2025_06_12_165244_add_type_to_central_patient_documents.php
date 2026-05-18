<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTypeToCentralPatientDocuments extends Migration
{
    public function up(): void
    {
        Schema::table('central_patient_documents', function (Blueprint $table) {
            $table->enum('type', ['avatar', 'medical_document', 'other'])->default('avatar')->index();
            $table->unsignedBigInteger('medical_document_category_id')->nullable();
            $table->foreign('medical_document_category_id')->references('id')->on('medical_document_categories')->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('central_patient_documents', function (Blueprint $table) {
            $table->dropForeign(['medical_document_category_id']);
            $table->dropColumn(['type', 'medical_document_category_id']);
        });
    }
}
