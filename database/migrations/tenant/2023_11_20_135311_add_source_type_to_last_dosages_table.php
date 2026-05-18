<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddSourceTypeToLastDosagesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('last_dosages', function (Blueprint $table) {
            $table->enum('source_type', ['medicine', 'parapharmacy'])->default('medicine');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('last_dosages', function (Blueprint $table) {
            $table->dropColumn(['source_type']);
        });
    }
}
