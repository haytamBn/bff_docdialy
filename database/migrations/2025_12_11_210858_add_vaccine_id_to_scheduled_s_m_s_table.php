<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddVaccineIdToScheduledSMSTable extends Migration
{
    public function up(): void
    {
        Schema::table('scheduled_s_m_s', function (Blueprint $table) {
            $table->unsignedBigInteger('tenant_patient_vaccine_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('scheduled_s_m_s', function (Blueprint $table) {
            $table->dropColumn(['tenant_patient_vaccine_id']);
        });
    }
}
