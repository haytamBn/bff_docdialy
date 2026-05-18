<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class BlogsDocumentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('blogs_documents', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->bigInteger('folder_id')->nullable();
            $table->string('name')->nullable();
            $table->string('path')->nullable();
            $table->string('comment')->nullable();
            $table->bigInteger('size')->nullable();
            $table->string('public_url')->nullable();
            $table->bigInteger('blog_id');
            $table->foreign('blog_id')
                ->references('id')
                ->on('blogs')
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
        Schema::dropIfExists('blogs_documents');
    }
}
