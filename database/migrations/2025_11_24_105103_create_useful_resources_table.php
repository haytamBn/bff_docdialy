<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateUsefulResourcesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('useful_resources', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('label_fr');
            $table->string('label_en');
            $table->string('label_ar');
            $table->string('file_name')->nullable();
            $table->string('path')->nullable();
            $table->enum('type', ['link', 'emergency', 'mail', 'other'])->default('link');
            $table->string('value')->nullable();
            $table->integer('order')->default(0);
            $table->boolean('is_active')->default(true);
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
        Schema::dropIfExists('useful_resources');
    }
}
