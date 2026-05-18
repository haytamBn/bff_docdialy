<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAppointmentTypeIdToConfigBookingTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('config_bookings', function (Blueprint $table) {
            $table->integer('appointment_type_id')->nullable();
            $table->foreign('appointment_type_id')
                ->references('id')
                ->on('appointment_types')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('config_bookings', function (Blueprint $table) {
            $table->dropColumn(['appointment_type_id']);
        });
    }
}
