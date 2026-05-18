<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCentralPatientDocumentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('central_patient_documents', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('folder_id')->nullable();
            $table->string('name')->nullable();
            $table->string('path')->nullable();
            $table->string('comment')->nullable();
            $table->bigInteger('size')->nullable();
            $table->string('public_url')->nullable();
            $table->uuid('central_patient_id');
            $table->foreign('central_patient_id')
                ->references('id')
                ->on('central_patients')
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
        Schema::dropIfExists('central_patient_documents');
    }
}
