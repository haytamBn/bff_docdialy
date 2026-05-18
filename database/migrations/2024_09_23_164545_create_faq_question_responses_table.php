<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateFaqQuestionResponsesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('faq_question_responses', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('faq_id');
            $table->foreign('faq_id')
                ->references('id')
                ->on('faqs');
            $table->string('question')->nullable();
            $table->text('response')->nullable();
            $table->integer('order')->nullable();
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
        Schema::dropIfExists('faq_question_responses');
    }
}
