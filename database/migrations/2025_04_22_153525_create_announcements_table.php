<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateAnnouncementsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('title_fr');
            $table->string('title_en')->nullable();
            $table->string('title_ar')->nullable();
            $table->string('title_dr')->nullable();
            $table->text('body_fr');
            $table->text('body_en')->nullable();
            $table->text('body_ar')->nullable();
            $table->text('body_dr')->nullable();
            $table->string('banner_path_fr');
            $table->string('banner_path_en')->nullable();
            $table->string('banner_path_ar')->nullable();
            $table->string('banner_path_dr')->nullable();
            $table->bigInteger('start_date');
            $table->bigInteger('expiry_date');
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();
            $table->unsignedBigInteger('created_by');

            $table->foreign('created_by')
                ->references('id')
                ->on('users');
        });
    }


    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('announcements');
    }
}
