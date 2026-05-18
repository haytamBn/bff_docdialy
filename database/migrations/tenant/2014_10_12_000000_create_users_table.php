<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class CreateUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('users', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name')->nullable();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('cin')->nullable();
            $table->enum('gender',['male','female']);
            $table->date('birth_date')->nullable();
            $table->string('mobile')->nullable();
            $table->string('landline')->nullable();
            $table->string('address')->nullable();
            $table->string('inp')->nullable();
            $table->string('speciality')->nullable();
            $table->boolean('status')->default(0);
            $table->string('email')->unique();
            $table->string('password');
            $table->date('active_from')->nullable();
            $table->json('form')->nullable();
            $table->date('active_to')->nullable();
            $table->time('access_from')->nullable();
            $table->time('access_to')->nullable();
            $table->boolean('active')->default(1);
            $table->rememberToken();
            $table->timestamps();
        });



        Schema::create('user_parent', function (Blueprint $table) {
            $table->uuid('user_id');
            $table->uuid('parent_id');

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            $table->foreign('parent_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade');

            $table->primary(['parent_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('user_parent');
        Schema::dropIfExists('users');
    }
}
