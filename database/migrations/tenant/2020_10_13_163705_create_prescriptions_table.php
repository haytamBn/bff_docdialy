<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePrescriptionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('prescriptions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->text('therapy_indications')->nullable();
            $table->jsonb('exams')->nullable(); // array of ids or exams
            $table->jsonb('midicines')->nullable(); // array of objects of midicines
            $table->integer('consultation_id');
            $table->foreign('consultation_id')
                  ->references('id')
                  ->on('consultations')
                  ->onUpdate('cascade')
                  ->onDelete('cascade');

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
        Schema::dropIfExists('prescriptions');
    }
}
