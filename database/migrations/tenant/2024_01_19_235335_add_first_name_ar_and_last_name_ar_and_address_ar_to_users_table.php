<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFirstNameArAndLastNameArAndAddressArToUsersTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name_ar')->nullable();
            $table->string('last_name_ar')->nullable();
            $table->string('address_ar')->nullable();
        });

        Schema::table('profiles', function (Blueprint $table) {
            $table->longText('presentation_ar')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('first_name_ar');
            $table->dropColumn('last_name_ar');
            $table->dropColumn('address_ar');
        });

        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn('presentation_ar');
        });
    }
}
