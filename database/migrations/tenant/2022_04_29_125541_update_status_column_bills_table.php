<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class UpdateStatusColumnBillsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('bills', function (Blueprint $table) {
            DB::transaction(function () {
                DB::statement('ALTER TABLE bills DROP CONSTRAINT bills_status_check;');
                DB::statement('ALTER TABLE bills ADD CONSTRAINT bills_status_check CHECK (status::TEXT = ANY (ARRAY[\'pending\'::CHARACTER VARYING,\'canceled\'::CHARACTER VARYING,\'paid\'::CHARACTER VARYING,\'partial_payment\'::CHARACTER VARYING]::TEXT[]))');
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
        Schema::table('bills', function (Blueprint $table) {
            //
        });
    }
}
