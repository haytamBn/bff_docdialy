<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddIsViewedToSupportResponsesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('support_responses', function (Blueprint $table) {
            $table->boolean('is_viewed_doctor')->default(false);
            $table->boolean('is_viewed_central_user')->default(false);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('support_responses', function (Blueprint $table) {
            $table->dropColumn('is_viewed_doctor');
            $table->dropColumn('is_viewed_central_user');
        });
    }
}
