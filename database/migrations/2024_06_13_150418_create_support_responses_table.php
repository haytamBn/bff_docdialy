<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSupportResponsesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('support_responses', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->integer('support_request_id')->nullable();
            $table->integer('user_id')->nullable();
            $table->text('response')->nullable();
            $table->timestamps();
            $table->foreign('support_request_id')->references('id')->on('support_requests')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('support_responses');
    }
}
