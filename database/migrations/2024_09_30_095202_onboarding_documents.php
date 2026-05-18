<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class OnboardingDocuments extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('onboarding_documents', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('folder_id')->nullable();
            $table->string('name')->nullable();
            $table->string('path')->nullable();
            $table->string('comment')->nullable();
            $table->bigInteger('size')->nullable();
            $table->string('public_url')->nullable();
            $table->bigInteger('onboarding_id');
            $table->foreign('onboarding_id')
                ->references('id')
                ->on('onboardings')
                ->onDelete('cascade');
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
        Schema::dropIfExists('onboarding_documents');
    }
}
