<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePregnanciesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('pregnancies', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('patient_id');
            $table->foreign('patient_id')
                ->references('id')
                ->on('patients')
                ->onDelete('cascade');
            $table->bigInteger('ddr')->nullable();
            $table->bigInteger('ddg')->nullable();
            $table->bigInteger('dpa')->nullable();
            $table->bigInteger('dra')->nullable();
            $table->integer('children_nbr')->default(1)->nullable();
            $table->boolean('archive')->default(false)->nullable();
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
        Schema::dropIfExists('prignancies');
    }
}
