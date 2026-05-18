<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateExternalDoctorSharingTokens extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('external_doctor_sharing_tokens', function (Blueprint $table) {
            $table->increments('id');
            $table->string('token')->unique();
            $table->string('batch_uuid');
            $table->string('email');
            $table->string('first_name');
            $table->string('last_name');
            $table->integer('speciality_id');
            $table->uuid('central_patient_id');
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->foreign('central_patient_id')->references('id')->on('central_patients');
            $table->foreign('speciality_id')->references('id')->on('specialities');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('external_doctor_sharing_tokens');
    }
}
