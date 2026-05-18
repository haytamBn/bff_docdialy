<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UpdateEnumStatusInAppointmentsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('appointments', function (Blueprint $table) {
         DB::transaction(function () {
                DB::statement('ALTER TABLE appointments DROP CONSTRAINT appointments_status_check;');
                DB::statement('ALTER TABLE appointments ADD CONSTRAINT appointments_status_check CHECK (status::TEXT = ANY (ARRAY[\'pending_confirmation\'::CHARACTER VARYING,\'waiting_room\'::CHARACTER VARYING,\'pending\'::CHARACTER VARYING,\'in_consultation\'::CHARACTER VARYING,\'planned\'::CHARACTER VARYING, \'finished\'::CHARACTER VARYING, \'canceled\'::CHARACTER VARYING]::TEXT[]))');
            });
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('appointments', function (Blueprint $table) {
            //
        });
    }
}
