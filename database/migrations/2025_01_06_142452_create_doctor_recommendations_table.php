<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDoctorRecommendationsTable extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_recommendations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('central_patient_id')->nullable();
            $table->enum('source', ['website', 'mobile', 'erp', 'backoffice', 'other'])->index()->default('website');
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->string('email')->nullable();
            $table->string('mobile')->nullable();
            $table->bigInteger('country_id')->nullable();
            $table->bigInteger('city_id')->nullable();
            $table->bigInteger('speciality_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_recommendations');
    }
}
