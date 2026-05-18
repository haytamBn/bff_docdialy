<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateScheduledSMSTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('scheduled_s_m_s', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('tenant_id')->nullable();
            $table->string('mobile')->nullable();
            $table->string('first_name_patient')->nullable();
            $table->string('last_name_patient')->nullable();
            $table->string('first_name_doctor')->nullable();
            $table->string('last_name_doctor')->nullable();
            $table->longText('formatted_message')->nullable();
            $table->integer('appointment_date')->nullable();
            $table->integer('scheduled_date_timestamp')->nullable();
            $table->date('scheduled_date')->nullable();
            $table->time('scheduled_time')->nullable();
            $table->boolean('isSent')->default(0);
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
        Schema::dropIfExists('scheduled_s_m_s');
    }
}
