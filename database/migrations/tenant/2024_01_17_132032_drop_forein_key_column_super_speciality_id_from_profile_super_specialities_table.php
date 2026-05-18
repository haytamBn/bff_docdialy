<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class DropForeinKeyColumnSuperSpecialityIdFromProfileSuperSpecialitiesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('profiles_super_specialities', function (Blueprint $table) {
            $table->dropForeign('profiles_super_specialities_super_speciality_id_foreign');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('profiles_super_specialities', function (Blueprint $table) {
            //
        });
    }
}
