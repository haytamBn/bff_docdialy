<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFavotiteCentralDoctorsTable extends Migration
{
    public function up(): void
    {
        Schema::create('favorite_central_doctors', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('central_patient_id')->nullable();
            $table->uuid('central_doctor_id')->nullable();
            $table->unique(['central_patient_id', 'central_doctor_id']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favorite_central_doctors');
    }
}
