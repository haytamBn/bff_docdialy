<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateVotesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('votes', function (Blueprint $table) {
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
            $table->text('comments')->nullable();
            $table->enum('vote',[1,2,3,4,5]);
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
        Schema::dropIfExists('votes');
    }
}
