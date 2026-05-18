<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateGlobalAppointmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('global_appointments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('central_patient_id')->nullable();
            $table->uuid('central_doctor_id')->nullable();
            $table->integer('type_appointment_id')->nullable();
            $table->json('type_appointment_object')->nullable();
            $table->integer('start_date')->nullable();
            $table->integer('end_date')->nullable();
            $table->integer('tenant_appointment_id')->nullable();
            $table->json('tenant_appointment_object')->nullable();
            $table->string('status')->nullable();
            $table->string('tenant_id')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('global_appointments');
    }
}
