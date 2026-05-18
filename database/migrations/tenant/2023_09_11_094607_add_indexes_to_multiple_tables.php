<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddIndexesToMultipleTables extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        DB::statement('CREATE INDEX idx_appointment ON appointments (patient_id, status, start_date, deleted_at NULLS first)');
        DB::statement('CREATE INDEX idx_patient ON patients (archived, first_name, last_name, civility, deleted_at NULLS first)');
        DB::statement('CREATE INDEX idx_user_speciality ON user_specialities (speciality_id, doctor_id NULLS first)');
        DB::statement('CREATE INDEX idx_consultation ON consultations ("isControl", appointment_id, patient_id, doctor_id, status)');
        DB::statement('CREATE INDEX idx_online_appointment ON online_appointments (appointment_id, doctor_id, start_date, status)');
        DB::statement('CREATE INDEX idx_appointment_type ON appointment_types (doctor_id, "isActive", "isControle", "isRemote", "isAtHome", "bookOnline")');
        DB::statement('CREATE INDEX idx_bill_payment ON bill_payments (created_at, bill_id NULLS first)');
        DB::statement('CREATE INDEX idx_bill ON bills ("isArchived", draft_mode, created_at, status, reference, deleted_at NULLS first)');
        DB::statement('CREATE INDEX idx_bill_detail ON bill_details (bill_id, category)');
        DB::statement('CREATE INDEX idx_prescription ON prescriptions (consultation_id)');
        DB::statement('CREATE INDEX idx_follow_up ON follow_ups (patient_id, follow_up_data_id, entry_date NULLS first)');
        DB::statement('CREATE INDEX idx_profile ON profiles (user_id)');
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        DB::statement('DROP INDEX idx_appointment');
        DB::statement('DROP INDEX idx_patient');
        DB::statement('DROP INDEX idx_user_speciality');
        DB::statement('DROP INDEX idx_consultation');
        DB::statement('DROP INDEX idx_online_appointment');
        DB::statement('DROP INDEX idx_appointment_type');
        DB::statement('DROP INDEX idx_bill_payment');
        DB::statement('DROP INDEX idx_bill');
        DB::statement('DROP INDEX idx_bill_detail');
        DB::statement('DROP INDEX idx_follow_up');
        DB::statement('DROP INDEX idx_prescription');
        DB::statement('DROP INDEX idx_profile');
    }
}
