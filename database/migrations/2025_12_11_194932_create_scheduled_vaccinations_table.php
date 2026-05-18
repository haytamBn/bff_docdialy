<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateScheduledVaccinationsTable extends Migration
{
    public function up(): void
    {
        Schema::create('scheduled_vaccinations', function (Blueprint $table) {
            $table->bigIncrements('id');

            $table->string('tenant_id')->nullable();
            $table->unsignedBigInteger('tenant_patient_vaccine_id')->nullable();

            $table->uuid('tenant_doctor_id')->nullable();
            $table->string('tenant_doctor_email')->nullable();
            $table->string('tenant_doctor_first_name')->nullable();
            $table->string('tenant_doctor_last_name')->nullable();

            $table->unsignedBigInteger('tenant_vaccine_id')->nullable();
            $table->string('vaccine_name')->nullable();
            $table->integer('vaccine_threshold')->nullable();
            $table->integer('vaccine_expected_date_timestamp')->nullable();
            $table->integer('vaccine_scheduled_date_timestamp')->nullable();
            $table->date('vaccine_scheduled_date')->nullable();
            $table->time('vaccine_scheduled_time')->nullable();

            $table->unsignedBigInteger('tenant_patient_id')->nullable();
            $table->string('tenant_patient_first_email')->nullable();
            $table->string('tenant_patient_first_name')->nullable();
            $table->string('tenant_patient_last_name')->nullable();

            $table->uuid('central_patient_id')->nullable();

            $table->longText('formatted_message')->nullable();

            $table->boolean('is_email_sent')->default(0);
            $table->boolean('is_ps_sent')->default(0);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scheduled_vaccinations');
    }
}
