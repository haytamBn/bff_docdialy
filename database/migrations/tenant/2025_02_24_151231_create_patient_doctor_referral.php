<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePatientDoctorReferral extends Migration
{
    public function up(): void
    {
        Schema::create('patient_doctor_referrals', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('patient_id')->index();
            $table->unsignedBigInteger('doctor_referral_id')->index();
            $table->text('comment')->nullable();
            $table->unique(['patient_id', 'doctor_referral_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_doctor_referrals');
    }
}
