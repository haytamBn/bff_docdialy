<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateTeleconsultationInSubscriptionsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->renameColumn('nbr_hours_teleconsultation', 'nbr_minutes_teleconsultation');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
//        Schema::table('subscriptions', function (Blueprint $table) {
//            $table->dropColumn('nbr_minutes_teleconsultation')->nullable();
//            $table->integer('nbr_hours_teleconsultation')->nullable();
//        });
    }
}
