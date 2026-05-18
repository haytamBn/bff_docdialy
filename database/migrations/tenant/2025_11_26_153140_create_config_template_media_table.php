<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateConfigTemplateMediaTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('config_template_media', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('config_template_id');
            $table->string('path');
            $table->string('public_url')->nullable();
            $table->enum('source', ['header', 'footer']);
            $table->timestamps();

            $table->foreign('config_template_id')
                ->references('id')
                ->on('config_templates')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('config_template_media');
    }
}
