<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddNameArAndAddressArToCentralDoctorsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('central_doctors', function (Blueprint $table) {
            $table->string('name_ar')->nullable();
            $table->string('address_ar')->nullable();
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
            $table->dropColumn('name_ar');
            $table->dropColumn('address_ar');
        });
    }
}
