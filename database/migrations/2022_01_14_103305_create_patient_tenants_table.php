<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePatientTenantsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('patient_tenants', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('central_patient_id');
            $table->foreign('central_patient_id')
                ->references('id')
                ->on('central_patients')
                ->onDelete('cascade');
            $table->string('tenant_id');
            $table->string('tenant_url');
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
        Schema::dropIfExists('patient_tenants');
    }
}
