<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateCguTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('cgu', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
            $table->text('content_html')->nullable();
            $table->jsonb('content_json')->nullable();
            $table->boolean('active')->default(true);
            $table->integer('publication_date')->nullable();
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
        Schema::dropIfExists('cgu');
    }
}
