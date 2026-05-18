<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBookingActivitiesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('booking_activities', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('central_doctor_id')->nullable();
            $table->uuid('central_patient_id')->nullable();
            $table->string('parameter')->nullable();
            $table->string('value')->default('1')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('location_country')->nullable();
            $table->string('location_city')->nullable();
            $table->jsonb('ip_address_data')->nullable();
            $table->timestamps();
        });

        Schema::create('archived_booking_activities', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('central_doctor_id')->nullable();
            $table->uuid('central_patient_id')->nullable();
            $table->string('parameter')->nullable();
            $table->string('value')->default('1')->nullable();
            $table->string('ip_address')->nullable();
            $table->string('location_country')->nullable();
            $table->string('location_city')->nullable();
            $table->jsonb('ip_address_data')->nullable();
            $table->timestamps();
        });

        Schema::create('booking_activity_counts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('central_doctor_id')->nullable();
            $table->uuid('central_patient_id')->nullable();
            $table->string('parameter')->nullable();
            $table->string('value')->default('1')->nullable();
            $table->integer('count')->default(0);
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
        Schema::dropIfExists('booking_activities');
        Schema::dropIfExists('archived_booking_activities');
        Schema::dropIfExists('booking_activity_counts');
    }
}