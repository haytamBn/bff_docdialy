<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCentralAppointmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('central_appointments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('central_patient_id');
            $table->foreign('central_patient_id')
                ->references('id')
                ->on('central_patients')
                ->onDelete('cascade');
            $table->uuid('central_doctor_id');
            $table->foreign('central_doctor_id')
                ->references('id')
                ->on('central_doctors')
                ->onDelete('cascade');
            $table->integer('type_appointment_id');
            $table->string('type_appointment_label');
            $table->integer('start_date');
            $table->integer('end_date');
            $table->integer('expiry_date')->nullable();
            $table->text('comment')->nullable();
            $table->enum('status',['canceled','planned','expired','pending'])->default('pending');
            $table->enum('reason_for_delete',['error','patient','doctor'])->nullable();
            $table->boolean('is_booked_for_other')->default(0);
            $table->string('other_first_name')->nullable();
            $table->string('other_last_name')->nullable();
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
        Schema::dropIfExists('central_appointments');
    }
}
