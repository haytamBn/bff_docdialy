<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePatientCmiResponsesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('patient_cmi_responses', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('oid')->unique();
            $table->uuid('central_patient_id');
            $table->bigInteger('pack_id')->nullable();
            $table->string('merchandID')->nullable();
            $table->string('trans_id')->nullable();
            $table->string('host_ref_num')->nullable();
            $table->string('err_msg')->nullable();
            $table->string('transaction_date')->nullable();
            $table->string('response')->nullable();
            $table->enum('status',['pending','canceled','paid'])->default('pending');
            $table->json('callback_response')->nullable();
            $table->json('okfail_response')->nullable();
            $table->float('amount', 6, 2)->default(0);
            $table->softDeletes();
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
        Schema::dropIfExists('patient_cmi_responses');
    }
}
