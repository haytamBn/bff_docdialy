<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddIndexesToMultipleCentralTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement('CREATE INDEX idx_city ON cities (country_id, deleted_at NULLS first)');
        DB::statement('CREATE INDEX idx_country ON countries (active, deleted_at NULLS first)');
        DB::statement('CREATE INDEX idx_vote ON votes (central_doctor_id)');
        DB::statement('CREATE INDEX idx_central_doctor ON central_doctors (city_id , is_remote, is_office, is_home, tenant_doctor_id, tenant_id)');
        DB::statement('CREATE INDEX idx_central_doctor_speciality ON central_doctor_specialities (speciality_id, central_doctor_id)');
        DB::statement('CREATE INDEX idx_central_appointment ON central_appointments (central_patient_id , central_doctor_id, start_date, status, deleted_at NULLS first)');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement('DROP INDEX idx_city');
        DB::statement('DROP INDEX idx_country');
        DB::statement('DROP INDEX idx_vote');
        DB::statement('DROP INDEX idx_central_doctor');
        DB::statement('DROP INDEX idx_central_doctor_speciality');
        DB::statement('DROP INDEX idx_central_appointment');
    }
}
