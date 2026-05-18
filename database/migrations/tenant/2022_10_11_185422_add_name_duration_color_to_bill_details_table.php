<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddNameDurationColorToBillDetailsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('bill_details', function (Blueprint $table) {
            $table->string('name')->nullable();
            $table->integer('duration')->nullable();
            $table->string('color')->nullable();
            $table->boolean('isRemote')->nullable();
            $table->boolean('isControle')->nullable();
            $table->boolean('prepaid')->nullable();
            $table->boolean('isModifiable')->nullable();
            $table->boolean('isActive')->nullable();
            $table->boolean('isDefault')->nullable();
            $table->boolean('bookOnline')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('bill_details', function (Blueprint $table) {
            $table->dropColumn(['name', 'duration', 'color', 'isRemote', 'isControle', 'prepaid', 'isModifiable', 'isActive', 'isDefault', 'bookOnline']);
        });
    }
}
