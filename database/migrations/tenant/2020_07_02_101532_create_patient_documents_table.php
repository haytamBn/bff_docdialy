<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePatientDocumentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('patient_documents', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('folder_id')->nullable();
            $table->string('name')->nullable();
            $table->string('path');
            $table->string('comment')->nullable();
            $table->decimal('size', 7, 4);
            $table->enum('unit', ['byte', 'kb', 'mb', 'gb'])->default('byte');
            $table->string('public_url')->nullable();
            $table->bigInteger('patient_id')->unsigned();
            $table->foreign('patient_id')
                ->references('id')
                ->on('patients')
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
        Schema::dropIfExists('patient_documents');
    }
}
