<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDoctorReferralsTable extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_referrals', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->enum('professional_status', ['doctor', 'professor', 'center', 'clinic', 'other', 'none'])->default('doctor')->index();
            $table->string('first_name')->nullable()->index();
            $table->string('last_name')->nullable()->index();
            $table->unsignedBigInteger('speciality_id')->nullable()->index();
            $table->string('email')->nullable();
            $table->string('mobile')->nullable();
            $table->unsignedBigInteger('country_id')->nullable();
            $table->unsignedBigInteger('city_id')->nullable();
            $table->string('tenant_id')->nullable()->index();
            $table->string('tenant_doctor_id')->nullable()->index();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_referrals');
    }
}
