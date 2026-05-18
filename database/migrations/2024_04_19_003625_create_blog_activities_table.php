<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateBlogActivitiesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('blog_activities', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('blog_id');
            $table->foreign('blog_id')->references('id')->on('blogs');
            $table->string('ip_address')->nullable();
            $table->string('location_country')->nullable();
            $table->string('location_city')->nullable();
            $table->jsonb('ip_address_data')->nullable();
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
        Schema::dropIfExists('blog_activities');
    }
}
