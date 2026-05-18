<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAntecedentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('antecedents', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('antecedent');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('patients_antecedents', function (Blueprint $table) {
            $table->bigInteger('patient_id');
            $table->bigInteger('antecedent_id');
            $table->foreign('patient_id')->references('id')->on('patients')->onDelete('cascade');
            $table->foreign('antecedent_id')->references('id')->on('antecedents')->onDelete('cascade');
            $table->unique(['patient_id','antecedent_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        
        Schema::dropIfExists('patients_antecedents');
        Schema::dropIfExists('antecedents');
    }
}
