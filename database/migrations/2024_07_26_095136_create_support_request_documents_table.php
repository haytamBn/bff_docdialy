<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateSupportRequestDocumentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('support_request_documents', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('folder_id')->nullable();
            $table->string('name')->nullable();
            $table->string('path')->nullable();
            $table->string('comment')->nullable();
            $table->bigInteger('size')->nullable();
            $table->string('public_url')->nullable();
            $table->string('hash')->nullable();
            $table->bigInteger('support_request_id');
            $table->foreign('support_request_id')
                ->references('id')
                ->on('support_requests')
                ->onDelete('cascade');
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
        Schema::dropIfExists('support_request_documents');
    }
}
