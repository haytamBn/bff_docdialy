<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTempToCentralPatientDocuments extends Migration
{
    public function up(): void
    {
        Schema::table('central_patient_documents', function (Blueprint $table) {
            $table->boolean('is_temp')->default(false);
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('central_patient_documents', function (Blueprint $table) {
            $table->dropColumn('is_temp');
            $table->dropSoftDeletes();
        });
    }
}
