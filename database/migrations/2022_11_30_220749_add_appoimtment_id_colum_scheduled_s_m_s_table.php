<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddAppoimtmentIdColumScheduledSMSTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('scheduled_s_m_s', function (Blueprint $table) {
            $table->integer('tenant_appointment_id')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('scheduled_s_m_s', function (Blueprint $table) {
            $table->dropColumn('tenant_appointment_id');
        });
    }
}
