<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAllergiesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('allergies', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('allergie');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('patients_allergies', function (Blueprint $table) {
            $table->bigInteger('patient_id');
            $table->bigInteger('allergie_id');
            $table->foreign('patient_id')->references('id')->on('patients')->onDelete('cascade');
            $table->foreign('allergie_id')->references('id')->on('allergies')->onDelete('cascade');
            $table->unique(['patient_id','allergie_id']);
        });

        Schema::table('patients',function(Blueprint $table){

            $table->dropColumn('allergies');
            $table->dropColumn('antecedents');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        
        Schema::dropIfExists('patients_allergies');
        Schema::dropIfExists('allergies');
    }
}
