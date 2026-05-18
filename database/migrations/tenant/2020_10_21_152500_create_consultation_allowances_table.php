<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateConsultationAllowancesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('consultation_allowances', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('consultation_id');
            $table->foreign('consultation_id')
                ->references('id')
                ->on('consultations')->onDelete('cascade');
            $table->bigInteger('allowance_id');
            $table->foreign('allowance_id')
                ->references('id')
                ->on('allowances')->onDelete('cascade');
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
        Schema::dropIfExists('consultation_allowances');
    }
}
