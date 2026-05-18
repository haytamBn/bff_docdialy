<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSlugToCentralDoctoorsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('central_doctors', function (Blueprint $table) {
            $table->text('slug')->nullable();
            $table->text('slug_ar')->nullable();
            $table->text('slug_en')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('central_doctors', function (Blueprint $table) {
            $table->dropColumn('slug');
            $table->dropColumn('slug_ar');
            $table->dropColumn('slug_en');
        });
    }
}
