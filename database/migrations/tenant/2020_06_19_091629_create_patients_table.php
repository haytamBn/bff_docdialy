<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePatientsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->enum('civility', ['male', 'female']);
            $table->string('first_name');
            $table->string('last_name');
            $table->string('cin')->nullable();
            $table->string('mobile')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('email')->nullable();
            $table->enum('marital_status', ['single', 'maried', 'divorced', 'widower'])->nullable();
            $table->string('birth_place')->nullable();
            $table->json('nationality')->nullable();
            $table->json('city')->nullable();
            $table->json('country')->nullable();
            $table->integer('organization_id')->nullable();
            $table->enum('affiliation_type', ['adherent', 'beneficiary'])->nullable();
            $table->string('affiliation_number')->nullable();
            $table->json('allergies')->nullable();
            $table->json('antecedents')->nullable();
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
        Schema::dropIfExists('patients');
    }
}
