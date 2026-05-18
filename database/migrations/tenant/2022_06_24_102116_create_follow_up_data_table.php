<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFollowUpDataTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('follow_up_data', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->string('unity')->nullable();
            $table->boolean('active')->default(1);
            $table->boolean('linked')->default(0);
            $table->bigInteger('linked_to')->nullable();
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
        Schema::dropIfExists('follow_up_data');
    }
}
