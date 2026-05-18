<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOnlineAppointmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('online_appointments', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('appointment_id')->nullable();
            $table->uuid('central_appointment_id')->nullable();
            $table->uuid('central_patient_id');
            $table->uuid('doctor_id');
            $table->string('first_name');
            $table->string('last_name');
            $table->string('cin')->nullable();
            $table->string('mobile')->nullable();
            $table->date('birth_date')->nullable();
            $table->enum('gender',['male','female'])->nullable();
            $table->string('address')->nullable();
            $table->integer('type_appointment_id');
            $table->string('type_appointment_label')->nullable();
            $table->integer('start_date');
            $table->integer('end_date');
            $table->integer('expiry_date')->nullable();
            $table->enum('status',['canceled','planned','expired','pending'])->default('pending');
            $table->enum('reason_for_delete',['error','patient','doctor'])->nullable();
            $table->boolean('is_booked_for_other')->default(0);
            $table->string('contact_first_name')->nullable();
            $table->string('contact_last_name')->nullable();
            $table->string('contact_mobile')->nullable();
            $table->string('contact_address')->nullable();
            $table->string('contact_email')->nullable();
            $table->enum('other_family_relations', [
                'father', 'mother', 'brother', 'sister',
                'husband', 'wife', 'son', 'daughter', 'other'
            ])->nullable();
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
        Schema::dropIfExists('online_appointments');
    }
}
