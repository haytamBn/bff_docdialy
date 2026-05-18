<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateConsultationPrescriptionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('consultation_prescriptions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->text('content')->nullable();
            $table->string('name')->nullable();
            $table->bigInteger('consultation_id');
            $table->foreign('consultation_id')
                ->references('id')
                ->on('consultations')->onDelete('cascade');
            $table->enum('category',['biologies', 'exams', 'medicines', 'endoscopies', 'explorations', 'anapaths', 'other'])->nullable();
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
        Schema::dropIfExists('consultation_prescriptions');
    }
}
