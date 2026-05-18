<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBillDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('bill_details', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('bill_id');
            $table->foreign('bill_id')
                  ->references('id')
                  ->on('bills')
                  ->onUpdate('cascade')
                  ->onDelete('cascade');
            $table->enum('category',['appointment_type','allowance']);
            $table->bigInteger('product_id'); // could be appointment_type_id or allowance_id
            $table->float('price', 6, 2)->default(0);

            $table->string('medical_benefit_name')->nullable();
            $table->float('discount', 6, 2)->default(0);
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
        Schema::dropIfExists('bill_details');
    }
}
