<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddFcmTokenUpdatedAtToCentralPatientsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('central_patients', function (Blueprint $table) {
            $table->timestamp('fcm_token_updated_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('central_patients', function (Blueprint $table) {
            $table->dropColumn('fcm_token_updated_at');
        });
    }
}
