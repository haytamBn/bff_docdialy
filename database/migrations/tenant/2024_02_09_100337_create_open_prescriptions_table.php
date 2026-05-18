<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOpenPrescriptionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('open_prescriptions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->text('content')->nullable();
            $table->string('name')->nullable();
            $table->bigInteger('patient_id');
            $table->foreign('patient_id')
                ->references('id')
                ->on('patients')->onDelete('cascade');
            $table->enum('category',['biologies', 'exams', 'medicines', 'endoscopies', 'explorations', 'anapaths', 'parapharmacy_medicines', 'other'])->nullable();
            $table->jsonb('prescription_items')->nullable();
            $table->jsonb('selected_items')->nullable();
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
        Schema::dropIfExists('open_prescriptions');
    }
}
