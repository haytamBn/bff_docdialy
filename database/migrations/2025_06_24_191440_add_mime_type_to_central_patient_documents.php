<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddMimeTypeToCentralPatientDocuments extends Migration
{
    public function up(): void
    {
        Schema::table('central_patient_documents', function (Blueprint $table) {
            $table->string('mime_type')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('central_patient_documents', function (Blueprint $table) {
            $table->dropColumn('mime_type');
        });
    }
}
