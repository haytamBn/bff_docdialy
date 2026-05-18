<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBloodTypesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('blood_types', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('label');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('patients_blood_types', function (Blueprint $table) {
            $table->bigInteger('patient_id');
            $table->bigInteger('blood_type_id');
            $table->foreign('patient_id')->references('id')->on('patients')->onDelete('cascade');
            $table->foreign('blood_type_id')->references('id')->on('blood_types')->onDelete('cascade');
            $table->unique(['patient_id','blood_type_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('blood_types');
        Schema::dropIfExists('patients_blood_types');
    }
}
