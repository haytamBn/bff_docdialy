<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddNameArAndSpecialityIdToCareActsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('care_acts', function (Blueprint $table) {
            $table->bigInteger('speciality_id')->nullable();
            $table->string('name_ar')->nullable();
            $table->string('name_en')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('care_acts', function (Blueprint $table) {
            $table->dropColumn('speciality_id');
            $table->dropColumn('name_ar');
            $table->dropColumn('name_en');
        });
    }
}
