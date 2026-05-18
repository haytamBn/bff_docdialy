<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateProfilesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('certifications', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('label');
            $table->integer('year')->nullable();
            $table->timestamps();
        });

        Schema::create('other_places', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('label');
            $table->timestamps();
        });

        Schema::create('super_specialities', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('label');
            $table->timestamps();
        });

        Schema::create('languages', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('label');
            $table->timestamps();
        });

        Schema::create('conventions', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('label');
            $table->timestamps();
        });

        Schema::create('profiles', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->uuid('user_id');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->longText('presentation')->nullable();
            $table->integer('first_practice_year')->nullable();
            $table->string('facebook')->nullable();
            $table->string('instagram')->nullable();
            $table->string('youtube')->nullable();
            $table->string('linkedin')->nullable();
            $table->timestamps();
        });

        Schema::create('profiles_certifications', function (Blueprint $table) {
            $table->integer('profile_id');
            $table->foreign('profile_id')->references('id')->on('profiles')->onDelete('cascade');
            $table->bigInteger('certification_id')->nullable();
            $table->foreign('certification_id')->references('id')->on('certifications')->onDelete('cascade');
            $table->unique(['profile_id','certification_id']);
        });

        Schema::create('profiles_other_places', function (Blueprint $table) {
            $table->integer('profile_id');
            $table->foreign('profile_id')->references('id')->on('profiles')->onDelete('cascade');
            $table->bigInteger('other_place_id')->nullable();
            $table->foreign('other_place_id')->references('id')->on('other_places')->onDelete('cascade');
            $table->unique(['profile_id','other_place_id']);
        });

        Schema::create('profiles_super_specialities', function (Blueprint $table) {
            $table->integer('profile_id');
            $table->foreign('profile_id')->references('id')->on('profiles')->onDelete('cascade');
            $table->bigInteger('super_speciality_id')->nullable();
            $table->foreign('super_speciality_id')->references('id')->on('super_specialities')->onDelete('cascade');
            $table->unique(['profile_id','super_speciality_id']);
        });

        Schema::create('profiles_languages', function (Blueprint $table) {
            $table->integer('profile_id');
            $table->foreign('profile_id')->references('id')->on('profiles')->onDelete('cascade');
            $table->bigInteger('language_id')->nullable();
            $table->foreign('language_id')->references('id')->on('languages')->onDelete('cascade');
            $table->unique(['profile_id','language_id']);
        });

        Schema::create('profiles_conventions', function (Blueprint $table) {
            $table->integer('profile_id');
            $table->foreign('profile_id')->references('id')->on('profiles')->onDelete('cascade');
            $table->bigInteger('convention_id')->nullable();
            $table->foreign('convention_id')->references('id')->on('conventions')->onDelete('cascade');
            $table->unique(['profile_id','convention_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('profiles');
    }
}
