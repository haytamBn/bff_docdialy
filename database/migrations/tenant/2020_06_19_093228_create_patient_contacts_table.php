<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePatientContactsTable extends Migration
{
  /**
   * Run the migrations.
   *
   * @return void
   */
  public function up()
  {
    Schema::create('patient_contacts', function (Blueprint $table) {
      $table->bigIncrements('id');
      $table->string('name');
      $table->string('mobile');
      $table->string('email')->nullable();
      $table->enum('family_relations', [
        'father', 'mother', 'brother', 'sister',
        'husband', 'wife', 'son', 'daughter', 'other'
      ])->nullable();
      $table->integer('patient_id')->nullable();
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
    Schema::dropIfExists('patient_contacts');
  }
}
