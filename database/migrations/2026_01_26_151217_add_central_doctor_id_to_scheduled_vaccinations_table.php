<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddCentralDoctorIdToScheduledVaccinationsTable extends Migration
{
    public function up(): void
    {
        Schema::table('scheduled_vaccinations', function (Blueprint $table) {
            $table->uuid('central_doctor_id')->after('central_patient_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('scheduled_vaccinations', function (Blueprint $table) {
            $table->dropColumn('central_doctor_id');
        });
    }
}
