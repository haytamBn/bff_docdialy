<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRiskFactorsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('risk_factors', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('label');
            $table->softDeletes();
            $table->timestamps();
        });


        Schema::create('patients_risk_factors', function (Blueprint $table) {
            $table->bigInteger('patient_id');
            $table->bigInteger('risk_factor_id');
            $table->foreign('patient_id')->references('id')->on('patients')->onDelete('cascade');
            $table->foreign('risk_factor_id')->references('id')->on('risk_factors')->onDelete('cascade');
            $table->unique(['patient_id','risk_factor_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('risk_factors');
        Schema::dropIfExists('patients_risk_factors');
    }
}
